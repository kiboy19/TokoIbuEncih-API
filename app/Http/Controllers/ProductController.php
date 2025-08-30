<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request) {
        $q = $request->query('q');
        $query = Product::query();

        if ($q) {
            $query->where(function($w) use ($q) {
                $w->where('name', 'like', "%$q%")
                  ->orWhere('sku', 'like', "%$q%")
                  ->orWhere('barcode', 'like', "%$q%");
            });
        }

        $perPage = (int)($request->query('perPage', 10));
        return $query->orderBy('created_at','desc')->paginate($perPage);
    }

    public function store(Request $request) {
        $data = $request->validate([
            'sku'         => 'required|string|unique:products,sku',
            'name'        => 'required|string',
            'barcode'     => 'nullable|string|unique:products,barcode',
            'cost_price'  => 'required|numeric|min:0',
            'sell_price'  => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
        ]);
        $data['price'] = $data['sell_price']; // legacy sync jika kolom price ada
        $p = Product::create($data);
        return response()->json($p, 201);
    }

    public function show(Product $product) {
        return response()->json($product);
    }

    public function update(Request $request, Product $product) {
        $data = $request->validate([
            'sku'         => "sometimes|required|string|unique:products,sku,{$product->id}",
            'name'        => 'sometimes|required|string',
            'barcode'     => "nullable|string|unique:products,barcode,{$product->id}",
            'cost_price'  => 'sometimes|required|numeric|min:0',
            'sell_price'  => 'sometimes|required|numeric|min:0',
            'stock'       => 'sometimes|required|integer|min:0',
        ]);
        if (array_key_exists('sell_price', $data)) {
            $data['price'] = $data['sell_price'];
        }
        $product->update($data);
        return response()->json($product);
    }

    public function destroy(Product $product) {
        // Dengan FK SET NULL, ini akan sukses walau produk pernah dipakai
        $product->delete();
        return response()->json(['message'=>'deleted']);
    }
}
