@props(['compact' => false, 'payments' => null])

@php
    $items = collect($payments)->map(function ($item) {
        $parsedDate = $item->received_at->timezone('Asia/Manila');
        return [
            'date' => $parsedDate->toDateString(),
            'label' => $parsedDate->format('j F Y'),
            'unit' => $item->unit?->unit_number ?? 'N/A',
            'amount' => '₱ ' . number_format($item->amount_received ?? 0, 2),
            'status' => ucfirst($item->status === 'recorded' ? 'Received' : ($item->status ?? 'Received')),
        ];
    });

    $visiblePayments = $compact ? $items->take(3) : $items;
@endphp

<div class="ts-user-table-scroll">
    <table class="ts-user-table" data-payment-table>
        <caption class="ts-user-sr-only">Rental payment history</caption>
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Unit</th>
                <th scope="col">{{ $compact ? 'Paid' : 'Amount' }}</th>
                <th scope="col">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($visiblePayments as $row)
                <tr data-payment-row data-date="{{ $row['date'] }}">
                    <td>{{ $row['label'] }}</td>
                    <td>{{ $row['unit'] }}</td>
                    <td>{{ $row['amount'] }}</td>
                    <td><span class="ts-user-badge ts-user-badge-paid">{{ $row['status'] }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">No payment records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <p class="ts-user-table-empty" data-payment-empty hidden>No payments for this period.</p>
</div>
