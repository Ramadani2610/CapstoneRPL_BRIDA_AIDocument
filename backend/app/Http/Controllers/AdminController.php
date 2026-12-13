<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\PredicateThreshold;
use App\Models\Submission;
use App\Models\User;
use App\Services\AdminManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(private AdminManagementService $adminService) {}

    public function dashboard(Request $request): View
    {
        $tahun = $this->adminService->tahunIndikatorAktif((int) $request->query('tahun', 0));
        $stat = $this->adminService->ringkasanStatistik($tahun);
        $statusCount = $stat['status_counts'];
        $roleCount = $stat['role_counts'];

        $ringkasan_inovasi = [
            'total_diproses' => (int) $statusCount->sum(),
            'disetujui' => (int) ($statusCount[Submission::STATUS_DITERIMA] ?? 0),
            'perbaikan' => (int) ($statusCount[Submission::STATUS_DIREVISI] ?? 0),
            'ditolak' => (int) ($statusCount[Submission::STATUS_DITOLAK] ?? 0),
            'diproses' => (int) ($statusCount[Submission::STATUS_DIPROSES] ?? 0) + (int) ($statusCount[Submission::STATUS_DIAJUKAN] ?? 0),
            'draft' => (int) ($statusCount[Submission::STATUS_DRAFT] ?? 0),
            'pertumbuhan' => $this->pertumbuhanBulanan(),
        ];

        $ringkasan_pengguna = [
            'total' => (int) $roleCount->sum(),
            'breakdown' => collect([
                User::ROLE_INOVATOR => 'Inovator',
                User::ROLE_VERIFIKATOR => 'Verifikator',
                User::ROLE_ADMIN => 'Admin',
            ])->map(fn (string $label, string $role) => [
                'peran' => $label,
                'jumlah' => (int) ($roleCount[$role] ?? 0),
            ])->values(),
        ];

        $ringkasan_indikator = [
            'aktif' => $stat['indikator']['dalam_scope'],
            'total' => $stat['indikator']['total'],
            'parameter_aktif' => $stat['indikator']['parameter_aktif'],
        ];

        $grafik_bulanan = $stat['grafik_bulanan']->map(fn (array $b) => (object) [
            'bulan' => $b['label'],
            'jumlah' => $b['jumlah'],
        ]);

        return view('admin.dashboard', [
            'ringkasan_inovasi' => $ringkasan_inovasi,
            'grafik_bulanan' => $grafik_bulanan,
            'ringkasan_pengguna' => $ringkasan_pengguna,
            'ringkasan_indikator' => $ringkasan_indikator,
            'aktivitas_terbaru' => $this->aktivitasTerbaru(),
            'tanggal_ringkasan' => Carbon::now()->translatedFormat('d F Y'),
        ]);
    }

    public function indikator(Request $request): View
    {
        $tahun = $this->adminService->tahunIndikatorAktif((int) $request->query('tahun', 0));

        $indikators = Indicator::with(['tiers' => fn ($q) => $q->where('tahun', $tahun)->orderByDesc('bintang')])
            ->orderBy('urutan')
            ->get()
            ->map(function (Indicator $indikator) {
                $tierTertinggi = $indikator->tiers->first();
                $indikator->aktif = (bool) $indikator->dalam_scope;
                $indikator->eviden_deskripsi = $tierTertinggi?->deskripsi_bukti ?? '';
                $indikator->eviden_format = strtoupper(str_replace('_', ' / ', (string) $indikator->tipe_bukti));

                return $indikator;
            });

        $predikats = PredicateThreshold::where('tahun', $tahun)->orderBy('skor_min')->get();
        $daftarTahun = IndicatorTier::select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        if (! $daftarTahun->contains($tahun)) {
            $daftarTahun->prepend($tahun);
        }

        return view('admin.indikator.index', compact('indikators', 'predikats', 'tahun', 'daftarTahun'));
    }

    public function updateIndikator(Request $request, Indicator $indicator): RedirectResponse
    {
        $validated = $request->validate(AdminManagementService::aturanUpdateIndikator(parsial: false));
        $validated['wajib'] = $request->boolean('wajib', $indicator->wajib);
        $validated['dalam_scope'] = $request->boolean('dalam_scope', $indicator->dalam_scope);

        $this->adminService->perbaruiIndikator($indicator, $validated);

        return back()->with('success', "Indikator #{$indicator->kode} ({$indicator->nama}) berhasil diperbarui.");
    }

    public function updateTier(Request $request, Indicator $indicator, IndicatorTier $tier): RedirectResponse
    {
        abort_unless($tier->indicator_id === $indicator->id, 404);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'deskripsi_bukti' => ['nullable', 'string', 'max:2000'],
        ]);

        $tier->update($validated);

        return back()->with('success', "Rubrik Bintang {$tier->bintang} Indikator #{$indicator->kode} berhasil diperbarui.");
    }

    public function salinTahunIndikator(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_sumber' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tahun_tujuan' => ['required', 'integer', 'min:2020', 'max:2100', 'different:tahun_sumber'],
        ]);

        $sumber = (int) $validated['tahun_sumber'];
        $tujuan = (int) $validated['tahun_tujuan'];
        $tiersSumber = IndicatorTier::where('tahun', $sumber)->get();

        if ($tiersSumber->isEmpty()) {
            return back()->with('error', "Tahun sumber {$sumber} belum memiliki data rubrik untuk disalin.");
        }

        $disalin = 0;
        DB::transaction(function () use ($tiersSumber, $sumber, $tujuan, &$disalin): void {
            foreach ($tiersSumber as $tier) {
                $baru = IndicatorTier::firstOrCreate(
                    ['indicator_id' => $tier->indicator_id, 'tahun' => $tujuan, 'bintang' => $tier->bintang],
                    ['label' => $tier->label, 'deskripsi_bukti' => $tier->deskripsi_bukti, 'konfigurasi' => $tier->konfigurasi],
                );
                if ($baru->wasRecentlyCreated) {
                    $disalin++;
                }
            }

            foreach (PredicateThreshold::where('tahun', $sumber)->get() as $pred) {
                PredicateThreshold::firstOrCreate(
                    ['tahun' => $tujuan, 'nama_predikat' => $pred->nama_predikat],
                    ['skor_min' => $pred->skor_min, 'skor_max' => $pred->skor_max],
                );
            }
        });

        return redirect()
            ->route('admin.indikator.index', ['tahun' => $tujuan])
            ->with('success', "Berhasil menyiapkan rubrik tahun {$tujuan} ({$disalin} parameter baru disalin dari {$sumber}).");
    }

    public function storePredikat(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'nama_predikat' => [
                'required', 'string', 'max:100',
                Rule::unique('predicate_thresholds', 'nama_predikat')->where('tahun', (int) $request->input('tahun')),
            ],
            'skor_min' => ['required', 'numeric', 'min:0', 'max:999'],
            'skor_max' => ['required', 'numeric', 'min:0', 'max:999', 'gte:skor_min'],
        ]);

        if ($this->adminService->predikatTumpangTindih((int) $validated['tahun'], (float) $validated['skor_min'], (float) $validated['skor_max'])) {
            return back()->withInput()->with('error', 'Rentang skor tumpang tindih dengan ambang predikat lain di tahun yang sama.');
        }

        PredicateThreshold::create($validated);

        return back()->with('success', "Ambang predikat \"{$validated['nama_predikat']}\" berhasil ditambahkan.");
    }

    public function updatePredikat(Request $request, PredicateThreshold $predikat): RedirectResponse
    {
        $validated = $request->validate([
            'nama_predikat' => [
                'required', 'string', 'max:100',
                Rule::unique('predicate_thresholds', 'nama_predikat')->where('tahun', $predikat->tahun)->ignore($predikat->id),
            ],
            'skor_min' => ['required', 'numeric', 'min:0', 'max:999'],
            'skor_max' => ['required', 'numeric', 'min:0', 'max:999', 'gte:skor_min'],
        ]);

        if ($this->adminService->predikatTumpangTindih((int) $predikat->tahun, (float) $validated['skor_min'], (float) $validated['skor_max'], $predikat->id)) {
            return back()->withInput()->with('error', 'Rentang skor tumpang tindih dengan ambang predikat lain di tahun yang sama.');
        }

        $predikat->update($validated);

        return back()->with('success', "Ambang predikat \"{$predikat->nama_predikat}\" berhasil diperbarui.");
    }

    public function deletePredikat(PredicateThreshold $predikat): RedirectResponse
    {
        $nama = $predikat->nama_predikat;
        $predikat->delete();

        return back()->with('success', "Ambang predikat \"{$nama}\" dihapus.");
    }

    public function pengguna(Request $request): View
    {
        $roleCounts = User::selectRaw('role, count(*) as jumlah')->groupBy('role')->pluck('jumlah', 'role');
        $count_per_role = [
            'admin' => (int) ($roleCounts[User::ROLE_ADMIN] ?? 0),
            'verifikator' => (int) ($roleCounts[User::ROLE_VERIFIKATOR] ?? 0),
            'inovator' => (int) ($roleCounts[User::ROLE_INOVATOR] ?? 0),
            'semua' => (int) $roleCounts->sum(),
        ];

        $role = trim((string) $request->query('role', 'semua'));
        $cari = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $query = User::query()->orderBy('name');

        if (in_array($role, [User::ROLE_ADMIN, User::ROLE_VERIFIKATOR, User::ROLE_INOVATOR], true)) {
            $query->where('role', $role);
        }

        if ($status === 'aktif' || $status === 'nonaktif') {
            $query->where('aktif', $status === 'aktif');
        }

        if ($cari !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($cari));
            $like = "%{$escaped}%";
            $query->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                ->orWhereRaw("LOWER(COALESCE(instansi, '')) LIKE ?", [$like]));
        }

        $users = $query->paginate(15)->withQueryString();
        $opd_options = User::whereNotNull('instansi')->distinct()->orderBy('instansi')->pluck('instansi');
        $role_options = [
            User::ROLE_ADMIN => 'Administrator',
            User::ROLE_VERIFIKATOR => 'Verifikator',
            User::ROLE_INOVATOR => 'Inovator',
        ];
        $filters = ['role' => $role, 'q' => $cari, 'status' => $status];

        return view('admin.pengguna.index', compact('users', 'count_per_role', 'opd_options', 'role_options', 'filters'));
    }

    public function storePengguna(Request $request): RedirectResponse
    {
        $validated = $this->validasiPengguna($request);
        $password = Str::password(12);

        User::create([
            ...$validated,
            'password' => Hash::make($password),
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', "Pengguna {$validated['name']} ditambahkan. Kata sandi sementara: {$password}");
    }

    public function updatePengguna(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $validated = $this->validasiPengguna($request, $id);
        $aktifBaru = $request->boolean('aktif', $user->aktif);

        if ($user->id === auth()->id()) {
            if ($validated['role'] !== User::ROLE_ADMIN) {
                return back()->with('error', 'Tidak bisa menurunkan peran akun administrator yang sedang dipakai.');
            }
            if (! $aktifBaru) {
                return back()->with('error', 'Tidak bisa menonaktifkan akun yang sedang dipakai.');
            }
        }

        $aktifSebelum = (bool) $user->aktif;
        $user->update([...$validated, 'aktif' => $aktifBaru]);

        if ($aktifSebelum && ! $aktifBaru) {
            $user->cabutSemuaSesi();
        }

        return back()->with('success', "Perubahan pengguna {$user->name} tersimpan.");
    }

    public function resetPasswordPengguna(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Gunakan halaman Profil untuk mengubah kata sandi akun Anda sendiri.');
        }

        $passwordSementara = $this->adminService->resetKataSandi($user);

        return back()->with(
            'success',
            "Kata sandi {$user->name} direset dan sesi aktif dicabut. Kata sandi sementara: {$passwordSementara}"
        );
    }

    public function deletePengguna(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun yang sedang dipakai.');
        }

        $dinonaktifkan = $this->adminService->hapusAtauNonaktifkanPengguna($user);

        return back()->with(
            'success',
            $dinonaktifkan
                ? "Pengguna {$user->name} memiliki riwayat aktivitas — akun dinonaktifkan agar jejak audit tetap utuh."
                : "Pengguna {$user->name} dihapus."
        );
    }

    public function togglePenggunaStatus(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun yang sedang dipakai.');
        }

        $aktifBaru = ! $user->aktif;
        $user->update(['aktif' => $aktifBaru]);

        if (! $aktifBaru) {
            $user->cabutSemuaSesi();
        }

        return back()->with('success', "Status {$user->name}: ".($aktifBaru ? 'aktif' : 'nonaktif').'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiPengguna(Request $request, ?int $abaikanId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'.($abaikanId ? ",{$abaikanId}" : '')],
            'instansi' => ['required', 'string', 'max:255'],
            'role' => ['required', 'in:'.implode(',', [User::ROLE_ADMIN, User::ROLE_VERIFIKATOR, User::ROLE_INOVATOR])],
            'aktif' => ['sometimes', 'boolean'],
        ]);
    }

    private function pertumbuhanBulanan(): string
    {
        $ini = Submission::where('created_at', '>=', Carbon::now()->startOfMonth())->count();
        $lalu = Submission::whereBetween('created_at', [
            Carbon::now()->startOfMonth()->subMonth(),
            Carbon::now()->startOfMonth(),
        ])->count();

        if ($lalu === 0) {
            return $ini === 0 ? 'Belum ada pengajuan' : 'Pengajuan pertama bulan ini';
        }

        $persen = round((($ini - $lalu) / $lalu) * 100);

        return ($persen >= 0 ? '+' : '').$persen.'% dibanding bulan lalu';
    }

    /**
     * @return Collection<int, object>
     */
    private function aktivitasTerbaru()
    {
        return AuditLog::with('user')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (AuditLog $log) => (object) [
                'waktu' => $log->created_at?->format('H:i') ?? '-',
                'tanggal' => $log->created_at?->translatedFormat('d M') ?? '-',
                'aktor' => $log->user?->name ?? 'Sistem',
                'keterangan' => $log->aksi.' '.$log->entitas.($log->entitas_id ? " #{$log->entitas_id}" : ''),
                'status' => AuditLog::jenisDariPath($log->entitas),
                'label' => $log->labelJenis(),
            ]);
    }
}
