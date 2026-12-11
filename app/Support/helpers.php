<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Config;

function money(float|int|string $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function rb_asset(string $path): string
{
    $path = ltrim($path, '/');
    $href = asset($path);
    if (str_contains($path, '..')) {
        return $href;
    }
    $file = public_path($path);
    if (is_file($file)) {
        $mtime = filemtime($file);
        if ($mtime !== false) {
            $href .= '?v=' . $mtime;
        }
    }
    return $href;
}

function rb_product_image_url(?string $image): string
{
    $name = basename((string) $image);
    if (preg_match('/^[a-z0-9-]+-[a-f0-9]{8}\.webp$/', $name)) {
        return route('media.show', ['file' => $name]);
    }
    if ($name === '' || !is_file(public_path('assets/images/products/' . $name))) {
        $name = 'mystery-box.png';
    }
    return rb_asset('assets/images/products/' . rawurlencode($name));
}

function rb_profile_image_url(?string $file): ?string
{
    if (!is_string($file) || !preg_match('/^u\d+-(?:avatar|cover)-[a-f0-9]{8}\.webp$/', $file)) {
        return null;
    }
    if (!is_file(public_path('assets/images/profiles/' . $file))
        && !\Illuminate\Support\Facades\DB::table('media')->where('filename', $file)->exists()) {
        return null;
    }
    return route('media.show', ['file' => $file]);
}

function rb_avatar_url(?object $account): ?string
{
    return rb_profile_image_url($account->avatar ?? null);
}

function rb_cart_count(): int
{
    return app(\App\Services\CartService::class)->count();
}

function rb_order_no(int $id): string
{
    return 'RB-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function rb_status_tone(string $status): string
{
    return match ($status) {
        'Delivered'  => 'lime',
        'Shipped'    => 'plum',
        'Processing' => 'rose',
        'Cancelled'  => 'muted',
        default      => 'lavender',
    };
}

function rb_status_flow(): array
{
    return ['Pending', 'Processing', 'Shipped', 'Delivered'];
}

function rb_date(mixed $value, string $format = 'M j, Y'): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    try {
        return Carbon::parse($value)->format($format);
    } catch (Throwable) {
        return '—';
    }
}

function rb_is_owner_admin(?object $user = null): bool
{
    $user ??= auth()->user();
    if ($user === null || !$user->isAdmin()) {
        return false;
    }

    $ownerId = (int) Config::get('rockbottom.owner_user_id', 0);
    $ownerEmail = mb_strtolower((string) Config::get('rockbottom.owner_email', ''));

    return ($ownerId > 0 && (int) $user->id === $ownerId)
        || ($ownerEmail !== '' && mb_strtolower((string) $user->email) === $ownerEmail);
}

function rb_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
}

function rb_slugify(string $text, string $fallback = 'treasure'): string
{
    $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $text), '-'));
    $slug = trim(substr($slug, 0, 140), '-');
    return $slug !== '' ? $slug : $fallback;
}

function rb_safe_next(?string $next): ?string
{
    if ($next === null || $next === '') {
        return null;
    }
    if ($next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\')) {
        return null;
    }
    if (preg_match('/[\r\n]/', $next)) {
        return null;
    }
    return $next;
}

function rb_card_styles(): array
{
    return Config::get('rockbottom.card_styles', []);
}

function rb_card_style_groups(): array
{
    return Config::get('rockbottom.card_style_groups', []);
}

function rb_card_style(?string $style): string
{
    return isset(rb_card_styles()[$style ?? '']) ? (string) $style : 'reef';
}

function rb_bytes_from_ini(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    $bytes = (int) $value;
    $unit = strtolower(substr($value, -1));
    if ($unit === 'g') {
        $bytes *= 1024;
    }
    if ($unit === 'g' || $unit === 'm') {
        $bytes *= 1024;
    }
    if ($unit === 'g' || $unit === 'm' || $unit === 'k') {
        $bytes *= 1024;
    }
    return max(0, $bytes);
}

function rb_profile_upload_limit(): int
{
    $limits = [(int) Config::get('rockbottom.profile_upload_max', 5 * 1024 * 1024)];

    $ini = rb_bytes_from_ini((string) ini_get('upload_max_filesize'));
    if ($ini > 0) {
        $limits[] = $ini;
    }
    $post = rb_bytes_from_ini((string) ini_get('post_max_size'));
    if ($post > 0) {
        $limits[] = max(1024 * 1024, $post - 512 * 1024);
    }

    return min($limits);
}

function rb_format_bytes(int $bytes): string
{
    if ($bytes >= 1024 * 1024) {
        $mb = $bytes / (1024 * 1024);
        return ($mb == floor($mb) ? (string) (int) $mb : number_format($mb, 1)) . ' MB';
    }
    return max(1, (int) round($bytes / 1024)) . ' KB';
}

function rb_funshop_fonts(): array
{
    static $result = null;
    if ($result !== null) {
        return $result;
    }

    $families = [
        'baddie' => ['Baddie', [400 => ['baddie', 'baddieregular', 'baddiedisplay']]],
        'quirkie' => ['Quirkie', [400 => ['quirkie', 'quirkieregular'], 700 => ['quirkiebold', 'quirkie700', 'quirkiesemibold', 'quirkie600']]],
        'goops' => ['Goops', [400 => ['goops', 'goopsregular'], 700 => ['goopsbold', 'goops700']]],
        'handmade-sans' => ['Handmade Sans', [400 => ['handmadesans', 'handmadesansregular'], 700 => ['handmadesansbold', 'handmadesans700', 'handmadesanssemibold', 'handmadesans600']]],
        'scratchy' => ['Scratchy', [400 => ['scratchy', 'scratchyregular']]],
        'kooky-cloud' => ['Kooky Cloud', [400 => ['kookycloud', 'kookycloudregular']]],
        'oddball' => ['Oddball', [400 => ['oddball', 'oddballregular']]],
        'puffie' => ['Puffie', [400 => ['puffie', 'puffieregular']]],
        'dottie' => ['Dottie', [400 => ['dottie', 'dottieregular']]],
        'wonderful' => ['Wonderful', [400 => ['wonderful', 'wonderfulregular']]],
    ];

    $dir = public_path('assets/fonts/funshop');
    $available = [];
    if (is_dir($dir)) {
        foreach (scandir($dir) ?: [] as $entry) {
            if (strtolower(pathinfo($entry, PATHINFO_EXTENSION)) !== 'woff2') {
                continue;
            }
            $token = preg_replace('/[^a-z0-9]/', '', strtolower(pathinfo($entry, PATHINFO_FILENAME)));
            if ($token !== '' && !isset($available[$token])) {
                $available[$token] = $entry;
            }
        }
    }

    $faces = [];
    $status = ['found' => [], 'missing' => []];
    foreach ($families as [$family, $weights]) {
        $familyFaces = [];
        foreach ($weights as $weight => $candidates) {
            foreach ($candidates as $candidate) {
                if (!isset($available[$candidate])) {
                    continue;
                }
                $familyFaces[] = [
                    'family' => $family,
                    'file' => $available[$candidate],
                    'weight' => (int) $weight,
                    'href' => rb_asset('assets/fonts/funshop/' . $available[$candidate]),
                ];
                break;
            }
        }
        if ($familyFaces) {
            $hasBold = false;
            foreach ($familyFaces as $face) {
                if ($face['weight'] === 700) {
                    $hasBold = true;
                    break;
                }
            }
            foreach ($familyFaces as &$face) {
                $face['weight_css'] = (!$hasBold && $face['weight'] === 400) ? '100 900' : (string) $face['weight'];
            }
            unset($face);
            $status['found'][] = $family;
            array_push($faces, ...$familyFaces);
        } else {
            $status['missing'][] = $family;
        }
    }

    $preloadKeys = ['baddie', 'quirkie', 'handmade-sans', 'goops'];
    $preloaded = [];
    $preload = [];
    foreach ($faces as $face) {
        $key = strtolower(str_replace(' ', '-', $face['family']));
        if (!in_array($key, $preloadKeys, true) || $face['weight'] !== 400) {
            continue;
        }
        if (isset($preloaded[$face['href']])) {
            continue;
        }
        $preloaded[$face['href']] = true;
        $preload[] = $face['href'];
    }

    return $result = ['faces' => $faces, 'report' => $status, 'preload' => $preload];
}
