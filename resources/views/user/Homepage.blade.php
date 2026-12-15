<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="TriShift Driver Portal. View your tricycle assignments, schedule, and rental payment records in one place.">
    <title>TriShift | Driver Portal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/user/luke-logo.png') }}">

    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="ts-homepage">
    <a class="ts-home-skip" href="#main-content">Skip to content</a>


    {{-- Header --}}
    <header class="ts-home-header">
        <a class="ts-home-brand" href="{{ route('user.home') }}" aria-label="TriShift home">
            <img
                class="ts-home-brand-image"
                src="{{ asset('images/admin/6bcdd.png') }}"
                alt=""
                width="92"
                height="62"
            >
            <span class="ts-home-brand-text">
                <span class="ts-home-brand-name">TriShift</span>
                <span class="ts-home-brand-tagline">Tricycle Unit Rental System</span>
            </span>
        </a>


        <a class="ts-home-sign-in" href="{{ route('user.sign-in') }}">
            Sign In
        </a>
    </header>

    <main id="main-content" class="ts-home-hero" tabindex="-1">

        {{-- Decorative background --}}
        <div class="ts-home-decoration" aria-hidden="true">
            <svg class="ts-home-ribbon" viewBox="0 0 1440 904" fill="none" preserveAspectRatio="none">
                <path
                    fill="#B0DFD5"
                    d="M0 0H200C142 30 66 62 0 126V0Z"
                />
                <path
                    fill="#D0EDE6"
                    d="M0 0H108C69 24 32 43 0 64V0Z"
                />
                <path
                    fill="#9DD6C9"
                    d="M0 0H72C45 14 23 22 0 27V0Z"
                />
                <path
                    fill="#53AF9F"
                    d="M1354 0H1440V82C1427 191 1332 249 1217 285C1112 319 1153 400 1246 462C1430 585 1386 733 1136 812C862 898 457 923 0 900V880C466 868 833 817 1044 722C1197 653 1211 588 1107 511C974 413 973 353 1062 285C1174 200 1362 177 1354 0Z"
                />
                <path
                    fill="#A5DBCF"
                    d="M1354 0H1423C1421 104 1367 171 1239 220C1095 274 1073 334 1166 408C1277 497 1354 577 1267 666C1147 789 689 900 0 880V871C454 862 810 813 1012 718C1153 652 1188 587 1087 509C957 408 957 347 1046 279C1161 191 1358 173 1354 0Z"
                />
                <path
                    fill="#C8EAE1"
                    d="M1354 0H1395C1397 81 1349 141 1212 190C1054 246 1008 322 1113 408C1216 492 1290 567 1216 642C1086 771 633 869 0 879V868C453 851 787 803 985 708C1125 642 1154 584 1054 505C924 401 945 330 1036 263C1159 173 1362 161 1354 0Z"
                />
            </svg>

            <img
                class="ts-home-soft-shape"
                src="{{ asset('images/user/circle') }}"
                alt=""
                width="439"
                height="420"
            >

            <img
                class="ts-home-bottom-wave"
                src="{{ asset('images/user/wavy2') }}"
                alt=""
                width="1440"
                height="53"
            >
        </div>


        {{-- Homepage introduction --}}
        <section class="ts-home-copy" aria-labelledby="homepage-title">
            <p class="ts-home-eyebrow">TRISHIFT DRIVER PORTAL</p>

            <h1 id="homepage-title" class="ts-home-title">
                <span>A simpler</span>
                <span>start to</span>
                <span>every shift.</span>
            </h1>

            <p class="ts-home-description">
                <span>View your tricycle assignments,</span>
                <span>schedule, and rental payment records in one place.</span>
            </p>

            <a class="ts-home-get-started" href="{{ route('user.sign-in') }}">
                <span>Get Started</span>
                <svg class="ts-home-arrow" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M5 12H19M13 6L19 12L13 18" />
                </svg>
            </a>

            <p id="account-note" class="ts-home-account-note" tabindex="-1">
                Use the account provided by your administrator.
            </p>
        </section>


        {{-- Supplied photos retain their original diamond frames. --}}
        <div class="ts-home-collage" role="group" aria-label="Local tricycles and drivers">
            <img
                class="ts-home-diamond-outline"
                src="{{ asset('images/user/diamond') }}"
                alt=""
                width="757"
                height="757"
            >

            <img
                class="ts-home-photo ts-home-photo-left"
                src="{{ asset('images/user/tricycle2') }}"
                alt="A row of colorful tricycles parked along a tree-lined road."
                width="428"
                height="422"
                decoding="async"
            >

            <img
                class="ts-home-photo ts-home-photo-right"
                src="{{ asset('images/user/tricycle3') }}"
                alt="A driver riding a green tricycle along a city street."
                width="401"
                height="397"
                decoding="async"
            >

            <img
                class="ts-home-photo ts-home-photo-main"
                src="{{ asset('images/user/tricyle1') }}"
                alt="Bright green tricycles lined up beneath palm trees."
                width="601"
                height="592"
                fetchpriority="high"
            >
        </div>
    </main>
</body>
</html>
