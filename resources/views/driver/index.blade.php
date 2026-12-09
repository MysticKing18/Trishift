@php
    $screen = request()->query('screen', 'dashboard');
    $screen = in_array($screen, ['dashboard', 'assignments', 'payments', 'notifications', 'profile'], true) ? $screen : 'dashboard';
    $screens = ['dashboard' => 'Dashboard', 'assignments' => 'Daily Assignments', 'payments' => 'My Payments', 'notifications' => 'Notifications', 'profile' => 'Profile'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174b43">
    <title>{{ $screens[$screen] }} · TriShift</title>
    @vite('resources/css/admin.css')
</head>
<body class="ts-driver">
    <a class="td-skip" href="#driver-content">Skip to content</a>
    <header class="td-mobilebar"><a class="td-brand" href="{{ route('driver.dashboard', ['screen' => 'dashboard']) }}"><img src="{{ asset('images/admin/6bcdd.png') }}" alt="">TriShift</a><button class="td-menu-button" type="button" aria-controls="driver-navigation" aria-expanded="false" data-driver-menu><i class="bi bi-list" aria-hidden="true"></i><span>Menu</span></button></header>
    <aside class="td-sidebar" id="driver-navigation" aria-label="Driver navigation">
        <a class="td-brand td-brand-side" href="{{ route('driver.dashboard', ['screen' => 'dashboard']) }}"><img src="{{ asset('images/admin/6bcdd.png') }}" alt=""><span>TriShift</span></a>
        <p class="td-eyebrow">DRIVER PORTAL</p>
        <nav class="td-nav">
            @foreach ($screens as $key => $label)
                @php $icons = ['dashboard' => 'bi-grid-1x2', 'assignments' => 'bi-calendar2-check', 'payments' => 'bi-credit-card', 'notifications' => 'bi-bell', 'profile' => 'bi-person']; @endphp
                <a href="{{ route('driver.dashboard', ['screen' => $key]) }}" class="td-nav-link {{ $screen === $key ? 'is-active' : '' }}" @if($screen === $key) aria-current="page" @endif><i class="bi {{ $icons[$key] }}" aria-hidden="true"></i><span>{{ $label }}</span></a>
            @endforeach
        </nav>
        <div class="td-account"><span class="td-avatar" aria-hidden="true">{{ mb_substr($driver->name, 0, 1) }}</span><span class="td-account-copy"><strong>{{ $driver->name }}</strong><small>Driver</small></span><form method="post" action="{{ route('logout') }}">@csrf<button class="td-signout" type="submit" aria-label="Sign out"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></button></form></div>
    </aside>
    <main class="td-main" id="driver-content" tabindex="-1">
        <header class="td-topbar"><div><p class="td-crumb">TRISHIFT <span>/</span> DRIVER PORTAL</p><h1>{{ $screens[$screen] }}</h1></div><div class="td-top-actions"><a class="td-icon-button" href="{{ route('driver.dashboard', ['screen' => 'notifications']) }}" aria-label="Notifications"><i class="bi bi-bell" aria-hidden="true"></i></a><span class="td-top-name">{{ $driver->name }}</span></div></header>
        <div class="td-content">
            @if ($screen === 'dashboard')
                <section class="td-welcome"><div><p class="td-eyebrow">YOUR DRIVER OVERVIEW</p><h2>Welcome back, {{ $driver->name }}.</h2><p>Here are your latest assignments and payment records.</p></div><span class="td-welcome-icon" aria-hidden="true"><i class="bi bi-compass"></i></span></section>
                <section class="td-stats" aria-label="Driver summary"><article class="td-stat"><span class="td-stat-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span><p>Assignments shown</p><strong>{{ $segments->total() }}</strong><small>Your recorded assignment segments</small></article><article class="td-stat"><span class="td-stat-icon td-stat-icon-gold"><i class="bi bi-credit-card" aria-hidden="true"></i></span><p>Payments shown</p><strong>{{ $payments->total() }}</strong><small>Your recorded payment entries</small></article></section>
                <section class="td-card"><div class="td-card-head"><div><p class="td-eyebrow">LATEST RECORDS</p><h2>Recent assignments</h2></div><a class="td-text-link" href="{{ route('driver.dashboard', ['screen' => 'assignments']) }}">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    @if($segments->count())<div class="td-record-list">@foreach($segments->take(4) as $segment)<article class="td-record"><span class="td-record-icon"><i class="bi bi-truck-front" aria-hidden="true"></i></span><div class="td-record-main"><strong>{{ $segment->unit->unit_number }}</strong><small>{{ $segment->assignment->starts_at->timezone('Asia/Manila')->format('M j, Y') }} · {{ $segment->starts_at->timezone('Asia/Manila')->format('g:i A') }} – {{ $segment->ends_at->timezone('Asia/Manila')->format('g:i A') }}</small></div><span class="td-badge">{{ ucfirst($segment->assignment->status) }}</span></article>@endforeach</div>@else<p class="td-empty"><i class="bi bi-calendar-x" aria-hidden="true"></i><strong>No assignments yet</strong><span>Your manager's assignment records will appear here.</span></p>@endif
                </section>
            @elseif ($screen === 'assignments')
                <section class="td-filterbar"><div><p class="td-eyebrow">YOUR SCHEDULE</p><h2>Daily Assignments</h2></div><p>Showing your recorded assignment segments.</p></section>
                <section class="td-card"><div class="td-card-head"><div><p class="td-eyebrow">ASSIGNMENT HISTORY</p><h2>My assignments</h2></div><span class="td-total">{{ $segments->total() }} records</span></div>
                    @if($segments->count())<div class="td-table-wrap"><table class="td-table"><thead><tr><th scope="col">Operating date</th><th scope="col">Unit</th><th scope="col">My shift</th><th scope="col">Status</th></tr></thead><tbody>@foreach($segments as $segment)<tr><td data-label="Operating date">{{ $segment->assignment->starts_at->timezone('Asia/Manila')->format('M j, Y') }}</td><td data-label="Unit"><strong>{{ $segment->unit->unit_number }}</strong></td><td data-label="My shift">{{ $segment->starts_at->timezone('Asia/Manila')->format('g:i A') }} – {{ $segment->ends_at->timezone('Asia/Manila')->format('g:i A') }}</td><td data-label="Status"><span class="td-badge">{{ ucfirst($segment->assignment->status) }}</span></td></tr>@endforeach</tbody></table></div>{{ $segments->appends(['screen' => 'assignments'])->links() }}@else<p class="td-empty"><i class="bi bi-calendar-x" aria-hidden="true"></i><strong>No assignments found</strong><span>Your manager's assignment records will appear here.</span></p>@endif
                </section>
            @elseif ($screen === 'payments')
                <section class="td-filterbar"><div><p class="td-eyebrow">RENTAL RECORDS</p><h2>My Payments</h2></div><p>Payments are recorded by your manager.</p></section>
                <section class="td-card"><div class="td-card-head"><div><p class="td-eyebrow">PAYMENT HISTORY</p><h2>My payments</h2></div><span class="td-total">{{ $payments->total() }} records</span></div>
                    @if($payments->count())<div class="td-table-wrap"><table class="td-table"><thead><tr><th scope="col">Received</th><th scope="col">Amount</th><th scope="col">Unit</th><th scope="col">Receipt</th><th scope="col">Status</th></tr></thead><tbody>@foreach($payments as $payment)<tr><td data-label="Received">{{ $payment->received_at->timezone('Asia/Manila')->format('M j, Y · g:i A') }}</td><td data-label="Amount"><strong>₱{{ number_format($payment->amount_received, 2) }}</strong></td><td data-label="Unit">{{ $payment->unit?->unit_number ?? '—' }}</td><td data-label="Receipt">{{ $payment->receipt_reference ?? '—' }}</td><td data-label="Status"><span class="td-badge {{ $payment->status === 'void' ? 'td-badge-muted' : '' }}">{{ ucfirst($payment->status) }}</span></td></tr>@endforeach</tbody></table></div>{{ $payments->appends(['screen' => 'payments'])->links() }}@else<p class="td-empty"><i class="bi bi-receipt" aria-hidden="true"></i><strong>No payment history yet</strong><span>Payments are recorded by your manager and appear here.</span></p>@endif
                </section>
            @elseif ($screen === 'notifications')
                <section class="td-filterbar"><div><p class="td-eyebrow">UPDATES</p><h2>Notifications</h2></div></section><section class="td-card"><p class="td-empty"><i class="bi bi-bell-slash" aria-hidden="true"></i><strong>No notifications available</strong><span>This application does not yet provide a driver notification feed.</span></p></section>
            @else
                <section class="td-filterbar"><div><p class="td-eyebrow">ACCOUNT DETAILS</p><h2>Profile</h2></div></section><section class="td-card td-profile"><span class="td-profile-avatar" aria-hidden="true">{{ mb_substr($driver->name, 0, 1) }}</span><div><p class="td-eyebrow">DRIVER ACCOUNT</p><h2>{{ $driver->name }}</h2><dl><div><dt>Email</dt><dd>{{ auth()->user()->email }}</dd></div><div><dt>Account status</dt><dd><span class="td-badge">Active</span></dd></div></dl><p class="td-profile-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Profile changes are managed by your administrator.</p></div></section>
            @endif
            <footer class="td-footer">TriShift Driver Portal <span>·</span> Your schedule and payment records</footer>
        </div>
    </main>
    <script>
        (() => { const button = document.querySelector('[data-driver-menu]'); const sidebar = document.querySelector('#driver-navigation'); if (!button || !sidebar) return; button.addEventListener('click', () => { const open = sidebar.classList.toggle('is-open'); button.setAttribute('aria-expanded', String(open)); }); sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => { sidebar.classList.remove('is-open'); button.setAttribute('aria-expanded', 'false'); })); })();
    </script>
</body>
</html>
