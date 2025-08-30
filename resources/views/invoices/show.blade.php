<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>{{ $sale->invoice_number }}</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
    .title { font-size: 16px; font-weight: bold; margin-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
    th { background: #f0f0f0; }
    .right { text-align: right; }
    .muted { color: #666; }
  </style>
</head>
<body>
  <div class="title">Toko Ibu Encih</div>
  <div>Invoice: <strong>{{ $sale->invoice_number }}</strong></div>
  <div class="muted">Kasir: {{ $sale->user?->name ?? '-' }}</div>
  <div class="muted">
    Tanggal:
    {{ optional($sale->created_at)->timezone(config('app.timezone'))->translatedFormat('d MMM Y H:i') }} WIB
  </div>

  <table>
    <thead>
      <tr>
        <th>Produk</th>
        <th class="right">Qty</th>
        <th class="right">Harga</th>
        <th class="right">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      @php $subtotal = 0; @endphp
      @foreach($sale->items as $it)
        @php $subtotal += $it->subtotal; @endphp
        <tr>
          <td>{{ $it->product->name ?? $it->product_name }}</td>
          <td class="right">{{ $it->quantity }}</td>
          <td class="right">{{ number_format($it->price, 2) }}</td>
          <td class="right">{{ number_format($it->subtotal, 2) }}</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <th colspan="3" class="right">SUBTOTAL</th>
        <th class="right">{{ number_format($subtotal, 2) }}</th>
      </tr>
      @if(($sale->discount_percent ?? 0) > 0)
      <tr>
        <th colspan="3" class="right">DISKON ({{ number_format($sale->discount_percent, 2) }}%)</th>
        <th class="right">-{{ number_format($sale->discount_value, 2) }}</th>
      </tr>
      @endif
      <tr>
        <th colspan="3" class="right">TOTAL</th>
        <th class="right">{{ number_format($sale->total, 2) }}</th>
      </tr>
    </tfoot>
  </table>

  <p class="muted">Terima kasih telah berbelanja.</p>
</body>
</html>
