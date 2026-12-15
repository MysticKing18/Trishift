<section data-admin-page="assignments" data-title="Daily Assignments" data-description="Manage tricycles, drivers and operating times." hidden>
    <div class="ts-toolbar justify-content-end">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#new-assignment-dialog">+ New Assignment</button>
        <button class="btn btn-soft" type="button" data-bs-toggle="modal" data-bs-target="#swap-dialog">Record Driver Swap</button>
    </div>
    <x-admin.panel title="Assignment Board">
        <form method="get" action="{{ route('admin.dashboard') }}#assignments" class="ts-inline-filter">
            <input type="hidden" name="_screen" value="assignments">
            <label for="assignment-date">Search assignments for a date</label>
            <input class="form-control" id="assignment-date" name="assignment_date" type="date" value="{{ request('assignment_date') }}" onchange="this.form.submit()">
            <a class="btn btn-soft" href="{{ route('admin.dashboard') }}#assignments">Clear Date</a>
        </form>
        <p class="ts-muted mb-3">Select a date to see which drivers were assigned to each tricycle.</p>
        <p hidden id="assignment-no-match" role="status" class="ts-empty">No assignments match your search.</p>
        @if($assignments->isNotEmpty())
            <div class="table-responsive ts-assignment-table-wrap" tabindex="0" role="region" aria-label="Assignment board">
                <table class="table ts-table">
                    <caption class="visually-hidden">Daily tricycle assignments</caption>
                    <thead>
                        <tr>
                            <th scope="col">Driver</th>
                            <th scope="col">Tricycle</th>
                            <th scope="col">Start Date</th>
                            <th scope="col">Expected Return</th>
                            <th scope="col">Daily Rate</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                            <th scope="col">Swap History</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assignments as $assignment)
                            @php
                                $segments = $assignment->segments->sortBy('starts_at')->values();
                                $isCompleted = $assignment->status === 'completed';
                                $statusLabel = $isCompleted ? 'Completed' : 'Active';
                                $driverName = $assignment->originalDriver?->name ?? $segments->first()?->driver?->name ?? '—';
                                $unitNumber = $assignment->unit?->unit_number ?? $segments->first()?->unit?->unit_number ?? '—';
                                $startLocal = $assignment->starts_at->timezone('Asia/Manila')->startOfDay();
                                $endLocal = $assignment->ends_at->timezone('Asia/Manila')->startOfDay();
                                $days = max(1, (int) $startLocal->diffInDays($endLocal));
                                $unitDailyRate = (float) ($assignment->unit?->daily_rate ?? 0);
                                $totalRate = $unitDailyRate * $days;
                                $remainingBalance = round((float) $assignment->collections
                                    ->where('status', '!=', 'voided')
                                    ->sum(function ($collection) {
                                        $paid = (float) $collection->payments->where('status', 'recorded')->sum('amount_received');
                                        return max(0, (float) $collection->expected_amount - $paid);
                                    }), 2);
                            @endphp
                            <tr data-assignment-card data-date="{{ $assignment->starts_at->timezone('Asia/Manila')->toDateString() }}">
                                <th scope="row">{{ $driverName }}</th>
                                <td>{{ $unitNumber }}</td>
                                <td>{{ $assignment->starts_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                                <td>{{ $assignment->ends_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                                <td>
                                    ₱{{ number_format($totalRate, 2) }}
                                    @if($days > 1)
                                        <small class="d-block ts-muted">{{ $days }} days &times; ₱{{ number_format($unitDailyRate, 2) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="ts-status {{ $isCompleted ? 'ts-status-completed' : 'ts-status-active' }}">{{ $statusLabel }}</span>
                                </td>
                                <td>
                                    @if(! $isCompleted)
                                        <form method="post" action="{{ route('admin.assignments.complete', $assignment) }}" class="d-inline ts-complete-form" data-remaining-balance="{{ number_format($remainingBalance, 2, '.', '') }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-success btn-sm ts-complete-btn" type="submit">Complete</button>
                                        </form>
                                    @endif
                                </td>
                                <td>
                                    @if($segments->count() > 1)
                                        @for($i = 1; $i < $segments->count(); $i++)
                                            @php($prev = $segments[$i - 1])
                                            @php($curr = $segments[$i])
                                            <div class="mb-1">
                                                <strong>{{ $prev->driver?->name ?? 'Driver' }} &rarr; {{ $curr->driver?->name ?? 'Driver' }}</strong>
                                                <small class="d-block ts-muted">{{ $curr->starts_at->timezone('Asia/Manila')->format('M j, Y') }}</small>
                                                @if($curr->change_reason)
                                                    <small class="d-block ts-muted">{{ $curr->change_reason }}</small>
                                                @endif
                                            </div>
                                        @endfor
                                    @else
                                        <span class="ts-muted">No swaps</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p id="assignment-empty" class="ts-empty">No assignments have been recorded yet.</p>
        @endif
        <p class="ts-muted mt-4 mb-0">Previous assignment records are retained for history.</p>
    </x-admin.panel>
    <div class="ts-note">
        <h3>Helpful tip</h3>
        <p>Use + New Assignment to schedule a driver and unit, or Record Driver Swap to record a replacement while keeping previous operating periods in history.</p>
    </div>
</section>
