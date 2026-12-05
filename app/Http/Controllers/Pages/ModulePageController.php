<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Http\Requests\Arsip\FilterArsipRequest;
use App\Http\Requests\Pengaturan\FilterPejabatRequest;
use App\Http\Requests\Pengaturan\FilterPenggunaRequest;
use App\Http\Requests\Pengaturan\StorePenggunaRequest;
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
            ->with(['warga', 'jenisSurat'])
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

        $query = Surat::query()
            ->with(['kategoriSurat', 'warga'])
            ->whereBetween('tanggal_surat', [$startDate, $endDate]);

        if (($filters['kategori'] ?? '') !== '') {
            $query->whereHas('kategoriSurat', function ($kategori) use ($filters): void {
                $kategori->where('nama_kategori', $filters['kategori']);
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
            $jumlah = $surat->filter(fn (Surat $item): bool => strtolower((string) $item->kategoriSurat?->nama_kategori) === $key)->count();

            return ['key' => $key, 'label' => $label, 'jumlah' => $jumlah];
        })->values();
        $total = $surat->count();
        $warga = $surat->whereNotNull('warga_id')->count();
        $previousStart = $startDate->copy()->subDays($startDate->diffInDays($endDate) + 1);
        $previousEnd = $startDate->copy()->subDay()->endOfDay();
        $previousQuery = Surat::query()->whereBetween('tanggal_surat', [$previousStart, $previousEnd]);

        if (($filters['kategori'] ?? '') !== '') {
            $previousQuery->whereHas('kategoriSurat', function ($kategori) use ($filters): void {
                $kategori->where('nama_kategori', $filters['kategori']);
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
     * Menyimpan akun pengguna baru dengan password yang diproses cast hashed.
     *
     * @param  StorePenggunaRequest  $request  Data pengguna yang tervalidasi.
     * @return RedirectResponse Kembali ke daftar pengguna dengan pesan sukses.
     */
    public function simpanPengguna(StorePenggunaRequest $request, ActivityRecorder $activityRecorder): RedirectResponse
    {
        $user = User::create([
            ...$request->safe()->except(['is_active']),
            'email' => $request->validated('username').'@desa.local',
            'is_active' => $request->boolean('is_active'),
        ]);
        $activityRecorder->record('CREATE', 'Pengguna', 'Akun pengguna baru berhasil ditambahkan.', $user);

        return redirect()->route('settings.pengguna')->with('success', 'Pengguna berhasil ditambahkan.');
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
    public function toggleStatusPengguna(User $user, ActivityRecorder $activityRecorder): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $activityRecorder->record('UPDATE', 'Pengguna', 'Status pengguna berhasil diperbarui.', $user);

        return back()->with('success', 'Status pengguna berhasil diperbarui.');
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
