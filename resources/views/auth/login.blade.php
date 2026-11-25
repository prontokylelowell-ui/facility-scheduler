@extends('layouts.app')

@section('title', 'Sign in — Word of Life Camp')

@section('content')
    <div class="auth-shell">
        <div class="auth-container">
            {{-- Brand panel (gradient, no external assets) --}}
            <div class="auth-image">
                <div class="auth-image-content">
                    <p class="hero-tag">Welcome back</p>
                    <h2>Find your space.<br>Enjoy your stay.</h2>
                    <p>Sign in to manage your bookings and plan your next visit to the camp.</p>

                    <div class="auth-feature">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Easy booking management
                    </div>
                    <div class="auth-feature">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Exclusive camp access
                    </div>
                </div>
            </div>

            {{-- Form --}}
            <div class="auth-form-side">
                <div class="auth-logo">
                    <img class="brand-mark" src="{{ asset('images/word-of-life-logo.png') }}" alt="Word of Life Philippines">
                </div>

                <p class="eyebrow">Word of Life Camp</p>
                <h1 class="auth-title">Sign in</h1>
                <p class="auth-desc">Enter your credentials to access your account.</p>

                <form action="{{ route('login') }}" method="POST">
                    @csrf

                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus autocomplete="email">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                            <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password" aria-pressed="false">
                                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="icon-eye-off" hidden width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn--lg w-full justify-center">
                        Sign in
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </button>
                </form>

                <p class="auth-footer">
                    Don't have an account? <a href="{{ route('register') }}" class="strong">Register here</a>
                </p>

                <div class="alert alert-info mt-8" style="align-items:flex-start">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <div class="small">
                        <strong>Demo accounts (seeded)</strong>
                        <div>Admin: <code>admin@pup.edu.ph</code> / <code>admin123</code></div>
                        <div>Guest: <code>juan.delacruz@gmail.com</code> / <code>password123</code></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
