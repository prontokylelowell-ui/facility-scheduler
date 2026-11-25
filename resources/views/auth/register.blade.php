@extends('layouts.app')

@section('title', 'Create an account — Word of Life Camp')

@section('content')
    <div class="auth-shell">
        <div class="auth-container">
            {{-- Brand panel (gradient, no external assets) --}}
            <div class="auth-image">
                <div class="auth-image-content">
                    <p class="hero-tag">Your next escape starts here</p>
                    <h2>Less planning.<br>More unwinding.</h2>
                    <p>Create an account to reserve camp spaces and keep every booking in one place.</p>

                    <div class="auth-feature">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Explore camp facilities
                    </div>
                    <div class="auth-feature">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Your own guest account
                    </div>
                </div>
            </div>

            {{-- Form --}}
            <div class="auth-form-side">
                <div class="auth-logo">
                    <img class="brand-mark" src="{{ asset('images/word-of-life-logo.png') }}" alt="Word of Life Philippines">
                </div>

                <p class="eyebrow">Welcome to Word of Life Camp</p>
                <h1 class="auth-title">Create an account</h1>
                <p class="auth-desc">Enter your details below to set up your guest account.</p>

                <form action="{{ route('register') }}" method="POST">
                    @csrf

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="first_name">First name</label>
                            <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" placeholder="Juan" required autocomplete="given-name">
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last name</label>
                            <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Dela Cruz" required autocomplete="family-name">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="password">Password</label>
                            <div class="password-field">
                                <input id="password" type="password" name="password" placeholder="Create a password" required autocomplete="new-password">
                                <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password" aria-pressed="false">
                                    <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="icon-eye-off" hidden width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Confirm password</label>
                            <div class="password-field">
                                <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password">
                                <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-label="Show password" aria-pressed="false">
                                    <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="icon-eye-off" hidden width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn--lg w-full justify-center">
                        Create account
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </button>
                </form>

                <p class="auth-footer">
                    Already registered? <a href="{{ route('login') }}" class="strong">Sign in</a>
                </p>
            </div>
        </div>
    </div>
@endsection
