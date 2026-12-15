@extends('layouts.user')
@php
    $activePage = 'assignments';
    $today = now('Asia/Manila')->startOfDay();
    $selectedPeriod = request('period', 'today');
    $hasVisibleAssignment = false;
    $orderedSegments = ($segments ?? collect())->sortBy(function ($segment) {
        $status = $segment->assignment->status ?? 'scheduled';
        $priority = match ($status) {
            'active' => 0,
            'scheduled' => 1,
            default => 2,
        };
        return [$priority, -($segment->starts_at?->timestamp ?? 0)];
    })->values();
    $hasOpenAssignment = $orderedSegments->contains(function ($segment) use ($today) {
        $status = $segment->assignment->status ?? 'scheduled';
        if (! in_array($status, ['active', 'scheduled'], true)) {
            return false;
        }
        $endDay = $segment->ends_at->timezone('Asia/Manila')->startOfDay();
        return $endDay->gte($today);
    });
@endphp
@section('document-title', 'Assignments')
@section('page-title', 'Assignments')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Assignments</h2>
        <p>View your assigned tricycle and operating period.</p>
    </div>

    <x-user.period-filter label="Assignment date" target="assignments" :selected="$selectedPeriod" />

    @if ($orderedSegments->isNotEmpty())
        @foreach ($orderedSegments as $segment)
            @php
                $assignment = $segment->assignment;
                $tricycle = $segment->unit;
                $unitLabel = $tricycle->unit_number ?? 'N/A';
                $startDate = $segment->starts_at->timezone('Asia/Manila');
                $endDate = $segment->ends_at->timezone('Asia/Manila');
                $filterDate = $startDate->toDateString();
                $startDay = $startDate->startOfDay();
                $endDay = $endDate->startOfDay();
                $status = $assignment->status ?? 'scheduled';
                $isOpen = in_array($status, ['active', 'scheduled'], true);
                $matchesInitialPeriod = match ($selectedPeriod) {
                    'all' => true,
                    'today' => $isOpen
                        ? $endDay->gte($today)
                        : (! $hasOpenAssignment && $startDay->lte($today) && $endDay->gte($today)),
                    'week' => $startDay->lte($today) && $endDay->gte($today->subDays(6)),
                    default => $startDay->lte($today->endOfMonth()) && $endDay->gte($today->startOfMonth()),
                };

                if ($matchesInitialPeriod) {
                    $hasVisibleAssignment = true;
                }
            @endphp

            <section
                class="ts-user-card ts-user-assignment-card"
                aria-labelledby="assigned-tricycle-heading-{{ $segment->id }}"
                data-assignment-card
                data-record-date="{{ $filterDate }}"
                data-start-date="{{ $startDate->toDateString() }}"
                data-end-date="{{ $endDate->toDateString() }}"
                data-status="{{ $assignment->status ?? 'scheduled' }}"
                @unless($matchesInitialPeriod) hidden @endunless
            >
                <div class="ts-user-card-heading">
                    <h3 id="assigned-tricycle-heading-{{ $segment->id }}">Assigned tricycle</h3>
                    <span class="ts-user-badge ts-user-badge-soft">
                        {{ ucfirst($assignment->status ?? 'Scheduled') }}
                    </span>
                </div>

                <div class="ts-user-assignment-details">
                    <div class="ts-user-assignment-image">
                        <img src="{{ asset('images/user/motor1') }}" alt="Your assigned green tricycle, unit {{ $unitLabel }}" width="200" height="139">
                    </div>
                    <dl class="ts-user-assignment-facts">
                        <div>
                            <dt>Unit</dt>
                            <dd>{{ $unitLabel }}</dd>
                        </div>
                        <div>
                            <dt>Date</dt>
                            <dd>
                                @if ($startDate->isSameDay($endDate))
                                    {{ $startDate->format('j F Y') }}
                                @else
                                    {{ $startDate->format('j F Y') }} – {{ $endDate->format('j F Y') }}
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Operating Period</dt>
                            <dd>
                                @if ($startDate->isSameDay($endDate))
                                    {{ $startDate->format('g:i A') }} – {{ $endDate->format('g:i A') }}
                                @else
                                    {{ $startDate->format('j M, g:i A') }} – {{ $endDate->format('j M, g:i A') }}
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Agreed Rental</dt>
                            <dd>₱ {{ number_format((float) $tricycle->daily_rate, 2) }}</dd>
                        </div>
                    </dl>
                </div>
                @unless($segment->is_initial)
                    <p class="ts-user-assignment-change"><strong>Assignment changed:</strong> {{ $segment->change_reason ?: 'Your assignment details were updated by the administrator.' }}</p>
                @endunless
            </section>
        @endforeach

        <p class="ts-user-table-empty" data-assignment-empty @if($hasVisibleAssignment) hidden @endif>No assignment for this period.</p>
    @else
        <p class="ts-user-table-empty" data-assignment-empty>No assignment for this period.</p>
    @endif
@endsection
