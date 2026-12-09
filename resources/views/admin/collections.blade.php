<section data-admin-page="collections" data-title="Rental Collections" data-description="Record daily rental payments and review payment history." hidden>
    <div class="ts-metrics">
        <x-admin.metric label="Payments received today" :value="'₱'.number_format($metrics['collections_today'],2)" note="Recorded payments" tone="primary" />
        <x-admin.metric label="Open rental obligations" :value="$metrics['open_collections']" note="Unpaid or partially paid" />
        <x-admin.metric label="Tricycles in fleet" :value="$metrics['units']" note="Registered units" />
    </div>
    <div class="ts-columns ts-columns-payment">
        <x-admin.panel title="Record a Payment"><p class="ts-muted">Choose an assignment to connect the payment.</p>
            <form method="post" action="{{ route('admin.payments.store') }}" class="ts-form-stack">@csrf
                <x-admin.field label="Daily Assignment Obligation" name="rental_collection_id" type="select"><option value="">Select an open collection</option>@foreach($collections->where('status','open') as $collection)@php($paid=$collection->payments->sum('amount_received'))<option value="{{ $collection->id }}">{{ $collection->due_on->format('M j') }} · {{ $collection->assignment->originalDriver->name }} · {{ $collection->assignment->unit->unit_number }} · Balance ₱{{ number_format(max(0,$collection->expected_amount-$paid),2) }}</option>@endforeach</x-admin.field>
                <x-admin.field label="Amount Received (₱)" name="amount_received" type="number" min="0.01" step="0.01" max="999999.99" placeholder="Enter payment amount" />
                <x-admin.field label="Payment Date and Time" name="received_at" type="datetime-local" />
                <x-admin.field label="Receipt Reference (Optional)" name="receipt_reference" :required="false" maxlength="80" placeholder="Enter reference number" />
                <button class="btn btn-primary" type="submit">Save Payment</button><p class="ts-form-message" role="status" hidden></p>
            </form>
        </x-admin.panel>
        <x-admin.panel title="Recent Payment History"><p class="ts-muted">Search by date, driver or tricycle.</p>
            <label class="visually-hidden" for="payment-search">Search payments</label><input class="form-control mb-3" id="payment-search" type="search" placeholder="Search driver, unit or date…">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Payment history"><table class="table ts-table"><caption class="visually-hidden">Recorded rental payments</caption><thead><tr><th scope="col">Driver / Unit</th><th scope="col">Date</th><th scope="col">Amount</th><th scope="col">Action</th></tr></thead><tbody>
                @foreach($collections as $collection)@foreach($collection->payments as $payment)<tr data-payment-row><td>{{ $payment->driver?->name ?? $collection->assignment->originalDriver->name }}<small>{{ $payment->unit?->unit_number ?? $collection->assignment->unit->unit_number }}</small></td><td>{{ $payment->received_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td><td>₱{{ number_format($payment->amount_received,2) }}</td><td><button class="ts-text-button" type="button" data-payment-detail="{{ $payment->driver?->name ?? $collection->assignment->originalDriver->name }} · {{ $payment->unit?->unit_number ?? $collection->assignment->unit->unit_number }}" data-payment-amount="{{ $payment->amount_received }}" data-payment-url="{{ route('admin.payments.correct',$payment) }}" data-bs-toggle="modal" data-bs-target="#correction-dialog">Correct</button></td></tr>@endforeach @endforeach
            </tbody></table></div><p class="ts-empty" id="payment-empty">No payments match your search.</p>
            <div class="mt-4"><h3>Payment corrections</h3><p class="ts-muted">Corrections void the original while preserving it in payment and activity history.</p></div>
        </x-admin.panel>
    </div>
</section>
