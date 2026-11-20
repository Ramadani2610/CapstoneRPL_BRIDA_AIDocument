<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    private const TAHUN_INDIKATOR = 2026;

    public function dashboard(): View
    {
        $statusCount = Submission::selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $ringkasan_inovasi = [
            'total_diproses' => (int) $statusCount->sum(),
            'disetujui' => (int) ($statusCount[Submission::STATUS_DITERIMA] ?? 0),
            'perbaikan' => (int) ($statusCount[Submission::STATUS_DIREVISI] ?? 0),
            'ditolak' => (int) ($statusCount[Submission::STATUS_DITOLAK] ?? 0),
            'diproses' => (int) ($statusCount[Submission::STATUS_DIPROSES] ?? 0),
            'pertumbuhan' => $this->pertumbuhanBulanan(),
        ];

        $ringkasan_pengguna = [
            'total' => User::count(),
            'breakdown' => collect([
                User::ROLE_INOVATOR => 'Inovator',
                User::ROLE_VERIFIKATOR => 'Verifikator',
                User::ROLE_ADMIN => 'Admin',
            ])->map(fn (string $label, string $role) => [
                'peran' => $label,
                'jumlah' => User::where('role', $role)->count(),
            ])->values(),
        ];

        $ringkasan_indikator = [
            'aktif' => Indicator::dalamScope()->count(),
            'total' => Indicator::count(),
            'parameter_aktif' => IndicatorTier::where('tahun', self::TAHUN_INDIKATOR)->count(),
        ];

        return view('admin.dashboard', [
            'ringkasan_inovasi' => $ringkasan_inovasi,
            'grafik_bulanan' => $this->grafikBulanan(),
            'ringkasan_pengguna' => $ringkasan_pengguna,
            'ringkasan_indikator' => $ringkasan_indikator,
            'aktivitas_terbaru' => $this->aktivitasTerbaru(),
            'tanggal_ringkasan' => Carbon::now()->translatedFormat('d F Y'),
        ]);
    }

    public function indikator(): View
    {
        $indikators = Indicator::with(['tiers' => fn ($q) => $q->where('tahun', self::TAHUN_INDIKATOR)->orderBy('bintang')])
            ->orderBy('urutan')
            ->get()
            ->map(function (Indicator $indikator) {
                $tierTertinggi = $indikator->tiers->last();

                $indikator->aktif = (bool) $indikator->dalam_scope;
                $indikator->eviden_deskripsi = $tierTertinggi?->deskripsi_bukti ?? '';
                $indikator->eviden_format = strtoupper(str_replace('_', ' / ', (string) $indikator->tipe_bukti));
                $indikator->catatan_tambahan = null;
                $indikator->contoh_bukti_url = null;

                return $indikator;
            });

        return view('admin.indikator.index', compact('indikators'));
    }

    public function pengguna(): View
    {
        $users = User::orderBy('name')->get();

        $count_per_role = [
            'admin' => $users->where('role', User::ROLE_ADMIN)->count(),
            'verifikator' => $users->where('role', User::ROLE_VERIFIKATOR)->count(),
            'inovator' => $users->where('role', User::ROLE_INOVATOR)->count(),
            'semua' => $users->count(),
        ];

        $opd_options = User::whereNotNull('instansi')->distinct()->orderBy('instansi')->pluck('instansi');

        $role_options = [
            User::ROLE_ADMIN => 'Administrator',
            User::ROLE_VERIFIKATOR => 'Verifikator',
            User::ROLE_INOVATOR => 'Inovator',
        ];

        return view('admin.pengguna.index', compact('users', 'count_per_role', 'opd_options', 'role_options'));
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

        $user->update([
            ...$validated,
            'aktif' => $request->boolean('aktif', $user->aktif),
        ]);

        return back()->with('success', "Perubahan pengguna {$user->name} tersimpan.");
    }

    public function deletePengguna(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun yang sedang dipakai.');
        }

        $user->delete();

        return back()->with('success', "Pengguna {$user->name} dihapus.");
    }

    public function togglePenggunaStatus(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun yang sedang dipakai.');
        }

        $user->update(['aktif' => ! $user->aktif]);

        return back()->with('success', "Status {$user->name}: ".($user->aktif ? 'aktif' : 'nonaktif').'.');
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

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function grafikBulanan()
    {
        $mulai = Carbon::now()->startOfMonth()->subMonths(5);

        $jumlah = Submission::where('created_at', '>=', $mulai)
            ->pluck('created_at')
            ->countBy(fn ($tanggal) => $tanggal->format('Y-m'));

        return collect(range(0, 5))->map(function (int $i) use ($mulai, $jumlah) {
            $bulan = $mulai->copy()->addMonths($i);

            return (object) [
                'bulan' => $bulan->translatedFormat('M'),
                'jumlah' => (int) ($jumlah[$bulan->format('Y-m')] ?? 0),
            ];
        });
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
     * @return \Illuminate\Support\Collection<int, object>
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
                'status' => $this->labelAktivitas($log->entitas),
            ]);
    }

    private function labelAktivitas(string $entitas): string
    {
        return match (true) {
            str_starts_with($entitas, 'admin/') => 'pengajuan',
            str_starts_with($entitas, 'api/'), 'audit' => 'analisis-ai',
            default => 'pengajuan',
        };
    }
}
