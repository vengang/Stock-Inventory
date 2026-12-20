<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            // product relationship 
            $table
                ->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();
            // staff relationship
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            // transaction info
            $table->string('type', 10);
            $table->integer('quantity');
            $table->text('note')->nullable();
            $table->timestamps();
        });
        // database integrity constraints
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE stock_transactions
                ADD CONSTRAINT stock_transactions_type_check
                CHECK (type IN ('IN', 'OUT'))
            ");

            DB::statement("
                ALTER TABLE stock_transactions
                ADD CONSTRAINT stock_transactions_quantity_check
                CHECK (quantity > 0)
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
