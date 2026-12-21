<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EnrollmentPayment;
use App\Services\PaymentReceiptPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Voucher PDF of a transaction (receipt, fee, discount, refund…): download, or ?preview=1 to open in the browser. */
class PaymentReceiptController extends Controller
{
    public function __invoke(Request $request, EnrollmentPayment $payment, PaymentReceiptPdf $receipt): Response
    {
        abort_unless($request->user()->can('payment.view'), 403);

        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';

        return response($receipt->pdf($payment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$receipt->filename($payment)}\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
