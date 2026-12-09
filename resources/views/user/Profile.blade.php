@extends('layouts.user')
@php
    $activePage = 'profile';
    $user = $user ?? auth()->user()->load('driver');
    $driver = $user->driver;
    $driverCode = $driver ? 'DR - ' . str_pad((string) $driver->id, 3, '0', STR_PAD_LEFT) : 'Unassigned';
    $driverTypeLabel = $driver ? ucfirst($driver->driver_type) . ' Driver' : 'Driver';
    $contactNumber = $driver->contact ?? 'Not set';
@endphp
@section('document-title', 'Profile')
@section('page-title', 'Profile')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Profile</h2>
        <p>Your driver account and personal information.</p>
    </div>

    <section class="ts-user-card ts-user-profile-summary" aria-label="Driver profile summary">
        <span class="ts-user-profile-avatar"><x-user.icon name="profile" /></span>
        <div class="ts-user-profile-name">
            <h3 data-driver-name>{{ $user->name }}</h3>
            <p>{{ $driverTypeLabel }}</p>
        </div>
        <button class="ts-user-button ts-user-button-soft" type="button" data-open-dialog="profile-editor">Edit My Information</button>
    </section>

    <section class="ts-user-card ts-user-profile-information" aria-labelledby="driver-information-heading">
        <div class="ts-user-profile-column">
            <h3 id="driver-information-heading">Driver Information</h3>
            <dl class="ts-user-profile-facts">
                <div><dt>Driver ID</dt><dd>{{ $driverCode }}</dd></div>
                <div><dt>Full Name</dt><dd data-driver-full-name>{{ $user->name }}</dd></div>
                <div><dt>Contact Number</dt><dd data-driver-contact>{{ $contactNumber }}</dd></div>
                <div><dt>Driver Type</dt><dd>{{ $driverTypeLabel }}</dd></div>
            </dl>
        </div>

        <div class="ts-user-profile-column">
            <h3>Account Information</h3>
            <dl class="ts-user-profile-facts">
                <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Password</dt><dd aria-label="Password hidden">••••••••</dd></div>
                <div>
                    <dt>Account Status</dt>
                    <dd>
                        @if ($driver->status === 'active')
                            <span class="ts-user-badge ts-user-badge-paid">Active</span>
                        @else
                            <span class="ts-user-badge ts-user-badge-soft">Inactive</span>
                        @endif
                    </dd>
                </div>
            </dl>
            <button class="ts-user-change-password" type="button" data-open-dialog="password-help">Change Password</button>
        </div>

        <p class="ts-user-card-footnote">Your account details are managed by the administrator.</p>
    </section>

    @if (session('status'))
        <p class="ts-user-profile-feedback" role="status" data-profile-feedback>{{ session('status') }}</p>
    @elseif ($errors->any())
        <p class="ts-user-profile-feedback" role="alert" data-profile-feedback>{{ $errors->first() }}</p>
    @else
        <p class="ts-user-profile-feedback" role="status" data-profile-feedback hidden></p>
    @endif
@endsection

@section('dialogs')
    <dialog class="ts-user-dialog" id="profile-editor" aria-labelledby="profile-editor-title">
        <div class="ts-user-dialog-heading">
            <h2 id="profile-editor-title">Edit My Information</h2>
            <button type="button" class="ts-user-icon-button" data-close-dialog aria-label="Close profile editor"><x-user.icon name="close" /></button>
        </div>
        <form class="ts-user-profile-form" method="POST" action="{{ route('user.profile.update') }}" data-profile-form>
            @csrf
            @method('PATCH')
            <label for="profile-full-name">Full Name</label>
            <input id="profile-full-name" name="fullName" value="{{ old('fullName', $user->name) }}" autocomplete="name" maxlength="100" required>
            <label for="profile-contact">Contact Number</label>
            <input id="profile-contact" name="contact" value="{{ old('contact', $driver->contact ?? '') }}" type="tel" autocomplete="tel" pattern="[+()0-9\s\-]{7,30}" required>
            <button class="ts-user-button" type="submit">Save Changes</button>
        </form>
    </dialog>

    <dialog class="ts-user-dialog" id="password-help" aria-labelledby="password-help-title">
        <div class="ts-user-dialog-heading">
            <h2 id="password-help-title">Change Password</h2>
            <button type="button" class="ts-user-icon-button" data-close-dialog aria-label="Close password help"><x-user.icon name="close" /></button>
        </div>
        <p>Please contact your administrator for help changing your password.</p>
        <button class="ts-user-button" type="button" data-close-dialog>Close</button>
    </dialog>
@endsection
