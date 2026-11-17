<!DOCTYPE html>
<html lang="ms">
<head>
    @include('admin.layouts.partials.head')
</head>
<body class="bg-body-tertiary min-vh-100 d-flex flex-column">
    <main class="flex-grow-1 d-flex flex-column">
        @yield('content')
    </main>
</body>
</html>
