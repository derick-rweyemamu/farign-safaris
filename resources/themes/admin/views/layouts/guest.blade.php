<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('Login') }} | {{ app(\App\Settings\GeneralSetting::class)->company_name ?? config('app.name') }}
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    @if(!empty(app(\App\Settings\GeneralSetting::class)->favicon))<link rel="icon" href="{{ Storage::url(app(\App\Settings\GeneralSetting::class)->favicon) }}?v={{ file_exists(storage_path('app/public/' . app(\App\Settings\GeneralSetting::class)->favicon)) ? filemtime(storage_path('app/public/' . app(\App\Settings\GeneralSetting::class)->favicon)) : '1' }}">
    @endif

    @vite(['resources/themes/admin/assets/css/app.css', 'resources/themes/admin/assets/js/app.js'])
    <x-recaptcha-script />
    @livewireStyles
</head>

<body class="bg-slate-50 dark:bg-gray-950 font-poppins antialiased min-h-screen">
    {{ $slot }}
    @include('partials.livewire-waf-bypass')
    @livewireScripts
</body>

</html>
