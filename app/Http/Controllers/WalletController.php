<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\BkashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletController extends Controller
{
    private $bkashService;

    public function __construct(BkashService $bkashService)
    {
        $this->bkashService = $bkashService;
    }

    public function index(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json(['wallet' => null]);
        }

        return response()->json([
            'wallet' => $wallet,
            'balance' => $wallet->balance,
        ]);
    }

    public function createAgreement(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|regex:/^01[3-9]\d{8}$/',
        ]);

        $user = $request->user();
        $callbackUrl = config('services.bkash.callback_url') . '/agreement';

        try {
            $response = $this->bkashService->createAgreement($request->phone, $callbackUrl);

            if (isset($response['paymentID'])) {
                return response()->json([
                    'paymentID' => $response['paymentID'],
                    'bkashURL' => $response['bkashURL'] ?? null,
                ]);
            }

            return response()->json(['error' => 'Failed to create agreement'], 400);
        } catch (\Exception $e) {
            Log::error('Create agreement error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function executeAgreement(Request $request)
    {
        $request->validate([
            'paymentID' => 'required|string',
        ]);

        $user = $request->user();

        try {
            $response = $this->bkashService->executeAgreement($request->paymentID);

            if (isset($response['statusCode']) && $response['statusCode'] === '0000') {
                $agreementId = $response['agreementID'] ?? null;
                $payerAccount = $response['payerAccount'] ?? null;

                if ($agreementId) {
                    $wallet = Wallet::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'token' => $agreementId,
                            'masked' => $payerAccount,
                        ]
                    );

                    return response()->json([
                        'message' => __('Agreement created successfully'),
                        'wallet' => $wallet,
                    ]);
                }
            }

            return response()->json(['error' => 'Failed to execute agreement'], 400);
        } catch (\Exception $e) {
            Log::error('Execute agreement error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function addBalance(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        $user = $request->user();
        $wallet = $user->wallet;

        if (!$wallet || !$wallet->token) {
            return response()->json(['error' => __('No agreement found. Please create an agreement first.')], 400);
        }

        $lockKey = 'payment_lock_' . $user->id;
        $lock = Cache::lock($lockKey, 60);

        if (!$lock->get()) {
            return response()->json(['error' => __('Payment is already in progress')], 429);
        }

        try {
            $amount = $request->amount;
            $merchantInvoiceNumber = 'INV-' . time() . '-' . $user->id;
            $callbackUrl = config('services.bkash.callback_url') . '/payment';

            $response = $this->bkashService->createPaymentWithAgreement(
                $wallet->token,
                $amount,
                $merchantInvoiceNumber,
                $callbackUrl
            );

            if (isset($response['paymentID'])) {
                // Create pending transaction
                $transaction = Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'type' => Transaction::TYPE_CREDIT,
                    'amount' => $amount,
                    'status' => Transaction::STATUS_PENDING,
                    'payment_id' => $response['paymentID'],
                    'description' => __('Balance top-up'),
                    'metadata' => [
                        'merchant_invoice_number' => $merchantInvoiceNumber,
                    ],
                ]);

                return response()->json([
                    'paymentID' => $response['paymentID'],
                    'bkashURL' => $response['bkashURL'] ?? null,
                    'transaction_id' => $transaction->id,
                ]);
            }

            return response()->json(['error' => 'Failed to create payment'], 400);
        } catch (\Exception $e) {
            Log::error('Add balance error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        } finally {
            $lock->release();
        }
    }

    public function executePayment(Request $request)
    {
        $request->validate([
            'paymentID' => 'required|string',
        ]);

        $user = $request->user();

        try {
            $response = $this->bkashService->executePayment($request->paymentID);

            if (isset($response['statusCode']) && $response['statusCode'] === '0000') {
                $transaction = Transaction::where('payment_id', $request->paymentID)
                    ->where('user_id', $user->id)
                    ->first();

                if ($transaction) {
                    DB::transaction(function () use ($transaction, $response) {
                        $transaction->update([
                            'status' => Transaction::STATUS_SUCCESS,
                            'trx_id' => $response['trxID'] ?? null,
                            'agreement_id' => $response['agreementID'] ?? null,
                        ]);

                        $wallet = $transaction->wallet;
                        if ($wallet) {
                            $wallet->increment('balance', $transaction->amount);
                        }
                    });

                    return response()->json([
                        'message' => __('Payment successful'),
                        'transaction' => $transaction->fresh(),
                    ]);
                }
            }

            return response()->json(['error' => 'Payment failed'], 400);
        } catch (\Exception $e) {
            Log::error('Execute payment error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function refund(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|exists:transactions,id',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
        ]);

        $user = $request->user();
        $transaction = Transaction::where('id', $request->transaction_id)
            ->where('user_id', $user->id)
            ->where('status', Transaction::STATUS_SUCCESS)
            ->where('type', Transaction::TYPE_CREDIT)
            ->firstOrFail();

        if (!$transaction->payment_id || !$transaction->trx_id) {
            return response()->json(['error' => __('Transaction does not have required payment information')], 400);
        }

        $refundAmount = min($request->amount, $transaction->amount);

        try {
            $response = $this->bkashService->refundPayment(
                $transaction->payment_id,
                $transaction->trx_id,
                $refundAmount,
                $request->reason
            );

            if (isset($response['statusCode']) && $response['statusCode'] === '0000') {
                DB::transaction(function () use ($user, $transaction, $refundAmount, $response) {
                    // Create refund transaction
                    $refundTransaction = Transaction::create([
                        'user_id' => $user->id,
                        'wallet_id' => $transaction->wallet_id,
                        'type' => Transaction::TYPE_REFUND,
                        'amount' => $refundAmount,
                        'status' => Transaction::STATUS_SUCCESS,
                        'payment_id' => $response['refundTrxID'] ?? null,
                        'trx_id' => $response['trxID'] ?? null,
                        'description' => __('Refund: :reason', ['reason' => $request->reason]),
                        'metadata' => [
                            'original_transaction_id' => $transaction->id,
                            'original_payment_id' => $transaction->payment_id,
                        ],
                    ]);

                    // Deduct from wallet
                    $wallet = $transaction->wallet;
                    if ($wallet) {
                        $wallet->decrement('balance', $refundAmount);
                    }
                });

                return response()->json([
                    'message' => __('Refund processed successfully'),
                ]);
            }

            return response()->json(['error' => 'Refund failed'], 400);
        } catch (\Exception $e) {
            Log::error('Refund error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
