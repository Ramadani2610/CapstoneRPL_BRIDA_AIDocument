<?php

namespace App\Services;

use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\PredicateThreshold;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Layanan bersama modul Admin (dipakai oleh AdminController [Web Blade] dan
 * Admin\*Controller [REST API]) agar perhitungan statistik, aturan pembaruan
 * indikator, validasi tumpang-tindih predikat, dan pengelolaan akun tidak
 * terduplikasi (bebas split-brain).
 */
class AdminManagementService
{
    /**
     * Tahun parameter indikator aktif: query ?tahun= menang, fallback ke tahun tier terbaru.
     */
    public function tahunIndikatorAktif(int $diminta = 0): int
    {
        if ($diminta > 0) {
            return $diminta;
        }

        return (int) (IndicatorTier::max('tahun') ?? now()->year);
    }

    /**
     * Ringkasan statistik pengajuan, grafik bulanan 6 bulan terakhir (SQL GROUP BY),
     * pengguna per peran, dan indikator — seragam untuk Web & API.
     *
     * @return array{
     *     status_counts: Collection<string, int>,
     *     role_counts: Collection<string, int>,
     *     grafik_bulanan: Collection<int, array{kode_bulan: string, label: string, jumlah: int}>,
     *     indikator: array{total: int, dalam_scope: int, wajib: int, parameter_aktif: int}
     * }
     */
    public function ringkasanStatistik(int $tahun): array
    {
        $statusCounts = Submission::selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->map(fn ($v) => (int) $v);

        $roleCounts = User::selectRaw('role, count(*) as jumlah')
            ->groupBy('role')
            ->pluck('jumlah', 'role')
            ->map(fn ($v) => (int) $v);

        $mulai = Carbon::now()->startOfMonth()->subMonths(5);
        $driver = DB::connection()->getDriverName();
        $ekspresiBulan = match ($driver) {
            'pgsql' => "to_char(created_at, 'YYYY-MM')",
            'sqlite' => "strftime('%Y-%m', created_at)",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };

        $perBulan = Submission::where('created_at', '>=', $mulai)
            ->selectRaw("{$ekspresiBulan} as bulan, count(*) as total")
            ->groupByRaw($ekspresiBulan)
            ->pluck('total', 'bulan');

        $grafik = collect(range(0, 5))->map(function (int $i) use ($mulai, $perBulan): array {
            $bulan = $mulai->copy()->addMonths($i);
            $kode = $bulan->format('Y-m');

            return [
                'kode_bulan' => $kode,
                'label' => $bulan->translatedFormat('M'),
                'jumlah' => (int) ($perBulan[$kode] ?? 0),
            ];
        });

        return [
            'status_counts' => $statusCounts,
            'role_counts' => $roleCounts,
            'grafik_bulanan' => $grafik,
            'indikator' => [
                'total' => Indicator::count(),
                'dalam_scope' => Indicator::dalamScope()->count(),
                'wajib' => Indicator::where('wajib', true)->count(),
                'parameter_aktif' => IndicatorTier::where('tahun', $tahun)->count(),
            ],
        ];
    }

    /**
     * Aturan validasi pembaruan indikator yang seragam antara Web & API.
     *
     * @return array<string, mixed>
     */
    public static function aturanUpdateIndikator(bool $parsial = false): array
    {
        $req = $parsial ? 'sometimes' : 'required';

        return [
            'nama' => [$req, 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'bobot' => [$req, 'integer', 'min:1', 'max:10'],
            'tipe_bukti' => [$req, 'in:pdf,foto,gambar,pdf_atau_gambar,video'],
            'wajib' => ['sometimes', 'boolean'],
            'dalam_scope' => ['sometimes', 'boolean'],
            'urutan' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbaruiIndikator(Indicator $indicator, array $data): Indicator
    {
        if (isset($data['tipe_bukti']) && $data['tipe_bukti'] === 'gambar') {
            $data['tipe_bukti'] = 'foto';
        }

        $indicator->update($data);

        return $indicator;
    }

    /**
     * Cek apakah rentang skor [min, max] bertabrakan dengan predikat lain pada tahun yang sama.
     */
    public function predikatTumpangTindih(int $tahun, float $min, float $max, ?int $abaikanId = null): bool
    {
        return PredicateThreshold::where('tahun', $tahun)
            ->when($abaikanId !== null, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->where('skor_min', '<=', $max)
            ->where('skor_max', '>=', $min)
            ->exists();
    }

    /**
     * Reset kata sandi pengguna menjadi kata sandi acak 12 karakter dan cabut seluruh sesi/tokennya.
     */
    public function resetKataSandi(User $user): string
    {
        $passwordSementara = Str::password(12);

        $user->forceFill([
            'password' => Hash::make($passwordSementara),
        ])->save();

        $user->cabutSemuaSesi();

        return $passwordSementara;
    }

    /**
     * Hapus pengguna tanpa riwayat, atau nonaktifkan bila sudah memiliki jejak audit/pengajuan/keputusan.
     *
     * @return bool true bila dinonaktifkan (punya riwayat), false bila dihapus permanen
     */
    public function hapusAtauNonaktifkanPengguna(User $user): bool
    {
        if ($user->punyaRiwayat()) {
            $user->update(['aktif' => false]);
            $user->cabutSemuaSesi();

            return true;
        }

        $user->cabutSemuaSesi();
        $user->delete();

        return false;
    }
}
