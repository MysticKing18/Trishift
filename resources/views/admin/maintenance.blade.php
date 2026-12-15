@php
    $todayDate = now('Asia/Manila')->toDateString();
    $costAsOfToday = (float) $maintenance->filter(fn ($r) => $r->service_date->toDateString() <= $todayDate)->sum('cost');
    $totalServiceCost = (float) $maintenance->sum('cost');
    $upcomingRecords = $maintenance->filter(fn ($r) => ($r->status ?? 'completed') === 'in_progress')
        ->sortBy(fn ($r) => $r->next_service_date?->toDateString() ?? $r->service_date->toDateString());
    $completedHistory = $maintenance->filter(fn ($r) => ($r->status ?? 'completed') === 'completed');
@endphp
<section data-admin-page="maintenance" data-title="Maintenance" data-description="Keep track of oil changes, repairs and next service dates." hidden>
    <div class="ts-toolbar justify-content-end">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#maintenance-dialog">+ Record Maintenance</button>
    </div>
    <div class="ts-metrics">
        <x-admin.metric label="Service Reminders" :value="$metrics['maintenance_due']" note="Upcoming or overdue services" tone="primary" />
        <x-admin.metric label="Total Cost as of Today" :value="'₱'.number_format($costAsOfToday,2)" note="Maintenance expenses recorded up to today" />
        <x-admin.metric label="Total Service Cost" :value="'₱'.number_format($totalServiceCost,2)" note="Total recorded maintenance expenses" />
    </div>
    <x-admin.panel title="Upcoming Maintenance">
        <p class="ts-muted">Monitor upcoming services and manage ongoing maintenance.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Upcoming maintenance">
            <table class="table ts-table">
                <caption class="visually-hidden">Upcoming and ongoing maintenance</caption>
                <thead>
                    <tr>
                        <th scope="col">Tricycle</th>
                        <th scope="col">Service Type</th>
                        <th scope="col">Service Date</th>
                        <th scope="col">Reminder</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($upcomingRecords as $record)
                        @php($isInProgress = ($record->status ?? 'completed') === 'in_progress')
                        @php($isOverdue = $record->next_service_date && $record->next_service_date->toDateString() < $todayDate)
                        <tr>
                            <th scope="row">{{ $record->unit->unit_number }}</th>
                            <td>{{ ucfirst(str_replace('_', ' ', $record->service_type)) }}</td>
                            <td>{{ $record->service_date->format('M j, Y') }}</td>
                            <td>
                                @if(! $record->next_service_date)
                                    <span class="ts-status ts-status-active">On time</span>
                                @elseif($isOverdue)
                                    <span class="ts-status ts-status-overdue">Overdue</span>
                                @else
                                    <span class="ts-status ts-status-warning">Upcoming</span>
                                @endif
                            </td>
                            <td>
                                <span class="ts-status {{ $isInProgress ? 'ts-status-progress' : 'ts-status-active' }}">{{ $isInProgress ? 'In Progress' : 'Completed' }}</span>
                            </td>
                            <td>
                                @if($isInProgress)
                                    <form method="post" action="{{ route('admin.maintenance.complete', $record) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-success btn-sm ts-complete-btn" type="submit">Mark as Completed</button>
                                    </form>
                                @else
                                    <span class="ts-muted">Completed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center ts-muted">No upcoming or ongoing maintenance.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.panel>
    <x-admin.panel title="Maintenance History">
        <p class="ts-muted">Review completed tricycle services and their expenses.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Maintenance history">
            <table class="table ts-table">
                <caption class="visually-hidden">Completed maintenance service history</caption>
                <thead>
                    <tr>
                        <th scope="col">Tricycle</th>
                        <th scope="col">Service Type</th>
                        <th scope="col">Service Date</th>
                        <th scope="col">Cost</th>
                        <th scope="col">Next Service</th>
                        <th scope="col">Status</th>
                        <th scope="col">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($completedHistory as $record)
                        <tr>
                            <th scope="row">{{ $record->unit->unit_number }}</th>
                            <td>{{ ucfirst(str_replace('_', ' ', $record->service_type)) }}</td>
                            <td>{{ $record->service_date->format('M j, Y') }}</td>
                            <td>₱{{ number_format($record->cost ?? 0, 2) }}</td>
                            <td>{{ $record->next_service_date?->format('M j, Y') ?? '—' }}</td>
                            <td><span class="ts-status ts-status-active">Completed</span></td>
                            <td>{{ $record->description ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center ts-muted">No completed service records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.panel>
</section>
