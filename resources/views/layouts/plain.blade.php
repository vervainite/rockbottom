@php
    $fonts = rb_funshop_fonts();
    $missingFonts = $fonts['report']['missing'];
    $fallbackClasses = [];
    if (in_array('Quirkie', $missingFonts, true)) {
        $fallbackClasses[] = 'has-fallback-display';
    }
    if (in_array('Goops', $missingFonts, true)) {
        $fallbackClasses[] = 'has-fallback-product';
    }
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'RockBottom' }}</title>
<meta name="theme-color" content="#30202D">
<script src="{{ rb_asset('assets/js/theme.js') }}"></script>
<link rel="icon" type="image/png" sizes="192x192" href="{{ rb_asset('assets/images/logo/favicon.png') }}">
<link rel="preload" href="{{ rb_asset('assets/fonts/patrick-hand.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ rb_asset('assets/fonts/bungee.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ rb_asset('assets/fonts/kalam-400.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ rb_asset('assets/fonts/kalam-700.woff2') }}" as="font" type="font/woff2" crossorigin>
@include('partials.funshop-fonts', ['fonts' => $fonts])
<link rel="stylesheet" href="{{ rb_asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ rb_asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ rb_asset('assets/css/doodle.css') }}">
</head>
<body class="{{ trim(($bodyClass ?? '') . ' ' . implode(' ', $fallbackClasses)) }}">
<a class="skip-link" href="#main">Skip to content</a>
@yield('content')
<script src="{{ rb_asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
<script src="{{ rb_asset('assets/js/script.js') }}" defer></script>
</body>
</html>
