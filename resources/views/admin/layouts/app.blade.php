<!DOCTYPE html>
<html lang="ms">
<head>
    @include('admin.layouts.partials.head')

    <style>
        :root {
            --admin-navy: #0f2747;
            --admin-navy-light: #1b3a66;
            --admin-sidebar-width: 260px;
        }

        body {
            background-color: #f4f6fa;
        }

        .admin-sidebar {
            --bs-offcanvas-bg: var(--admin-navy);
            --bs-offcanvas-width: var(--admin-sidebar-width);
            --bs-offcanvas-color: #fff;
        }

        @media (min-width: 992px) {
            .admin-sidebar-column {
                width: var(--admin-sidebar-width);
                flex-shrink: 0;
                background-color: var(--admin-navy);
            }

            .admin-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                overflow-y: auto;
            }
        }

        .admin-sidebar .nav-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            width: 100%;
            padding: .65rem .9rem;
            border: 0;
            border-radius: .5rem;
            background: transparent;
            color: rgba(255, 255, 255, .75);
            text-align: left;
        }

        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link:focus-visible {
            background-color: var(--admin-navy-light);
            color: #fff;
        }

        .admin-sidebar .nav-link.active {
            background-color: #fff;
            color: var(--admin-navy);
            font-weight: 600;
        }

        .admin-sidebar .nav-link.disabled {
            color: rgba(255, 255, 255, .45);
        }

        .admin-stat-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: .75rem;
            font-size: 1.4rem;
        }

        .text-navy {
            color: var(--admin-navy);
        }

        .min-w-0 {
            min-width: 0;
        }
    </style>
</head>
<body>
    <div class="d-flex min-vh-100">
        <div class="admin-sidebar-column">
            <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
                <div class="offcanvas-header">
                    <span class="offcanvas-title fw-semibold" id="adminSidebarLabel">Menu</span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Tutup menu"></button>
                </div>

                <div class="offcanvas-body d-flex flex-column p-3 h-100">
                    <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 px-2 mb-4 text-white text-decoration-none">
                        <i class="bi bi-megaphone-fill fs-4"></i>
                        <span class="fs-5 fw-bold">e-Aduan</span>
                    </a>

                    <nav class="nav flex-column gap-1" aria-label="Menu utama">
                        <a href="{{ route('admin.dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('admin.dashboard')]) @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>

                        <a href="{{ route('admin.users.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.users.*')]) @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                            <i class="bi bi-people"></i>
                            Pengguna
                        </a>

                        <a href="{{ route('admin.categories.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.categories.*')]) @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                            <i class="bi bi-tags"></i>
                            Kategori Aduan
                        </a>

                        <a href="{{ route('admin.complaints.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.complaints.*')]) @if (request()->routeIs('admin.complaints.*')) aria-current="page" @endif>
                            <i class="bi bi-chat-left-text"></i>
                            Pengurusan Aduan
                        </a>
                    </nav>

                    <form method="POST" action="{{ route('admin.logout') }}" class="mt-auto pt-3 border-top border-light border-opacity-25">
                        @csrf
                        <button type="submit" class="nav-link">
                            <i class="bi bi-box-arrow-right"></i>
                            Logout
                        </button>
                    </form>
                </div>
            </aside>
        </div>

        <div class="flex-grow-1 d-flex flex-column min-w-0">
            <header class="navbar bg-white border-bottom sticky-top px-3 px-lg-4">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <button type="button" class="btn btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Buka menu">
                        <i class="bi bi-list"></i>
                    </button>
                    <span class="fw-semibold text-navy text-truncate">@yield('title', 'Panel Admin')</span>
                </div>

                <div class="d-flex align-items-center gap-2 text-body-secondary">
                    <i class="bi bi-person-circle fs-5"></i>
                    <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                </div>
            </header>

            <main class="flex-grow-1 p-3 p-lg-4">
                @foreach (['success' => 'bi-check-circle', 'error' => 'bi-exclamation-triangle'] as $flashType => $flashIcon)
                    @if (session($flashType))
                        <div class="alert alert-{{ $flashType === 'error' ? 'danger' : 'success' }} alert-dismissible fade show" role="alert">
                            <i class="bi {{ $flashIcon }} me-1"></i>
                            {{ session($flashType) }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    @endif
                @endforeach

                @yield('content')
            </main>

            <footer class="px-3 px-lg-4 py-3 small text-body-secondary">
                &copy; {{ now()->year }} e-Aduan
            </footer>
        </div>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
    <script>
        document.querySelectorAll('form[data-confirm-message]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (! window.confirm(form.dataset.confirmMessage)) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
