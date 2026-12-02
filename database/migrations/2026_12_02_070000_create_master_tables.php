<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->default('tambak'); // tambak, pengepul, nelayan
            $table->string('owner_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            $table->decimal('pond_area_ha', 10, 2)->nullable();
            $table->string('certification')->nullable(); // BAP, CBIB, ASC...
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->default('ekspor'); // ekspor, lokal
            $table->string('country')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('currency', 3)->default('IDR');
            $table->unsignedInteger('payment_term_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shrimp_species', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('latin_name')->nullable();
            $table->timestamps();
        });

        Schema::create('product_forms', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // HOSO, HLSO, PD, PUD, PDTO
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('shrimp_sizes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // 21/25
            $table->string('unit')->default('lb'); // ekor per lb / kg
            $table->unsignedInteger('min_count')->nullable();
            $table->unsignedInteger('max_count')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->default('cold_storage'); // bahan_baku, proses, cold_storage, kemasan
            $table->decimal('temperature_c', 5, 1)->nullable();
            $table->decimal('capacity_kg', 14, 2)->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category')->default('barang_jadi'); // bahan_baku, wip, barang_jadi
            $table->foreignId('shrimp_species_id')->constrained('shrimp_species');
            $table->foreignId('product_form_id')->constrained('product_forms');
            $table->foreignId('shrimp_size_id')->nullable()->constrained('shrimp_sizes');
            $table->foreignId('grade_id')->nullable()->constrained('grades');
            $table->string('freezing_method')->nullable(); // fresh, block, iqf, semi_iqf
            $table->decimal('glazing_percent', 5, 2)->default(0);
            $table->string('packaging')->nullable(); // 6 x 1.8 kg
            $table->decimal('net_weight_per_carton', 10, 3)->nullable();
            $table->decimal('selling_price', 15, 2)->nullable();
            $table->decimal('min_stock_kg', 14, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('process_stages', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('standard_yield_percent', 6, 2)->default(100);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Standar susut / yield per perubahan bentuk
        Schema::create('shrinkage_standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shrimp_species_id')->nullable()->constrained('shrimp_species');
            $table->foreignId('from_form_id')->constrained('product_forms');
            $table->foreignId('to_form_id')->constrained('product_forms');
            $table->foreignId('shrimp_size_id')->nullable()->constrained('shrimp_sizes');
            $table->decimal('standard_yield_percent', 6, 2);
            $table->decimal('tolerance_percent', 5, 2)->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['shrinkage_standards', 'process_stages', 'products', 'warehouses', 'grades', 'shrimp_sizes', 'product_forms', 'shrimp_species', 'customers', 'suppliers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
