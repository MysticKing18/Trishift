<aside id="user-sidebar" class="ts-user-sidebar" aria-label="Driver navigation">
    <div class="ts-user-sidebar-brand">
        <x-user.brand />
        <button class="ts-user-sidebar-close" type="button" data-close-navigation aria-label="Close navigation">
            <x-user.icon name="close" />
        </button>
    </div>

    <p class="ts-user-nav-heading">Driver Portal</p>

    <nav class="ts-user-navigation">
        @foreach ([
            ['dashboard', 'Dashboard', 'dashboard', 'user.dashboard'],
            ['assignments', 'Daily Assignments', 'assignments', 'user.assignments'],
            ['payments', 'My Payments', 'wallet', 'user.payments'],
            ['notifications', 'Notification', 'bell', 'user.notifications'],
            ['profile', 'Profile', 'profile', 'user.profile'],
        ] as [$key, $label, $icon, $route])
            <a
                class="ts-user-nav-link {{ $activePage === $key ? 'is-active' : '' }}"
                href="{{ route($route) }}"
                @if ($activePage === $key) aria-current="page" @endif
            >
                <x-user.icon :name="$icon" />
                <span>{{ $label }}</span>
                @if ($key === 'notifications' && ($unreadCount ?? 0) > 0)
                    <span class="ts-user-nav-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <form action="{{ route('logout') }}" method="POST">
        @csrf

        <button class="ts-user-sign-out" type="submit"
            aria-label="Sign out and return to sign in">
            <span>Sign out</span>
            <x-user.icon name="logout" />
        </button>
    </form>

    <span class="ts-user-sidebar-rings" aria-hidden="true"></span>
    <span class="ts-user-sidebar-rule" aria-hidden="true"></span>
</aside>
