<?php
// pengajuan-baru.php
$kategori_list = ['Pilih kategori', 'Tata Kelola Pemerintahan', 'Pelayanan Publik', 'Bentuk Inovasi Daerah Lainnya'];
$opd_list = [
    'Pilih OPD', 'BRIDA Kota Makassar', 'Dinas Komunikasi dan Informatika', 'Dinas Kesehatan', 
    'Dinas Pendidikan', 'Dinas Perhubungan', 'Kecamatan Tamalate', 'Kecamatan Panakkukang'
];

// Proses form jika di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari POST request
    $judul = $_POST['judul'] ?? '';
    $kategori = $_POST['kategori'] ?? '';
    // Lakukan validasi dan simpan ke database...
    
    // Redirect ke langkah selanjutnya
    // header('Location: langkah-2.php');
    // exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Baru</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 p-6 lg:p-8">

<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500 mb-1">Pengajuan Baru</p>
            <h1 class="text-2xl font-bold text-gray-900">Buat Pengajuan Inovasi</h1>
            <p class="text-sm text-gray-500 mt-1">Isi informasi dasar inovasi. Perubahan tersimpan otomatis sebagai draft.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-gray-200 px-3 py-1.5 text-xs text-gray-600">
            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
            Tersimpan sebagai Draft
        </span>
    </div>

    <!-- Stepper (Statis untuk contoh ini) -->
    <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
        <ol class="flex items-center w-full">
            <li class="flex w-full items-center text-blue-600 after:content-[''] after:w-full after:h-1 after:border-b after:border-gray-200 after:border-4 after:inline-block">
                <span class="flex items-center justify-center w-8 h-8 bg-[#7a161a] text-white rounded-full shrink-0 text-sm font-semibold">1</span>
                <span class="ml-2 font-semibold text-gray-900 whitespace-nowrap text-sm mr-4">Info Dasar</span>
            </li>
            <li class="flex w-full items-center after:content-[''] after:w-full after:h-1 after:border-b after:border-gray-200 after:border-4 after:inline-block">
                <span class="flex items-center justify-center w-8 h-8 bg-gray-100 rounded-full lg:h-10 lg:w-10 shrink-0">2</span>
                <span class="ml-2 text-gray-500 whitespace-nowrap text-sm mr-4">Pilih Indikator</span>
            </li>
            <!-- Tambahkan step 3 dan 4 serupa -->
        </ol>
    </div>

    <!-- Form -->
    <form method="POST" action="pengajuan-baru.php" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <!-- Informasi Inovasi -->
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <h2 class="text-base font-semibold text-gray-900">Informasi Inovasi</h2>
                
                <div class="mt-5 space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-900">Judul Inovasi <span class="text-red-500">*</span></label>
                        <input type="text" name="judul" required placeholder="Contoh: Lorong Wisata Digital Makassar" class="mt-2 h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm focus:border-[#7a161a] focus:outline-none focus:ring-1 focus:ring-[#7a161a]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-900">Kategori <span class="text-red-500">*</span></label>
                        <select name="kategori" required class="mt-2 h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm focus:border-[#7a161a] focus:outline-none focus:ring-1 focus:ring-[#7a161a]">
                            <?php foreach($kategori_list as $k): ?>
                                <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-900">Deskripsi Inovasi <span class="text-red-500">*</span></label>
                        <p class="mt-1 text-xs text-gray-500">Jelaskan masalah, solusi, dan dampak.</p>
                        <textarea name="deskripsi" rows="5" required class="mt-2 w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-[#7a161a] focus:outline-none focus:ring-1 focus:ring-[#7a161a]"></textarea>
                    </div>
                </div>

                <h3 class="mt-8 text-base font-semibold text-gray-900">Inovator</h3>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-900">Nama Inovator / Tim <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_inovator" required class="mt-2 h-10 w-full rounded-lg border border-gray-300 px-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-900">Perangkat Daerah (OPD) <span class="text-red-500">*</span></label>
                        <select name="opd" required class="mt-2 h-10 w-full rounded-lg border border-gray-300 px-3 text-sm">
                            <?php foreach($opd_list as $opd): ?>
                                <option value="<?= htmlspecialchars($opd) ?>"><?= htmlspecialchars($opd) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Simpan Draft</button>
                <button type="submit" class="rounded-lg bg-[#7a161a] px-4 py-2 text-sm font-medium text-white hover:bg-[#5a1013]">Lanjut Pilih Indikator</button>
            </div>
        </div>
        
        <!-- Sidebar Bantuan -->
        <div class="space-y-4">
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-sm text-gray-500">
                    Kategori menentukan indikator yang relevan. Pilih <span class="font-medium text-gray-900">Tata Kelola Pemerintahan</span> untuk inovasi internal, dan <span class="font-medium text-gray-900">Pelayanan Publik</span> untuk layanan langsung ke warga.
                </p>
            </div>
        </div>
    </form>
</div>

</body>
</html>