@php
    $isEdit = isset($warga);
    $formValue = fn ($field) => old($field, $warga->{$field} ?? '');
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('warga.update', $warga->id_warga) : route('warga.store') }}"
    class="app-warga-form"
    data-warga-form
    novalidate
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="row g-4">

            {{-- 1. IDENTITAS WARGA --}}
            <div class="col-12">
                <h5 class="fw-bold mb-1">1. Identitas Warga</h5>
                <p class="text-muted small mb-0">Informasi identitas utama warga.</p>
            </div>

            <div class="col-12 col-lg-4">
                <label for="nik" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                <input id="nik" name="nik" type="text"
                    class="form-control @error('nik') is-invalid @enderror"
                    value="{{ $formValue('nik') }}" placeholder="16 digit NIK"
                    inputmode="numeric" maxlength="16" required>
                @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-4">
                <label for="no_kk" class="form-label fw-semibold">Nomor KK</label>
                <input id="no_kk" name="no_kk" type="text"
                    class="form-control @error('no_kk') is-invalid @enderror"
                    value="{{ $formValue('no_kk') }}" placeholder="16 digit Nomor KK"
                    inputmode="numeric" maxlength="16">
                @error('no_kk') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-4">
                <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input id="nama_lengkap" name="nama_lengkap" type="text"
                    class="form-control @error('nama_lengkap') is-invalid @enderror"
                    value="{{ $formValue('nama_lengkap') }}" placeholder="Nama lengkap warga"
                    maxlength="150" required>
                @error('nama_lengkap') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12"><hr class="my-1"></div>

            {{-- 2. DATA KELAHIRAN --}}
            <div class="col-12">
                <h5 class="fw-bold mb-1">2. Data Kelahiran</h5>
                <p class="text-muted small mb-0">Informasi tempat dan tanggal lahir warga.</p>
            </div>

            <div class="col-12 col-lg-4">
                <label for="tempat_lahir" class="form-label fw-semibold">Tempat Lahir</label>
                <input id="tempat_lahir" name="tempat_lahir" type="text"
                    class="form-control @error('tempat_lahir') is-invalid @enderror"
                    value="{{ $formValue('tempat_lahir') }}" placeholder="Contoh: Tasikmalaya"
                    maxlength="100">
                @error('tempat_lahir') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-4">
                <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir</label>
                <input id="tanggal_lahir" name="tanggal_lahir" type="date"
                    class="form-control @error('tanggal_lahir') is-invalid @enderror"
                    value="{{ $formValue('tanggal_lahir') }}" max="{{ date('Y-m-d') }}">
                @error('tanggal_lahir') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-4">
                <label for="jenis_kelamin" class="form-label fw-semibold">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin"
                    class="form-select @error('jenis_kelamin') is-invalid @enderror">
                    <option value="">Pilih Jenis Kelamin</option>
                    @foreach (['Laki-laki', 'Perempuan'] as $item)
                        <option value="{{ $item }}" @selected($formValue('jenis_kelamin') === $item)>{{ $item }}</option>
                    @endforeach
                </select>
                @error('jenis_kelamin') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12"><hr class="my-1"></div>

            {{-- 3. DATA PRIBADI --}}
            <div class="col-12">
                <h5 class="fw-bold mb-1">3. Data Pribadi</h5>
                <p class="text-muted small mb-0">Informasi alamat dan keterangan pribadi warga.</p>
            </div>

            <div class="col-12">
                <label for="alamat" class="form-label fw-semibold">Alamat</label>
                <textarea id="alamat" name="alamat"
                    class="form-control @error('alamat') is-invalid @enderror"
                    placeholder="Masukkan alamat lengkap warga"
                    rows="3">{{ $formValue('alamat') }}</textarea>
                @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>


            <div class="col-12 col-lg-6">
                <label for="rt" class="form-label fw-semibold">RT</label>
                <input id="rt" name="rt" type="text"
                    class="form-control @error('rt') is-invalid @enderror"
                    value="{{ $formValue('rt') }}"
                    placeholder="Contoh: 001"
                    maxlength="3"
                    inputmode="numeric"
                    pattern="[0-9]{1,3}">
                @error('rt') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="rw" class="form-label fw-semibold">RW</label>
                <input id="rw" name="rw" type="text"
                    class="form-control @error('rw') is-invalid @enderror"
                    value="{{ $formValue('rw') }}"
                    placeholder="Contoh: 002"
                    maxlength="3"
                    inputmode="numeric"
                    pattern="[0-9]{1,3}">
                @error('rw') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>


            <div class="col-12 col-lg-6">
                <label for="kedusunan" class="form-label fw-semibold">Kedusunan</label>
                <select id="kedusunan" name="kedusunan"
                    class="form-select @error('kedusunan') is-invalid @enderror">
                    <option value="">Pilih Kedusunan</option>
                    @foreach (['Pameungpeuk', 'Gunajaya', 'Petir'] as $item)
                        <option value="{{ $item }}" @selected($formValue('kedusunan') == $item)>
                            {{ $item }}
                        </option>
                    @endforeach
                </select>
                @error('kedusunan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="shdk" class="form-label fw-semibold">SHDK</label>
                <select id="shdk" name="shdk"
                    class="form-select @error('shdk') is-invalid @enderror">
                    <option value="">Pilih SHDK</option>
                    @foreach (['Anak', 'Kepala Keluarga', 'Istri'] as $item)
                        <option value="{{ $item }}" @selected($formValue('shdk') == $item)>
                            {{ $item }}
                        </option>
                    @endforeach
                </select>
                @error('shdk') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="agama" class="form-label fw-semibold">Agama</label>
                <select id="agama" name="agama"
                    class="form-select @error('agama') is-invalid @enderror">
                    <option value="">Pilih Agama</option>
                    @foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'] as $item)
                        <option value="{{ $item }}" @selected($formValue('agama') === $item)>{{ $item }}</option>
                    @endforeach
                </select>
                @error('agama') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="status_perkawinan" class="form-label fw-semibold">Status Perkawinan</label>
                <select id="status_perkawinan" name="status_perkawinan"
                    class="form-select @error('status_perkawinan') is-invalid @enderror">
                    <option value="">Pilih Status Perkawinan</option>
                    @foreach (['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'] as $item)
                        <option value="{{ $item }}" @selected($formValue('status_perkawinan') === $item)>{{ $item }}</option>
                    @endforeach
                </select>
                @error('status_perkawinan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="pendidikan_terakhir" class="form-label fw-semibold">Pendidikan Terakhir</label>
                <select id="pendidikan_terakhir" name="pendidikan_terakhir"
                    class="form-select @error('pendidikan_terakhir') is-invalid @enderror">
                    <option value="">Pilih Pendidikan</option>
                    @foreach (['Tidak/Belum Sekolah', 'Belum Tamat SD/Sederajat', 'SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat', 'SMK', 'Diploma I/II', 'Diploma III', 'Diploma IV/S1', 'S2', 'S3'] as $item)
                        <option value="{{ $item }}" @selected($formValue('pendidikan_terakhir') === $item)>{{ $item }}</option>
                    @endforeach
                </select>
                @error('pendidikan_terakhir') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="pekerjaan" class="form-label fw-semibold">Pekerjaan</label>
                <input id="pekerjaan" name="pekerjaan" type="text"
                    class="form-control @error('pekerjaan') is-invalid @enderror"
                    value="{{ $formValue('pekerjaan') }}" placeholder="Pekerjaan warga"
                    maxlength="100">
                @error('pekerjaan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12"><hr class="my-1"></div>

            {{-- 4. DATA ORANG TUA --}}
            <div class="col-12">
                <h5 class="fw-bold mb-1">4. Data Orang Tua</h5>
                <p class="text-muted small mb-0">Informasi nama ibu dan ayah warga.</p>
            </div>

            <div class="col-12 col-lg-6">
                <label for="nama_ibu" class="form-label fw-semibold">Nama Ibu</label>
                <input id="nama_ibu" name="nama_ibu" type="text"
                    class="form-control @error('nama_ibu') is-invalid @enderror"
                    value="{{ $formValue('nama_ibu') }}" placeholder="Nama ibu kandung"
                    maxlength="150">
                @error('nama_ibu') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="nama_ayah" class="form-label fw-semibold">Nama Ayah</label>
                <input id="nama_ayah" name="nama_ayah" type="text"
                    class="form-control @error('nama_ayah') is-invalid @enderror"
                    value="{{ $formValue('nama_ayah') }}" placeholder="Nama ayah kandung"
                    maxlength="150">
                @error('nama_ayah') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <x-info-alert>
                    <span><strong>Informasi</strong><br>Pastikan NIK dan data warga sudah benar sebelum disimpan. Field tanpa tanda bintang boleh dikosongkan.</span>
                </x-info-alert>
            </div>

        </div>
    </div>

    {{-- TOMBOL --}}
    <div class="app-warga-form-actions d-flex flex-column flex-sm-row justify-content-end gap-3">
        <a href="{{ route('warga.index') }}"
           class="btn app-warga-form-cancel d-inline-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-arrow-left"></i><span>Batal</span>
        </a>

        <button type="submit"
            class="btn app-warga-form-submit d-inline-flex align-items-center justify-content-center gap-2"
            data-submit-warga>
            <i class="bi bi-floppy-fill"></i>
            <span data-submit-label>Simpan Data</span>
        </button>
    </div>
</form>
