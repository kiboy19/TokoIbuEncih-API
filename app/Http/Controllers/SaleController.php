<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    // LIST transaksi (pencarian, filter tanggal, pagination)
    public function index(Request $request) {
        $q         = $request->query('q');
        $dateFrom  = $request->query('date_from'); // YYYY-MM-DD
        $dateTo    = $request->query('date_to');   // YYYY-MM-DD
        $perPage   = (int) $request->query('perPage', 10);

        $query = Sale::query()
            ->with('user:id,name')
            ->withCount('items');

        if ($q) {
            $query->where(function($w) use ($q) {
                $w->where('invoice_number', 'like', "%{$q}%")
                  ->orWhereHas('items', function($wi) use ($q) {
                      $wi->where('product_name', 'like', "%{$q}%");
                  });
            });
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    // CREATE transaksi (simpan snapshot product_name)
    public function store(Request $request) {
        $payload = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        $userId = $request->user()->id;

        $sale = DB::transaction(function() use ($payload, $userId) {
            $invoice = 'INV-'.date('Ymd-His').'-'.Str::upper(Str::random(5));
            $sale = Sale::create([
                'invoice_number'   => $invoice,
                'user_id'          => $userId,
                'total'            => 0,
                'discount_percent' => 0,
                'discount_value'   => 0,
                'profit'           => 0,
                'paid_at'          => now(),
            ]);

            $subtotal = 0;
            $profitSum = 0;

            foreach ($payload['items'] as $it) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->find($it['product_id']);
                if (!$product) abort(422, 'Product not found');

                if ($product->stock < $it['quantity']) {
                    abort(422, "Stock for {$product->name} not sufficient");
                }

                $sell = (float)$product->sell_price;
                $cost = (float)$product->cost_price;
                $qty  = (int)$it['quantity'];

                $lineSubtotal = $sell * $qty;
                $lineProfit   = ($sell - $cost) * $qty;

                SaleItem::create([
                    'sale_id'      => $sale->id,
                    'product_id'   => $product->id,     // boleh null nantinya saat product dihapus
                    'product_name' => $product->name,   // snapshot nama
                    'quantity'     => $qty,
                    'price'        => $sell,            // snapshot harga jual
                    'cost_price'   => $cost,            // snapshot harga modal
                    'subtotal'     => $lineSubtotal,
                ]);

                $product->decrement('stock', $qty);

                $subtotal += $lineSubtotal;
                $profitSum += $lineProfit;
            }

            $discPercent = isset($payload['discount_percent']) ? (float)$payload['discount_percent'] : 0.0;
            if ($discPercent < 0) $discPercent = 0;
            if ($discPercent > 100) $discPercent = 100;

            $discountValue = round($subtotal * ($discPercent / 100), 2);

            $finalTotal  = $subtotal - $discountValue;
            $finalProfit = $profitSum - $discountValue; // diskon mengurangi margin

            $sale->update([
                'total'            => $finalTotal,
                'discount_percent' => $discPercent,
                'discount_value'   => $discountValue,
                'profit'           => $finalProfit,
            ]);

            return $sale->load('items.product');
        });

        return response()->json($sale, 201);
    }

    public function show(Sale $sale) {
        return response()->json($sale->load('items.product','user'));
    }

    // metrics: revenue (default) atau profit
    public function metrics(Request $request) {
        $range  = $request->query('range', 'daily');   // daily|weekly|monthly
        $metric = $request->query('metric', 'revenue'); // revenue|profit

        $fmt = match ($range) {
            'weekly'  => '%x-%v',
            'monthly' => '%Y-%m',
            default   => '%Y-%m-%d',
        };

        if ($metric === 'profit') {
            $rows = DB::table('sales')
                ->selectRaw("DATE_FORMAT(created_at, '{$fmt}') as bucket, SUM(profit) as total")
                ->groupBy('bucket')
                ->orderBy('bucket')
                ->limit(60)
                ->get();
            return response()->json($rows);
        }

        $rows = DB::table('sales')
            ->selectRaw("DATE_FORMAT(created_at, '{$fmt}') as bucket, SUM(total) as total")
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->limit(60)
            ->get();

        return response()->json($rows);
    }
}
