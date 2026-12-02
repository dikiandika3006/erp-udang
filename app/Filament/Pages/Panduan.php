<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Panduan extends Page
{
    protected string $view = 'filament.pages.panduan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected static string|UnitEnum|null $navigationGroup = 'Bantuan';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Buku Panduan';
    protected static ?string $title = 'Buku Panduan Pengguna';
    protected static ?string $slug = 'panduan';

    /**
     * Bab panduan: [judul, ikon, pengantar, langkah[], tips[]]
     */
    public function getChapters(): array
    {
        return [
            ['1. Memulai', 'heroicon-o-rocket-launch',
                'Masuk ke aplikasi memakai email dan password yang diberikan administrator. Menu di sisi kiri menyesuaikan peran Anda.',
                [
                    'Buka alamat aplikasi (misalnya <b>http://erp-udang.test</b>) lalu masuk dengan email dan password.',
                    'Segera ganti password: klik inisial nama di kanan atas → <b>Ganti Password</b>.',
                    'Halaman <b>Dasbor</b> menampilkan stok bahan baku, stok barang jadi, penerimaan dan produksi 30 hari, grafik yield, dan batch terbaru.',
                    'Gunakan <b>Ctrl + K</b> untuk mencari cepat, dan tombol bulan/matahari di menu profil untuk mode gelap/terang.',
                ],
                ['Dokumen berstatus <b>Draft</b> masih bisa diubah; setelah diposting dokumen dikunci.']],

            ['2. Menyiapkan Master Data', 'heroicon-o-circle-stack',
                'Lakukan sekali di awal (biasanya oleh admin / QC) sebelum transaksi berjalan.',
                [
                    '<b>Jenis Udang</b>: Vannamei, Windu, dll.',
                    '<b>Bentuk Produk</b>: HOSO, HLSO, PD, PUD, PDTO, By-product.',
                    '<b>Size Udang</b>: size bahan baku (ekor/kg, misalnya 50/kg) dan size barang jadi (ekor/lb, misalnya 21/25).',
                    '<b>Grade Mutu</b>: A, B, C, Broken beserta kriterianya.',
                    '<b>Gudang & Cold Storage</b>: Chilling Room bahan baku, area proses, cold storage, gudang kemasan.',
                    '<b>Produk Udang</b>: kombinasi jenis × bentuk × size × grade × cara beku × glazing × kemasan, dengan kategori Bahan Baku / Setengah Jadi / Barang Jadi / By-product.',
                    '<b>Alur Proses Produksi</b>: urutan tahap dan yield standar tiap tahap.',
                    '<b>Standar Susut / Yield</b>: yield standar per perubahan bentuk (HOSO → HLSO, HLSO → PD, dst.).',
                    '<b>Supplier / Tambak</b> dan <b>Customer</b>.',
                ],
                ['Atur ulang urutan size dan tahap proses dengan menyeret baris di tabelnya.']],

            ['3. Pembelian Bahan Baku', 'heroicon-o-inbox-arrow-down',
                'Mencatat pesanan ke tambak dan penerimaan udang beserta hasil grading.',
                [
                    '<b>Pembelian → Purchase Order</b> → Buat: pilih supplier, isi produk bahan baku, size, berat, dan harga per kg. Simpan.',
                    'Buka PO lalu klik <b>Setujui PO</b>.',
                    'Saat udang datang, klik <b>Buat Penerimaan</b> di PO (atau buat langsung di <b>Penerimaan & Grading</b> tanpa PO).',
                    'Isi no. kendaraan, suhu kedatangan, timbang kotor, dan potongan es/keranjang.',
                    'Isi <b>Hasil Grading</b>: satu baris per kombinasi size & grade dengan berat netto dan harga.',
                    'Klik <b>Posting ke Stok</b>. Setiap baris menjadi lot bahan baku (nomor RM…) di Chilling Room.',
                ],
                ['Status PO otomatis berubah menjadi <i>Diterima Sebagian</i> atau <i>Selesai</i>.']],

            ['4. Produksi', 'heroicon-o-cog-6-tooth',
                'Mengubah bahan baku menjadi barang jadi sambil memantau yield, susut, dan HPP.',
                [
                    '<b>Produksi → Batch Produksi</b> → Buat. Isi tanggal, target produk, gudang hasil (cold storage), shift, dan supervisor.',
                    'Tab <b>1. Bahan Baku</b>: pilih lot bahan baku dan berat yang dipakai.',
                    'Tab <b>2. Alur Proses & Susut</b>: tahap terisi otomatis dari master. Isi berat masuk dan keluar tiap tahap; yield aktual dihitung otomatis. Hapus tahap yang tidak dipakai (misalnya Kupas untuk HLSO).',
                    'Tab <b>3. Hasil Produksi</b>: isi produk hasil, size, grade, berat, dan jumlah karton. Tandai <b>By-product</b> untuk kepala/kulit/broken.',
                    'Tab <b>4. Biaya Produksi</b>: isi biaya tenaga kerja, overhead, dan kemasan.',
                    'Klik <b>Mulai Proses</b> saat produksi berjalan, lalu <b>Selesaikan Batch</b> ketika selesai.',
                    'Sistem mengurangi lot bahan baku, membuat lot barang jadi (FG…), dan menghitung <b>yield aktual vs standar</b> serta <b>HPP per kg</b>.',
                ],
                ['HPP/kg = (nilai bahan baku + tenaga kerja + overhead + kemasan) ÷ berat hasil utama.', 'Pantau hasil di <b>Laporan → Yield & HPP Produksi</b>.']],

            ['5. Persediaan', 'heroicon-o-archive-box',
                'Memantau dan mengendalikan stok per lot di setiap gudang.',
                [
                    '<b>Stok per Lot</b>: daftar saldo per lot. Gunakan <b>Kelompokkan berdasarkan</b> (produk, gudang, size, grade) untuk total per kelompok.',
                    '<b>Kartu Stok</b>: riwayat semua gerakan stok; saring per lot, produk, gudang, jenis, atau periode.',
                    '<b>Mutasi Antar Gudang</b>: pilih gudang asal/tujuan dan lot, lalu <b>Posting Mutasi</b>.',
                    '<b>Stok Opname</b>: pilih gudang (lot terisi otomatis), isi berat fisik, lalu <b>Posting Penyesuaian</b>.',
                ],
                ['Lakukan opname rutin di Chilling Room karena bahan baku segar cepat menyusut.']],

            ['6. Penjualan & Pengiriman', 'heroicon-o-truck',
                'Mencatat pesanan customer dan pengeluaran barang dari cold storage.',
                [
                    '<b>Penjualan → Sales Order</b> → Buat: pilih customer (mata uang mengikuti customer), isi kurs, produk, berat, karton, dan harga.',
                    'Klik <b>Konfirmasi SO</b>, lalu <b>Buat Surat Jalan</b>.',
                    'Di surat jalan, pilih gudang asal, lalu untuk tiap item SO pilih <b>lot</b> (disarankan lot tertua / FIFO).',
                    'Isi kendaraan, sopir, no. kontainer, dan no. segel.',
                    'Klik <b>Posting Pengiriman</b>. Stok berkurang dan status SO diperbarui.',
                ],
                []],

            ['7. Laporan', 'heroicon-o-chart-bar',
                'Semua laporan bisa difilter per periode dan disusun ulang per kolom.',
                [
                    '<b>Yield & HPP Produksi</b>: input, output, susut, yield aktual vs standar, total biaya, dan HPP per batch.',
                    '<b>Pembelian Bahan Baku</b>: penerimaan per supplier, size, dan grade beserta nilainya.',
                    '<b>Pengiriman & Penjualan</b>: barang terkirim per customer dan produk, HPP, dan nilai jual (IDR).',
                ],
                []],

            ['8. Pengguna & Hak Akses (Administrator)', 'heroicon-o-shield-check',
                'Mengatur siapa boleh melakukan apa.',
                [
                    '<b>Pengaturan → Pengguna</b>: tambah pengguna, pilih peran, aktif/nonaktifkan, atau reset password.',
                    '<b>Pengaturan → Peran & Hak Akses</b>: centang hak lihat/buat/ubah/hapus per menu untuk setiap peran.',
                    'Peran bawaan: super_admin, manajer, pembelian, produksi, gudang, penjualan, qc.',
                ],
                ['Pengguna nonaktif tidak bisa masuk walaupun password-nya benar.']],
        ];
    }
}
