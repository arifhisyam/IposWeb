@php
    $appearance = $page['props']['appearance'] ?? [];
    $themeColor = is_array($appearance) ? ($appearance['theme_color'] ?? 'blue') : 'blue';
    $themeMode = is_array($appearance) && ($appearance['theme_mode'] ?? 'light') === 'dark' ? 'dark' : '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themeColor }}" class="{{ $themeMode }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'IPOS 4.0') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="bg-[#EEF2F6] font-sans text-slate-900 antialiased dark:bg-[#090F1D] dark:text-slate-100">
        @inertia
    </body>
</html>
