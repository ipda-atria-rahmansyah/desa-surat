<?php

namespace App\Http\Controllers\Pages;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\Arsip\FilterArsipRequest;
use App\Http\Requests\Pengaturan\FilterPejabatRequest;
use App\Http\Requests\Pengaturan\FilterPenggunaRequest;
use App\Http\Requests\Pengaturan\StorePenggunaRequest;
use App\Http\Requests\Pengaturan\UpdatePenggunaRequest;
use App\Http\Requests\Rekap\FilterRekapRequest;
use App\Http\Requests\Warga\FilterWargaRequest;
use App\Models\Pejabat;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Support\Activity\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ModulePageController extends Controller
{
    public function warga(FilterWargaRequest $request): View|Response
    {
        $query = Warga::query()->orderBy('id_warga');

        $term = $request->validated('q');
        $status = $request->validated('status');

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === 'aktif');
        }

        if ($term !== null && $term !== '') {
            $escaped = addcslashes($term, '%_\\');
            $query->where(function ($query) use ($escaped, $term) {
                if (ctype_digit($term)) {
                    $query->where('nik', 'like', "%{$escaped}%");
                } else {
                    $query->where(function ($query) use ($escaped) {
                        $query->where('nama_lengkap', 'like', "%{$escaped}%")
                            ->orWhere('alamat', 'like', "%{$escaped}%");
                    });
                }
            });
        }

        $warga = $query->paginate(10)->withQueryString();
        $data = ['warga' => $warga];

        if ($request->ajax()) {
            return response()->view('pages.warga.partials.results', $data);
        }

        return view('pages.warga.index', $data);
    }

    /**
     * Menampilkan arsip surat terbaru dengan pencarian dan rentang tanggal.
     *
     * Eager loading warga dan jenis surat mencegah query N+1 saat tabel
     * dirender; enam record per halaman mengikuti kebutuhan desain arsip.
     *
     * @param  FilterArsipRequest  $request  Parameter filter yang tervalidasi.
     * @return View Halaman arsip beserta paginator surat.
     */
    public function arsip(FilterArsipRequest $request): View
    {
        $filters = $request->validated();
        $query = Surat::query()
            ->with(['warga', 'jenisSurat', 'pembatalan'])
            ->latest('tanggal_surat');

        if (($filters['q'] ?? '') !== '') {
            $escaped = addcslashes($filters['q'], '%_');

            $query->where(function ($query) use ($escaped): void {
                $pattern = "%{$escaped}%";
                $query->where('nomor_surat', 'like', $pattern)
                    ->orWhereHas('warga', fn ($warga) => $warga->where('nama_lengkap', 'like', $pattern))
                    ->orWhereHas('jenisSurat', fn ($jenis) => $jenis->where('nama_jenis', 'like', $pattern));
            });
        }

        if (($filters['tanggal_mulai'] ?? '') !== '') {
            $query->whereDate('tanggal_surat', '>=', $filters['tanggal_mulai']);
        }

        if (($filters['tanggal_selesai'] ?? '') !== '') {
            $query->whereDate('tanggal_surat', '<=', $filters['tanggal_selesai']);
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        return view('pages.arsip.index', [
            'surat' => $query->paginate(6)->withQueryString(),
        ]);
    }

    /**
     * Menampilkan rekap arsip berdasarkan empat kategori resmi dan periode.
     *
     * Tanpa filter tanggal, periode dibatasi 30 hari terakhir agar halaman
     * mengikuti kebutuhan laporan terbaru. Pengelompokan dilakukan setelah
     * query selesai supaya kompatibel dengan MySQL dan SQLite pada test.
     *
     * @param  FilterRekapRequest  $request  Filter rekap yang tervalidasi.
     * @return View Halaman rekap dengan seluruh agregasi server-side.
     */
    public function rekap(FilterRekapRequest $request): View
    {
        $filters = $request->validated();
        $endDate = isset($filters['tanggal_selesai']) && $filters['tanggal_selesai'] !== ''
            ? Carbon::parse($filters['tanggal_selesai'])->endOfDay()
            : Carbon::today()->endOfDay();
        $startDate = isset($filters['tanggal_mulai']) && $filters['tanggal_mulai'] !== ''
            ? Carbon::parse($filters['tanggal_mulai'])->startOfDay()
            : $endDate->copy()->subDays(29)->startOfDay();

        $kategoriNames = [
            'kematian' => 'Surat Kematian',
            'kelahiran' => 'Surat Kelahiran',
            'keterangan_umum' => 'Surat Keterangan Umum',
            'pindah' => 'Surat Pindah',
        ];

        $query = Surat::query()
            ->with(['kategoriSurat', 'warga'])
            ->where('status', '!=', 'dibatalkan')
            ->whereBetween('tanggal_surat', [$startDate, $endDate]);

        if (($filters['kategori'] ?? '') !== '') {
            $namaKategori = $kategoriNames[$filters['kategori']] ?? null;

            $query->whereHas('kategoriSurat', function ($kategori) use ($namaKategori): void {
                $kategori->where('nama_kategori', $namaKategori);
            });
        }

        $surat = $query->get();
        $kategoriLabels = [
            'kematian' => 'Kematian',
            'kelahiran' => 'Kelahiran',
            'keterangan_umum' => 'Keterangan Umum',
            'pindah' => 'Pindah',
        ];
        $detail = collect($kategoriLabels)->map(function (string $label, string $key) use ($surat): array {
            $namaKategori = 'Surat ' . $label;

            $jumlah = $surat->filter(
                fn (Surat $item): bool => $item->kategoriSurat?->nama_kategori === $namaKategori
            )->count();

            return ['key' => $key, 'label' => $label, 'jumlah' => $jumlah];
        })->values();
        $total = $surat->count();
        $warga = $surat->whereNotNull('warga_id')->count();
        $previousStart = $startDate->copy()->subDays($startDate->diffInDays($endDate) + 1);
        $previousEnd = $startDate->copy()->subDay()->endOfDay();
        $previousQuery = Surat::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereBetween('tanggal_surat', [$previousStart, $previousEnd]);
        if (($filters['kategori'] ?? '') !== '') {
            $namaKategori = $kategoriNames[$filters['kategori']] ?? null;

            $previousQuery->whereHas('kategoriSurat', function ($kategori) use ($namaKategori): void {
                $kategori->where('nama_kategori', $namaKategori);
            });
        }

        $previousTotal = $previousQuery->count();
        $change = $previousTotal === 0 ? ($total > 0 ? 100 : 0) : round((($total - $previousTotal) / $previousTotal) * 100);
        $monthly = $surat->groupBy(fn (Surat $item): string => $item->tanggal_surat?->format('Y-m'))->map->count();

        return view('pages.rekap.index', [
            'detail' => $detail,
            'monthly' => $monthly,
            'total' => $total,
            'suratUntukWarga' => $warga,
            'suratLainnya' => $total - $warga,
            'change' => $change,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedCategory' => $filters['kategori'] ?? '',
        ]);
    }

    /**
     * Menampilkan daftar pengguna untuk halaman Pengaturan Admin.
     *
     * Hanya atribut non-sensitif yang dipilih agar password dan token sesi
     * tidak pernah dikirim ke view. Ringkasan dihitung dari query pengguna
     * yang sama sesuai kebutuhan tampilan M14.
     *
     * @return View Halaman Pengguna beserta data tabel dan ringkasan.
     */
    public function pengguna(FilterPenggunaRequest $request): View
    {
        $filters = $request->validated();
        $query = User::query()
            ->select(['id_user', 'name', 'username', 'role', 'is_active'])
            ->orderBy('id_user');

        if (($filters['q'] ?? '') !== '') {
            $escaped = addcslashes($filters['q'], '%_\\');
            $pattern = "%{$escaped}%";
            $query->where(function ($query) use ($pattern): void {
                $query->where('name', 'like', $pattern)
                    ->orWhere('username', 'like', $pattern);
            });
        }

        if (($filters['role'] ?? '') !== '') {
            $query->where('role', $filters['role']);
        }

        $users = $query->paginate(10)->withQueryString();

        return view('pages.pengaturan.pengguna.pengguna', [
            'users' => $users,
            'totalUsers' => User::query()->count(),
            'totalOperators' => User::query()->where('role', 'operator')->count(),
            'totalAdmins' => User::query()->where('role', 'admin')->count(),
            'search' => $filters['q'] ?? '',
            'selectedRole' => $filters['role'] ?? '',
        ]);
    }

    /**
     * Menampilkan form tambah pengguna untuk Admin.
     *
     * @return View Form akun pengguna baru.
     */
    public function buatPengguna(): View
    {
        return view('pages.pengaturan.pengguna.pengguna-tambah');
    }

    /**
     * Menampilkan form edit pengguna.
     */
    public function editPengguna(User $user): View
    {
        return view('pages.pengaturan.pengguna.pengguna-edit', [
            'pengguna' => $user,
        ]);
    }

    /**
     * Memperbarui data pengguna dan mencatat aktivitasnya.
     */
    public function updatePengguna(
        UpdatePenggunaRequest $request,
        User $user
    ): RedirectResponse {
        $data = $request->validated();

        // Lindungi agar Admin tidak mengubah role akunnya sendiri menjadi operator.
        if (
            $user->is($request->user())
            && $data['role'] !== 'admin'
        ) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Role akun yang sedang digunakan tidak dapat diubah menjadi operator.');
        }

        // Lindungi agar Admin aktif terakhir tidak kehilangan role Admin.
        if (
            $user->role === 'admin'
            && $user->is_active
            && $data['role'] !== 'admin'
            && User::where('role', 'admin')
                ->where('is_active', true)
                ->count() <= 1
        ) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Role Admin tidak dapat diubah karena akun tersebut merupakan satu-satunya Admin aktif.');
        }

        DB::transaction(function () use ($request, $user, $data) {
            $oldValues = $user->only([
                'name',
                'username',
                'role',
            ]);

            $updateData = [
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['username'] . '@desa.local',
                'role' => $data['role'],
            ];

            // Password hanya diperbarui jika Admin mengisinya.
            if (! empty($data['password'])) {
                $updateData['password'] = $data['password'];
            }

            $user->update($updateData);

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'UPDATE',
                'module' => 'pengguna',
                'description' => 'Memperbarui akun pengguna: ' . $user->username,
                'record_id' => $user->getKey(),
                'old_values' => $oldValues,
                'new_values' => $user->only([
                    'name',
                    'username',
                    'role',
                ]),
            ]);
        });

        return redirect()->route('settings.pengguna')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Menyimpan akun pengguna baru dengan password yang diproses cast hashed.
     *
     * @param  StorePenggunaRequest  $request  Data pengguna yang tervalidasi.
     * @return RedirectResponse Kembali ke daftar pengguna dengan pesan sukses.
     */
    public function simpanPengguna(StorePenggunaRequest $request, ActivityRecorder $activityRecorder): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->safe()->except(['is_active']),
                'email' => $request->validated('username') . '@desa.local',
                'is_active' => $request->boolean('is_active'),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'CREATE',
                'module' => 'pengguna',
                'description' => 'Menambahkan pengguna: ' . $user->username,
                'record_id' => $user->getKey(),
                'old_values' => null,
                'new_values' => $user->only([
                    'name',
                    'username',
                    'role',
                    'is_active',
                ]),
            ]);
        });

        return redirect()->route('settings.pengguna')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Membalik status aktif pengguna dari tabel Pengaturan.
     *
     * Admin tidak boleh menonaktifkan akunnya sendiri karena tindakan tersebut
     * dapat memutus akses ke seluruh halaman Pengaturan.
     *
     * @param  User  $user  Pengguna yang statusnya akan dibalik.
     * @return RedirectResponse Kembali ke daftar pengguna dengan pesan hasil aksi.
     */

    public function toggleStatusPengguna(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with(
                'error',
                'Akun yang sedang digunakan tidak dapat dinonaktifkan.'
            );
        }

        $error = DB::transaction(function () use ($user) {
            $target = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Lindungi Admin aktif terakhir.
            if (
                $target->role === 'admin'
                && $target->is_active
                && User::where('role', 'admin')
                    ->where('is_active', true)
                    ->count() <= 1
            ) {
                return 'Admin aktif terakhir tidak dapat dinonaktifkan.';
            }

            $oldStatus = $target->is_active;
            $newStatus = ! $oldStatus;

            $target->update([
                'is_active' => $newStatus,
            ]);

            ActivityLog::create([
                'user_id' => auth()->id(),
                'activity' => 'UPDATE',
                'module' => 'pengguna',
                'description' => ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan')
                    . ' akun pengguna: ' . $target->username,
                'record_id' => $target->getKey(),
                'old_values' => [
                    'is_active' => $oldStatus,
                ],
                'new_values' => [
                    'is_active' => $newStatus,
                ],
            ]);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Status pengguna berhasil diperbarui.');
    }


    /**
     * Menghapus akun pengguna jika belum memiliki surat atau warga yang dibuat.
     */

    public function hapusPengguna(User $user): RedirectResponse
    {
        // Mencegah Admin menghapus akun yang sedang digunakan.
        if ($user->is(auth()->user())) {
            return back()->with(
                'error',
                'Akun yang sedang digunakan tidak dapat dihapus.'
            );
        }

        $error = DB::transaction(function () use ($user) {
            $target = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Lindungi Admin aktif terakhir agar tidak terhapus.
            if (
                $target->role === 'admin'
                && $target->is_active
                && User::where('role', 'admin')
                    ->where('is_active', true)
                    ->count() <= 1
            ) {
                return 'Admin aktif terakhir tidak dapat dihapus.';
            }

            // Akun yang pernah membuat surat tidak boleh dihapus.
            if ($target->surat()->exists()) {
                return 'Pengguna tidak dapat dihapus karena sudah memiliki riwayat surat. Silakan nonaktifkan akun tersebut.';
            }

            // Akun yang pernah membuat data warga tidak boleh dihapus.
            if ($target->wargaDibuat()->exists()) {
                return 'Pengguna tidak dapat dihapus karena sudah membuat data warga. Silakan nonaktifkan akun tersebut.';
            }

            $oldValues = $target->only([
                'name',
                'username',
                'role',
                'is_active',
            ]);

            ActivityLog::create([
                'user_id' => auth()->id(),
                'activity' => 'DELETE',
                'module' => 'pengguna',
                'description' => 'Menghapus akun pengguna: ' . $target->username,
                'record_id' => $target->getKey(),
                'old_values' => $oldValues,
                'new_values' => null,
            ]);

            $target->delete();

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()->route('settings.pengguna')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Menampilkan placeholder halaman pejabat penandatangan.
     *
     * @return View Halaman Pengaturan Pejabat Penandatangan.
     */
    /**
     * Menampilkan daftar pejabat dengan pencarian dan filter read-only.
     *
     * Ringkasan aktif selalu dihitung dari seluruh master pejabat, sedangkan
     * paginator memakai filter tervalidasi dan urutan stabil agar nomor tabel
     * tidak berubah secara acak antar permintaan.
     *
     * @param  FilterPejabatRequest  $request  Filter GET yang tervalidasi.
     * @return View Halaman pejabat penandatangan.
     */
    public function pejabatPenandatangan(FilterPejabatRequest $request): View
    {
        $filters = $request->validated();
        $query = Pejabat::query()
            ->orderBy('nama_pejabat')
            ->orderBy('id_pejabat');

        if (($filters['q'] ?? '') !== '') {
            $escaped = addcslashes($filters['q'], '%_\\');
            $query->where('nama_pejabat', 'like', "%{$escaped}%");
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status_aktif', $filters['status'] === 'aktif');
        }

        return view('pages.pengaturan.pejabat-penandatangan', [
            'pejabat' => $query->paginate(10)->withQueryString(),
            'totalPejabatAktif' => Pejabat::query()->aktif()->count(),
            'search' => $filters['q'] ?? '',
            'selectedStatus' => $filters['status'] ?? '',
        ]);
    }
}
