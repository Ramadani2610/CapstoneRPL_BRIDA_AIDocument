<?php
// dashboard.php

// Simulasi data dari database (Nantinya diganti dengan query ke database)
$nama_inovator = "Ramadani";

$status_badge = [
    'draft' => ['label' => 'Draft', 'class' => 'bg-gray-100 text-gray-800'],
    'proses' => ['label' => 'Dalam Proses Verifikasi', 'class' => 'bg-blue-100 text-blue-800'],
    'revisi' => ['label' => 'Perlu Perbaikan', 'class' => 'bg-red-100 text-red-800'],
    'selesai' => ['label' => 'Disetujui', 'class' => 'bg-green-100 text-green-800']
];

$pengajuan = [
    ['id' => 'INV-2026-014', 'title' => 'Lorong Wisata Digital Makassar', 'category' => 'Pelayanan Publik', 'date' => '25 Sep 2026', 'status' => 'draft', 'done' => 1, 'total' => 3],
    ['id' => 'INV-2026-011', 'title' => 'Makassar Sehat Mobile (MaSeMo)', 'category' => 'Pelayanan Publik', 'date' => '18 Sep 2026', 'status' => 'revisi', 'done' => 4, 'total' => 4],
    ['id' => 'INV-2026-009', 'title' => 'Dashboard Command Center Penanganan Banjir', 'category' => 'Tata Kelola Pemerintahan', 'date' => '20 Sep 2026', 'status' => 'proses', 'done' => 5, 'total' => 5],
    ['id' => 'INV-2026-012', 'title' => 'Si-Lapor Sampah Lorong', 'category' => 'Pelayanan Publik', 'date' => '22 Sep 2026', 'status' => 'proses', 'done' => 3, 'total' => 3],
    ['id' => 'INV-2026-006', 'title' => 'E-Retribusi Pasar Terpadu', 'category' => 'Tata Kelola Pemerintahan', 'date' => '14 Jul 2026', 'status' => 'selesai', 'done' => 4, 'total' => 4],
    ['id' => 'INV-2026-002', 'title' => 'Pelayanan KTP Keliling Terjadwal', 'category' => 'Pelayanan Publik', 'date' => '02 Jun 2026', 'status' => 'selesai', 'done' => 3, 'total' => 3],
];

// Menghitung statistik
$counts = ['draft' => 0, 'proses' => 0, 'revisi' => 0, 'selesai' => 0];
foreach ($pengajuan as $item) {
    $counts[$item['status']]++;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Inovator</title>
    <!-- Pastikan Anda memuat Tailwind CSS di sini, misalnya via CDN untuk contoh ini -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Konfigurasi warna kustom Tailwind jika diperlukan */
        script {
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            brand: { 50: '#fdf8f6', 600: '#7a161a', 900: '#3e080b' },
                            status: { 
                                revisi: { DEFAULT: '#fee2e2', ink: '#991b1b' } 
                            }
                        }
                    }
                }
            }
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 p-6 lg:p-8">

<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500 mb-1">Dashboard</p>
            <h1 class="text-2xl font-bold text-gray-900">Selamat datang, <?= htmlspecialchars($nama_inovator) ?></h1>
            <p class="text-sm text-gray-500 mt-1">Pantau progres pengajuan inovasi Anda dan lengkapi dokumen yang diminta verifikator.</p>
        </div>
        <a href="pengajuan-baru.php" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#7a161a] px-4 py-2 text-sm font-medium text-white hover:bg-[#5a1013] transition-colors">
            <!-- Icon Plus -->
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Buat Pengajuan Inovasi Baru
        </a>
    </div>

    <!-- Alert Revisi -->
    <?php if ($counts['revisi'] > 0): ?>
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-red-200 bg-red-50 px-4 py-4">
        <div class="flex items-start gap-4">
            <svg class="mt-0.5 w-5 h-5 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <div>
                <p class="text-sm font-semibold text-red-800"><?= $counts['revisi'] ?> pengajuan perlu perbaikan</p>
                <p class="mt-1 text-sm text-red-700">Silakan periksa daftar pengajuan di bawah untuk detail perbaikan.</p>
            </div>
        </div>
        <button class="inline-flex h-8 items-center gap-2 rounded-md bg-red-100 px-3 py-1 text-sm font-medium text-red-800 hover:bg-red-200">
            Perbaiki sekarang <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </button>
    </div>
    <?php endif; ?>

    <!-- Statistik -->
    <div class="grid grid-cols-1 md:grid-cols-4 bg-white rounded-xl border border-gray-200 divide-y md:divide-y-0 md:divide-x divide-gray-200">
        <div class="p-5">
            <p class="text-xs font-medium text-gray-500">Draft</p>
            <p class="mt-2 text-3xl font-bold text-gray-900"><?= $counts['draft'] ?></p>
            <p class="mt-3 text-xs text-gray-500">Belum dikirim</p>
        </div>
        <div class="p-5">
            <p class="text-xs font-medium text-gray-500">Dalam Proses Verifikasi</p>
            <p class="mt-2 text-3xl font-bold text-gray-900"><?= $counts['proses'] ?></p>
            <p class="mt-3 text-xs text-gray-500">Sedang ditinjau</p>
        </div>
        <div class="p-5">
            <p class="text-xs font-medium text-gray-500">Perlu Perbaikan</p>
            <p class="mt-2 text-3xl font-bold text-red-600"><?= $counts['revisi'] ?></p>
            <p class="mt-3 text-xs text-gray-500">Butuh tindakan Anda</p>
        </div>
        <div class="p-5">
            <p class="text-xs font-medium text-gray-500">Disetujui</p>
            <p class="mt-2 text-3xl font-bold text-gray-900"><?= $counts['selesai'] ?></p>
            <p class="mt-3 text-xs text-gray-500">Tahun 2026</p>
        </div>
    </div>

    <!-- Tabel Pengajuan -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 px-5 py-4">
            <h2 class="text-base font-semibold text-gray-900">Daftar Pengajuan</h2>
            <div class="relative w-full max-w-xs">
                <svg class="pointer-events-none absolute left-3 top-1/2 w-4 h-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="search" placeholder="Cari judul atau ID..." class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3 text-sm focus:border-[#7a161a] focus:ring-1 focus:ring-[#7a161a] outline-none">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Judul Inovasi</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Kelengkapan Dokumen</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($pengajuan as $item): 
                        $badge = $status_badge[$item['status']];
                        $percent = $item['total'] > 0 ? round(($item['done'] / $item['total']) * 100) : 0;
                        $complete = $item['total'] > 0 && $item['done'] >= $item['total'];
                        $progressColor = $complete ? 'bg-green-500' : 'bg-[#7a161a]';
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-4">
                            <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($item['title']) ?></p>
                            <p class="mt-1 text-xs text-gray-500"><?= htmlspecialchars($item['id']) ?> · <?= htmlspecialchars($item['category']) ?></p>
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-900"><?= htmlspecialchars($item['date']) ?></td>
                        <td class="px-4 py-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $badge['class'] ?>">
                                <?= $badge['label'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-3">
                                <div class="h-1.5 w-24 rounded-full bg-gray-200 overflow-hidden">
                                    <div class="h-full <?= $progressColor ?>" style="width: <?= $percent ?>%"></div>
                                </div>
                                <span class="text-xs text-gray-500"><?= $item['done'] ?>/<?= $item['total'] ?></span>
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center justify-end gap-1 text-gray-400">
                                <button class="p-2 hover:text-gray-900 hover:bg-gray-100 rounded-lg" title="Lihat detail">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                <button class="p-2 hover:text-gray-900 hover:bg-gray-100 rounded-lg" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                <a href="riwayat.php?id=<?= $item['id'] ?>" class="p-2 hover:text-gray-900 hover:bg-gray-100 rounded-lg" title="Riwayat">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>