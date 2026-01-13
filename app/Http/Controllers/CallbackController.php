<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BkashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CallbackController extends Controller
{
    private $bkashService;

    public function __construct(BkashService $bkashService)
    {
        $this->bkashService = $bkashService;
    }

    public function agreement(Request $request)
    {
        $paymentID = $request->input('paymentID');
        $status = $request->input('status');

        if ($status === 'success' && $paymentID) {
            // Redirect to frontend with paymentID for execution
            return redirect(config('app.url') . '/?agreement=' . $paymentID);
        }

        return redirect(config('app.url') . '/?agreement=failed');
    }

    public function payment(Request $request)
    {
        $paymentID = $request->input('paymentID');
        $status = $request->input('status');

        if ($status === 'success' && $paymentID) {
            // Redirect to frontend with paymentID for execution
            return redirect(config('app.url') . '/?payment=' . $paymentID);
        } elseif ($status === 'cancel') {
            return redirect(config('app.url') . '/?payment=cancelled');
        }

        return redirect(config('app.url') . '/?payment=failed');
    }
}
