<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sign in to your TriShift account to view your assignments and rental payment records.">
    <title>Sign In | TriShift</title>
    <link rel="icon" type="image/png" href="{{ asset('images/user/luke-logo.png') }}">

    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="ts-signin-page">
    <a class="ts-signin-skip" href="#sign-in-content">Skip to sign in</a>

    <main class="ts-signin-layout">

        {{-- Photo and brand panel --}}
        <section class="ts-signin-visual" aria-labelledby="signin-introduction">
            <img
                class="ts-signin-background"
                src="{{ asset('images/user/blurryimg') }}"
                alt=""
                width="683"
                height="1023"
                fetchpriority="high"
            >

            <a class="ts-signin-brand" href="{{ route('user.home') }}" aria-label="TriShift home">
                <img
                    class="ts-signin-brand-image"
                    src="{{ asset('images/admin/6bcdd.png') }}"
                    alt=""
                    width="80"
                    height="54"
                >
                <span class="ts-signin-brand-text">
                    <span class="ts-signin-brand-name">TriShift</span>
                    <span class="ts-signin-brand-tagline">Tricycle Unit Rental System</span>
                </span>
            </a>

            <div class="ts-signin-introduction">
                <h1 id="signin-introduction" class="ts-signin-intro-title">
                    <span>Manage every unit.</span>
                    <span>Keep every record.</span>
                </h1>
                <p class="ts-signin-intro-description">
                    <span>Assignments, rental collections, and</span>
                    <span>maintenance record in one place</span>
                </p>
            </div>

            <p class="ts-signin-visual-footer">Built for simpler daily operations</p>
        </section>


        {{-- Sign-in form panel --}}
        <section id="sign-in-content" class="ts-signin-panel" aria-labelledby="signin-title" tabindex="-1">
            <img
                class="ts-signin-road ts-signin-road-top"
                src="{{ asset('images/user/road1') }}"
                alt=""
                width="766"
                height="233"
                aria-hidden="true"
            >

            <div class="ts-signin-content">
                <header class="ts-signin-heading">
                    <h2 id="signin-title" class="ts-signin-title">Welcome Back!</h2>
                    <p class="ts-signin-subtitle">Sign in to access your TriShift account.</p>
                </header>


                <form
                        class="ts-signin-form"
                        action="{{ route('login.store') }}"
                        method="POST"
                        data-sign-in-form
                        data-auth-connected="true"
                    >
                    @csrf

                    <div class="ts-signin-field">
                        <label class="ts-signin-label" for="signin-username">Username</label>
                        <input
                            id="signin-username"
                            class="ts-signin-input"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            placeholder="Enter your username"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            required
                        >
                    </div>

                    <div class="ts-signin-field">
                        <label class="ts-signin-label" for="signin-password">Password</label>
                        <div class="ts-signin-password-field">
                            <input
                                id="signin-password"
                                class="ts-signin-input ts-signin-password-input"
                                name="password"
                                type="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                class="ts-signin-password-toggle"
                                type="button"
                                aria-label="Show password"
                                aria-controls="signin-password"
                                aria-pressed="false"
                                data-password-toggle
                            >
                                <svg class="ts-signin-eye" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M2 12S5.5 5 12 5S22 12 22 12S18.5 19 12 19S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="ts-signin-eye-off" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M3 3L21 21M10.6 5.1C11.1 5 11.5 5 12 5C18.5 5 22 12 22 12C21 13.8 19.6 15.4 18 16.6M6.2 6.2C4.5 7.5 3.1 9.4 2 12C2 12 5.5 19 12 19C13.7 19 15.3 18.5 16.7 17.7M10 10A2.8 2.8 0 0 0 14 14" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="ts-signin-submit" type="submit" aria-busy="false">
                        <span>Sign In</span>
                        <svg class="ts-signin-arrow" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12H19M13 6L19 12L13 18" />
                        </svg>
                    </button>

                    @if ($errors->any())
                        <div class="ts-signin-status" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif
                </form>

                <p class="ts-signin-account-note">
                    Use the account provided by your administrator. Contact your administrator for help signing in.
                </p>
            </div>

            <p class="ts-signin-panel-footer">TriShift &middot; Tricycle Unit Rental System</p>

            <img
                class="ts-signin-road ts-signin-road-bottom"
                src="{{ asset('images/user/road2') }}"
                alt=""
                width="778"
                height="235"
                aria-hidden="true"
            >
        </section>
    </main>
</body>
</html>
