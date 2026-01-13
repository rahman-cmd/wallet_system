<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Statement</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            color: #333;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #E2136E;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #E2136E;
            font-size: 24px;
            margin-bottom: 10px;
        }
        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .info-box {
            flex: 1;
        }
        .info-box h3 {
            font-size: 14px;
            margin-bottom: 10px;
            color: #333;
        }
        .info-box p {
            font-size: 12px;
            color: #666;
            margin: 5px 0;
        }
        .balance-box {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .balance-box .label {
            font-size: 11px;
            color: #666;
            margin-bottom: 5px;
        }
        .balance-box .amount {
            font-size: 24px;
            font-weight: bold;
            color: #E2136E;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #E2136E;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 11px;
            font-weight: bold;
        }
        td {
            padding: 8px 10px;
            border-bottom: 1px solid #ddd;
            font-size: 11px;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .type-credit {
            color: #10b981;
            font-weight: bold;
        }
        .type-debit {
            color: #ef4444;
            font-weight: bold;
        }
        .type-refund {
            color: #f59e0b;
            font-weight: bold;
        }
        .status-success {
            color: #10b981;
        }
        .status-pending {
            color: #f59e0b;
        }
        .status-failed {
            color: #ef4444;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Transaction Statement</h1>
        <p>Generated on {{ $generatedAt->format('F d, Y h:i A') }}</p>
    </div>

    <div class="info-section">
        <div class="info-box">
            <h3>Account Information</h3>
            <p><strong>Name:</strong> {{ $user->name }}</p>
            <p><strong>Email:</strong> {{ $user->email }}</p>
            @if($user->wallet)
            <p><strong>Wallet ID:</strong> {{ $user->wallet->masked ?? 'N/A' }}</p>
            @endif
        </div>
        <div class="info-box">
            <div class="balance-box">
                <div class="label">Current Balance</div>
                <div class="amount">৳{{ number_format($currentBalance, 2) }}</div>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Description</th>
                <th>Transaction ID</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $transaction)
            <tr>
                <td>{{ $transaction->created_at->format('M d, Y h:i A') }}</td>
                <td>
                    <span class="type-{{ $transaction->type }}">
                        {{ strtoupper($transaction->type) }}
                    </span>
                </td>
                <td>৳{{ number_format($transaction->amount, 2) }}</td>
                <td>
                    <span class="status-{{ $transaction->status }}">
                        {{ strtoupper($transaction->status) }}
                    </span>
                </td>
                <td>{{ $transaction->description ?? 'N/A' }}</td>
                <td>{{ $transaction->trx_id ?? $transaction->payment_id ?? 'N/A' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align: center; padding: 20px; color: #666;">
                    No transactions found
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>This is a computer-generated statement. No signature is required.</p>
        <p>Total Transactions: {{ $transactions->count() }}</p>
    </div>
</body>
</html>
