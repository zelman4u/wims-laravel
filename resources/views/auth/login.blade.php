<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>WIMS Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="login-page">
<main class="login-layout">
    <section class="login-welcome" aria-labelledby="welcome-title">
        <img class="login-art" src="{{ asset('images/login-building.png') }}" alt="Valley View Township apartment buildings" fetchpriority="high">
        <div class="login-shade"></div>
        <header class="login-brand-row">
            <div class="login-brand">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M7 23 24 9l17 14M12 20v20h24V20M20 40V28h8v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>WIMS<small>VALLEY VIEW TOWNSHIP</small></span>
            </div>
            <span class="login-portal">WIMS PORTAL</span>
        </header>
        <div class="login-welcome-copy">
            <p class="login-eyebrow">WELCOME TO</p>
            <h1 id="welcome-title">Warehouse Inventory<br>&amp; Maintenance<br>System</h1>
            <p class="login-township">VALLEY VIEW TOWNSHIP</p>
            <p class="login-description">Sign in to manage inventory, maintenance, and daily community operations in one place.</p>
        </div>
    </section>
    <section class="login-panel" aria-labelledby="signin-title">
      <div class="login-form-wrap">
        <p class="login-kicker">WELCOME BACK</p>
        <h2 id="signin-title">Sign in to your account</h2>
        <p class="login-subtitle">Continue to the Valley View Township WIMS.</p>
        <div class="login-card">

            @if(session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{$errors->first()}}</div>
            @endif

            <form method="post" action="{{route('login')}}">
                @csrf
                <label class="form-label" for="email">Email</label>
                <input class="form-control mb-3" id="email" type="email" name="email" value="{{old('email')}}" autocomplete="username" placeholder="Enter your email" required autofocus>

                <label class="form-label" for="password">Password</label>
                <div class="position-relative mb-3">
                    <input class="form-control pe-5" id="password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                    <button
                        class="position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-secondary d-flex align-items-center justify-content-center"
                        id="toggle-password"
                        type="button"
                        aria-label="Show password"
                        aria-pressed="false"
                        style="width:44px;height:100%;z-index:5"
                    >
                        <svg
                            id="show-password-icon"
                            width="24"
                            height="24"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg
                            id="hide-password-icon"
                            class="d-none"
                            width="24"
                            height="24"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M3 3l18 18"/>
                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                            <path d="M9.9 4.2A10.8 10.8 0 0 1 12 4c6.5 0 10 8 10 8a18 18 0 0 1-2 3.1"/>
                            <path d="M6.6 6.6C3.5 8.7 2 12 2 12s3.5 8 10 8a9.8 9.8 0 0 0 5.4-1.6"/>
                        </svg>
                    </button>
                </div>

                <div class="login-options">
                    <label class="login-remember"><input type="checkbox" name="remember" @checked(old('remember'))> Remember me</label>
                    <a class="login-forgot" href="{{ route('password.request') }}">Forgot password?</a>
                </div>
                <button class="btn btn-success w-100 login-submit" type="submit"><x-button-icon name="login" />Sign in</button>
            </form>
        </div>
        <p class="login-help">Need account access? <strong>Contact your administrator.</strong></p>
      </div>
    </section>
</main>

<script>
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('toggle-password');
    const showPasswordIcon = document.getElementById('show-password-icon');
    const hidePasswordIcon = document.getElementById('hide-password-icon');

    passwordToggle.addEventListener('click', () => {
        const passwordIsVisible = passwordInput.type === 'text';

        passwordInput.type = passwordIsVisible ? 'password' : 'text';
        showPasswordIcon.classList.toggle('d-none', !passwordIsVisible);
        hidePasswordIcon.classList.toggle('d-none', passwordIsVisible);
        passwordToggle.setAttribute('aria-label', passwordIsVisible ? 'Show password' : 'Hide password');
        passwordToggle.setAttribute('aria-pressed', String(!passwordIsVisible));
    });
</script>
</body>
</html>
