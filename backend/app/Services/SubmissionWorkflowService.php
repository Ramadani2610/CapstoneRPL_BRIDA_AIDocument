<?php

namespace App\Services;

use App\Exceptions\StatusTidakSesuai;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\SubmissionParameter;
use App\Models\SubmissionStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu sumber kebenaran siklus hidup pengajuan inovator (dipakai bersama oleh
 * InovatorController [Blade] dan SubmissionController [API]) agar aturan bisnis,
 * validasi kelengkapan, dan integritas transaksi selalu identik.
 */
class SubmissionWorkflowService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function buatDraft(User $user, array $data): Submission
    {
        return DB::transaction(function () use ($user, $data): Submission {
            $submission = Submission::create([
                'user_id' => $user->id,
                'judul' => $data['judul'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'opd' => $data['opd'],
                'kategori' => $data['kategori'] ?? null,
                'tahun' => (int) ($data['tahun'] ?? now()->year),
                'status' => Submission::STATUS_DRAFT,
            ]);

            $this->catatRiwayat($submission, null, Submission::STATUS_DRAFT, $user->id, 'Draft dibuat');

            return $submission;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws StatusTidakSesuai
     */
    public function perbaruiInfoDasar(Submission $submission, array $data): Submission
    {
        if (! $submission->bolehDiubah()) {
            throw new StatusTidakSesuai(
                'Pengajuan berstatus "'.$submission->status.'" dan tidak dapat diubah lagi oleh inovator.'
            );
        }

        $submission->update($data);

        return $submission->fresh();
    }

    /**
     * Simpan pilihan tier indikator dan tautkan seluruh bukti yang sudah diunggah lebih dulu.
     *
     * @throws StatusTidakSesuai
     * @throws ValidationException
     */
    public function simpanParameter(Submission $submission, Indicator $indikator, int $tierId): SubmissionParameter
    {
        if (! $submission->bolehDiubah()) {
            throw new StatusTidakSesuai(
                'Pengajuan berstatus "'.$submission->status.'" dan tidak dapat diubah lagi oleh inovator.'
            );
        }

        if (! $indikator->dalam_scope) {
            throw ValidationException::withMessages([
                'indicator_id' => 'Indikator ini di luar cakupan sistem.',
            ]);
        }

        $tier = IndicatorTier::where('id', $tierId)
            ->where('indicator_id', $indikator->id)
            ->where('tahun', $submission->tahun)
            ->first();

        if ($tier === null) {
            throw ValidationException::withMessages([
                'tier_id' => 'Tingkat yang dipilih tidak sesuai indikator atau tahun pengajuan.',
            ]);
        }

        return DB::transaction(function () use ($submission, $indikator, $tier): SubmissionParameter {
            $param = SubmissionParameter::updateOrCreate(
                ['submission_id' => $submission->id, 'indicator_id' => $indikator->id],
                ['tier_id' => $tier->id, 'bintang_diklaim' => $tier->bintang],
            );

            // Kaitkan bukti yang diunggah lebih dulu pada indikator ini ke parameter yang baru dipilih.
            $submission->evidences()
                ->where('indicator_id', $indikator->id)
                ->whereNull('submission_parameter_id')
                ->update(['submission_parameter_id' => $param->id]);

            return $param;
        });
    }

    /**
     * Batalkan klaim tingkat pada indikator opsional dan lepaskan tautan parameter dari bukti yang ada.
     *
     * @throws StatusTidakSesuai
     * @throws ValidationException
     */
    public function hapusParameter(Submission $submission, Indicator $indikator): void
    {
        if (! $submission->bolehDiubah()) {
            throw new StatusTidakSesuai(
                'Pengajuan berstatus "'.$submission->status.'" dan tidak dapat diubah lagi oleh inovator.'
            );
        }

        if ($indikator->wajib) {
            throw ValidationException::withMessages([
                'indicator_id' => "Indikator #{$indikator->kode} ({$indikator->nama}) bersifat WAJIB dan tidak dapat dibatalkan.",
            ]);
        }

        DB::transaction(function () use ($submission, $indikator): void {
            $submission->evidences()
                ->where('indicator_id', $indikator->id)
                ->whereNotNull('submission_parameter_id')
                ->update(['submission_parameter_id' => null]);

            SubmissionParameter::where('submission_id', $submission->id)
                ->where('indicator_id', $indikator->id)
                ->delete();
        });
    }

    /**
     * Pemeriksaan kelengkapan terpadu sebelum submit (bebas N+1, 3 query konstan).
     *
     * @return array<int, array{jenis: string, kode?: int|null, pesan: string}>
     */
    public function periksaKelengkapanSubmit(Submission $submission): array
    {
        $kurang = [];

        if (blank($submission->judul) || blank($submission->opd)) {
            $kurang[] = [
                'jenis' => 'info_dasar',
                'pesan' => 'Judul inovasi dan OPD wajib diisi.',
            ];
        }

        $parameters = SubmissionParameter::where('submission_id', $submission->id)
            ->with('indicator:id,kode,nama,wajib')
            ->get();

        if ($parameters->isEmpty()) {
            $kurang[] = [
                'jenis' => 'parameter_kosong',
                'pesan' => 'Pilih minimal satu parameter indikator sebelum mengirim pengajuan.',
            ];
        }

        $terisiIds = $parameters->pluck('indicator_id')->flip();
        $wajibIndikators = Indicator::dalamScope()
            ->where('wajib', true)
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama']);

        foreach ($wajibIndikators as $wajib) {
            if (! $terisiIds->has($wajib->id)) {
                $kurang[] = [
                    'jenis' => 'wajib_kosong',
                    'kode' => $wajib->kode,
                    'pesan' => "Indikator wajib #{$wajib->kode} ({$wajib->nama}) belum dipilih tingkatnya.",
                ];
            }
        }

        // Hitung berkas per indicator_id (mencakup bukti yang sudah/belum tertaut parameter_id) dalam 1 query.
        $jumlahBuktiPerIndikator = $submission->evidences()
            ->selectRaw('indicator_id, count(*) as total')
            ->groupBy('indicator_id')
            ->pluck('total', 'indicator_id');

        foreach ($parameters as $param) {
            if ((int) ($jumlahBuktiPerIndikator[$param->indicator_id] ?? 0) === 0) {
                $kode = $param->indicator?->kode;
                $kurang[] = [
                    'jenis' => 'tanpa_bukti',
                    'kode' => $kode,
                    'pesan' => "Indikator #{$kode} belum memiliki berkas bukti pendukung.",
                ];
            }
        }

        return $kurang;
    }

    /**
     * Kirim pengajuan secara atomik (lockForUpdate) setelah lolos validasi kelengkapan.
     *
     * @return array{ok: bool, sudah_terkirim: bool, kurang: array<int, array<string, mixed>>, submission: Submission}
     */
    public function ajukan(Submission $submission, User $user): array
    {
        if (! $submission->bolehDiubah()) {
            return [
                'ok' => false,
                'sudah_terkirim' => true,
                'kurang' => [],
                'submission' => $submission,
            ];
        }

        $kurang = $this->periksaKelengkapanSubmit($submission);

        if ($kurang !== []) {
            return [
                'ok' => false,
                'sudah_terkirim' => false,
                'kurang' => $kurang,
                'submission' => $submission,
            ];
        }

        $sudahTerkirim = false;

        DB::transaction(function () use ($submission, $user, &$sudahTerkirim): void {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $locked->bolehDiubah()) {
                $sudahTerkirim = true;

                return;
            }

            $lama = $locked->status;

            $locked->update([
                'status' => Submission::STATUS_DIAJUKAN,
                'submitted_at' => now(),
                'catatan_revisi' => null,
            ]);

            $catatan = $lama === Submission::STATUS_DIREVISI
                ? 'Perbaikan pengajuan dikirim ulang'
                : 'Pengajuan dikirim';

            $this->catatRiwayat($locked, $lama, Submission::STATUS_DIAJUKAN, $user->id, $catatan);
        });

        $submission->refresh();

        return [
            'ok' => ! $sudahTerkirim,
            'sudah_terkirim' => $sudahTerkirim,
            'kurang' => [],
            'submission' => $submission,
        ];
    }

    /**
     * Hapus pengajuan berstatus draft beserta berkas fisiknya secara aman.
     *
     * @throws StatusTidakSesuai
     */
    public function hapusDraft(Submission $submission): void
    {
        if ($submission->status !== Submission::STATUS_DRAFT) {
            throw new StatusTidakSesuai('Hanya pengajuan berstatus draft yang dapat dihapus.');
        }

        $paths = DB::transaction(function () use ($submission): array {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Submission::STATUS_DRAFT) {
                throw new StatusTidakSesuai('Hanya pengajuan berstatus draft yang dapat dihapus.');
            }

            $paths = $locked->evidences()->pluck('path')->all();
            $locked->delete();

            return $paths;
        });

        foreach ($paths as $path) {
            EvidenceStorage::hapus($path);
        }
    }

    private function catatRiwayat(
        Submission $submission,
        ?string $lama,
        string $baru,
        ?int $oleh,
        ?string $catatan = null,
    ): void {
        SubmissionStatusHistory::create([
            'submission_id' => $submission->id,
            'status_lama' => $lama,
            'status_baru' => $baru,
            'oleh_user_id' => $oleh,
            'catatan' => $catatan,
        ]);
    }
}
