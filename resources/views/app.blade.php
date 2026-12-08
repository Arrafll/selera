@php
    $branding = $page['props']['restaurant']['branding'] ?? \App\Support\Branding::for(null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title data-inertia="">{{ $page['props']['siteName'] ?? \App\Support\Branding::PLATFORM_NAME }}</title>
    @isset($page['props']['metaDescription'])
    <meta name="description" content="{{ $page['props']['metaDescription'] }}" />
    @endisset
    <link rel="icon" href="{{ $branding['favicon_url'] }}" />
    {{-- Rendered on the server so the page never flashes another colour. --}}
    <style>:root{@foreach ($branding['colors'] as $shade => $color)--brand-{{ $shade }}:{{ $color }};@endforeach}</style>
    @inertiaHead
    @vite('resources/js/app.js')
</head>
<body>
    @inertia
</body>
</html>
