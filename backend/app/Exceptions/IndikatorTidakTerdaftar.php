<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Indikator pada payload keputusan tidak terdaftar dalam pengajuan ini.
 * API menerjemahkan ke 422 Unprocessable Entity.
 */
class IndikatorTidakTerdaftar extends RuntimeException {}
