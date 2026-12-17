<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sistem Surat Menyurat Desa Sukamaju</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @php
        $user = auth()->user();
        $isAdmin = $user?->role === 'admin';
        $settingsActive = request()->routeIs('settings.*');
        $userName = $user?->name ?? 'Pengguna';
        $userRole = ucfirst($user?->role ?? 'operator');
        $pageMeta = match (true) {
            request()->routeIs('dashboard') => ['Dashboard', 'Beranda'],
            request()->routeIs('create-letter*') => ['Buat Surat', 'Beranda / Persuratan'],
            request()->routeIs('warga.import') => ['Import Data Warga', 'Beranda / Data Warga'],
            request()->routeIs('warga.*') => ['Data Warga', 'Beranda / Data'],
            request()->routeIs('settings.*') => ['Pengaturan', 'Beranda / Pengaturan'],
            default => ['Dashboard', 'Beranda'],
        };
        $notifications = ['Surat baru berhasil diterbitkan.', 'Pengingat: periksa data surat hari ini.'];
    @endphp
    <div class="offcanvas-lg offcanvas-start app-sidebar d-flex flex-column p-3" tabindex="-1" id="appSidebar"
        aria-label="Navigasi utama">
        @php
            $desa = \App\Models\Desa::first();
        @endphp

        <div class="d-flex align-items-center gap-2 mb-4 flex-shrink-0">
            @if ($desa && $desa->logo)
                <img src="{{ Storage::url($desa->logo) }}" alt="Logo {{ config('app.name') }}"
                    style="width: 42px; height: 42px; object-fit: contain;">
            @else
                <i class="bi bi-buildings-fill fs-3" aria-hidden="true"></i>
            @endif

            <div data-sidebar-brand-text>
                <div class="app-brand-title fw-bold">
                    {{ config('app.name') }}
                </div>
                <div class="app-brand-subtitle">
                    Sistem Surat Menyurat
                </div>
            </div>
        </div>
        <nav class="app-sidebar-menu d-flex flex-column gap-1" aria-label="Menu aplikasi">
            <div class="app-nav-group-label" data-sidebar-group-label>UTAMA</div>
            <x-sidebar-item :href="route('dashboard')" label="Dashboard" icon="bi-house-door-fill" :active="request()->routeIs('dashboard')" />

            <div class="app-nav-group-label" data-sidebar-group-label>DATA</div>
            <x-sidebar-item :href="route('warga.index')" label="Data Warga" icon="bi-people-fill" :active="request()->routeIs('warga.*')" />

            <div class="app-nav-group-label" data-sidebar-group-label>PERSURATAN</div>
            <x-sidebar-item :href="route('create-letter-step-1-to-3')" label="Buat Surat" icon="bi-pencil-square" :active="request()->routeIs('create-letter*')" />
            <x-sidebar-item :href="route('arsip.index')" label="Arsip Surat" icon="bi-archive-fill" :active="request()->routeIs('arsip.*')" />
            <x-sidebar-item :href="route('rekap.index')" label="Rekapitulasi Surat" icon="bi-bar-chart-fill" :active="request()->routeIs('rekap.*')" />

            @if ($isAdmin)
                <div class="app-nav-group-label" data-sidebar-group-label>ADMINISTRASI</div>
                <button
                    class="app-nav-link app-nav-toggle d-flex align-items-center gap-2 border-0 text-start w-100 {{ $settingsActive ? 'active' : '' }}"
                    type="button" data-bs-toggle="collapse" data-bs-target="#settingsSubmenu"
                    aria-expanded="{{ $settingsActive ? 'true' : 'false' }}" aria-controls="settingsSubmenu"
                    aria-label="Pengaturan" data-sidebar-label="Pengaturan" data-bs-placement="right"
                    title="Pengaturan">
                    <i class="bi bi-gear-fill" aria-hidden="true"></i><span class="flex-grow-1"
                        data-sidebar-text>Pengaturan</span><i class="bi bi-chevron-down app-nav-chevron"
                        aria-hidden="true"></i>
                </button>
                <div class="collapse {{ $settingsActive ? 'show' : '' }} app-nav-submenu" id="settingsSubmenu">
                    <a class="app-nav-sublink d-flex align-items-center gap-2 text-decoration-none {{ request()->routeIs('settings.pengguna') ? 'active' : '' }}"
                        href="{{ route('settings.pengguna') }}">
                        <i class="bi bi-people" aria-hidden="true"></i><span data-sidebar-text>Pengguna</span>
                    </a>
                    <a class="app-nav-sublink d-flex align-items-center gap-2 text-decoration-none {{ request()->routeIs('settings.pejabat-penandatangan') ? 'active' : '' }}"
                        href="{{ route('settings.pejabat-penandatangan') }}">
                        <i class="bi bi-person-badge" aria-hidden="true"></i><span data-sidebar-text>Pejabat
                            Penandatangan</span>
                    </a>
                    <a class="app-nav-sublink d-flex align-items-center gap-2 text-decoration-none {{ request()->routeIs('settings.data-desa') ? 'active' : '' }}"
                        href="{{ route('settings.data-desa') }}">
                        <i class="bi bi-building" aria-hidden="true"></i><span data-sidebar-text>Data Desa</span>
                    </a>
                </div>
            @endif
        </nav>
        <div class="app-sidebar-footer mt-auto pt-3 flex-shrink-0">
            <div class="app-sidebar-user d-flex align-items-center gap-2 mb-2" data-bs-toggle="tooltip"
                data-bs-placement="right" title="{{ $userName }}">
                <span class="app-sidebar-user-avatar rounded-circle d-flex align-items-center justify-content-center"><i
                        class="bi bi-person-fill"></i></span>
                <div class="min-width-0" data-sidebar-user-text>
                    <div class="app-sidebar-user-name text-truncate">{{ $userName }}</div>
                    <div class="app-sidebar-user-role">{{ $userRole }}</div>
                </div>
            </div>
            <form method="post" action="{{ route('logout') }}" data-confirm-submit
                data-confirm-title="Keluar dari aplikasi?"
                data-confirm-text="Sesi Anda akan diakhiri."
                data-confirm-button="Ya, keluar">@csrf<button type="submit"
                    class="app-nav-link d-flex align-items-center gap-2 text-decoration-none border-0 bg-transparent w-100 text-start"
                    aria-label="Keluar" data-sidebar-label="Keluar" data-bs-toggle="tooltip" data-bs-placement="right"
                    title="Keluar"><i class="bi bi-box-arrow-left" aria-hidden="true"></i><span
                        data-sidebar-text>Keluar</span></button></form>
        </div>
    </div>
    <main class="app-main">
        <header class="app-topbar d-flex align-items-center justify-content-between px-3 px-md-4">
            <div class="d-flex align-items-center gap-3 min-width-0">
                <button class="btn app-topbar-icon d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Buka menu"><i
                        class="bi bi-list"></i></button>
                <button class="btn app-topbar-icon d-none d-lg-inline-flex" type="button" data-app-sidebar-toggle
                    aria-controls="appSidebar" aria-expanded="true" aria-label="Perkecil sidebar"><i class="bi bi-list"
                        aria-hidden="true"></i></button>
                <div class="app-topbar-heading min-width-0">
                    <div class="app-topbar-title text-truncate">{{ $pageMeta[0] }}</div>
                    <div class="app-topbar-breadcrumb d-none d-md-block text-truncate">{{ $pageMeta[1] }} /
                        {{ $pageMeta[0] }}</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 gap-md-3">
                {{-- <a href="{{ route('create-letter-step-1-to-3') }}" class="btn btn-primary app-topbar-quick-action app-touch-target"><i class="bi bi-pencil-square"></i><span class="d-none d-sm-inline">Buat Surat</span></a> --}}
                {{-- <div class="dropdown">
                    <button class="btn app-topbar-icon app-notification-button position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
                        <i class="bi bi-bell-fill"></i><span class="app-notification-badge">{{ count($notifications) }}</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end app-notification-menu p-0">
                        <div class="app-dropdown-heading">Notifikasi</div>
                        @forelse ($notifications as $notification)
                            <div class="app-notification-item"><i class="bi bi-info-circle"></i><span>{{ $notification }}</span></div>
                        @empty
                            <div class="app-notification-empty">Tidak ada notifikasi baru</div>
                        @endforelse
                    </div>
                </div> --}}
                <div class="dropdown">
                    <button class="btn app-profile-toggle d-flex align-items-center gap-2" type="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <span
                            class="app-avatar rounded-circle bg-body-secondary d-flex align-items-center justify-content-center"><i
                                class="bi bi-person-fill"></i></span>
                        <span
                            class="app-profile-text d-none d-md-flex flex-column text-start"><strong>{{ $userName }}</strong><small>{{ $userRole }}</small></span><i
                            class="bi bi-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end app-profile-menu">
                        <li>
                            <div class="app-profile-header">
                                <strong>{{ $userName }}</strong><small>{{ $userRole }}</small>
                            </div>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-person"></i>Profil Saya</a></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-key"></i>Ubah Kata Sandi</a></li>
                        @if ($isAdmin)
                            <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i
                                        class="bi bi-gear"></i>Pengaturan</a></li>
                        @endif
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form method="post" action="{{ route('logout') }}" data-confirm-submit
                                data-confirm-title="Keluar dari aplikasi?"
                                data-confirm-text="Sesi Anda akan diakhiri."
                                data-confirm-button="Ya, keluar">@csrf<button
                                    class="dropdown-item text-danger" type="submit"><i
                                        class="bi bi-box-arrow-right"></i>Keluar</button></form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>
        <section class="app-content">

            {{-- @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif --}}

            @include('sweetalert2::index')

            @yield('content')

        </section>
    </main>
    @stack('scripts')
</body>

</html>
