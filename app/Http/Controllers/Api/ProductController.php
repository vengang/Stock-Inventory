<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    // display all product
    public function index()
    {
        $products = Product::with('category')
            ->latest()
            ->paginate(10);

        return response()->json($products);
    }

    // display products with low or zero stock
    public function lowStock(Request $request)
    {
        $validated = $request->validate([
            'threshold' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);

        $threshold = (int) ($validated['threshold'] ?? 5);

        $products = Product::with('category')
            ->where('quantity', '<=', $threshold)
            ->orderBy('quantity')
            ->orderBy('name')
            ->get();

        $outOfStockCount = $products->where('quantity', '<=', 0)->count();
        $lowStockCount = $products->where('quantity', '>', 0)->count();

        return response()->json([
            'threshold' => $threshold,
            'total_count' => $products->count(),
            'out_of_stock_count' => $outOfStockCount,
            'low_stock_count' => $lowStockCount,
            'data' => $products,
        ]);
    }

    // creaete product
    public function store(Request $request)
    {
        $this->normalizeImgUrlInput($request);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'price' => ['required', 'numeric', 'min:0'],
            'img_url' => ['nullable', 'url:http,https', 'max:2048'],
            'description' => ['nullable', 'string'],
        ]);
        // new product start with zero stock
        $product = Product::create($validated);
        return response()->json([
            'message' => 'Product created successfully.',
            'data' => $product->load('category'),
        ], 201);
    }

    /**
     * Display the specified resource.
     * display one product
     */
    public function show(Product $product)
    {
        return response()->json([
            'data' => $product->load('category'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     * update product info
     */
    public function update(Request $request, Product $product)
    {
        $this->normalizeImgUrlInput($request);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'brand' => ['sometimes', 'required', 'string', 'max:100'],
            'model' => ['sometimes', 'required', 'string', 'max:100'],
            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($product->id),
            ],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'img_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);
        $product->update($validated);
        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => $product->fresh()->load('category'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        if ($product->stockTransactions()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a product with stock transaction history.',
            ], 409);
        }

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    /**
     * Accept camelCase `imgUrl` as an alias for `img_url` when `img_url` is omitted.
     */
    private function normalizeImgUrlInput(Request $request): void
    {
        if (! $request->exists('img_url') && $request->exists('imgUrl')) {
            $request->merge(['img_url' => $request->input('imgUrl')]);
        }
    }
}
