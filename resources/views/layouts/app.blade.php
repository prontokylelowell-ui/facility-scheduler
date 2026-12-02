<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Book function halls, cabins, pools and camp grounds at Word of Life Camp & Conference Center, Brgy. Perez, Calauan, Laguna.')">
    <title>@yield('title', 'Word of Life Camp & Conference Center')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>

<header class="site-header">
    <div class="site-header__inner">
        <a href="{{ url('/') }}" class="brand-wrapper" aria-label="Word of Life Camp — home">
            <img class="brand-mark" src="{{ asset('images/word-of-life-logo.png') }}" alt="">
            <span class="brand-text">
                <span class="brand-name">Word of Life</span>
                <span class="brand-sub">Camp &amp; Conference Center</span>
            </span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Main">
            <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">Home</a>
            @auth
                <a href="{{ route('facilities.index') }}" class="{{ request()->routeIs('facilities.*') ? 'active' : '' }}">Facilities</a>
                @if (Auth::user()->isAdmin())
                    <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.*') ? 'active' : '' }}">Admin Workspace</a>
                @else
                    <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.*') ? 'active' : '' }}">My Bookings</a>
                @endif
            @endauth
        </nav>

        <span class="spacer"></span>

        <div class="user-nav">
            @auth
                <div class="user-profile">
                    <div class="user-avatar" aria-hidden="true">
                        {{ strtoupper(substr(Auth::user()->first_name, 0, 1) . substr(Auth::user()->last_name, 0, 1)) }}
                    </div>
                    <div class="user-info">
                        <span class="user-name">{{ Auth::user()->full_name }}</span>
                        <span class="user-role">{{ Auth::user()->role?->name ?? 'Guest' }}</span>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="nowrap">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <span class="sr-only">Log out</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span aria-hidden="true">Logout</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-logout">Login</a>
                <a href="{{ route('register') }}" class="btn btn--sm">Register</a>
            @endauth

            <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav" aria-label="Toggle navigation">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
        </div>
    </div>
</header>

<main id="main-content" class="@yield('main_class', 'page')">
    @if (session('success') || session('error') || (isset($errors) && $errors->any()))
        <div class="flash">
            @if (session('success'))
        <div class="alert alert-success" data-dismissible role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-logout" data-dismiss style="margin-left:auto;padding:2px 8px" aria-label="Dismiss">&times;</button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-error" data-dismissible role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>{{ session('error') }}</span>
            <button type="button" class="btn-logout" data-dismiss style="margin-left:auto;padding:2px 8px" aria-label="Dismiss">&times;</button>
        </div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div>
                <strong>Please fix the following:</strong>
                <ul style="margin:6px 0 0;padding-left:18px">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="site-footer__inner">
        <div>
            <div class="brand-wrapper brand-wrapper--footer" style="margin-bottom:var(--s-4)">
                <img class="brand-mark" src="{{ asset('images/word-of-life-logo.png') }}" alt="">
                <span class="brand-text">
                    <span class="brand-name" style="color:#fff">Word of Life</span>
                    <span class="brand-sub" style="color:rgba(255,255,255,.55)">Camp &amp; Conference Center</span>
                </span>
            </div>
            <p>Brgy. Perez, Calauan, Laguna 4012 — a lakeside camp and conference center for retreats, seminars, sports and family gatherings.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <a href="{{ url('/') }}">Home</a>
            @auth
                <a href="{{ route('facilities.index') }}">Facilities</a>
                <a href="{{ route('bookings.index') }}">{{ Auth::user()->isAdmin() ? 'Admin Workspace' : 'My Bookings' }}</a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}">Create an account</a>
            @endauth
        </div>
        <div>
            <h4>Laguna Camp</h4>
            <p class="mb-0">Contact our camp team</p>
            <a href="tel:+63495575924">Phone 1: (049) 557 5924</a>
            <a href="tel:+639175289173">Phone 2: +639 17 528 9173</a>
            <a href="tel:+639399075007">Phone 3: +639 39 907 5007</a>
            <a href="mailto:lagunacamp@wolphilippines.org">lagunacamp@wolphilippines.org</a>
            <a href="https://goo.gl/maps/4txw5UAfcFvcAY4h6" target="_blank" rel="noopener">View on Google Maps</a>
        </div>
    </div>
    <div class="site-footer__bottom">
        &copy; {{ date('Y') }} Word of Life Camp &amp; Conference Center. All rights reserved.
    </div>
</footer>

@if (session('popup'))
    <div class="modal-overlay" id="app-modal" role="dialog" aria-modal="true" aria-labelledby="app-modal-title">
        <div class="modal-card">
            <div class="modal-icon" aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h2 id="app-modal-title" class="modal-title">Booking request sent!</h2>
            <p class="modal-text">{{ session('popup') }}</p>
            <div class="modal-actions">
                <button type="button" id="app-modal-close" class="btn" style="width:100%">Got it</button>
            </div>
        </div>
    </div>
@endif

<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
