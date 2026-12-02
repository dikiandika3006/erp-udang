# ERP Udang

ERP untuk pabrik pengolahan udang beku. Dibangun dengan **Laravel 13 + Filament 5** (panel admin) dan **MySQL**.

## Modul (versi awal / MVP)

| Grup | Fitur |
|---|---|
| Master Data | Supplier/tambak, customer, produk (jenis × bentuk HOSO/HLSO/PD/PUD/PDTO × size × grade × cara beku × glazing × kemasan), jenis udang, bentuk, size, grade, gudang & cold storage, alur tahap proses (yield standar), standar susut |
| Pembelian | Purchase Order → Penerimaan & grading per size/grade → posting menjadi lot stok bahan baku |
| Produksi | Batch: pilih lot bahan baku, catat berat masuk/keluar per tahap (yield aktual vs standar), hasil + by-product, biaya tenaga kerja/overhead/kemasan → HPP per kg otomatis |
| Persediaan | Stok per lot (multi gudang, per size/grade, nilai stok), kartu stok, mutasi antar gudang, stok opname |
| Penjualan | Sales Order (multi mata uang) → Surat Jalan/DO (pilih lot, kontainer, segel) → stok berkurang |
| Laporan | Dashboard, yield & HPP produksi, pembelian bahan baku, pengiriman & penjualan |
| Pengaturan | Pengguna, peran & hak akses (Filament Shield) |

## Menjalankan di Laragon

```bash
composer install
cp .env.example .env    # set DB_DATABASE=erp_udang, APP_URL=http://erp-udang.test
php artisan key:generate
php artisan migrate --seed
```

Buka **http://erp-udang.test** (klik *Reload* di Laragon agar host `.test` terdaftar) atau **http://erp-udang.localhost**.

## Akun demo (password semua: `password`)

| Email | Peran |
|---|---|
| admin@erp-udang.test | super_admin (semua akses) |
| manajer@erp-udang.test | manajer (lihat semua) |
| pembelian@erp-udang.test | pembelian |
| produksi@erp-udang.test | produksi |
| gudang@erp-udang.test | gudang |
| penjualan@erp-udang.test | penjualan |
| qc@erp-udang.test | qc |

## Alur stok

Semua perubahan stok lewat `App\Services\PostingService` dan `StockService`, dan setiap gerakan tercatat di `stock_movements` (kartu stok). Dokumen yang sudah diposting tidak bisa diubah.

## Tes

```bash
php artisan test
```
