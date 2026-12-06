<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ $siteName }}</title>

    @include('layouts.partials.branding-favicons', ['siteFavicon' => $siteFavicon])

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}?v={{ filemtime(public_path('vendor/bootstrap/bootstrap.min.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/table-tools.css') }}?v={{ filemtime(public_path('css/table-tools.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-kit.css') }}?v={{ filemtime(public_path('css/ui-kit.css')) }}">
    @stack('styles')
    @include('layouts.partials.theme')
</head>
<body class="@yield('body_class')">

@include('layouts.partials.topnav')

<div class="overlay" id="overlay"></div>

@include('layouts.partials.sidebar')

<main class="main-content" data-stat-density="compact" data-table-pdf-url="{{ route('documents.table-pdf') }}" data-table-export="{{ app(\App\Services\TableExportService::class)->allowed(request()->route()?->getName()) ? 'true' : 'false' }}">
    @include('layouts.partials.print-branding')
    @include('layouts.partials.flash')
    @yield('content')
</main>

@include('layouts.partials.confirm-delete')
@include('layouts.partials.table-view-modal')

<script>
(function () {
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');

    if (menuToggle && sidebar && overlay) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });

        overlay.addEventListener('click', function () {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }

    document.querySelectorAll('.nav-menu .dropdown-toggle').forEach(function (toggle) {
        const dropdown = toggle.closest('.dropdown');
        if (!dropdown) return;

        toggle.addEventListener('click', function () {
            const isOpen = dropdown.classList.contains('open');

            dropdown.classList.toggle('open', !isOpen);
            dropdown.classList.toggle('active', !isOpen);
            toggle.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
        });
    });
})();
</script>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/auto-filters.js') }}?v={{ filemtime(public_path('js/auto-filters.js')) }}"></script>
@include('layouts.partials.modal-focus')
@include('layouts.partials.form-tabs')
@stack('scripts')
@include('layouts.partials.modal-validation')
<script src="{{ asset('js/table-tools.js') }}" defer></script>
<script src="{{ asset('js/table-view-modal.js') }}" defer></script>
<script src="{{ asset('js/ui-kit.js') }}" defer></script>
</body>
</html>
