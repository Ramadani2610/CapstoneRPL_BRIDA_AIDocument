<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Keputusan diminta untuk status pengajuan yang sudah final (diterima/ditolak/revisi).
 * API menerjemahkan ke 409 Conflict.
 */
class StatusTidakSesuai extends RuntimeException {}
