<section data-admin-page="tricycles" data-title="Tricycles" data-description="See the status of each unit and manage rental rates." hidden>
    <div class="ts-toolbar justify-content-end"><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#unit-dialog">+ Add Tricycle</button></div>
    <div class="ts-metrics"><x-admin.metric label="Total Units" :value="$metrics['units']" note="Registered units" tone="primary" /><x-admin.metric label="Available or Assigned" :value="$metrics['active_units']" note="Active fleet" /><x-admin.metric label="Under Maintenance" :value="$units->where('status','maintenance')->count()" note="Unavailable for assignment" tone="warning" /></div>
    <x-admin.panel title="Fleet Overview">
        <div class="ts-directory-filter"><x-admin.field label="Search unit or plate" name="unit-search" type="search" :required="false" placeholder="Search fleet…" /><x-admin.field label="Status" name="unit-status" type="select" :required="false"><option value="">All statuses</option><option>active</option><option>maintenance</option><option>inactive</option></x-admin.field></div>
        <div class="ts-unit-grid">
            @foreach($units as $unit)<article class="ts-unit ts-fleet-card {{ $unit->status !== 'active' ? 'ts-unit-warning' : '' }}" data-unit-card data-status="{{ $unit->status }}" data-search="{{ $unit->unit_number }} {{ $unit->plate_number }} {{ $unit->model }}">
                <div class="ts-vehicle-placeholder">TRICYCLE</div><div class="ts-unit-heading"><h3>{{ $unit->unit_number }}</h3><span class="ts-status {{ $unit->status !== 'active' ? 'ts-status-warning' : '' }}">{{ ucfirst($unit->status) }}</span></div><hr><p>Daily rate</p><strong class="ts-rate">₱{{ number_format($unit->daily_rate,2) }}</strong><p class="mt-2">{{ $unit->plate_number }} · {{ $unit->model }}</p><button class="btn btn-soft w-100" data-unit-detail="{{ $unit->unit_number }}" data-plate="{{ $unit->plate_number }}" data-model="{{ $unit->model }}" data-rate="{{ number_format($unit->daily_rate,2) }}" data-status="{{ ucfirst($unit->status) }}" data-archive-url="{{ route('admin.tricycles.archive',$unit) }}" data-bs-toggle="modal" data-bs-target="#unit-details-dialog" type="button">View Unit Details</button>
            </article>@endforeach
        </div><p class="ts-empty" id="unit-empty">No units match these filters.</p>
    </x-admin.panel><div class="ts-note"><h3>Before assigning a unit</h3><p>Tricycles marked Maintenance should not receive new assignments.</p></div>
</section>

