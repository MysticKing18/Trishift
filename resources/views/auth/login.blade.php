<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · TriShift</title>
    @vite('resources/css/admin.css')
</head>
<body class="ts-admin">
    <main class="container py-5" style="max-width: 520px">
        <section class="ts-panel p-4 p-md-5" aria-labelledby="login-title">
            <a class="ts-brand mb-4" href="{{ route('login') }}"><img src="{{ asset('images/admin/6bcdd.png') }}" width="70" height="48" alt=""><span><strong>TriShift</strong><small>Tricycle Unit Rental System</small></span></a>
            <h1 id="login-title">Sign in</h1>
            <p class="ts-muted">Use the account provided by your system administrator.</p>
            @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="post" action="{{ route('login.store') }}" class="ts-form-stack ts-login-form">
                @csrf
                <label for="email">Email</label><input class="form-control" id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
                <label for="password">Password</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                <label class="form-check"><input class="form-check-input" type="checkbox" name="remember" value="1"><span class="form-check-label">Remember me</span></label>
                <button class="btn btn-primary ts-login-submit" type="submit">Sign in</button>
            </form>
        </section>
    </main>
</body>
</html>
