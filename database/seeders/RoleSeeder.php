<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // pastikan permission Shield sudah dibuat
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $crud = fn (array $models) => collect($models)->flatMap(fn ($m) => ["ViewAny:$m", "View:$m", "Create:$m", "Update:$m", "Delete:$m", "DeleteAny:$m"])->all();
        $view = fn (array $models) => collect($models)->flatMap(fn ($m) => ["ViewAny:$m", "View:$m"])->all();
        $widgets = ['View:OverviewStats', 'View:ProductionYieldChart', 'View:StockByWarehouseChart', 'View:LatestBatches'];
        $masters = ['Supplier', 'Customer', 'Product', 'ShrimpSpecies', 'ProductForm', 'ShrimpSize', 'Grade', 'Warehouse', 'ProcessStage', 'ShrinkageStandard'];

        $roles = [
            'super_admin' => Permission::pluck('name')->all(),
            'manajer' => array_merge(
                Permission::where('name', 'like', 'View%')->where('name', 'not like', '%:Role')->where('name', 'not like', '%:User')->pluck('name')->all(),
            ),
            'pembelian' => array_merge(
                $crud(['Supplier', 'PurchaseOrder', 'GoodsReceipt']),
                $view(['Product', 'ShrimpSize', 'Grade', 'Warehouse', 'StockLot', 'StockMovement']),
                ['View:LaporanPembelian'], $widgets,
            ),
            'produksi' => array_merge(
                $crud(['ProductionBatch']),
                $view(['Product', 'ShrimpSize', 'Grade', 'Warehouse', 'ProcessStage', 'ShrinkageStandard', 'StockLot', 'StockMovement']),
                ['View:LaporanProduksi'], $widgets,
            ),
            'gudang' => array_merge(
                $crud(['StockTransfer', 'StockOpname', 'DeliveryOrder']),
                $view(['Product', 'Warehouse', 'StockLot', 'StockMovement', 'GoodsReceipt', 'SalesOrder', 'Customer']),
                $widgets,
            ),
            'penjualan' => array_merge(
                $crud(['Customer', 'SalesOrder', 'DeliveryOrder']),
                $view(['Product', 'Warehouse', 'StockLot']),
                ['View:LaporanPenjualan'], $widgets,
            ),
            'qc' => array_merge(
                $crud(['ShrinkageStandard', 'ProcessStage', 'Grade', 'ShrimpSize']),
                $view(['GoodsReceipt', 'ProductionBatch', 'StockLot', 'Product']),
                ['View:LaporanProduksi'], $widgets,
            ),
        ];

        foreach ($roles as $name => $perms) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions(Permission::whereIn('name', $perms)->get());
        }
        Role::firstOrCreate(['name' => 'panel_user', 'guard_name' => 'web']);

        $users = [
            ['Administrator', 'admin@erp-udang.test', 'super_admin'],
            ['Budi Manajer', 'manajer@erp-udang.test', 'manajer'],
            ['Sari Pembelian', 'pembelian@erp-udang.test', 'pembelian'],
            ['Agus Produksi', 'produksi@erp-udang.test', 'produksi'],
            ['Rina Gudang', 'gudang@erp-udang.test', 'gudang'],
            ['Dewi Penjualan', 'penjualan@erp-udang.test', 'penjualan'],
            ['Hendra QC', 'qc@erp-udang.test', 'qc'],
        ];
        foreach ($users as [$name, $email, $role]) {
            $u = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'is_active' => true]);
            $u->syncRoles([$role]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
