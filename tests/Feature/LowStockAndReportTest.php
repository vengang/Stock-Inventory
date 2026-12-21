<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LowStockAndReportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(string $role = 'staff'): User
    {
        $user = User::factory()->create(['role' => $role]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_low_stock_endpoint_returns_out_and_low_stock_products(): void
    {
        $this->actingAsUser('staff');
        $category = Category::create(['name' => 'Smartphones']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Healthy Phone',
            'brand' => 'Apple',
            'model' => 'H1',
            'sku' => 'SKU-HEALTHY',
            'price' => 500,
            'quantity' => 15,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Low Phone',
            'brand' => 'Samsung',
            'model' => 'L1',
            'sku' => 'SKU-LOW',
            'price' => 400,
            'quantity' => 3,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Zero Phone',
            'brand' => 'Google',
            'model' => 'Z1',
            'sku' => 'SKU-ZERO',
            'price' => 300,
            'quantity' => 0,
        ]);

        $response = $this->getJson('/api/products/low-stock?threshold=5');

        $response
            ->assertOk()
            ->assertJsonPath('threshold', 5)
            ->assertJsonPath('total_count', 2)
            ->assertJsonPath('out_of_stock_count', 1)
            ->assertJsonPath('low_stock_count', 1)
            ->assertJsonPath('data.0.sku', 'SKU-ZERO')
            ->assertJsonPath('data.1.sku', 'SKU-LOW');
    }

    public function test_stock_report_supports_daily_monthly_and_yearly(): void
    {
        $user = $this->actingAsUser('staff');
        $category = Category::create(['name' => 'Smartphones']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16',
            'brand' => 'Apple',
            'model' => '16',
            'sku' => 'PH-APL-001',
            'price' => 100.00,
            'quantity' => 4,
        ]);

        $txToday = StockTransaction::create([
            'product_id' => $product->id,
            'created_by' => $user->id,
            'type' => 'IN',
            'quantity' => 6,
            'note' => 'Morning restock',
        ]);
        $txToday->timestamps = false;
        $txToday->created_at = Carbon::create(2026, 12, 21, 9, 30, 0);
        $txToday->updated_at = $txToday->created_at;
        $txToday->save();

        $txEarlierInMonth = StockTransaction::create([
            'product_id' => $product->id,
            'created_by' => $user->id,
            'type' => 'OUT',
            'quantity' => 2,
            'note' => 'Sale',
        ]);
        $txEarlierInMonth->timestamps = false;
        $txEarlierInMonth->created_at = Carbon::create(2026, 12, 10, 14, 0, 0);
        $txEarlierInMonth->updated_at = $txEarlierInMonth->created_at;
        $txEarlierInMonth->save();

        $txOtherMonth = StockTransaction::create([
            'product_id' => $product->id,
            'created_by' => $user->id,
            'type' => 'IN',
            'quantity' => 10,
            'note' => 'November restock',
        ]);
        $txOtherMonth->timestamps = false;
        $txOtherMonth->created_at = Carbon::create(2026, 11, 5, 11, 0, 0);
        $txOtherMonth->updated_at = $txOtherMonth->created_at;
        $txOtherMonth->save();

        // Daily
        $daily = $this->getJson('/api/reports/stock?period=daily&date=2026-12-21');
        $daily
            ->assertOk()
            ->assertJsonPath('period', 'daily')
            ->assertJsonPath('summary.total_transactions', 1)
            ->assertJsonPath('summary.total_in_quantity', 6)
            ->assertJsonPath('summary.total_out_quantity', 0)
            ->assertJsonPath('summary.net_quantity', 6)
            ->assertJsonPath('summary.stock_in_value', 600)
            ->assertJsonPath('summary.low_stock_count', 1)
            ->assertJsonPath('summary.out_of_stock_count', 0);

        // Monthly
        $monthly = $this->getJson('/api/reports/stock?period=monthly&month=12&year=2026');
        $monthly
            ->assertOk()
            ->assertJsonPath('period', 'monthly')
            ->assertJsonPath('summary.total_transactions', 2)
            ->assertJsonPath('summary.total_in_quantity', 6)
            ->assertJsonPath('summary.total_out_quantity', 2)
            ->assertJsonPath('summary.net_quantity', 4)
            ->assertJsonPath('summary.stock_out_value', 200)
            ->assertJsonCount(2, 'breakdown');

        // Yearly
        $yearly = $this->getJson('/api/reports/stock?period=yearly&year=2026');
        $yearly
            ->assertOk()
            ->assertJsonPath('period', 'yearly')
            ->assertJsonPath('summary.total_transactions', 3)
            ->assertJsonPath('summary.total_in_quantity', 16)
            ->assertJsonPath('summary.total_out_quantity', 2)
            ->assertJsonPath('summary.net_quantity', 14)
            ->assertJsonCount(12, 'breakdown')
            ->assertJsonPath('top_products.0.sku', 'PH-APL-001');
    }

    public function test_stock_report_rejects_invalid_period(): void
    {
        $this->actingAsUser('admin');

        $this->getJson('/api/reports/stock?period=weekly')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['period']);
    }
}
