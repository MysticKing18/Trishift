@php
    $inProgressMaintenanceUnitIds = $maintenance->where('status', 'in_progress')->pluck('unit_id')->unique();
    $unitsUnderMaintenance = $units->filter(fn ($u) => $u->status === 'maintenance' || $inProgressMaintenanceUnitIds->contains($u->id));
    $assignedUnitCount = $todayAssignments->pluck('unit_id')->unique()->count();
    $availableTricycles = max(0, $metrics['active_units'] - $assignedUnitCount);
@endphp
<section data-admin-page="dashboard" data-title="Good morning, {{ auth()->user()->name }}!" data-description="Here is a quick overview of today's operations.">
    <div class="ts-toolbar justify-content-end">
        <a class="btn btn-primary" href="#assignments">+ Assign Driver</a>
        <a class="btn btn-soft" href="#collections">₱ Record Payment</a>
    </div>
    <div class="ts-metrics ts-metrics-four">
        <x-admin.metric label="Tricycles in Fleet" :value="$metrics['units']" note="Total registered tricycles" />
        <x-admin.metric label="Collections Today" :value="'₱'.number_format($metrics['collections_today'],2)" note="Total recorded payments for today" tone="primary" />
        <x-admin.metric label="Active Drivers" :value="$metrics['active_drivers']" note="Active driver accounts" />
        <x-admin.metric label="Maintenance Alerts" :value="$unitsUnderMaintenance->count()" note="Units under maintenance" tone="warning" />
    </div>
    <x-admin.panel title="Active Tricycle Assignments" class="ts-dashboard-board">
        <a class="ts-panel-link" href="#assignments">View all assignments</a>
        @if($todayAssignments->isNotEmpty())
            <div class="ts-unit-grid">
                @foreach($todayAssignments as $assignment)
                    @foreach($assignment->segments as $segment)
                        <article class="ts-unit">
                            <div class="ts-unit-heading">
                                <h3>{{ $segment->unit->unit_number }}</h3>
                                <span class="ts-status">{{ ucfirst($assignment->status) }}</span>
                            </div>
                            <strong>{{ $segment->driver->name }}</strong>
                            <p>{{ $segment->starts_at->timezone('Asia/Manila')->format('g:i A') }}–{{ $segment->ends_at->timezone('Asia/Manila')->format('g:i A') }}</p>
                        </article>
                    @endforeach
                @endforeach
            </div>
        @else
            <div class="ts-note">
                <h3>No active assignments</h3>
                <p>Active driver and tricycle assignments will appear here after you create an assignment.</p>
            </div>
        @endif
    </x-admin.panel>
    <div class="ts-columns ts-columns-summary">
        <x-admin.panel title="Maintenance Overview">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h3 class="mb-1">Units Under Maintenance</h3>
                    <p class="ts-muted mb-0">Tricycles currently unavailable for rental.</p>
                </div>
                <span class="ts-badge-warning">{{ $unitsUnderMaintenance->count() }} {{ $unitsUnderMaintenance->count() === 1 ? 'Unit' : 'Units' }}</span>
            </div>
            @if($unitsUnderMaintenance->isEmpty())
                <div class="ts-note mb-3">
                    <h3>All units operational</h3>
                    <p>No tricycles are currently marked as under maintenance.</p>
                </div>
            @else
                <div class="ts-note ts-note-warning mb-3">
                    <h3>{{ $unitsUnderMaintenance->count() }} {{ $unitsUnderMaintenance->count() === 1 ? 'unit requires' : 'units require' }} attention</h3>
                    <p>{{ $unitsUnderMaintenance->pluck('unit_number')->implode(', ') }}</p>
                </div>
            @endif
            <a class="btn btn-soft" href="#maintenance">View Maintenance Records</a>
        </x-admin.panel>
        <x-admin.panel title="Fleet Summary">
            <dl class="ts-summary">
                <div><dt>Total Tricycles</dt><dd>{{ $metrics['units'] }}</dd></div>
                <div><dt>Assigned Tricycles</dt><dd>{{ $assignedUnitCount }}</dd></div>
                <div><dt>Available Tricycles</dt><dd>{{ $availableTricycles }}</dd></div>
                <div><dt>Active Drivers</dt><dd>{{ $metrics['active_drivers'] }}</dd></div>
            </dl>
        </x-admin.panel>
    </div>
</section>
