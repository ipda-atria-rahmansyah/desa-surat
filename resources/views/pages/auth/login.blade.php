<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistem Surat Menyurat {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="app-login-page">
    <main class="app-login-card">
        @include('sweetalert2::index')
        <div class="card border-1 shadow-sm rounded-3 px-5">
            <div class="card-body p-4">
                <header class="text-center mb-4">
                    @php
                        $desa = \App\Models\Desa::first();
                    @endphp
                    <div class="mx-auto mb-3" aria-hidden="true">
                        @if ($desa && $desa->logo)
                            <img src="{{ Storage::url($desa->logo) }}" alt="Logo {{ config('app.name') }}"
                                style="width: 80px; height: 80px; object-fit: contain;">
                        @else
                            <i class="bi bi-buildings-fill fs-1"></i>
                        @endif
                    </div>
                    <h1 class="app-login-title mb-1">{{ config('app.name') }}</h1>
                    <p class="app-login-subtitle mb-0">Sistem Surat Menyurat</p>
                </header>
                <form action="{{ route('login.store') }}" method="post" class="d-flex flex-column gap-3" novalidate>
                    @csrf

                    {{-- @if ($errors->any())
                        <div class="alert alert-danger py-2 px-3 small mb-0" role="alert">
                            Nama pengguna atau kata sandi salah.
                        </div>
                    @endif --}}

                    <div>
                        <label for="username" class="form-label small fw-semibold mb-1">Username</label>
                        <div class="app-login-input input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input id="username" type="text" name="username" value="{{ old('username') }}"
                                class="form-control @error('username') is-invalid @enderror"
                                placeholder="Masukkan username" autocomplete="username" required>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label small fw-semibold mb-0">Password</label>
                            <!--<a href="#" class="app-login-link small">Lupa password?</a>-->
                        </div>
                        <div class="app-login-input input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input id="password" type="password" name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Masukkan password" autocomplete="current-password" required>
                            <button class="btn app-login-toggle" type="button" aria-label="Tampilkan password"
                                aria-pressed="false">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mt-1">
                        <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                        <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn app-login-submit w-100 mt-1 text-white">
                        Masuk
                    </button>
                </form>
                <footer class="app-login-help text-center mt-4 pt-3 border-top">
                    Kendala akses? Hubungi <strong>admin desa</strong>.
                </footer>
            </div>
        </div>

    </main>
</body>

</html>
