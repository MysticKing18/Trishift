<section data-admin-page="dashboard" data-title="Welcome, {{ auth()->user()->name }}" data-description="Here is a quick overview of today's operations.">
    <div class="ts-toolbar"><a class="btn btn-primary" href="#assignments">+ Assign Driver</a><a class="btn btn-soft" href="#collections">₱ Record Payment</a><a class="btn btn-white" href="#maintenance">+ Add Maintenance</a></div>
    <div class="ts-metrics ts-metrics-four">
        <x-admin.metric label="Tricycles in Fleet" :value="$metrics['units']" note="Registered units" />
        <x-admin.metric label="Collections Today" :value="'₱'.number_format($metrics['collections_today'],2)" note="Recorded payments" tone="primary" />
        <x-admin.metric label="Active Drivers" :value="$metrics['active_drivers']" note="Regular and substitute" />
        <x-admin.metric label="Maintenance Alerts" :value="$metrics['maintenance_due']" note="Due or overdue" tone="warning" />
    </div>
        <x-admin.panel title="Today's Tricycle Assignments" class="ts-dashboard-board"><a class="ts-panel-link" href="#assignments">View all assignments</a><div class="ts-unit-grid">@forelse($assignments as $assignment)@foreach($assignment->segments as $segment)<article class="ts-unit"><div class="ts-unit-heading"><h3>{{ $segment->unit->unit_number }}</h3><span class="ts-status">{{ ucfirst($assignment->status) }}</span></div><strong>{{ $segment->driver->name }}</strong><p>{{ $segment->starts_at->timezone('Asia/Manila')->format('g:i A') }}–{{ $segment->ends_at->timezone('Asia/Manila')->format('g:i A') }}</p></article>@endforeach @empty<p class="ts-empty">No assignments for today.</p>@endforelse</div></x-admin.panel>
    <div class="ts-columns ts-columns-summary">
        <x-admin.panel title="Important Reminders"><div class="ts-note"><h3>{{ $metrics['maintenance_due'] }} service reminders due or overdue</h3><p>Reminder totals use recorded next-service dates.</p></div></x-admin.panel>
        <x-admin.panel title="Quick Summary"><dl class="ts-summary"><div><dt>Open rental obligations</dt><dd>{{ $metrics['open_collections'] }}</dd></div><div><dt>Assigned segments today</dt><dd>{{ $metrics['assigned_today'] }}</dd></div></dl><p class="ts-muted">{{ $metrics['active_units'] }} active tricycles are registered.</p></x-admin.panel>
    </div>
</section>
