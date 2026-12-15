@extends('layouts.user')
@php($activePage = 'dashboard')
@section('document-title', 'Dashboard')
{{-- The reference uses Payments as the header on the dashboard screen. --}}
@section('page-title', 'Payments')

@section('content')
    <div class="ts-user-page-intro">
        <h2>Welcome, {{ $user->name ?? 'Driver' }}!</h2>
        <p>Your assignments and payments at a glance.</p>
    </div>

    <nav class="ts-user-shortcuts" aria-label="Driver shortcuts">
        <a href="{{ route('user.assignments') }}">
            <x-user.icon name="assignments" />
            <span><strong>My Assignments</strong>View your schedule and assigned tricycle</span>
        </a>
        <a href="{{ route('user.payments') }}">
            <x-user.icon name="wallet" />
            <span><strong>My Payments</strong>Review rental payments and history</span>
        </a>
    </nav>

    <div class="ts-user-dashboard-grid">
        <section class="ts-user-card ts-user-today-card" aria-labelledby="today-heading">
            <div class="ts-user-card-heading">
                <h3 id="today-heading">Today’s assignment</h3>
                <span class="ts-user-badge ts-user-badge-soft">
                    {{ $todayAssignment ? ucfirst($todayAssignment->assignment->status ?? 'Scheduled') : 'None' }}
                </span>
            </div>
            <div class="ts-user-today-details">
                <img src="{{ asset('images/user/motor1') }}" alt="Assigned green tricycle" width="200" height="139">
                @if ($todayAssignment)
                    @php($tricycle = $todayAssignment->unit)
                    <dl>
                        <div>
                            <dt>Unit</dt>
                            <dd>{{ $tricycle->unit_number ?? $tricycle->plate_number ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt>Driver</dt>
                            <dd>{{ $user->name ?? 'You' }}</dd>
                        </div>
                        <div>
                            <dt>Start date</dt>
                            <dd>{{ $todayAssignment->starts_at->timezone('Asia/Manila')->format('j F Y, g:i A') }}</dd>
                        </div>
                        <div>
                            <dt>Rental fee</dt>
                            <dd>₱ {{ number_format((float) $tricycle->daily_rate, 2) }} / day</dd>
                        </div>
                    </dl>
                @else
                    <p>No active tricycle assignment scheduled for today ({{ now('Asia/Manila')->format('j F Y') }}).</p>
                @endif
            </div>
            <a class="ts-user-outline-button" href="{{ route('user.assignments') }}">View assignment</a>
        </section>

        <section class="ts-user-card ts-user-summary-card" aria-labelledby="rental-summary-heading">
            <h3 id="rental-summary-heading">Rental Summary</h3>
            <dl>
                <div>
                    <dt>Expected rental</dt>
                    <dd>₱ {{ number_format($expectedRental ?? 0, 2) }}</dd>
                </div>
                <div>
                    <dt>Recorded payment</dt>
                    <dd>₱ {{ number_format($recordedPayment ?? 0, 2) }}</dd>
                </div>
                <div class="ts-user-summary-balance">
                    <dt>Remaining balance</dt>
                    <dd>₱ {{ number_format($remainingBalance ?? 0, 2) }}</dd>
                </div>
            </dl>
            <p class="ts-user-summary-note">
                @if (($expectedRental ?? 0) === 0.0)
                    No rental balance due for today.
                @elseif (($remainingBalance ?? 0) <= 0)
                    You’re all settled for today.
                @else
                    You have a remaining balance of ₱ {{ number_format($remainingBalance, 2) }} for today.
                @endif
            </p>
            <p class="ts-user-muted-note">This shows the admin’s recorded payments.</p>
        </section>
    </div>

    <section class="ts-user-card ts-user-updates-card" aria-labelledby="driver-updates-heading">
        <div class="ts-user-card-heading">
            <h3 id="driver-updates-heading">Important updates</h3>
            <a class="ts-user-text-link" href="{{ route('user.notifications') }}">All notifications <span aria-hidden="true">→</span></a>
        </div>
        @if ($latestMaintenance)
            <p><strong>Unit service update:</strong> {{ $latestMaintenance->unit?->unit_number ?? 'Your assigned unit' }} had “{{ $latestMaintenance->service_type }}” recorded on {{ $latestMaintenance->service_date->format('j F Y') }}.</p>
        @else
            <p>No recent maintenance updates are recorded for your assigned units.</p>
        @endif
        <p class="ts-user-muted-note">{{ $notificationCount }} unread updates, assignment changes, or payment notices.</p>
    </section>

    <section class="ts-user-card ts-user-recent-payments" aria-labelledby="recent-payments-heading">
        <div class="ts-user-card-heading">
            <h3 id="recent-payments-heading">Recent payments</h3>
            <div class="ts-user-table-actions">
                <label class="ts-user-search">
                    <x-user.icon name="search" />
                    <input type="search" placeholder="Search" aria-label="Search recent payments" data-payment-search>
                </label>
                <a class="ts-user-text-link" href="{{ route('user.payments') }}">View all <span aria-hidden="true">→</span></a>
            </div>
        </div>
        <x-user.payment-table :compact="true" :payments="$recentPayments ?? collect()" />
    </section>
@endsection
