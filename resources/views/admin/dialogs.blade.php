<x-admin.dialog id="swap-dialog" title="Record Driver or Unit Replacement"><form id="swap-form" method="post" action="{{ route('admin.assignments.swap',['assignment'=>0]) }}" data-base-action="{{ route('admin.assignments.swap',['assignment'=>0]) }}" class="ts-form-stack">@csrf
    <input type="hidden" id="swap-assignment-id" value="">
    <x-admin.field label="Replacement Driver" name="driver_id" type="select"><option value="">Choose active driver</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->name }}</option>@endforeach</x-admin.field>
    <x-admin.field label="Replacement Tricycle (optional)" name="unit_id" type="select" :required="false"><option value="">Keep current tricycle</option>@foreach($units->where('status','active') as $unit)<option value="{{ $unit->id }}">{{ $unit->unit_number }} · {{ $unit->plate_number }}</option>@endforeach</x-admin.field>
    <x-admin.field label="Replacement starts at" name="swap_at" type="datetime-local" />
    <x-admin.field label="Reason" name="reason" maxlength="250" />
    <p class="ts-muted">The earlier operating segment is retained in history.</p><button type="submit" class="btn btn-primary">Record Replacement</button>
</form></x-admin.dialog>
<x-admin.dialog id="correction-dialog" title="Void and Replace Payment"><p id="correction-record"></p><p class="ts-muted">The original payment will remain in history as voided.</p><form id="correction-form" method="post" action="{{ route('admin.payments.correct',['rentalPayment'=>0]) }}" class="ts-form-stack">@csrf
    <x-admin.field label="Replacement Amount (₱)" name="amount_received" type="number" min="0.01" max="999999.99" step="0.01" />
    <x-admin.field label="Reason for Correction" name="reason" maxlength="250" />
    <label class="form-check"><input type="checkbox" class="form-check-input" name="confirm" value="1" required><span class="form-check-label">I understand that the original payment must be retained.</span></label><button type="submit" class="btn btn-primary">Confirm Correction</button>
</form></x-admin.dialog>
<x-admin.dialog id="driver-dialog" title="Add New Driver"><form method="post" action="{{ route('admin.drivers.store') }}" class="ts-form-stack">@csrf
    <x-admin.field label="Driver Name" name="name" maxlength="150" />
    <x-admin.field label="Contact Number" name="contact" type="tel" maxlength="30" pattern="[0-9+()\s-]{7,30}" />
    <x-admin.field label="Driver Type" name="driver_type" type="select"><option value="regular">Regular</option><option value="substitute">Substitute</option></x-admin.field>
    <p class="ts-muted">To create this driver's read-only login now, provide an email and a password.</p>
    <x-admin.field label="Login email (optional)" name="email" type="email" :required="false" maxlength="255" />
    <x-admin.field label="Login password (12+ characters)" name="password" type="password" :required="false" minlength="12" />
    <x-admin.field label="Confirm login password" name="password_confirmation" type="password" :required="false" minlength="12" />
    <button type="submit" class="btn btn-primary">Add Driver</button>
</form></x-admin.dialog>
<x-admin.dialog id="profile-dialog" title="Driver Profile"><h3 id="profile-name"></h3><dl class="ts-summary"><div><dt>Type</dt><dd id="profile-type"></dd></div><div><dt>Status</dt><dd id="profile-status"></dd></div><div><dt>Contact</dt><dd id="profile-contact"></dd></div></dl><h3>Assignment history</h3><p id="profile-history" class="ts-muted"></p><button type="button" class="btn btn-outline-danger" data-archive-kind="driver">Archive Driver</button></x-admin.dialog>
<x-admin.dialog id="unit-dialog" title="Add Tricycle"><form method="post" action="{{ route('admin.tricycles.store') }}" class="ts-form-stack">@csrf
    <x-admin.field label="Unit Number" name="unit_number" maxlength="30" placeholder="Unit 04" />
    <x-admin.field label="Plate Number" name="plate_number" maxlength="30" />
    <x-admin.field label="Model" name="model" maxlength="100" />
    <x-admin.field label="Daily Rental Rate (₱)" name="daily_rate" type="number" min="0.01" max="999999.99" step="0.01" />
    <x-admin.field label="Status" name="status" type="select"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></x-admin.field><button type="submit" class="btn btn-primary">Add Tricycle</button>
</form></x-admin.dialog>
<x-admin.dialog id="unit-details-dialog" title="Unit Details"><h3 id="unit-detail-name"></h3><dl class="ts-summary"><div><dt>Plate</dt><dd id="unit-detail-plate"></dd></div><div><dt>Model</dt><dd id="unit-detail-model"></dd></div><div><dt>Daily rate</dt><dd id="unit-detail-rate"></dd></div><div><dt>Status</dt><dd id="unit-detail-status"></dd></div></dl><button type="button" class="btn btn-outline-danger" data-archive-kind="unit">Archive Tricycle</button></x-admin.dialog>
<x-admin.dialog id="archive-dialog" title="Archive Record"><p id="archive-record"></p><p class="ts-muted">Archiving disables new assignments but retains historical records.</p><form id="archive-form" method="post" action="#" class="ts-form-stack">@csrf @method('PATCH')
    <x-admin.field label="Reason" name="reason" maxlength="250" /><label class="form-check"><input type="checkbox" class="form-check-input" required><span class="form-check-label">Confirm archiving this record.</span></label><button type="submit" class="btn btn-outline-danger">Archive Record</button>
</form></x-admin.dialog>
<x-admin.dialog id="activity-dialog" title="Activity Details"><h3 id="activity-record"></h3><p id="activity-actor" class="ts-muted"></p><pre id="activity-change" class="text-wrap"></pre><p class="ts-muted">Read-only audit record.</p></x-admin.dialog>
