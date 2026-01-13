<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\GotenbergService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->with('wallet')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($transactions);
    }

    public function downloadStatement(Request $request, GotenbergService $gotenbergService)
    {
        $user = $request->user();
        
        $transactions = Transaction::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $wallet = $user->wallet;
        $currentBalance = $wallet ? $wallet->balance : 0;

        $html = View::make('statement', [
            'user' => $user,
            'transactions' => $transactions,
            'currentBalance' => $currentBalance,
            'generatedAt' => now(),
        ])->render();

        try {
            $pdf = $gotenbergService->generatePdfFromHtml($html, [
                'marginTop' => '0.5in',
                'marginBottom' => '0.5in',
                'marginLeft' => '0.5in',
                'marginRight' => '0.5in',
            ]);

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="statement-' . now()->format('Y-m-d') . '.pdf"',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to generate PDF: ' . $e->getMessage()], 500);
        }
    }
}
