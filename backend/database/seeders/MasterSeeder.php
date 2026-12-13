<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedPredikat();
            $this->seedIndikator();
            $this->seedTingkat();
        });
    }

    private function seedPredikat(): void
    {
        foreach ($this->predikat() as $baris) {
            DB::table('predicate_thresholds')->updateOrInsert(
                ['tahun' => $baris['tahun'], 'nama_predikat' => $baris['nama_predikat']],
                ['skor_min' => $baris['skor_min'], 'skor_max' => $baris['skor_max']],
            );
        }
    }

    private function seedIndikator(): void
    {
        foreach ($this->indikator() as $baris) {
            DB::table('indicators')->updateOrInsert(
                ['kode' => $baris['kode']],
                [
                    'nama' => $baris['nama'],
                    'deskripsi' => $baris['deskripsi'],
                    'bobot' => $baris['bobot'],
                    'wajib' => $baris['wajib'],
                    'tipe_bukti' => $baris['tipe_bukti'],
                    'rentang_tahun' => $baris['rentang_tahun'],
                    'dalam_scope' => $baris['dalam_scope'],
                    'urutan' => $baris['urutan'],
                ],
            );
        }
    }

    private function seedTingkat(): void
    {
        $kodeKeId = DB::table('indicators')->pluck('id', 'kode');

        foreach ($this->tingkat() as $baris) {
            DB::table('indicator_tiers')->updateOrInsert(
                [
                    'indicator_id' => $kodeKeId[$baris['kode']],
                    'tahun' => $baris['tahun'],
                    'bintang' => $baris['bintang'],
                ],
                [
                    'label' => $baris['label'],
                    'deskripsi_bukti' => $baris['deskripsi_bukti'],
                ],
            );
        }
    }

    private function indikator(): array
    {
        return [
            [
                'kode' => 21,
                'nama' => 'Regulasi Inovasi Daerah',
                'deskripsi' => 'Regulasi yang menetapkan nama-nama inovasi daerah yang menjadi landasan operasional penerapan Inovasi Daerah. Perangkat daerah sesuai PP 18/2016: Setda, Setwan, Inspektorat, Dinas, Badan, dan Kecamatan.',
                'bobot' => 3,
                'wajib' => true,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 1,
            ],
            [
                'kode' => 22,
                'nama' => 'Ketersediaan SDM terhadap Inovasi Daerah',
                'deskripsi' => 'Jumlah SDM yang mengelola inovasi daerah (dihitung pada tahun terakhir penerapan) yang ditetapkan secara resmi melalui SK atau Surat Tugas oleh Kepala Daerah maupun Kepala OPD.',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 2,
            ],
            [
                'kode' => 23,
                'nama' => 'Dukungan Anggaran',
                'deskripsi' => 'Dukungan belanja APBD yang menunjang penerapan inovasi daerah pada tahapan penerapan (T-0 tahun berjalan, T-1, dan/atau T-2) dibuktikan dengan dokumen anggaran/DPA program dan kegiatan inovasi.',
                'bobot' => 2,
                'wajib' => true,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0_t1_t2',
                'dalam_scope' => true,
                'urutan' => 3,
            ],
            [
                'kode' => 24,
                'nama' => 'BIMTEK Inovasi',
                'deskripsi' => 'Peningkatan kapasitas dan kompetensi pelaksana inovasi daerah berupa bimtek, training, ToT, sharing, atau FGD yang dilaksanakan dalam 2 tahun terakhir.',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0_t1_t2',
                'dalam_scope' => true,
                'urutan' => 4,
            ],
            [
                'kode' => 25,
                'nama' => 'Integrasi Program & Kegiatan dalam RKPD',
                'deskripsi' => 'Inovasi Perangkat Daerah telah dituangkan ke dalam program dan kegiatan pembangunan daerah pada dokumen RKPD (tahun T-1, T-2, dan/atau T-0).',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0_t1_t2',
                'dalam_scope' => true,
                'urutan' => 5,
            ],
            [
                'kode' => 26,
                'nama' => 'Keterlibatan Aktor Inovasi',
                'deskripsi' => 'Keikutsertaan unsur stakeholder (Pemerintah, Pelaku Bisnis, Komunitas, Akademisi, Media Massa, dan/atau unsur masyarakat lainnya) dalam pelaksanaan inovasi pada 2 tahun terakhir (T-1 dan T-2).',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0_t1_t2',
                'dalam_scope' => true,
                'urutan' => 6,
            ],
            [
                'kode' => 27,
                'nama' => 'Pelaksana Inovasi Daerah',
                'deskripsi' => 'Penetapan tim/pelaksana inovasi daerah serta tingkatan pejabat yang menerbitkan surat keputusan penetapannya (Kepala Daerah atau Kepala Perangkat Daerah).',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 7,
            ],
            [
                'kode' => 28,
                'nama' => 'Jejaring Inovasi Daerah',
                'deskripsi' => 'Jumlah Perangkat Daerah (OPD) yang terlibat dalam penerapan inovasi daerah (dalam 2 tahun terakhir), dibuktikan melalui SK/ST tim pengelola penerapan inovasi.',
                'bobot' => 1,
                'wajib' => true,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0_t1_t2',
                'dalam_scope' => true,
                'urutan' => 8,
            ],
            [
                'kode' => 29,
                'nama' => 'Sosialisasi Inovasi Daerah',
                'deskripsi' => 'Penyebarluasan informasi dan/atau kebijakan inovasi daerah melalui dokumentasi kegiatan (spanduk), konten media sosial, atau pemberitaan media massa cetak/elektronik.',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'foto',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 9,
            ],
            [
                'kode' => 30,
                'nama' => 'Pedoman Teknis',
                'deskripsi' => 'Ketentuan dasar penggunaan inovasi daerah berupa buku petunjuk/manual book (cetak, elektronik, atau dapat diakses secara online / video tutorial).',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'pdf_atau_gambar',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 10,
            ],
            [
                'kode' => 31,
                'nama' => 'Kemudahan Informasi Layanan (Kuantitas Media)',
                'deskripsi' => 'Kemudahan mendapatkan informasi layanan melalui 4 metode: (1) Layanan Manual (tatap muka/buku tamu), (2) Hotline (email/telepon), (3) Media Sosial, dan (4) Layanan Online (web/mobile).',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'foto',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 11,
            ],
            [
                'kode' => 32,
                'nama' => 'Kemudahan Proses Inovasi yang Dihasilkan',
                'deskripsi' => 'Indikator kecepatan layanan inovasi yang diperoleh pengguna sejak pengajuan hingga layanan diterima, dibuktikan dengan SOP pelaksanaan inovasi yang memuat durasi waktu layanan.',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 12,
            ],
            [
                'kode' => 33,
                'nama' => 'Integrasi Layanan',
                'deskripsi' => 'Keterpaduan layanan inovasi (daring: portal/super apps/lintas unit; luring: integrasi program/kegiatan pada 1 unit organisasi atau lintas unit organisasi / lebih dari 1 urusan pemerintahan).',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'pdf_atau_gambar',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 13,
            ],
            [
                'kode' => 34,
                'nama' => 'Replikasi',
                'deskripsi' => 'Inovasi daerah telah direplikasi oleh pemerintah daerah lain, dibuktikan melalui dokumen PKS/MoU, surat pernyataan pemda pereplikasi, atau dokumen studi tiru/replikasi resmi.',
                'bobot' => 3,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 14,
            ],
            [
                'kode' => 35,
                'nama' => 'Alat Kerja (Penggunaan IT)',
                'deskripsi' => 'Penggunaan teknologi informasi dalam pelaksanaan inovasi: manual/non-elektronik, perangkat elektronik non-daring, atau sistem informasi online/daring (web, mobile, medsos, AI, IoT, super-app).',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'foto',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 15,
            ],
            [
                'kode' => 36,
                'nama' => 'Kemanfaatan Inovasi Daerah',
                'deskripsi' => 'Jumlah pengguna/penerima manfaat, persentase peningkatan unit/output, efisiensi belanja, peningkatan pendapatan daerah, atau jumlah produk inovasi yang dihasilkan pada tahun terakhir.',
                'bobot' => 3,
                'wajib' => true,
                'tipe_bukti' => 'pdf_atau_gambar',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 16,
            ],
            [
                'kode' => 37,
                'nama' => 'Kecepatan Penciptaan Inovasi Daerah',
                'deskripsi' => 'Satuan waktu yang digunakan untuk menciptakan inovasi daerah yang kompleks sejak tahap inisiasi/proposal hingga siap diterapkan (dalam satuan bulan).',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'pdf',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 17,
            ],
            [
                'kode' => 39,
                'nama' => 'Penyelesaian Layanan Pengaduan',
                'deskripsi' => 'Rasio pengaduan yang tertangani dalam tahun terakhir, meliputi keluhan, kritik konstruktif, saran, dan pengaduan lainnya terkait layanan inovasi disertai rekapitulasi persentase penyelesaian.',
                'bobot' => 1,
                'wajib' => false,
                'tipe_bukti' => 'pdf_atau_gambar',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 18,
            ],
            [
                'kode' => 41,
                'nama' => 'Monitoring & Evaluasi Inovasi Daerah',
                'deskripsi' => 'Kepuasan pelaksanaan penggunaan inovasi daerah melalui laporan monev internal Perangkat Daerah, Survei Kepuasan Masyarakat (SKM), atau laporan monev eksternal (penelitian/kajian/analisis).',
                'bobot' => 2,
                'wajib' => false,
                'tipe_bukti' => 'pdf_atau_gambar',
                'rentang_tahun' => 't0',
                'dalam_scope' => true,
                'urutan' => 19,
            ],
            [
                'kode' => 44,
                'nama' => 'Kualitas Inovasi Daerah (Video — di luar scope OCR)',
                'deskripsi' => 'Video penerapan inovasi daerah (MP4/MOV maks. 5 menit) yang memuat 5 unsur substansi: Latar Belakang, Penjaringan Ide, Pemilihan Ide, Manfaat, dan Dampak Inovasi.',
                'bobot' => 4,
                'wajib' => true,
                'tipe_bukti' => 'video',
                'rentang_tahun' => 't0',
                'dalam_scope' => false,
                'urutan' => 20,
            ],
        ];
    }

    private function tingkat(): array
    {
        return [
            // #21 Regulasi Inovasi Daerah (Bobot 3, Wajib, PDF)
            ['kode' => 21, 'tahun' => 2026, 'bintang' => 1, 'label' => 'SK Kepala Perangkat Daerah', 'deskripsi_bukti' => 'Salinan SK Kepala Perangkat Daerah (Setda, Setwan, Inspektorat, Dinas, Badan, Kecamatan sesuai PP 18/2016) beserta halaman yang memuat nama inovasi sah dan valid sesuai tahun penerapan.'],
            ['kode' => 21, 'tahun' => 2026, 'bintang' => 2, 'label' => 'SK Kepala Daerah', 'deskripsi_bukti' => 'Salinan Surat Keputusan Kepala Daerah (Wali Kota/Bupati/Gubernur) beserta halaman yang memuat nama inovasi sah dan valid sesuai tahun penerapan.'],
            ['kode' => 21, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Peraturan Daerah / Peraturan Kepala Daerah', 'deskripsi_bukti' => 'Salinan Perda atau Perkada (Perwali/Perbup/Pergub) beserta halaman yang memuat nama inovasi daerah secara sah dan valid sesuai tahun penerapan.'],

            // #22 Ketersediaan SDM terhadap Inovasi Daerah (Bobot 2, PDF)
            ['kode' => 22, 'tahun' => 2026, 'bintang' => 1, 'label' => '1 - 10 SDM pengelola inovasi', 'deskripsi_bukti' => 'SK atau Surat Tugas dari Kepala Daerah/Kepala OPD yang menetapkan daftar SDM pengelola inovasi berjumlah 1 sampai 10 orang (tahun terakhir).'],
            ['kode' => 22, 'tahun' => 2026, 'bintang' => 2, 'label' => '11 - 30 SDM pengelola inovasi', 'deskripsi_bukti' => 'SK atau Surat Tugas dari Kepala Daerah/Kepala OPD yang menetapkan daftar SDM pengelola inovasi berjumlah 11 sampai 30 orang (tahun terakhir).'],
            ['kode' => 22, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Lebih dari 30 SDM pengelola inovasi', 'deskripsi_bukti' => 'SK atau Surat Tugas dari Kepala Daerah/Kepala OPD yang menetapkan daftar SDM pengelola inovasi berjumlah lebih dari 30 orang (>30 orang, tahun terakhir).'],

            // #23 Dukungan Anggaran (Bobot 2, Wajib, PDF)
            ['kode' => 23, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Anggaran dialokasikan pada tahun T-0 saja', 'deskripsi_bukti' => 'Dokumen anggaran/DPA APBD program dan kegiatan inovasi hanya untuk tahun berjalan (T-0).'],
            ['kode' => 23, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Anggaran dialokasikan pada tahun T-1 atau T-2', 'deskripsi_bukti' => 'Dokumen anggaran/DPA APBD program dan kegiatan inovasi untuk tahun T-1 atau T-2 (1 atau 2 tahun sebelum T-0).'],
            ['kode' => 23, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Anggaran dialokasikan pada tahun T-0, T-1, dan T-2', 'deskripsi_bukti' => 'Dokumen anggaran/DPA APBD program dan kegiatan inovasi lengkap untuk tiga tahun berturut-turut: T-0, T-1, dan T-2.'],

            // #24 BIMTEK Inovasi (Bobot 1, PDF)
            ['kode' => 24, 'tahun' => 2026, 'bintang' => 1, 'label' => '1 kali kegiatan transfer pengetahuan', 'deskripsi_bukti' => 'SK kegiatan/surat tugas, daftar hadir, dan undangan untuk 1 kali kegiatan transfer pengetahuan (bimtek/sharing/FGD) dalam 2 tahun terakhir.'],
            ['kode' => 24, 'tahun' => 2026, 'bintang' => 2, 'label' => '2 kali kegiatan bimtek', 'deskripsi_bukti' => 'SK kegiatan/surat tugas, daftar hadir, dan undangan untuk 2 kali kegiatan bimtek dalam 2 tahun terakhir.'],
            ['kode' => 24, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Lebih dari 2 kali kegiatan bimtek', 'deskripsi_bukti' => 'SK kegiatan/surat tugas, daftar hadir, dan undangan untuk lebih dari 2 kali (≥3 kali) kegiatan bimtek/training/ToT dalam 2 tahun terakhir.'],

            // #25 Integrasi Program & Kegiatan dalam RKPD (Bobot 2, PDF)
            ['kode' => 25, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Tertuang dalam RKPD T-1 atau T-2', 'deskripsi_bukti' => 'Bab, bagian, dan halaman dokumen RKPD yang memuat program/kegiatan inovasi pada salah satu tahun (T-1 atau T-2).'],
            ['kode' => 25, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Tertuang dalam RKPD T-1 dan T-2', 'deskripsi_bukti' => 'Bab, bagian, dan halaman dokumen RKPD yang memuat program/kegiatan inovasi pada dua tahun (T-1 dan T-2).'],
            ['kode' => 25, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Tertuang dalam RKPD T-1, T-2, dan T-0', 'deskripsi_bukti' => 'Bab, bagian, dan halaman dokumen RKPD yang memuat program/kegiatan inovasi lengkap pada tiga tahun (T-1, T-2, dan T-0).'],

            // #26 Keterlibatan Aktor Inovasi (Bobot 1, PDF)
            ['kode' => 26, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Melibatkan 3 aktor inovasi', 'deskripsi_bukti' => 'SK Perangkat Daerah atau undangan rapat dalam 2 tahun terakhir (T-1 & T-2) yang membuktikan keterlibatan 3 unsur aktor/stakeholder inovasi.'],
            ['kode' => 26, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Melibatkan 4 aktor inovasi', 'deskripsi_bukti' => 'SK Perangkat Daerah atau undangan rapat dalam 2 tahun terakhir (T-1 & T-2) yang membuktikan keterlibatan 4 unsur aktor/stakeholder inovasi.'],
            ['kode' => 26, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Melibatkan ≥5 aktor inovasi', 'deskripsi_bukti' => 'SK Perangkat Daerah atau undangan rapat dalam 2 tahun terakhir (T-1 & T-2) yang membuktikan keterlibatan 5 atau lebih unsur aktor (Pemerintah, Bisnis, Komunitas, Akademisi, Media, dsb.).'],

            // #27 Pelaksana Inovasi Daerah (Bobot 1, PDF)
            ['kode' => 27, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Ada pelaksana tanpa SK Kepala OPD', 'deskripsi_bukti' => 'Ada dokumen/daftar pelaksana inovasi daerah namun belum ditetapkan dengan SK Kepala Perangkat Daerah.'],
            ['kode' => 27, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Ada pelaksana ditetapkan SK Kepala Perangkat Daerah', 'deskripsi_bukti' => 'SK penetapan pelaksana inovasi daerah yang ditandatangani oleh Kepala Perangkat Daerah (OPD).'],
            ['kode' => 27, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Ada pelaksana ditetapkan SK Kepala Daerah', 'deskripsi_bukti' => 'SK penetapan pelaksana inovasi daerah yang ditandatangani oleh Kepala Daerah (Wali Kota/Bupati/Gubernur).'],

            // #28 Jejaring Inovasi Daerah (Bobot 1, Wajib, PDF)
            ['kode' => 28, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Melibatkan 1 - 2 Perangkat Daerah', 'deskripsi_bukti' => 'SK/ST tim pengelola penerapan inovasi dalam 2 tahun terakhir yang melibatkan 1 sampai 2 Perangkat Daerah.'],
            ['kode' => 28, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Melibatkan 3 - 4 Perangkat Daerah', 'deskripsi_bukti' => 'SK/ST tim pengelola penerapan inovasi dalam 2 tahun terakhir yang melibatkan 3 sampai 4 Perangkat Daerah.'],
            ['kode' => 28, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Melibatkan ≥5 Perangkat Daerah', 'deskripsi_bukti' => 'SK/ST tim pengelola penerapan inovasi dalam 2 tahun terakhir yang melibatkan 5 atau lebih Perangkat Daerah.'],

            // #29 Sosialisasi Inovasi Daerah (Bobot 1, Foto)
            ['kode' => 29, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Foto kegiatan berlatar belakang spanduk', 'deskripsi_bukti' => 'Dokumentasi foto kegiatan sosialisasi inovasi berlatar belakang spanduk kegiatan inovasi (JPG/JPEG/PNG).'],
            ['kode' => 29, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Konten melalui media sosial', 'deskripsi_bukti' => 'Tangkapan layar (screenshot) publikasi konten sosialisasi inovasi melalui media sosial resmi (JPG/JPEG/PNG).'],
            ['kode' => 29, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Media berita (cetak / elektronik)', 'deskripsi_bukti' => 'Tangkapan layar/dokumentasi pemberitaan inovasi melalui media massa cetak atau media berita elektronik/daring (JPG/JPEG/PNG).'],

            // #30 Pedoman Teknis (Bobot 1, PDF atau Gambar)
            ['kode' => 30, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Buku manual / cetak', 'deskripsi_bukti' => 'Dokumen buku petunjuk/manual book inovasi berbentuk cetak atau manual.'],
            ['kode' => 30, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Buku bentuk elektronik', 'deskripsi_bukti' => 'Buku petunjuk/manual book inovasi dalam bentuk elektronik (PDF/e-book).'],
            ['kode' => 30, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Buku dapat diakses secara online / video tutorial', 'deskripsi_bukti' => 'Manual book yang dapat diakses secara online (tangkapan layar laman/tautan akses publik) atau video tutorial penggunaan inovasi.'],

            // #31 Kemudahan Informasi Layanan / Kuantitas Media (Bobot 1, Foto)
            ['kode' => 31, 'tahun' => 2026, 'bintang' => 1, 'label' => '1 dari 4 media informasi layanan', 'deskripsi_bukti' => 'Bukti 1 dari 4 metode layanan: manual (buku tamu/pertemuan), hotline (email/telp), media sosial, atau layanan online (web/mobile).'],
            ['kode' => 31, 'tahun' => 2026, 'bintang' => 2, 'label' => '2 dari 4 media informasi layanan', 'deskripsi_bukti' => 'Bukti 2 dari 4 metode layanan (manual, hotline email/telp, media sosial, layanan online web/mobile).'],
            ['kode' => 31, 'tahun' => 2026, 'bintang' => 3, 'label' => '≥3 dari 4 media informasi layanan', 'deskripsi_bukti' => 'Bukti 3 atau 4 dari 4 metode layanan (buku tamu/foto pertemuan, picscreen email/telp, picscreen medsos, picscreen aplikasi web/mobile).'],

            // #32 Kemudahan Proses Inovasi yang Dihasilkan (Bobot 2, PDF)
            ['kode' => 32, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Durasi layanan ≥6 hari', 'deskripsi_bukti' => 'SOP pelaksanaan inovasi daerah yang memuat durasi waktu layanan 6 hari atau lebih.'],
            ['kode' => 32, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Durasi layanan 2 - 5 hari', 'deskripsi_bukti' => 'SOP pelaksanaan inovasi daerah yang memuat durasi waktu layanan antara 2 hingga 5 hari.'],
            ['kode' => 32, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Durasi layanan 1 hari', 'deskripsi_bukti' => 'SOP pelaksanaan inovasi daerah yang memuat durasi waktu layanan selesai dalam 1 hari (atau kurang dari 1 hari).'],

            // #33 Integrasi Layanan (Bobot 2, PDF atau Gambar)
            ['kode' => 33, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Berjalan terpisah / mandiri', 'deskripsi_bukti' => 'Daring: layanan web/mobile berjalan terpisah; Luring: layanan inovasi berjalan mandiri/independen tanpa integrasi program lain.'],
            ['kode' => 33, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Terintegrasi 1 portal / 1 unit organisasi', 'deskripsi_bukti' => 'Daring: terintegrasi dalam 1 portal pada unit organisasi bersangkutan; Luring: terintegrasi program/kegiatan lain pada 1 unit organisasi (1 urusan pemerintahan).'],
            ['kode' => 33, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Terintegrasi dengan unit organisasi lain (lintas OPD)', 'deskripsi_bukti' => 'Daring: web/mobile terintegrasi dengan layanan unit organisasi lain (super apps/portal terpadu); Luring: terintegrasi program/kegiatan unit organisasi lain (>1 urusan pemerintahan).'],

            // #34 Replikasi (Bobot 3, PDF)
            ['kode' => 34, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Direplikasi 1 kali di daerah lain', 'deskripsi_bukti' => '1 dokumen PKS/MoU atau surat pernyataan dari pemerintah daerah lain yang mereplikasi inovasi.'],
            ['kode' => 34, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Direplikasi 2 kali di daerah lain berbeda', 'deskripsi_bukti' => '2 dokumen PKS/MoU atau surat pernyataan dari 2 pemerintah daerah berbeda yang mereplikasi inovasi.'],
            ['kode' => 34, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Direplikasi ≥3 kali di daerah lain berbeda', 'deskripsi_bukti' => '3 atau lebih dokumen PKS/MoU atau surat pernyataan dari pemerintah daerah berbeda yang mereplikasi inovasi.'],

            // #35 Alat Kerja (Bobot 2, Foto)
            ['kode' => 35, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Pelaksanaan kerja secara manual / non-elektronik', 'deskripsi_bukti' => 'Foto/dokumentasi alat kerja manual atau non-elektronik (tatap muka, jemput bola, noken, formulir fisik).'],
            ['kode' => 35, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Pelaksanaan kerja menggunakan perangkat elektronik', 'deskripsi_bukti' => 'Foto/dokumentasi alat kerja berbasis perangkat elektronik non-daring (mis. EDC, telepon, mesin antrian offline).'],
            ['kode' => 35, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Pelaksanaan kerja menggunakan sistem online / daring', 'deskripsi_bukti' => 'Screenshot/foto penggunaan sistem informasi online/daring (aplikasi web/mobile, media sosial, AI, IoT, atau super-app).'],

            // #36 Kemanfaatan Inovasi Daerah (Bobot 3, Wajib, PDF atau Gambar)
            ['kode' => 36, 'tahun' => 2026, 'bintang' => 1, 'label' => '1-100 pengguna / naik 5-20% / efisiensi 0,1-10% / pendapatan 0,1-49,99%', 'deskripsi_bukti' => 'Daftar penerima manfaat (PDF luring) atau screenshot pengguna (JPG/PNG daring): 1-100 pengguna, peningkatan unit 5-20%, efisiensi belanja 0,1-10%, peningkatan pendapatan 0,1-49,99%, atau 1-100 produk.'],
            ['kode' => 36, 'tahun' => 2026, 'bintang' => 2, 'label' => '101-200 pengguna / naik 20,1-50% / efisiensi 10,1-20% / pendapatan 50-99,99%', 'deskripsi_bukti' => 'Daftar penerima manfaat/rekapitulasi/laporan keuangan: 101-200 pengguna, peningkatan unit 20,1-50%, efisiensi belanja 10,1-20%, peningkatan pendapatan 50-99,99%, atau 101-200 produk.'],
            ['kode' => 36, 'tahun' => 2026, 'bintang' => 3, 'label' => '≥201 pengguna / naik >50% / efisiensi 20,1-30% / pendapatan ≥100%', 'deskripsi_bukti' => 'Daftar penerima manfaat/rekapitulasi/laporan keuangan: ≥201 pengguna, peningkatan unit >50%, efisiensi belanja 20,1-30% (atau lebih), peningkatan pendapatan ≥100%, atau ≥201 produk.'],

            // #37 Kecepatan Penciptaan Inovasi Daerah (Bobot 2, PDF)
            ['kode' => 37, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Inovasi diciptakan dalam waktu ≥9 bulan', 'deskripsi_bukti' => 'Dokumen/laporan/proposal yang memuat tahapan dan durasi penciptaan inovasi 9 bulan atau lebih.'],
            ['kode' => 37, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Inovasi diciptakan dalam waktu 5 - 8 bulan', 'deskripsi_bukti' => 'Dokumen/laporan/proposal yang memuat tahapan dan durasi penciptaan inovasi antara 5 hingga 8 bulan.'],
            ['kode' => 37, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Inovasi diciptakan dalam waktu 1 - 4 bulan', 'deskripsi_bukti' => 'Dokumen/laporan/proposal yang memuat tahapan dan durasi penciptaan inovasi antara 1 hingga 4 bulan.'],

            // #39 Penyelesaian Layanan Pengaduan (Bobot 1, PDF atau Gambar)
            ['kode' => 39, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Rasio penyelesaian ≤50% / tidak ada pengaduan', 'deskripsi_bukti' => 'Foto kegiatan/screenshot media pengaduan disertai rekapitulasi dan persentase rasio penyelesaian ≤50% atau belum terdapat pengaduan.'],
            ['kode' => 39, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Rasio penyelesaian 51% - 85%', 'deskripsi_bukti' => 'Foto kegiatan/screenshot media pengaduan disertai rekapitulasi jumlah pengaduan masuk dan tertangani dengan rasio 51% sampai 85%.'],
            ['kode' => 39, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Rasio penyelesaian ≥86%', 'deskripsi_bukti' => 'Foto kegiatan/screenshot media pengaduan disertai rekapitulasi jumlah pengaduan masuk dan tertangani dengan rasio ≥86% pada tahun terakhir.'],

            // #41 Monitoring & Evaluasi Inovasi Daerah (Bobot 2, PDF atau Gambar)
            ['kode' => 41, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Laporan monev internal Perangkat Daerah', 'deskripsi_bukti' => 'Laporan hasil monitoring dan evaluasi internal Perangkat Daerah atau screenshot testimoni pengguna.'],
            ['kode' => 41, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Hasil Survei Kepuasan Masyarakat (SKM)', 'deskripsi_bukti' => 'Dokumen hasil pengukuran Survei Kepuasan Masyarakat (SKM) terhadap layanan inovasi daerah.'],
            ['kode' => 41, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Laporan monev eksternal (penelitian / kajian)', 'deskripsi_bukti' => 'Laporan hasil penelitian, kajian, atau analisis dampak inovasi daerah yang dilakukan oleh pihak eksternal/independen.'],

            // #44 Kualitas Inovasi Daerah (Bobot 4, Wajib, Video — out of OCR scope)
            ['kode' => 44, 'tahun' => 2026, 'bintang' => 1, 'label' => 'Video memuat 1 - 2 unsur substansi', 'deskripsi_bukti' => 'Video penerapan inovasi (maks. 5 menit) memuat 1 sampai 2 dari 5 unsur (Latar Belakang, Penjaringan Ide, Pemilihan Ide, Manfaat, Dampak).'],
            ['kode' => 44, 'tahun' => 2026, 'bintang' => 2, 'label' => 'Video memuat 3 - 4 unsur substansi', 'deskripsi_bukti' => 'Video penerapan inovasi (maks. 5 menit) memuat 3 sampai 4 dari 5 unsur substansi.'],
            ['kode' => 44, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Video memuat lengkap 5 unsur substansi', 'deskripsi_bukti' => 'Video penerapan inovasi (maks. 5 menit) memuat lengkap 5 unsur: Latar Belakang, Penjaringan Ide, Pemilihan Ide, Manfaat, dan Dampak.'],
        ];
    }

    private function predikat(): array
    {
        return [
            ['tahun' => 2024, 'nama_predikat' => 'Tidak Dapat Dinilai', 'skor_min' => 0.00, 'skor_max' => 0.00],
            ['tahun' => 2024, 'nama_predikat' => 'Kurang Inovatif', 'skor_min' => 0.01, 'skor_max' => 34.99],
            ['tahun' => 2024, 'nama_predikat' => 'Inovatif', 'skor_min' => 35.00, 'skor_max' => 60.00],
            ['tahun' => 2024, 'nama_predikat' => 'Sangat Inovatif', 'skor_min' => 60.01, 'skor_max' => 111.00],
            ['tahun' => 2025, 'nama_predikat' => 'Tidak Dapat Dinilai', 'skor_min' => 0.00, 'skor_max' => 0.00],
            ['tahun' => 2025, 'nama_predikat' => 'Kurang Inovatif', 'skor_min' => 0.01, 'skor_max' => 40.00],
            ['tahun' => 2025, 'nama_predikat' => 'Inovatif', 'skor_min' => 40.01, 'skor_max' => 65.00],
            ['tahun' => 2025, 'nama_predikat' => 'Sangat Inovatif', 'skor_min' => 65.01, 'skor_max' => 111.00],
            ['tahun' => 2026, 'nama_predikat' => 'Tidak Dapat Dinilai', 'skor_min' => 0.00, 'skor_max' => 0.00],
            ['tahun' => 2026, 'nama_predikat' => 'Kurang Inovatif', 'skor_min' => 0.01, 'skor_max' => 40.00],
            ['tahun' => 2026, 'nama_predikat' => 'Inovatif', 'skor_min' => 40.01, 'skor_max' => 65.00],
            ['tahun' => 2026, 'nama_predikat' => 'Sangat Inovatif', 'skor_min' => 65.01, 'skor_max' => 111.00],
        ];
    }
}
