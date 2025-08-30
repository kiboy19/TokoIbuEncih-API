<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function download(Sale $sale)
    {
        $sale->load('items.product', 'user');

        $pdf = Pdf::loadView('invoices.show', [
            'sale' => $sale,
        ]);

        // nama file invoice
        $filename = ($sale->invoice_number ?: 'invoice') . '.pdf';
        return $pdf->download($filename);
    }
}
