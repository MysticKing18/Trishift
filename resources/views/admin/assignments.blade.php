<section data-admin-page="assignments" data-title="Daily Assignments" data-description="Manage tricycles, drivers and operating times." hidden>
    <div class="ts-toolbar justify-content-end"><button class="btn btn-primary" data-focus="unit_id" type="button">+ New Assignment</button></div>
    <x-admin.panel title="Assignment Board">
        <form method="get" action="{{ route('admin.dashboard') }}" class="ts-inline-filter"><input type="hidden" name="_screen" value="assignments"><label for="assignment-date">Schedule date</label><input class="form-control" id="assignment-date" name="assignment_date" type="date" value="{{ request('assignment_date', now('Asia/Manila')->toDateString()) }}"><button class="btn btn-soft" type="submit">Apply</button></form>
        <div class="ts-unit-grid">@forelse($assignments as $assignment)@foreach($assignment->segments as $segment)<article class="ts-unit" data-assignment-card data-date="{{ $assignment->starts_at->timezone('Asia/Manila')->toDateString() }}"><div class="ts-unit-heading"><h3>{{ $segment->unit->unit_number }}</h3><span class="ts-status">{{ ucfirst($assignment->status) }}</span></div><strong>{{ $segment->driver->name }}</strong><p>{{ $segment->starts_at->timezone('Asia/Manila')->format('g:i A') }}–{{ $segment->ends_at->timezone('Asia/Manila')->format('g:i A') }}</p><button class="btn btn-soft" type="button" data-bs-toggle="modal" data-bs-target="#swap-dialog" data-assignment-id="{{ $assignment->id }}">Record replacement</button></article>@endforeach @empty<p id="assignment-empty" class="ts-empty">No assignments for this date.</p>@endforelse</div>
        <p class="ts-muted mt-4 mb-0">To change a driver, use Record Swap. Previous operating periods remain in history.</p>
    </x-admin.panel>
    <div class="ts-columns ts-columns-assignment">
        <x-admin.panel title="Create New Assignment">
            <form id="assignment-form" method="post" action="{{ route('admin.assignments.store') }}" class="ts-form-grid">@csrf
                <x-admin.field label="Select Tricycle" name="unit_id" type="select"><option value="">Choose an active unit</option>@foreach($units->where('status','active') as $unit)<option value="{{ $unit->id }}">{{ $unit->unit_number }} · {{ $unit->plate_number }}</option>@endforeach</x-admin.field>
                <x-admin.field label="Select Driver" name="driver_id" type="select"><option value="">Choose an active driver</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->name }} · {{ ucfirst($driver->driver_type) }}</option>@endforeach</x-admin.field>
                <x-admin.field label="Start Date and Time" name="starts_at" type="datetime-local" />
                <x-admin.field label="End Date and Time" name="ends_at" type="datetime-local" />
                <p class="ts-muted ts-full">Choose a driver, unit, and operating period. Overlapping assignments are not allowed.</p>
                <p class="ts-form-message ts-full" role="status" hidden></p>
            </form>
        </x-admin.panel>
        <x-admin.panel title="Assignment Actions"><p class="ts-muted">Save the new assignment here. To record a replacement, use the action on the specific assignment card above.</p><div class="d-grid gap-3 mt-4"><button class="btn btn-primary" type="submit" form="assignment-form">Save Assignment</button></div><hr><p class="ts-muted">Replacement segments preserve the previous driver, tricycle, and operating times in history.</p></x-admin.panel>
    </div>
</section>
