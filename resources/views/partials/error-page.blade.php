@php
    $code = $code ?? 'Error';
    $title = $title ?? 'Something went wrong';
    $message = $message ?? 'Please try again, or head back to the homepage.';
@endphp

<div class="empty-state mt-8">
    <div class="empty-state__icon" aria-hidden="true">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <path d="M12 8v4"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
    </div>
    <p class="eyebrow">{{ $code }}</p>
    <h3>{{ $title }}</h3>
    <p>{{ $message }}</p>
    <div class="flex gap-3 justify-center flex-wrap">
        <a href="{{ url('/') }}" class="btn">Back to home</a>
        @auth
            <a href="{{ route('facilities.index') }}" class="btn btn--ghost">Browse facilities</a>
        @else
            <a href="{{ route('login') }}" class="btn btn--ghost">Sign in</a>
        @endauth
    </div>
</div>
