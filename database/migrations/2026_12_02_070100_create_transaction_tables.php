<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ===== STOK =====
        Schema::create('stock_lots', function (Blueprint $table) {
            $table->id();
            $table->string('lot_number');
            $table->foreignId('product_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->foreignId('shrimp_size_id')->nullable()->constrained('shrimp_sizes');
            $table->foreignId('grade_id')->nullable()->constrained('grades');
            $table->decimal('initial_qty_kg', 14, 3)->default(0);
            $table->decimal('qty_kg', 14, 3)->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->date('lot_date');
            $table->date('expiry_date')->nullable();
            $table->nullableMorphs('source');
            $table->timestamps();
            $table->unique(['lot_number', 'warehouse_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('stock_lot_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('type'); // penerimaan, produksi_masuk, produksi_keluar, mutasi_masuk, mutasi_keluar, opname, pengiriman
            $table->decimal('qty_kg', 14, 3); // + masuk, - keluar
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->nullableMorphs('reference');
            $table->string('reference_number')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
            $table->index(['date', 'type']);
        });

        // ===== PEMBELIAN =====
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('supplier_id')->constrained();
            $table->date('expected_date')->nullable();
            $table->string('status')->default('draft'); // draft, disetujui, sebagian, selesai, batal
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('shrimp_size_id')->nullable()->constrained('shrimp_sizes');
            $table->decimal('qty_kg', 14, 3);
            $table->decimal('price_per_kg', 15, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('purchase_order_id')->nullable()->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('vehicle_no')->nullable();
            $table->decimal('gross_weight_kg', 14, 3)->nullable(); // timbang kotor
            $table->decimal('deduction_kg', 14, 3)->default(0);   // potongan es/keranjang
            $table->decimal('arrival_temperature_c', 5, 1)->nullable();
            $table->string('status')->default('draft'); // draft, diposting
            $table->decimal('total_qty_kg', 14, 3)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('shrimp_size_id')->nullable()->constrained('shrimp_sizes');
            $table->foreignId('grade_id')->nullable()->constrained('grades');
            $table->decimal('qty_kg', 14, 3);
            $table->decimal('price_per_kg', 15, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->foreignId('stock_lot_id')->nullable()->constrained();
            $table->timestamps();
        });

        // ===== PRODUKSI =====
        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('target_product_id')->nullable()->constrained('products');
            $table->foreignId('output_warehouse_id')->constrained('warehouses');
            $table->string('shift')->nullable();
            $table->string('supervisor')->nullable();
            $table->string('status')->default('draft'); // draft, proses, selesai, batal
            $table->decimal('labor_cost', 18, 2)->default(0);
            $table->decimal('overhead_cost', 18, 2)->default(0);
            $table->decimal('packaging_cost', 18, 2)->default(0);
            $table->decimal('total_input_kg', 14, 3)->default(0);
            $table->decimal('total_output_kg', 14, 3)->default(0);
            $table->decimal('total_input_cost', 18, 2)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->decimal('hpp_per_kg', 15, 2)->default(0);
            $table->decimal('yield_percent', 6, 2)->nullable();
            $table->decimal('standard_yield_percent', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('production_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_lot_id')->constrained();
            $table->decimal('qty_kg', 14, 3);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('production_stage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('process_stage_id')->constrained();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('input_kg', 14, 3)->nullable();
            $table->decimal('output_kg', 14, 3)->nullable();
            $table->decimal('yield_percent', 6, 2)->nullable();
            $table->decimal('standard_yield_percent', 6, 2)->nullable();
            $table->string('operator')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('production_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('shrimp_size_id')->nullable()->constrained('shrimp_sizes');
            $table->foreignId('grade_id')->nullable()->constrained('grades');
            $table->decimal('qty_kg', 14, 3);
            $table->unsignedInteger('cartons')->nullable();
            $table->boolean('is_byproduct')->default(false);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->foreignId('stock_lot_id')->nullable()->constrained();
            $table->timestamps();
        });

        // ===== MUTASI & OPNAME =====
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('from_warehouse_id')->constrained('warehouses');
            $table->foreignId('to_warehouse_id')->constrained('warehouses');
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_lot_id')->constrained();
            $table->decimal('qty_kg', 14, 3);
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('warehouse_id')->constrained();
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_lot_id')->constrained();
            $table->decimal('system_qty_kg', 14, 3)->default(0);
            $table->decimal('actual_qty_kg', 14, 3)->default(0);
            $table->decimal('difference_kg', 14, 3)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // ===== PENJUALAN =====
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('customer_id')->constrained();
            $table->string('customer_po')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('currency', 3)->default('IDR');
            $table->decimal('exchange_rate', 15, 4)->default(1);
            $table->string('status')->default('draft'); // draft, dikonfirmasi, sebagian, selesai, batal
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('qty_kg', 14, 3);
            $table->unsignedInteger('cartons')->nullable();
            $table->decimal('price_per_kg', 15, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('delivered_kg', 14, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('sales_order_id')->nullable()->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('vehicle_no')->nullable();
            $table->string('driver')->nullable();
            $table->string('container_no')->nullable();
            $table->string('seal_no')->nullable();
            $table->string('status')->default('draft');
            $table->decimal('total_qty_kg', 14, 3)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('delivery_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained();
            $table->foreignId('stock_lot_id')->constrained();
            $table->decimal('qty_kg', 14, 3);
            $table->unsignedInteger('cartons')->nullable();
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'delivery_order_items', 'delivery_orders', 'sales_order_items', 'sales_orders',
            'stock_opname_items', 'stock_opnames', 'stock_transfer_items', 'stock_transfers',
            'production_outputs', 'production_stage_logs', 'production_inputs', 'production_batches',
            'goods_receipt_items', 'goods_receipts', 'purchase_order_items', 'purchase_orders',
            'stock_movements', 'stock_lots',
        ] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
