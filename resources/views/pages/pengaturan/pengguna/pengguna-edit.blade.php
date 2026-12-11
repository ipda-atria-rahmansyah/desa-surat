{{--
    Form edit pengguna untuk Admin.
    Password boleh dikosongkan jika tidak ingin menggantinya.
--}}
@extends('layouts.app')

@section('content')
<div class="app-pengaturan-page app-pengguna-form-page">
    <div class="d-flex align-items-center gap-3 mb-4">
        <div>
            <h1 class="app-page-title fw-bold mb-1">Edit Pengguna</h1>
            <p class="app-description mb-0">Perbarui informasi akun pengguna berikut.</p>
        </div>
    </div>

    <div class="card app-card app-pengguna-form-card">
        <div class="app-pengguna-form-heading d-flex align-items-center gap-3">
            <i class="bi bi-person-fill-gear" aria-hidden="true"></i>
            <h2 class="app-card-title fw-semibold mb-0">Informasi Pengguna</h2>
        </div>

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    Periksa kembali data yang dimasukkan.
                </div>
            @endif

            <form method="post" action="{{ route('settings.pengguna.update', $pengguna->id_user) }}" novalidate>
                @csrf
                @method('PUT')

                <div class="app-pengguna-form-fields">
                    <div class="app-pengguna-form-row">
                        <label class="form-label" for="name">
                            <i class="bi bi-person-fill me-2" aria-hidden="true"></i>
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <div class="input-group app-pengguna-input @error('name') is-invalid @enderror">
                            <input id="name" name="name" type="text"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $pengguna->name) }}"
                                placeholder="Masukkan nama lengkap pengguna"
                                maxlength="100" required>
                        </div>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="app-pengguna-form-row">
                        <label class="form-label" for="username">
                            <i class="bi bi-at me-2" aria-hidden="true"></i>
                            Username <span class="text-danger">*</span>
                        </label>
                        <div class="input-group app-pengguna-input @error('username') is-invalid @enderror">
                            <input id="username" name="username" type="text"
                                class="form-control @error('username') is-invalid @enderror"
                                value="{{ old('username', $pengguna->username) }}"
                                placeholder="Masukkan username"
                                maxlength="50" autocomplete="username" required>
                        </div>
                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="app-pengguna-form-row">
                        <label class="form-label" for="role">
                            <i class="bi bi-shield-fill-check me-2" aria-hidden="true"></i>
                            Role <span class="text-danger">*</span>
                        </label>
                        <div class="input-group app-pengguna-input @error('role') is-invalid @enderror">
                            <select id="role" name="role"
                                class="form-select @error('role') is-invalid @enderror" required>
                                <option value="">Pilih role pengguna</option>
                                <option value="admin" @selected(old('role', $pengguna->role) === 'admin')>Administrator</option>
                                <option value="operator" @selected(old('role', $pengguna->role) === 'operator')>Operator</option>
                            </select>
                        </div>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="app-pengguna-form-row">
                        <label class="form-label" for="password">
                            <i class="bi bi-lock-fill me-2" aria-hidden="true"></i>
                            Password Baru
                        </label>
                        <div class="input-group app-pengguna-input @error('password') is-invalid @enderror">
                            <input id="password" name="password" type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Kosongkan jika tidak ingin mengganti password"
                                minlength="8" autocomplete="new-password">
                            <button class="btn app-pengguna-password-toggle" type="button"
                                data-password-toggle="password" aria-label="Tampilkan password">
                                <i class="bi bi-eye-slash-fill"></i>
                            </button>
                        </div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="app-pengguna-form-row">
                        <label class="form-label" for="password_confirmation">
                            <i class="bi bi-lock-fill me-2" aria-hidden="true"></i>
                            Konfirmasi Password Baru
                        </label>
                        <div class="input-group app-pengguna-input">
                            <input id="password_confirmation" name="password_confirmation"
                                type="password" class="form-control"
                                placeholder="Ulangi password baru"
                                minlength="8" autocomplete="new-password">
                            <button class="btn app-pengguna-password-toggle" type="button"
                                data-password-toggle="password_confirmation" aria-label="Tampilkan password">
                                <i class="bi bi-eye-slash-fill"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="alert app-pengguna-password-note d-flex align-items-center gap-3 mb-0" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Password minimal 8 karakter. Kosongkan kedua kolom password jika tidak ingin menggantinya.</span>
                </div>

                <div class="app-pengguna-form-actions d-flex flex-column flex-sm-row justify-content-between gap-3">
                    <a class="btn app-pengguna-back-button d-flex align-items-center"
                        href="{{ route('settings.pengguna') }}">
                        <i class="bi bi-arrow-left me-2"></i>Kembali
                    </a>
                    <button class="btn app-pengguna-submit-button" type="submit">
                        <i class="bi bi-save me-2"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
