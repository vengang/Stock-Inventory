<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // category relationship
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            // product information
            $table->string('name', 150);
            $table->string('brand', 100);
            $table->string('model', 100);
            $table->string('sku', 50)->unique();

            // pricing and inventory
            $table->decimal('price', 10, 2);
            $table->integer('quantity')->default(0);

            $table->text('description')->nullable();

            $table->timestamps();
        });

        // PostgreSQL data integrity constraints
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_check CHECK (price >= 0)');

            DB::statement('ALTER TABLE products ADD CONSTRAINT products_quantity_check CHECK (quantity >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
