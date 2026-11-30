<?php
// riwayat.php

// Data simulasi (Nantinya diambil dari DB berdasarkan id pengajuan)
$pengajuan_list = [
    [
        'id' => 0,
        'nama' => 'Makassar Sehat Mobile (MaSeMo)',
        'kode' => 'INV-2026-006',
        'statusLabel' => 'Disetujui',
        'statusClass' => 'bg-green-100 text-green-800',
        'timeline' => [
            ['title' => 'Draft dibuat', 'time' => '02 Jul 2026, 10:14', 'actor' => 'Andi Pratama', 'tone' => 'bg-gray-300'],
            ['title' => 'Pengajuan dikirim', 'time' => '05 Jul 2026, 15:40', 'actor' => 'Andi Pratama', 'tone' => 'bg-gray-300'],
            ['title' => 'Dikembalikan untuk perbaikan', 'time' => '08 Jul 2026, 09:20', 'actor' => 'Nurul Hidayah', 'tone' => 'bg-red-500', 'note' => 'Mohon unggah ulang DPA.']
        ]
    ],
    [
        'id' => 1,
        'nama' => 'Si-Lapor Sampah Lorong',
        'kode' => 'INV-2026-004',
        'statusLabel' => 'Perlu Perbaikan',
        'statusClass' => 'bg-red-100 text-red-800',
        'timeline' => [
            ['title' => 'Draft dibuat', 'time' => '12 Jun 2026', 'actor' => 'Andi Pratama', 'tone' => 'bg-gray-300']
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Status</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 p-6 lg:p-8">

<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header -->
    <div>
        <p class="text-sm text-gray-500 mb-1">Riwayat Status</p>
        <h1 class="text-2xl font-bold text-gray-900">Riwayat Status Pengajuan</h1>
        <p class="text-sm text-gray-500 mt-1">Jejak lengkap setiap perubahan status, dari draft hingga keputusan akhir.</p>
    </div>

    <!-- Pemilih Pengajuan (Tab) -->
    <div class="flex flex-wrap gap-2" id="tab-container">
        <?php foreach($pengajuan_list as $index => $item): ?>
            <button onclick="showDetail(<?= $item['id'] ?>)" id="btn-<?= $item['id'] ?>" class="tab-btn rounded-full border px-3 py-1.5 text-xs transition <?= $index === 0 ? 'border-[#7a161a] bg-[#fdf8f6] font-medium text-[#7a161a]' : 'border-gray-300 bg-white text-gray-500' ?>">
                <?= htmlspecialchars($item['nama']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Konten Detail -->
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 relative">
            <?php foreach($pengajuan_list as $index => $item): ?>
            <div id="content-<?= $item['id'] ?>" class="tab-content bg-white rounded-xl border border-gray-200 p-5 <?= $index === 0 ? 'block' : 'hidden' ?>">
                <h2 class="text-base font-semibold text-gray-900">Linimasa <?= htmlspecialchars($item['nama']) ?></h2>
                <ol class="mt-5 relative border-l border-gray-200 ml-3">
                    <?php foreach($item['timeline'] as $tl): ?>
                    <li class="mb-6 ml-6">
                        <span class="absolute flex items-center justify-center w-3 h-3 <?= $tl['tone'] ?> rounded-full -left-1.5 ring-4 ring-white"></span>
                        <h3 class="flex items-center mb-1 text-sm font-semibold text-gray-900"><?= htmlspecialchars($tl['title']) ?></h3>
                        <time class="block mb-2 text-xs font-normal leading-none text-gray-400"><?= htmlspecialchars($tl['actor']) ?> · <?= htmlspecialchars($tl['time']) ?></time>
                        <?php if(isset($tl['note'])): ?>
                            <p class="text-xs text-gray-600 bg-gray-50 p-2 rounded border border-gray-200 mt-2">Catatan: <?= htmlspecialchars($tl['note']) ?></p>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Sidebar Info -->
        <div class="space-y-4">
            <?php foreach($pengajuan_list as $index => $item): ?>
            <div id="side-<?= $item['id'] ?>" class="side-content bg-white rounded-xl border border-gray-200 p-5 <?= $index === 0 ? 'block' : 'hidden' ?>">
                <h2 class="text-sm font-semibold text-gray-900">Status saat ini</h2>
                <div class="mt-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $item['statusClass'] ?>"><?= htmlspecialchars($item['statusLabel']) ?></span>
                </div>
                <p class="mt-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($item['nama']) ?></p>
                <p class="text-xs text-gray-500"><?= htmlspecialchars($item['kode']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    function showDetail(id) {
        // Sembunyikan semua konten
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.side-content').forEach(el => el.classList.add('hidden'));
        
        // Reset warna semua tombol
        document.querySelectorAll('.tab-btn').forEach(el => {
            el.className = 'tab-btn rounded-full border px-3 py-1.5 text-xs transition border-gray-300 bg-white text-gray-500 hover:border-gray-400';
        });

        // Tampilkan yang dipilih
        document.getElementById('content-' + id).classList.remove('hidden');
        document.getElementById('side-' + id).classList.remove('hidden');
        
        // Warnai tombol aktif
        const activeBtn = document.getElementById('btn-' + id);
        activeBtn.className = 'tab-btn rounded-full border px-3 py-1.5 text-xs transition border-[#7a161a] bg-[#fdf8f6] font-medium text-[#7a161a]';
    }
</script>
</body>
</html>