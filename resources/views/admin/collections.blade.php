@php
    $dailySummaries = $paymentHistory->getCollection()
        ->groupBy(fn ($payment) => $payment->received_at->timezone('Asia/Manila')->toDateString());
@endphp
<section data-admin-page="collections" data-title="Rental Collections" data-description="Record daily rental payments and review payment history." hidden>
    <div class="ts-metrics">
        <x-admin.metric label="Collections This Month" :value="'₱'.number_format($metrics['collections_month'],2)" note="Total recorded payments this month" tone="primary" />
        <x-admin.metric label="Payments This Month" :value="$metrics['payments_month']" note="Number of recorded payments" />
        <x-admin.metric label="Collections Today" :value="'₱'.number_format($metrics['collections_today'],2)" note="Recorded payments today" />
    </div>
    <div class="ts-toolbar justify-content-end">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#record-payment-dialog">+ Record Payment</button>
    </div>
    <x-admin.panel title="Daily Collection Summary">
        <p class="ts-muted">Review the total rental payments collected for each day.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Daily collection summary">
            <table class="table ts-table">
                <caption class="visually-hidden">Daily rental collection summary</caption>
                <thead>
                    <tr>
                        <th scope="col">Collection Date</th>
                        <th scope="col">Number of Payments</th>
                        <th scope="col">Total Collected</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailySummaries as $date => $dayPayments)
                        <tr>
                            <th scope="row">{{ \Carbon\CarbonImmutable::parse($date, 'Asia/Manila')->format('M j, Y') }}</th>
                            <td>{{ $dayPayments->count() }} {{ \Illuminate\Support\Str::plural('Payment', $dayPayments->count()) }}</td>
                            <td>₱{{ number_format((float) $dayPayments->sum('amount_received'), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center ts-muted">No daily collection records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.panel>
    <x-admin.panel title="Recent Payment History">
        <p class="ts-muted">Review payments recorded for driver assignments.</p>
        <form class="ts-inline-filter" method="get" action="{{ route('admin.dashboard') }}">
            <input type="hidden" name="_screen" value="collections">
            <input id="payment-query" class="form-control" aria-label="Driver or unit" name="payment_query" maxlength="150" type="search" placeholder="Driver or unit" value="{{ request('payment_query') }}" data-server-query="{{ request('payment_query') }}">
            <label for="payment-date">Payment date</label>
            <input class="form-control" id="payment-date" type="date" name="payment_date" value="{{ request('payment_date') }}">
            <button type="submit" class="btn btn-soft">Search</button>
            <a class="btn btn-white" href="{{ route('admin.dashboard') }}#collections">Clear</a>
        </form>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Payment history">
            <table class="table ts-table">
                <caption class="visually-hidden">Recorded rental payments</caption>
                <thead>
                    <tr>
                        <th scope="col">Driver</th>
                        <th scope="col">Tricycle</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Payment Date</th>
                        <th scope="col">Receipt Reference</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paymentHistory as $payment)
                        @php($collection = $payment->collection)
                        @php($driverName = $payment->driver?->name ?? $collection->assignment->originalDriver->name)
                        @php($unitNumber = $payment->unit?->unit_number ?? $collection->assignment->unit->unit_number)
                        <tr data-payment-row>
                            <th scope="row">{{ $driverName }}</th>
                            <td>{{ $unitNumber }}</td>
                            <td>₱{{ number_format($payment->amount_received, 2) }}</td>
                            <td>{{ $payment->received_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                            <td>{{ $payment->receipt_reference ?: '—' }}</td>
                            <td><span class="ts-status">{{ ucfirst($payment->status) }}</span></td>
                            <td><button class="ts-text-button" type="button" data-payment-detail="{{ $driverName }} · {{ $unitNumber }}" data-payment-amount="{{ $payment->amount_received }}" data-payment-url="{{ route('admin.payments.correct', $payment) }}" data-bs-toggle="modal" data-bs-target="#correction-dialog">Correct</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center ts-muted">No payment records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p hidden id="payment-no-match" role="status" class="ts-empty">No payments match your search.</p>
        @if($paymentHistory->hasPages())
            <nav class="d-flex justify-content-between" aria-label="Payment history pages">
                @if($paymentHistory->previousPageUrl())<a href="{{ $paymentHistory->previousPageUrl() }}">Newer payments</a>@endif
                @if($paymentHistory->nextPageUrl())<a class="ms-auto" href="{{ $paymentHistory->nextPageUrl() }}">Older payments</a>@endif
            </nav>
        @endif
        <p class="ts-muted mt-3 mb-0">Corrections void the original while preserving it in payment and activity history.</p>
    </x-admin.panel>
</section>
