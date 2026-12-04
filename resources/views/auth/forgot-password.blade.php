<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Forgot Password · WIMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="login-page">
<main class="login-layout">
    <section class="login-welcome" aria-labelledby="reset-welcome-title">
        <img class="login-art" src="{{ asset('images/login-building.png') }}" alt="Valley View Township apartment buildings" fetchpriority="high">
        <div class="login-shade"></div>
        <header class="login-brand-row"><div class="login-brand"><svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M7 23 24 9l17 14M12 20v20h24V20M20 40V28h8v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>WIMS<small>VALLEY VIEW TOWNSHIP</small></span></div></header>
        <div class="login-welcome-copy"><p class="login-eyebrow">ACCOUNT RECOVERY</p><h1 id="reset-welcome-title">Regain access<br>to your account.</h1><p class="login-description">We will send a secure password-reset link to the email address registered to your active account.</p></div>
    </section>
    <section class="login-panel" aria-labelledby="forgot-title"><div class="login-form-wrap">
        <p class="login-kicker">PASSWORD RESET</p><h2 id="forgot-title">Forgot your password?</h2><p class="login-subtitle">Enter your email address and we will send reset instructions.</p>
        <div class="login-card">
            @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="post" action="{{ route('password.email') }}">@csrf
                <label class="form-label" for="email">Email</label>
                <input class="form-control mb-4" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="Enter your email" required autofocus>
                <button class="btn btn-success w-100 login-submit" type="submit">Email reset link</button>
            </form>
        </div>
        <p class="login-help"><a class="login-forgot" href="{{ route('login') }}">Back to sign in</a></p>
    </div></section>
</main>
</body>
</html>
