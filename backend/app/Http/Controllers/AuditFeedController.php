<?php

namespace App\Http\Controllers;

use App\Services\AuditFeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditFeedController extends Controller
{
    public function __construct(private AuditFeedService $auditFeed) {}

    public function index(Request $request): JsonResponse
    {
        $batas = max(1, min((int) $request->query('per_page', 50), 100));

        $data = $this->auditFeed->terbaru($batas, sertakanAuditLog: false)
            ->map(fn (array $p) => [
                'id' => $p['id'],
                'waktu' => $p['waktu']?->toISOString(),
                'aktor' => $p['aktor'],
                'jenis_aktor' => $p['jenis_aktor'],
                'aksi' => $p['aksi'],
                'objek' => $p['objek'],
                'keterangan' => $p['keterangan'],
            ]);

        return response()->json(['data' => $data]);
    }
}
