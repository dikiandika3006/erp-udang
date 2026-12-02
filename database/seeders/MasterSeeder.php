<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\ProcessStage;
use App\Models\Product;
use App\Models\ProductForm;
use App\Models\ShrimpSize;
use App\Models\ShrimpSpecies;
use App\Models\ShrinkageStandard;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $species = [];
        foreach ([['VN', 'Vannamei', 'Litopenaeus vannamei'], ['BT', 'Windu (Black Tiger)', 'Penaeus monodon']] as [$c, $n, $l]) {
            $species[$c] = ShrimpSpecies::updateOrCreate(['code' => $c], ['name' => $n, 'latin_name' => $l]);
        }

        $forms = [];
        foreach ([
            ['HOSO', 'Head On Shell On', 'Utuh dengan kepala & kulit'],
            ['HLSO', 'Headless Shell On', 'Tanpa kepala, kulit utuh'],
            ['PD', 'Peeled Deveined', 'Kupas, buang usus, tanpa ekor'],
            ['PUD', 'Peeled Undeveined', 'Kupas tanpa buang usus'],
            ['PDTO', 'Peeled Deveined Tail On', 'Kupas, buang usus, ekor disisakan'],
            ['BP', 'By-product', 'Kepala, kulit, broken'],
        ] as $i => [$c, $n, $d]) {
            $forms[$c] = ProductForm::updateOrCreate(['code' => $c], ['name' => $n, 'description' => $d, 'sort_order' => $i + 1]);
        }

        $sizes = [];
        $order = 0;
        foreach (['30/kg' => [26, 30, 'kg'], '40/kg' => [36, 40, 'kg'], '50/kg' => [46, 50, 'kg'], '60/kg' => [56, 60, 'kg'], '70/kg' => [66, 70, 'kg'], '80/kg' => [76, 80, 'kg'], '100/kg' => [91, 100, 'kg']] as $code => [$min, $max, $u]) {
            $sizes[$code] = ShrimpSize::updateOrCreate(['code' => $code], ['min_count' => $min, 'max_count' => $max, 'unit' => $u, 'sort_order' => ++$order]);
        }
        foreach (['13/15', '16/20', '21/25', '26/30', '31/40', '41/50', '51/60', '61/70', '71/90', '91/120'] as $code) {
            [$min, $max] = explode('/', $code);
            $sizes[$code] = ShrimpSize::updateOrCreate(['code' => $code], ['min_count' => $min, 'max_count' => $max, 'unit' => 'lb', 'sort_order' => ++$order]);
        }

        $grades = [];
        foreach ([
            ['A', 'Grade A', 'Segar, utuh, warna cerah, tanpa cacat'],
            ['B', 'Grade B', 'Sedikit cacat fisik (kaki patah, black spot ringan)'],
            ['C', 'Grade C', 'Cacat lebih banyak, lembek/soft shell'],
            ['BS', 'Broken', 'Pecah / patah'],
        ] as [$c, $n, $d]) {
            $grades[$c] = Grade::updateOrCreate(['code' => $c], ['name' => $n, 'description' => $d]);
        }

        foreach ([
            ['CHL', 'Chilling Room Bahan Baku', 'bahan_baku', 0, 20000],
            ['PRS', 'Area Proses', 'proses', 10, 10000],
            ['CS1', 'Cold Storage 1', 'cold_storage', -22, 150000],
            ['CS2', 'Cold Storage 2', 'cold_storage', -22, 100000],
            ['PKG', 'Gudang Kemasan', 'kemasan', null, null],
        ] as [$c, $n, $t, $temp, $cap]) {
            Warehouse::updateOrCreate(['code' => $c], ['name' => $n, 'type' => $t, 'temperature_c' => $temp, 'capacity_kg' => $cap, 'location' => 'Pabrik Utama']);
        }

        foreach ([
            ['CUCI', 'Penerimaan & Pencucian', 99.0, 'Cuci dengan air es + klorin 50 ppm'],
            ['POTONG', 'Potong Kepala (Deheading)', 65.0, 'HOSO → HLSO'],
            ['SORTIR', 'Sortasi Size & Grade', 99.5, 'Sortir manual / mesin grader'],
            ['KUPAS', 'Kupas & Buang Usus', 84.0, 'HLSO → PD/PUD/PDTO (hapus tahap ini untuk produk HLSO)'],
            ['SOAK', 'Perendaman (Soaking)', 103.0, 'Larutan STPP/garam — berat naik'],
            ['BEKU', 'Pembekuan (ABF/IQF/CPF)', 98.5, 'Susut dehidrasi saat pembekuan'],
            ['KEMAS', 'Glazing & Pengemasan', 100.0, 'Berat bersih (net) tanpa glazing'],
        ] as $i => [$c, $n, $y, $d]) {
            ProcessStage::updateOrCreate(['code' => $c], ['name' => $n, 'standard_yield_percent' => $y, 'description' => $d, 'sort_order' => $i + 1]);
        }

        foreach ([
            ['HOSO', 'HLSO', 65.0], ['HLSO', 'PD', 82.0], ['HLSO', 'PUD', 84.0], ['HLSO', 'PDTO', 86.0],
            ['HOSO', 'PD', 53.0], ['HOSO', 'PUD', 54.5], ['HOSO', 'PDTO', 56.0],
        ] as [$f, $t, $y]) {
            ShrinkageStandard::updateOrCreate(
                ['shrimp_species_id' => $species['VN']->id, 'from_form_id' => $forms[$f]->id, 'to_form_id' => $forms[$t]->id, 'shrimp_size_id' => null],
                ['standard_yield_percent' => $y, 'tolerance_percent' => 1.5]
            );
        }
        ShrinkageStandard::updateOrCreate(
            ['shrimp_species_id' => $species['BT']->id, 'from_form_id' => $forms['HOSO']->id, 'to_form_id' => $forms['HLSO']->id, 'shrimp_size_id' => null],
            ['standard_yield_percent' => 67.0, 'tolerance_percent' => 1.5]
        );

        // Produk
        $p = function (string $code, string $cat, string $sp, string $form, ?string $size, ?string $grade, ?string $freeze, float $glaze = 0, ?string $pack = null, ?float $net = null, ?float $price = null) use ($species, $forms, $sizes, $grades) {
            return Product::updateOrCreate(['code' => $code], [
                'name' => null,
                'category' => $cat,
                'shrimp_species_id' => $species[$sp]->id,
                'product_form_id' => $forms[$form]->id,
                'shrimp_size_id' => $size ? $sizes[$size]->id : null,
                'grade_id' => $grade ? $grades[$grade]->id : null,
                'freezing_method' => $freeze,
                'glazing_percent' => $glaze,
                'packaging' => $pack,
                'net_weight_per_carton' => $net,
                'selling_price' => $price,
            ]);
        };
        $p('RM-VN-HOSO', 'bahan_baku', 'VN', 'HOSO', null, null, 'fresh');
        $p('RM-BT-HOSO', 'bahan_baku', 'BT', 'HOSO', null, null, 'fresh');
        $p('WIP-VN-HLSO', 'wip', 'VN', 'HLSO', null, null, 'fresh');
        $p('FG-HLSO-2125-A', 'barang_jadi', 'VN', 'HLSO', '21/25', 'A', 'block', 0, '6 x 1,8 kg', 10.8, 125000);
        $p('FG-HLSO-2630-A', 'barang_jadi', 'VN', 'HLSO', '26/30', 'A', 'block', 0, '6 x 1,8 kg', 10.8, 115000);
        $p('FG-HLSO-3140-A', 'barang_jadi', 'VN', 'HLSO', '31/40', 'A', 'block', 0, '6 x 1,8 kg', 10.8, 105000);
        $p('FG-PD-3140-A', 'barang_jadi', 'VN', 'PD', '31/40', 'A', 'iqf', 10, '10 x 1 kg', 10, 140000);
        $p('FG-PD-4150-A', 'barang_jadi', 'VN', 'PD', '41/50', 'A', 'iqf', 10, '10 x 1 kg', 10, 130000);
        $p('FG-PUD-5160-A', 'barang_jadi', 'VN', 'PUD', '51/60', 'A', 'iqf', 15, '10 x 1 kg', 10, 115000);
        $p('FG-PUD-6170-B', 'barang_jadi', 'VN', 'PUD', '61/70', 'B', 'semi_iqf', 15, '10 x 1 kg', 10, 100000);
        $p('FG-PDTO-2630-A', 'barang_jadi', 'VN', 'PDTO', '26/30', 'A', 'iqf', 10, '10 x 1 kg', 10, 155000);
        $p('FG-BT-HLSO-1620-A', 'barang_jadi', 'BT', 'HLSO', '16/20', 'A', 'block', 0, '6 x 2 kg', 12, 185000);
        Product::updateOrCreate(['code' => 'BP-KEPALA'], ['name' => 'Kepala Udang (by-product)', 'category' => 'by_product', 'shrimp_species_id' => $species['VN']->id, 'product_form_id' => $forms['BP']->id, 'freezing_method' => 'fresh', 'selling_price' => 3000]);
        Product::updateOrCreate(['code' => 'BP-KULIT'], ['name' => 'Kulit Udang (by-product)', 'category' => 'by_product', 'shrimp_species_id' => $species['VN']->id, 'product_form_id' => $forms['BP']->id, 'freezing_method' => 'fresh', 'selling_price' => 2000]);
        Product::updateOrCreate(['code' => 'BP-BROKEN'], ['name' => 'Udang Broken Beku', 'category' => 'by_product', 'shrimp_species_id' => $species['VN']->id, 'product_form_id' => $forms['BP']->id, 'grade_id' => $grades['BS']->id, 'freezing_method' => 'block', 'selling_price' => 45000]);

        // Supplier & customer
        foreach ([
            ['SUP-001', 'Tambak Sumber Rejeki', 'tambak', 'H. Darmaji', 'Banyuwangi', 'CBIB', 12.5],
            ['SUP-002', 'CV Windu Lestari', 'tambak', 'Ibu Suwarni', 'Situbondo', 'BAP 2*', 25],
            ['SUP-003', 'UD Bahari Pengepul', 'pengepul', 'Pak Rahmat', 'Pasuruan', null, null],
            ['SUP-004', 'Tambak Intensif Nusa', 'tambak', 'Andi Wijaya', 'Lampung Selatan', 'ASC', 40],
        ] as [$c, $n, $t, $o, $city, $cert, $ha]) {
            Supplier::updateOrCreate(['code' => $c], ['name' => $n, 'type' => $t, 'owner_name' => $o, 'city' => $city, 'certification' => $cert, 'pond_area_ha' => $ha, 'phone' => '08' . random_int(1111111111, 9999999999)]);
        }
        foreach ([
            ['CUS-001', 'Pacific Seafood Trading LLC', 'ekspor', 'Amerika Serikat', 'USD', 30],
            ['CUS-002', 'Nippon Ebi Co., Ltd.', 'ekspor', 'Jepang', 'USD', 45],
            ['CUS-003', 'PT Segar Laut Retail', 'lokal', 'Indonesia', 'IDR', 14],
        ] as [$c, $n, $t, $country, $cur, $term]) {
            Customer::updateOrCreate(['code' => $c], ['name' => $n, 'type' => $t, 'country' => $country, 'currency' => $cur, 'payment_term_days' => $term]);
        }
    }
}
