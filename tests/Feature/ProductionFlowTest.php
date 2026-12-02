<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductionBatchResource\Pages\CreateProductionBatch;
use App\Filament\Resources\ProductionBatchResource\Pages\ViewProductionBatch;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_create_and_complete_batch_via_form(): void
    {
        $this->actingAs(User::where('email', 'produksi@erp-udang.test')->first());

        $lot = StockLot::whereHas('product', fn ($q) => $q->where('category', 'bahan_baku'))->where('qty_kg', '>=', 100)->first();
        $fg = Product::where('code', 'FG-HLSO-3140-A')->first();
        $before = (float) $lot->qty_kg;

        Livewire::test(CreateProductionBatch::class)
            ->fillForm([
                'target_product_id' => $fg->id,
                'inputs' => [['stock_lot_id' => $lot->id, 'qty_kg' => 100]],
                'outputs' => [['product_id' => $fg->id, 'shrimp_size_id' => $fg->shrimp_size_id, 'grade_id' => $fg->grade_id, 'qty_kg' => 63, 'cartons' => 6, 'is_byproduct' => false]],
                'labor_cost' => 250000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $batch = ProductionBatch::latest('id')->first();
        $this->assertSame(7, $batch->stages()->count(), 'tahap default dari master');

        Livewire::test(ViewProductionBatch::class, ['record' => $batch->getRouteKey()])
            ->callAction('complete')
            ->assertNotified();

        $batch->refresh();
        $this->assertSame('selesai', $batch->status);
        $this->assertEqualsWithDelta(63.0, (float) $batch->yield_percent, 0.01);
        $this->assertEqualsWithDelta($before - 100, (float) $lot->fresh()->qty_kg, 0.001);
        $this->assertGreaterThan(0, (float) $batch->hpp_per_kg);
        $this->assertSame(63.0, (float) StockLot::find($batch->outputs()->first()->stock_lot_id)->qty_kg);
    }

    public function test_cannot_use_more_than_available_stock(): void
    {
        $this->actingAs(User::where('email', 'admin@erp-udang.test')->first());
        $lot = StockLot::where('qty_kg', '>', 0)->first();
        $fg = Product::where('category', 'barang_jadi')->first();

        $batch = ProductionBatch::create(['number' => 'PRD-TEST-0001', 'date' => now(), 'output_warehouse_id' => $lot->warehouse_id]);
        $batch->inputs()->create(['stock_lot_id' => $lot->id, 'qty_kg' => (float) $lot->qty_kg + 50]);
        $batch->outputs()->create(['product_id' => $fg->id, 'qty_kg' => 10]);

        Livewire::test(ViewProductionBatch::class, ['record' => $batch->getRouteKey()])->callAction('complete');

        $this->assertSame('draft', $batch->fresh()->status);
    }
}
