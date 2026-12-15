@extends('layouts.user')
@php
    $activePage = 'notifications';
@endphp
@section('document-title', 'Notifications')
@section('page-title', 'Notification')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Notifications</h2>
        <p>Stay updated on your assignments and rental payments.</p>
    </div>

    <section class="ts-user-card ts-user-notification-card" aria-label="Driver notifications" data-read-url="{{ route('user.notifications.read') }}">
        <div class="ts-user-notification-toolbar">
            <div class="ts-user-notification-tabs" role="group" aria-label="Filter notifications">
                <button class="is-active" type="button" data-notification-filter="all" aria-pressed="true">All</button>
                <button type="button" data-notification-filter="unread" aria-pressed="false">Unread</button>
            </div>
            <button class="ts-user-mark-read" type="button" data-mark-all-read>
                <x-user.icon name="check" />
                <span>Mark all as read</span>
            </button>
        </div>

        @if (($groupedNotifications ?? collect())->isNotEmpty())
            @foreach ($groupedNotifications as $dayLabel => $items)
                <h3 class="ts-user-notification-day">{{ $dayLabel }}</h3>

                @foreach ($items as $item)
                    <button
                        class="ts-user-notification-row {{ $item['is_unread'] ? 'is-unread' : '' }}"
                        type="button"
                        data-notification
                        data-notification-key="{{ $item['key'] }}"
                        data-notification-title="{{ $item['title'] }}"
                        data-notification-message="{{ $item['message'] }}"
                    >
                        <span class="ts-user-notification-symbol">
                            <x-user.icon name="{{ $item['type'] }}" />
                        </span>
                        <span class="ts-user-notification-copy">
                            <strong>{{ $item['title'] }}</strong>
                            <span>{{ $item['summary'] }}</span>
                        </span>
                        <span class="ts-user-notification-time">
                            {{ $item['timestamp']->diffForHumans() }}
                            @if ($item['is_unread'])
                                <span class="ts-user-unread-dot" aria-label="Unread"></span>
                            @endif
                        </span>
                        <x-user.icon name="chevron" />
                    </button>
                @endforeach
            @endforeach

            <p class="ts-user-table-empty" data-notifications-empty hidden>You have no unread notifications.</p>
        @else
            <p class="ts-user-table-empty" data-notifications-empty>You have no notifications yet.</p>
        @endif
    </section>
@endsection

@section('dialogs')
    <dialog class="ts-user-dialog" id="notification-details" aria-labelledby="notification-details-title">
        <div class="ts-user-dialog-heading">
            <h2 id="notification-details-title" data-notification-dialog-title>Notification</h2>
            <button type="button" class="ts-user-icon-button" data-close-dialog aria-label="Close notification"><x-user.icon name="close" /></button>
        </div>
        <p data-notification-dialog-message></p>
        <button class="ts-user-button" type="button" data-close-dialog>Close</button>
    </dialog>
@endsection
