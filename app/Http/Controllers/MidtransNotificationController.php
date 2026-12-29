<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Midtrans;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    /** Webhook dari Midtrans. Keasliannya dicek lewat signature_key. */
    public function __invoke(Request $request, Midtrans $midtrans)
    {
        $data = $request->all();
        abort_unless($midtrans->validSignature($data), 403);

        $payment = Payment::where('midtrans_order_id', $data['order_id'])->first();
        if ($payment) {
            $midtrans->apply($payment, $data);
        }

        return response()->json(['ok' => true]);
    }
}
