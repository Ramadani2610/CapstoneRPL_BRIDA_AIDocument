<?php

namespace App\Http\Controllers;

use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Submission;
use App\Services\EvidenceStorage;
use App\Services\EvidenceUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function store(Request $request, Submission $submission, EvidenceUploadService $uploader): JsonResponse
    {
        abort_if($submission->user_id !== $request->user()->id, 404, 'Pengajuan tidak ditemukan.');
        abort_unless($submission->bolehDiubah(), 409, 'Pengajuan sudah dikirim dan tidak dapat diubah.');

        $data = $request->validate([
            'indicator_kode' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:20480'],
            'tahun_dokumen' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $indikator = Indicator::where('kode', $data['indicator_kode'])->firstOrFail();

        $evidence = $uploader->simpan(
            $submission,
            $indikator,
            $request->file('file'),
            isset($data['tahun_dokumen']) ? (int) $data['tahun_dokumen'] : null,
            wajibPilihTier: true,
        );

        return response()->json([
            'id' => $evidence->id,
            'nama_asli' => $evidence->nama_asli,
            'tipe_file' => $evidence->tipe_file,
            'ukuran' => $evidence->ukuran,
            'status_ocr' => $evidence->status_ocr,
        ], 201);
    }

    public function file(Request $request, Evidence $evidence): StreamedResponse
    {
        $user = $request->user();
        $submission = $evidence->submission;

        $boleh = $submission->user_id === $user->id
            || ($submission->status !== Submission::STATUS_DRAFT && in_array($user->role, ['admin', 'verifikator'], true));

        abort_unless($boleh, 403, 'Anda tidak berhak mengakses berkas ini.');
        abort_unless(EvidenceStorage::ada($evidence->path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        return EvidenceStorage::kirim($evidence->path, $evidence->nama_asli, $evidence->mime);
    }

    public function destroy(Request $request, Evidence $evidence): JsonResponse
    {
        $submission = $evidence->submission;

        abort_if($submission->user_id !== $request->user()->id, 404, 'Berkas tidak ditemukan.');
        abort_unless($submission->bolehDiubah(), 409, 'Pengajuan sudah dikirim dan tidak dapat diubah.');

        $path = $evidence->path;
        $evidence->delete();
        EvidenceStorage::hapus($path);

        return response()->json(null, 204);
    }
}
