<?php

/**
 * Tujuan: Membuat tabel stock_mutations sebagai buku besar kartu stok (in, out, adjustment) yang bersifat immutable.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->integer('quantity');
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'type', 'created_at'], 'idx_stock_mut_prod_type_date');
            $table->index(['variant_id', 'created_at'], 'idx_stock_mutations_variant_date');
            $table->index(['reference_type', 'reference_id'], 'idx_stock_mutations_ref');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
    }
};
