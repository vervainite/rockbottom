<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::get('/diag-temp', function () {
                $out = [
                    'marker' => 'diag-v3',
                    'app_key' => config('app.key') ? 'set' : 'missing',
                    'app_env' => config('app.env'),
                    'app_debug' => config('app.debug'),
                    'session_driver' => config('session.driver'),
                    'session_dir_writable' => is_writable(storage_path('framework/sessions')),
                    'cache_dir_writable' => is_writable(storage_path('framework/cache')),
                    'views_dir_writable' => is_writable(storage_path('framework/views')),
                    'log_dir_writable' => is_writable(storage_path('logs')),
                    'db_host' => config('database.connections.mysql.host'),
                    'db_port' => config('database.connections.mysql.port'),
                    'db_name' => config('database.connections.mysql.database'),
                    'db_user' => config('database.connections.mysql.username'),
                    'db_password_present' => (string) config('database.connections.mysql.password') !== '',
                    'db_ssl_ca' => (function () {
                        $path = config('database.connections.mysql.options.'.(PHP_VERSION_ID >= 80500 ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA));
                        return $path ? $path.(file_exists($path) ? ' (exists)' : ' (MISSING)') : 'none';
                    })(),
                ];
                try {
                    DB::select('select 1 as ok');
                    $out['db'] = 'ok';
                } catch (\Throwable $e) {
                    $out['db'] = get_class($e).': '.substr($e->getMessage(), 0, 300);
                }
                try {
                    file_put_contents(storage_path('framework/sessions/diag-test'), 'x');
                    $out['session_write'] = 'ok';
                    @unlink(storage_path('framework/sessions/diag-test'));
                } catch (\Throwable $e) {
                    $out['session_write'] = get_class($e).': '.substr($e->getMessage(), 0, 200);
                }
                try {
                    $store = app('session')->driver();
                    $store->start();
                    $store->put('diag', 'v');
                    $store->save();
                    $out['session_store'] = 'ok';
                } catch (\Throwable $e) {
                    $out['session_store'] = get_class($e).': '.substr($e->getMessage(), 0, 200);
                }
                try {
                    $html = view('auth.login')->render();
                    $out['login_view'] = 'ok ('.strlen($html).' bytes)';
                } catch (\Throwable $e) {
                    $out['login_view'] = get_class($e).': '.substr($e->getMessage(), 0, 300);
                }
                try {
                    $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/login'));
                    $ctrl = $route->getController();
                    $resp = $ctrl->showLogin(\Illuminate\Http\Request::create('/login'));
                    $out['login_controller'] = 'ok';
                } catch (\Throwable $e) {
                    $out['login_controller'] = get_class($e).': '.substr($e->getMessage(), 0, 300);
                }
                $out['logging'] = config('logging.default');
                $logPath = storage_path('logs/laravel.log');
                $out['log_file'] = file_exists($logPath) ? (string) @file_get_contents($logPath, false, null, max(0, (int) @filesize($logPath) - 6000)) : 'absent';
                try {
                    config(['app.debug' => true]);
                    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
                    $sub = \Illuminate\Http\Request::create('/login', 'GET');
                    $sub->headers->set('Accept', 'text/html');
                    $response = $kernel->handle($sub);
                    $out['sub_status'] = $response->getStatusCode();
                    if ($response->getStatusCode() >= 500) {
                        $html = (string) $response->getContent();
                        $out['sub_text'] = substr(preg_replace('/\s+/', ' ', strip_tags($html)), 0, 1200);
                    }
                } catch (\Throwable $e) {
                    $out['sub_status'] = get_class($e).': '.substr($e->getMessage(), 0, 500);
                }
                return response()->json($out);
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
        $middleware->appendToGroup('web', SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
