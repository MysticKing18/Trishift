<x-admin.dialog id="new-assignment-dialog" title="Create New Assignment"><form id="assignment-form" method="post" action="{{ route('admin.assignments.store') }}" class="ts-form-grid">@csrf
    <x-admin.field id="assignment-unit-id" label="Select Tricycle" name="unit_id" type="select"><option value="">Choose an available unit</option>@foreach($units->where('status','active') as $unit)<option value="{{ $unit->id }}" data-daily-rate="{{ number_format((float) $unit->daily_rate, 2, '.', '') }}">{{ $unit->unit_number }} · {{ $unit->plate_number }}</option>@endforeach</x-admin.field>
    <x-admin.field id="assignment-driver-id" label="Select Driver" name="driver_id" type="select"><option value="">Choose an active driver</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->name }} · {{ ucfirst($driver->driver_type) }}</option>@endforeach</x-admin.field>
    <x-admin.field id="assignment-starts-at" label="Start Date" name="starts_at" type="date" />
    <x-admin.field id="assignment-ends-at" label="Expected Return Date" name="ends_at" type="date" />
    <x-admin.field id="assignment-notes" label="Notes" name="notes" type="text" :required="false" maxlength="500" placeholder="Optional assignment notes" />
    <p id="assignment-rate-preview" class="ts-muted ts-full mb-0" hidden></p>
    <div class="ts-form-actions ts-full justify-content-end"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Assignment</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="swap-dialog" title="Record Driver Swap"><form id="swap-form" method="post" action="{{ route('admin.assignments.swap',['assignment'=>0]) }}" data-base-action="{{ route('admin.assignments.swap',['assignment'=>0]) }}" class="ts-form-stack">@csrf
    <div class="ts-field">
        <label for="swap-assignment-select">Current Assignment <span class="ts-required" aria-hidden="true">*</span></label>
        <select id="swap-assignment-select" class="form-select" required>
            <option value="">Select an active assignment</option>
            @foreach($assignments->where('status', '!=', 'completed') as $assignment)
                <option value="{{ $assignment->id }}" data-starts-at="{{ $assignment->starts_at->timezone('Asia/Manila')->format('Y-m-d\TH:i') }}" data-ends-at="{{ $assignment->ends_at->timezone('Asia/Manila')->format('Y-m-d\TH:i') }}">{{ $assignment->unit?->unit_number ?? 'Unit' }} · {{ $assignment->originalDriver?->name ?? 'Driver' }} ({{ $assignment->starts_at->timezone('Asia/Manila')->format('M j, g:i A') }}–{{ $assignment->ends_at->timezone('Asia/Manila')->format('M j, g:i A') }})</option>
            @endforeach
        </select>
    </div>
    <x-admin.field id="swap-driver-id" label="Replacement Driver" name="driver_id" type="select"><option value="">Choose replacement driver</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->name }}</option>@endforeach</x-admin.field>
    <x-admin.field id="swap-unit-id" label="Replacement Tricycle (optional)" name="unit_id" type="select" :required="false"><option value="">Keep current tricycle</option>@foreach($units->where('status','active') as $unit)<option value="{{ $unit->id }}">{{ $unit->unit_number }} · {{ $unit->plate_number }}</option>@endforeach</x-admin.field>
    <x-admin.field id="swap-at" label="Swap Date and Time" name="swap_at" type="datetime-local" />
    <x-admin.field id="swap-reason" label="Reason for Swap" name="reason" maxlength="250" />
    <p class="ts-muted mb-0">The earlier operating segment is retained in history.</p><div class="ts-form-actions justify-content-end"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Driver Swap</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="record-payment-dialog" title="Record Rental Payment"><p class="ts-muted">Choose an assignment to connect the payment.</p><form id="record-payment-form" method="post" action="{{ route('admin.payments.store') }}" class="ts-form-stack">@csrf
    <input type="hidden" name="submission_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <x-admin.field id="payment-collection-id" label="Daily Assignment Obligation" name="rental_collection_id" type="select"><option value="">Select an open collection</option>@foreach($openCollections as $collection)@php($paid=$collection->paid ?? 0)<option value="{{ $collection->id }}">{{ $collection->due_on->format('M j') }} · {{ $collection->assignment->originalDriver->name }} · {{ $collection->assignment->unit->unit_number }} · Balance ₱{{ number_format(max(0,$collection->expected_amount-$paid),2) }}</option>@endforeach</x-admin.field>
    <x-admin.field id="payment-amount-received" label="Amount Received (₱)" name="amount_received" type="number" min="0.01" step="0.01" max="999999.99" placeholder="Enter payment amount" />
    <x-admin.field id="payment-received-at" label="Payment Date and Time" name="received_at" type="datetime-local" />
    <x-admin.field id="payment-receipt-reference" label="Receipt Reference (Optional)" name="receipt_reference" :required="false" maxlength="80" placeholder="Enter reference number" />
    <div class="ts-form-actions justify-content-end"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Payment</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="correction-dialog" title="Void and Replace Payment"><p id="correction-record"></p><p class="ts-muted">The original payment will remain in history as voided.</p><form id="correction-form" method="post" action="{{ route('admin.payments.correct',['rentalPayment'=>0]) }}" class="ts-form-stack">@csrf
    <x-admin.field id="correction-amount" label="Replacement Amount (₱)" name="amount_received" type="number" min="0.01" max="999999.99" step="0.01" />
    <x-admin.field id="correction-reason" label="Reason for Correction" name="reason" maxlength="250" />
    <label class="form-check"><input type="checkbox" class="form-check-input" name="confirm" value="1" required><span class="form-check-label">I understand that the original payment must be retained. <span class="ts-required" aria-hidden="true">*</span></span></label><div class="ts-form-actions"><button type="submit" class="btn btn-primary flex-fill">Confirm Correction</button><button type="reset" class="btn btn-soft">Reset</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="driver-dialog" title="Add New Driver"><form method="post" action="{{ route('admin.drivers.store') }}" class="ts-form-stack">@csrf
    <x-admin.field id="driver-name" label="Driver Name" name="name" maxlength="150" />
    <x-admin.field id="driver-contact" label="Contact Number" name="contact" type="tel" maxlength="30" pattern="[0-9+()\s-]{7,30}" />
    <x-admin.field id="driver-type" label="Driver Type" name="driver_type" type="select"><option value="regular">Regular</option><option value="substitute">Substitute</option></x-admin.field>
    <hr class="my-1">
    <h3 class="fs-5 mb-0">Driver Login Account</h3>
    <x-admin.field id="driver-username" label="Username" name="username" type="text" :required="false" maxlength="255" />
    <x-admin.field id="driver-email" label="Email Address" name="email" type="email" :required="false" maxlength="255" />
    <div class="ts-field">
        <label for="driver-password">Password</label>
        <div class="input-group">
            <input id="driver-password" class="form-control" name="password" type="password" minlength="12" autocomplete="new-password">
            <button class="btn btn-white border px-3" type="button" data-toggle-password="driver-password" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="ts-field">
        <label for="driver-password-confirmation">Confirm Password</label>
        <div class="input-group">
            <input id="driver-password-confirmation" class="form-control" name="password_confirmation" type="password" minlength="12" autocomplete="new-password">
            <button class="btn btn-white border px-3" type="button" data-toggle-password="driver-password-confirmation" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="ts-form-actions justify-content-end"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Add Driver</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="profile-dialog" title="Driver Profile"><h3 id="profile-name"></h3><dl class="ts-summary"><div><dt>Type</dt><dd id="profile-type"></dd></div><div><dt>Status</dt><dd id="profile-status"></dd></div><div><dt>Contact</dt><dd id="profile-contact"></dd></div></dl><h3>Assignment history</h3><p id="profile-history" class="ts-muted"></p>
    <details class="mb-4">
        <summary class="fw-semibold text-success">Edit driver</summary>
        <form id="edit-driver" method="post" class="d-grid gap-3 mt-3">
            @csrf
            @method('PATCH')
            <input type="hidden" name="version">
            <div class="ts-field"><label for="edit-driver-name">Driver name <span class="ts-required" aria-hidden="true">*</span></label><input id="edit-driver-name" class="form-control" name="name" maxlength="150" required></div>
            <div class="ts-field"><label for="edit-driver-contact">Contact number</label><input id="edit-driver-contact" class="form-control" type="tel" maxlength="30" name="contact"></div>
            <div class="ts-field"><label for="edit-driver-type">Driver type <span class="ts-required" aria-hidden="true">*</span></label><select id="edit-driver-type" class="form-select" name="driver_type" required>
                <option value="regular">Regular</option>
                <option value="substitute">Substitute</option>
            </select></div>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>
    </details>
    <button type="button" class="btn btn-outline-danger" data-archive-kind="driver">Archive Driver</button></x-admin.dialog>
<x-admin.dialog id="edit-driver-dialog" title="Edit Driver Information"><form id="edit-driver-form" method="post" action="#" class="ts-form-stack mt-0">@csrf @method('PATCH')
    <input type="hidden" name="version">
    <h3 class="fs-6 mb-0">Personal Information</h3>
    <x-admin.field id="edit-driver-info-name" label="Driver Name" name="name" maxlength="150" />
    <x-admin.field id="edit-driver-info-contact" label="Contact Number" name="contact" type="tel" :required="false" maxlength="30" pattern="[0-9+()\s-]{7,30}" />
    <x-admin.field id="edit-driver-info-type" label="Driver Type" name="driver_type" type="select"><option value="regular">Regular</option><option value="substitute">Substitute</option></x-admin.field>
    <hr class="my-1">
    <h3 class="fs-6 mb-0">Login Account</h3>
    <x-admin.field id="edit-driver-info-username" label="Username" name="username" type="text" :required="false" maxlength="255" />
    <x-admin.field id="edit-driver-info-email" label="Email Address" name="email" type="email" :required="false" maxlength="255" />
    <hr class="my-1">
    <h3 class="fs-6 mb-0">Change Password</h3>
    <p class="ts-muted mb-0">Leave these fields empty if you do not want to change the password.</p>
    <div class="ts-field">
        <label for="edit-driver-password">New Password</label>
        <div class="input-group">
            <input id="edit-driver-password" class="form-control" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current password">
            <button class="btn btn-white border px-3" type="button" data-toggle-password="edit-driver-password" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="ts-field">
        <label for="edit-driver-password-confirmation">Confirm New Password</label>
        <div class="input-group">
            <input id="edit-driver-password-confirmation" class="form-control" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" placeholder="Re-enter the new password">
            <button class="btn btn-white border px-3" type="button" data-toggle-password="edit-driver-password-confirmation" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="ts-form-actions justify-content-end"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Changes</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="unit-dialog" title="Add Tricycle"><form method="post" action="{{ route('admin.tricycles.store') }}" class="ts-form-stack">@csrf
    <x-admin.field id="unit-number" label="Unit Number" name="unit_number" maxlength="30" placeholder="Unit 04" />
    <x-admin.field id="unit-plate" label="Plate Number" name="plate_number" maxlength="30" />
    <x-admin.field id="unit-model" label="Model" name="model" maxlength="100" />
    <x-admin.field id="unit-daily-rate" label="Daily Rental Rate (₱)" name="daily_rate" type="number" min="0.01" max="999999.99" step="0.01" />
    <x-admin.field id="unit-form-status" label="Status" name="status" type="select"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></x-admin.field><div class="ts-form-actions"><button type="submit" class="btn btn-primary flex-fill">Add Tricycle</button><button type="reset" class="btn btn-soft">Reset</button></div>
</form></x-admin.dialog>
<x-admin.dialog id="unit-details-dialog" title="Unit Details"><h3 id="unit-detail-name"></h3><dl class="ts-summary"><div><dt>Plate</dt><dd id="unit-detail-plate"></dd></div><div><dt>Model</dt><dd id="unit-detail-model"></dd></div><div><dt>Daily rate</dt><dd id="unit-detail-rate"></dd></div><div><dt>Status</dt><dd id="unit-detail-status"></dd></div></dl>
    <div id="edit-unit-panel" class="mb-4" hidden>
        <form id="edit-unit-form" method="post" action="#" class="ts-form-stack mt-3">@csrf @method('PATCH')
            <x-admin.field id="edit-unit-number" label="Unit Number" name="unit_number" maxlength="30" />
            <x-admin.field id="edit-unit-plate" label="Plate Number" name="plate_number" maxlength="30" />
            <x-admin.field id="edit-unit-model" label="Model" name="model" maxlength="100" />
            <x-admin.field id="edit-unit-rate" label="Daily Rental Rate (₱)" name="daily_rate" type="number" min="0.01" max="999999.99" step="0.01" />
            <x-admin.field id="edit-unit-status" label="Status" name="status" type="select"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></x-admin.field>
            <button class="btn btn-primary w-100 text-center" type="submit">Save Changes</button>
        </form>
    </div>
    <div id="unit-detail-actions" class="ts-form-actions">
        <button type="button" class="btn btn-soft" id="unit-edit-trigger">Edit</button>
        <button type="button" class="btn btn-outline-danger" data-archive-kind="unit">Archive Tricycle</button>
    </div>
</x-admin.dialog>
<x-admin.dialog id="archive-dialog" title="Archive Record"><p id="archive-record"></p><p class="ts-muted">Archiving disables new assignments but retains historical records.</p><form id="archive-form" method="post" action="#" class="ts-form-stack">@csrf @method('PATCH')
    <x-admin.field id="archive-reason" label="Reason" name="reason" maxlength="250" /><label class="form-check"><input type="checkbox" class="form-check-input" required><span class="form-check-label">Confirm archiving this record. <span class="ts-required" aria-hidden="true">*</span></span></label><button type="submit" class="btn btn-outline-danger">Archive Record</button>
</form></x-admin.dialog>
<x-admin.dialog id="activity-dialog" title="View Record">
    <div class="ts-note mb-4">
        <h3 id="activity-record" class="fs-5 mb-1"></h3>
        <p id="activity-summary" class="mb-0"></p>
    </div>
    <h3 class="fs-6 mb-3">Audit information</h3>
    <div class="ts-form-grid">
        <div class="ts-field">
            <label for="activity-datetime">Date &amp; time</label>
            <input id="activity-datetime" class="form-control" type="text" readonly>
        </div>
        <div class="ts-field">
            <label for="activity-admin">Administrator</label>
            <input id="activity-admin" class="form-control" type="text" readonly>
        </div>
    </div>
    <p id="activity-reason" class="ts-muted mt-3 mb-0" hidden></p>
</x-admin.dialog>
<x-admin.dialog id="maintenance-dialog" title="Record Service Details"><form id="maintenance-form" method="post" action="{{ route('admin.maintenance.store') }}" class="ts-form-stack">@csrf
    <x-admin.field id="service-unit" label="Tricycle Unit" name="unit_id" type="select"><option value="">Choose unit</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->unit_number }} · {{ $unit->plate_number }}</option>@endforeach</x-admin.field>
    <x-admin.field id="service-type" label="Service Type" name="service_type" type="select"><option value="">Choose service type</option><option value="oil_change">Oil change</option><option value="repair">Repair</option><option value="inspection">Inspection</option><option value="other">Other</option></x-admin.field>
    <div class="ts-field" id="service-other-reason-wrap" hidden>
        <label for="service-other-reason">Specify Other Reason <span class="ts-required" aria-hidden="true">*</span></label>
        <input id="service-other-reason" class="form-control" name="other_reason" type="text" maxlength="250" placeholder="Enter the reason for maintenance">
    </div>
    <x-admin.field id="service-action" label="Maintenance Action" name="maintenance_action" type="select" :required="false"><option value="schedule">Schedule Maintenance</option><option value="start_now">Start Maintenance Immediately</option></x-admin.field>
    <p class="ts-muted mb-0">Scheduled maintenance will not change the tricycle's availability. Starting immediately will change its status to Maintenance.</p>
    <x-admin.field id="service-date" label="Service Date" name="service_date" type="date" />
    <x-admin.field id="service-cost" label="Service Cost (₱)" name="cost" type="number" min="0" step="0.01" max="999999.99" placeholder="Enter amount" />
    <x-admin.field id="service-next-date" label="Next Service Date (Optional)" name="next_service_date" type="date" :required="false" />
    <x-admin.field id="service-description" label="Notes (Optional)" name="description" type="text" :required="false" maxlength="2000" placeholder="Additional service details" />
    <div class="ts-form-actions justify-content-end"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Service Record</button></div>
</form></x-admin.dialog>
