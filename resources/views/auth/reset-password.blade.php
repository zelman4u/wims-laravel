<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Set New Password · WIMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="login-page">
<main class="login-layout">
    <section class="login-welcome" aria-labelledby="new-password-welcome-title">
        <img class="login-art" src="{{ asset('images/login-building.png') }}" alt="Valley View Township apartment buildings" fetchpriority="high">
        <div class="login-shade"></div>
        <header class="login-brand-row"><div class="login-brand"><svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M7 23 24 9l17 14M12 20v20h24V20M20 40V28h8v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>WIMS<small>VALLEY VIEW TOWNSHIP</small></span></div></header>
        <div class="login-welcome-copy"><p class="login-eyebrow">SECURE ACCESS</p><h1 id="new-password-welcome-title">Choose a new<br>password.</h1><p class="login-description">Use at least eight characters and keep it private.</p></div>
    </section>
    <section class="login-panel" aria-labelledby="new-password-title"><div class="login-form-wrap">
        <p class="login-kicker">PASSWORD RESET</p><h2 id="new-password-title">Set new password</h2><p class="login-subtitle">This link is valid for a limited time.</p>
        <div class="login-card">
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="post" action="{{ route('password.update') }}">@csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="form-label" for="email">Email</label>
                <input class="form-control mb-3" id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus>
                <label class="form-label" for="password">New password</label>
                <input class="form-control mb-3" id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                <label class="form-label" for="password_confirmation">Confirm new password</label>
                <input class="form-control mb-4" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                <button class="btn btn-success w-100 login-submit" type="submit">Reset password</button>
            </form>
        </div>
        <p class="login-help"><a class="login-forgot" href="{{ route('login') }}">Back to sign in</a></p>
    </div></section>
</main>
</body>
</html>
