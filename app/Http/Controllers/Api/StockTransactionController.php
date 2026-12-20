<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
// use Nette\Schema\ValidationException;
use Illuminate\Validation\ValidationException;

class StockTransactionController extends Controller
{
    // list stock transaction history 
    public function index(Request $request)
    {

        $transactions = StockTransaction::with([
            'product',
            'creator',
        ])
            ->latest()->paginate(10);
        return response()->json($transactions);
    }
    // show one stock transaction 
    public function show(StockTransaction $stockTransaction)
    {
        $stockTransaction->load([
            'product',
            'creator'
        ]);
        return response()->json($stockTransaction);
    }
    // stock in and out transaction
    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'product_id' => ['required', 'integer', 'exists:products,id'],
                'type' => ['required', Rule::in(['IN', 'OUT'])],
                'quantity' => ['required', 'integer', 'min:1'],
                'note' => ['nullable', 'string', 'max:1000']
            ]
        );
        // update product quantity and create transaction atomically
        $transaction = DB::transaction(function () use ($validated, $request) {

            // lock product row to prevent concurrent stock updates
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);

            // stock IN
            if ($validated['type'] === 'IN') {

                $product->quantity += $validated['quantity'];
            }

            // stock OUT
            if ($validated['type'] === 'OUT') {

                if ($product->quantity < $validated['quantity']) {
                    throw ValidationException::withMessages([
                        'quantity' => [
                            'Insufficient stock. Available quantity: '
                                . $product->quantity
                        ]
                    ]);
                }

                $product->quantity -= $validated['quantity'];
            }

            // save updated product quantity
            $product->save();

            // record transaction history
            return StockTransaction::create([
                'product_id' => $product->id,
                'created_by' => $request->user()->id,
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'note' => $validated['note'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Stock transaction created successfully',
            'transaction' => $transaction->load([
                'product',
                'creator'
            ]),
        ], 201);
    }
}
