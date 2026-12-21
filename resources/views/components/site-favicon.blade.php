{{-- Browser-tab icon from Site Settings: the Favicon, else the Logo Symbol, else public/favicon.ico. --}}
@php
    $iconId = \App\Models\Setting::get('site_favicon', null, 'general')
        ?: \App\Models\Setting::get('site_logo_symbol', null, 'general');
    $iconUrl = ($iconId ? file_path($iconId) : null) ?: asset('favicon.ico');
@endphp
<link rel="icon" href="{{ $iconUrl }}">
<link rel="apple-touch-icon" href="{{ $iconUrl }}">
