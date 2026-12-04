<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'WIMS') · Valley View Township</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <aside class="side col-md-3 col-xl-2 p-3">
            <div class="mb-4">
                <img class="sidebar-logo" src="{{ asset('images/wims-logo.png') }}" alt="WIMS — Valley View Township" width="245" height="67">
            </div>
            <nav>
                @foreach(\App\Support\ModuleAccess::ROUTES as $module => $route)
                    @if(auth()->user()->canAccess($module))
                        <a class="{{ request()->routeIs(str_replace('.index', '.*', $route)) || request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}">
                            <x-module-icon :module="$module" />
                            <span>{{ $module==='job_order' && auth()->user()->hasRole('maintenance') ? 'Job Order Dashboard' : \App\Support\ModuleAccess::MODULES[$module] }}</span>
                        </a>
                    @endif
                @endforeach
                <a class="{{ request()->routeIs('password.change*') ? 'active' : '' }}" href="{{ route('password.change') }}">
                    <svg class="module-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    <span>Change Password</span>
                </a>
            </nav>
            <form method="post" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="btn btn-outline-light btn-sm w-100"><x-button-icon name="logout" />Sign out</button>
            </form>
        </aside>
        <main class="col-md-9 col-xl-10 p-4">
            <div class="d-flex justify-content-between mb-4">
                <div>
                    <h1 class="h3 mb-0">@yield('title')</h1>
                    <small class="text-muted">{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }}</small>
                </div>
            </div>
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
