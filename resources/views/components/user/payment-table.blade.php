@props(['compact' => false, 'payments' => null])

@php
    $items = collect($payments ?? range(0, 3))->map(function ($item, $index) use ($payments) {
        // 1. Default dynamic demo rows anchored to today's real date if no $payments prop is passed
        if (is_null($payments)) {
            $date = now()->subDays($index);
            return [
                'date' => $date->toDateString(),
                'label' => $date->format('j F Y'),
                'unit' => 'TR - 003',
                'amount' => '₱ 200.00',
                'status' => 'Received',
            ];
        }

        // 2. If $item is an array passed from the route/controller
        if (is_array($item)) {
            // Indexed array: ['2026-07-19', '19 July 2026', 'TR - 003', '₱ 200.00']
            if (array_is_list($item)) {
                $date = now()->subDays($index);
                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('j F Y'),
                    'unit' => $item[2] ?? 'TR - 003',
                    'amount' => $item[3] ?? '₱ 200.00',
                    'status' => $item[4] ?? 'Received',
                ];
            }

            // Associative array: ['date' => ..., 'unit' => ..., 'amount' => ...]
            $rawDate = $item['payment_date'] ?? $item['date'] ?? now()->subDays($index);
            $parsedDate = \Carbon\Carbon::parse($rawDate);
            return [
                'date' => $parsedDate->toDateString(),
                'label' => $parsedDate->format('j F Y'),
                'unit' => $item['unit'] ?? 'TR - 003',
                'amount' => is_numeric($item['amount'] ?? null) ? '₱ ' . number_format($item['amount'], 2) : ($item['amount'] ?? '₱ 200.00'),
                'status' => ucfirst($item['status'] ?? 'Received'),
            ];
        }

        // 3. If $item is an Eloquent Payment model from the database
        $parsedDate = \Carbon\Carbon::parse($item->received_at ?? $item->created_at ?? now());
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
