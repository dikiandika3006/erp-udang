<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Faq extends Page
{
    protected string $view = 'filament.pages.faq';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;
    protected static string|UnitEnum|null $navigationGroup = 'Bantuan';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'FAQ';
    protected static ?string $title = 'FAQ: Pertanyaan yang Sering Diajukan';
    protected static ?string $slug = 'faq';

    /** @return array<string, array<int, array{0: string, 1: string}>> */
    public function getFaqs(): array
    {
        return [
            'Umum' => [
                ['Bagaimana alur kerja utama di aplikasi ini?', 'Urutannya: <b>Purchase Order</b> → <b>Penerimaan & Grading</b> (posting = stok bahan baku masuk) → <b>Batch Produksi</b> (bahan baku dipakai, hasil masuk cold storage) → <b>Sales Order</b> → <b>Surat Jalan / DO</b> (posting = stok keluar). Semua gerakan stok tercatat di <b>Kartu Stok</b>.'],
                ['Apa arti status Draft, Diposting, dan Selesai?', '<b>Draft</b> masih bisa diubah atau dihapus. Setelah <b>Diposting</b> atau <b>Selesai</b>, dokumen sudah memengaruhi stok dan dikunci. Jika ada salah input, koreksi lewat dokumen baru (misalnya stok opname).'],
                ['Kenapa saya tidak melihat beberapa menu?', 'Menu mengikuti <b>peran</b> Anda (pembelian, produksi, gudang, penjualan, QC, manajer). Minta administrator menambah hak akses di <b>Pengaturan → Peran & Hak Akses</b>.'],
                ['Bagaimana cara mengganti password?', 'Klik avatar/inisial nama Anda di pojok kanan atas, pilih <b>Ganti Password</b>. Isi password lama, password baru, dan konfirmasinya, lalu simpan. Administrator juga bisa mereset password pengguna lain di <b>Pengaturan → Pengguna</b>.'],
                ['Apakah ada pencarian cepat?', 'Ya. Tekan <b>Ctrl + K</b> (atau ⌘K di Mac) untuk mencari dokumen dan data master dari halaman mana saja.'],
            ],
            'Master Data' => [
                ['Bagaimana cara membuat produk udang?', 'Buka <b>Master Data → Produk Udang</b>, pilih jenis udang, bentuk (HOSO/HLSO/PD/PUD/PDTO), size, grade, cara beku, glazing, dan kemasan. Jika nama dikosongkan, nama dibuat otomatis dari kombinasi tersebut.'],
                ['Apa beda Bahan Baku, Setengah Jadi, Barang Jadi, dan By-product?', '<b>Bahan Baku</b> dipakai di penerimaan dan input produksi. <b>Barang Jadi</b> adalah hasil produksi yang dijual. <b>Setengah Jadi</b> (WIP) bisa menjadi input produksi berikutnya. <b>By-product</b> (kepala, kulit, broken) dicatat sebagai hasil tetapi tidak menanggung HPP.'],
                ['Apa arti size seperti 21/25 atau 50/kg?', 'Size adalah jumlah ekor per satuan berat. <b>21/25</b> berarti 21–25 ekor per pound (lb), biasa untuk barang jadi. <b>50/kg</b> berarti sekitar 50 ekor per kilogram, biasa untuk bahan baku dari tambak.'],
            ],
            'Pembelian & Penerimaan' => [
                ['Bagaimana mencatat udang datang dari tambak?', 'Buka <b>Penerimaan & Grading</b> → Buat. Isi supplier, gudang (Chilling Room), timbang kotor, dan potongan es/keranjang, lalu isi <b>hasil grading per size & grade</b> beserta harganya. Klik <b>Posting ke Stok</b>: setiap baris grading menjadi satu <b>lot</b> bahan baku.'],
                ['Bisakah penerimaan diambil dari PO?', 'Bisa. Buka PO yang sudah disetujui lalu klik <b>Buat Penerimaan</b>; detail PO otomatis terisi. Status PO berubah menjadi <i>Diterima Sebagian</i> atau <i>Selesai</i> sesuai berat yang diterima.'],
            ],
            'Produksi, Yield & Susut' => [
                ['Apa itu yield dan susut?', '<b>Yield</b> = berat keluar ÷ berat masuk × 100%. <b>Susut</b> = 100% − yield. Contoh: 1.000 kg HOSO menjadi 650 kg HLSO berarti yield 65% dan susut 35% (kepala terbuang).'],
                ['Bagaimana yield standar sebuah batch dihitung?', 'Yield standar batch adalah hasil perkalian yield standar setiap tahap yang dicatat di batch. Contoh HLSO: Cuci 99% × Potong Kepala 65% × Sortir 99,5% × Beku 98,5% ≈ 63%. Untuk produk HLSO, hapus tahap <i>Kupas</i> dan <i>Soaking</i> dari batch agar standarnya sesuai.'],
                ['Bagaimana yield aktual dihitung?', 'Yield aktual = total berat <b>hasil utama</b> (bukan by-product) ÷ total berat bahan baku yang dipakai. Di laporan, selisih hijau berarti lebih baik dari standar dan merah berarti di bawah standar.'],
                ['Bagaimana HPP per kg dihitung?', 'HPP/kg = (nilai bahan baku dari lot yang dipakai + biaya tenaga kerja + overhead + kemasan) ÷ total berat hasil utama. By-product diberi biaya 0. HPP menjadi harga pokok lot barang jadi yang masuk ke stok.'],
                ['Kapan stok berubah saat produksi?', 'Hanya saat tombol <b>Selesaikan Batch</b> diklik. Bahan baku dikurangi dari lotnya dan hasil produksi masuk sebagai lot baru (FG…) di gudang hasil. Jika stok lot tidak cukup, proses ditolak.'],
                ['Di mana mengatur standar susut?', 'Di <b>Master Data → Alur Proses Produksi</b> (yield standar per tahap) dan <b>Standar Susut / Yield</b> (per perubahan bentuk, misalnya HOSO → HLSO 65%).'],
            ],
            'Stok & Gudang' => [
                ['Apa itu lot?', 'Lot adalah kelompok stok dengan asal yang sama (satu baris grading penerimaan atau satu hasil produksi). Lot memudahkan penelusuran (traceability) dan perhitungan biaya.'],
                ['Bagaimana memindahkan stok ke cold storage lain?', 'Gunakan <b>Mutasi Antar Gudang</b>: pilih gudang asal dan tujuan, pilih lot dan beratnya, lalu <b>Posting Mutasi</b>. Nomor lot tetap sama di gudang tujuan.'],
                ['Bagaimana melakukan stok opname?', 'Buka <b>Stok Opname</b> → Buat, pilih gudang (semua lot terisi otomatis), isi berat <b>fisik</b>, lalu <b>Posting Penyesuaian</b>. Selisih tercatat di kartu stok sebagai "Penyesuaian Opname".'],
                ['Bagaimana melihat riwayat satu lot?', 'Di <b>Stok per Lot</b>, klik <b>Kartu Stok</b> pada baris lot tersebut untuk melihat semua gerakan masuk dan keluar.'],
            ],
            'Penjualan & Pengiriman' => [
                ['Bagaimana alur penjualan ekspor?', 'Buat <b>Sales Order</b> (mata uang dan kurs bisa USD), klik <b>Konfirmasi SO</b>, lalu <b>Buat Surat Jalan</b>. Pilih lot (disarankan yang tertua dulu / FIFO), isi nomor kontainer dan segel, lalu <b>Posting Pengiriman</b>.'],
                ['Apakah sudah ada invoice dan piutang?', 'Belum. Modul invoice, hutang-piutang, dan akuntansi direncanakan untuk tahap berikutnya.'],
            ],
        ];
    }
}
