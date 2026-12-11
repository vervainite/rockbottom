<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'rb:create-admin
        {--name= : Admin display name}
        {--email= : Admin email address}
        {--password= : Password (min 10 characters); falls back to RB_ADMIN_PASSWORD}
        {--update : Promote the account if the email already exists}';

    protected $description = 'Create or promote a RockBottom administrator';

    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?? ''));
        $email = strtolower(trim((string) ($this->option('email') ?? '')));
        $password = (string) ($this->option('password') ?? getenv('RB_ADMIN_PASSWORD') ?: '');

        if ($name === '') {
            $name = trim((string) $this->ask('Admin name'));
        }
        if ($email === '') {
            $email = strtolower(trim((string) $this->ask('Admin email')));
        }

        if ($name === '' || mb_strlen($name) < 2) {
            $this->error('A name of at least two characters is required.');
            return self::FAILURE;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That email address is not valid.');
            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing && !$this->option('update')) {
            $this->error('An account with that email already exists. Re-run with --update to promote it and reset its password.');
            return self::FAILURE;
        }

        if ($password === '') {
            $password = (string) $this->secret('Password (min 10 characters)');
            $confirm = (string) $this->secret('Confirm password');
            if (!hash_equals($password, $confirm)) {
                $this->error('Passwords did not match.');
                return self::FAILURE;
            }
        }

        if (strlen($password) < 10) {
            $this->error('Choose a password of at least 10 characters.');
            return self::FAILURE;
        }

        if ($existing) {
            $existing->forceFill([
                'name' => $name,
                'role' => 'admin',
                'password' => Hash::make($password),
            ])->save();
            $this->info("Updated {$email} (user #{$existing->id}) as an administrator.");
        } else {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->forceFill(['role' => 'admin'])->save();
            $this->info("Created administrator {$email} (user #{$user->id}).");
        }

        $this->line('Sign in at /admin/login. Delete this shell history if you passed a password inline.');

        return self::SUCCESS;
    }
}
