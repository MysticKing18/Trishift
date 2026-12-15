@php
    $user = auth()->user();
    $unreadCount = $notificationCount ?? \App\Http\Controllers\User\NotificationController::unreadCountFor($user);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('document-title') | TriShift</title>
    <link rel="icon" type="image/png" href="{{ asset('images/user/luke-logo.png') }}">
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="ts-user-portal" data-page="{{ $activePage }}" data-preview-date="{{ now('Asia/Manila')->toDateString() }}">
    <a class="ts-user-skip" href="#user-content">Skip to content</a>

    @include('components.user.sidebar', ['unreadCount' => $unreadCount])
    <button class="ts-user-sidebar-backdrop" type="button" data-close-navigation aria-label="Close navigation" hidden></button>

    <main class="ts-user-main">
        <header class="ts-user-header">
            <button class="ts-user-menu" type="button" data-open-navigation aria-label="Open navigation" aria-controls="user-sidebar" aria-expanded="false">
                <x-user.icon name="menu" />
            </button>
            <h1>@yield('page-title')</h1>
            <div class="ts-user-header-actions">
                <a class="ts-user-notifications-link {{ $unreadCount > 0 ? 'has-unread' : '' }}"
                   href="{{ route('user.notifications') }}"
                   aria-label="{{ $unreadCount > 0 ? "View notifications ({$unreadCount} unread)" : 'View notifications' }}">
                    <x-user.icon name="bell" />
                    @if ($unreadCount > 0)
                        <span class="ts-user-bell-badge" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                    @endif
                </a>
                <a class="ts-user-account" href="{{ route('user.profile') }}" aria-label="View {{ $user->name }}'s profile">
                    <x-user.icon name="profile" />
                    <span>{{ $user->name }}</span>
                </a>
            </div>
        </header>

        <div id="user-content" class="ts-user-content" tabindex="-1">
            @yield('content')
        </div>

        @include('components.user.footer')
    </main>

    <p class="ts-user-sr-only" role="status" data-user-status></p>
    @yield('dialogs')
</body>
</html>
