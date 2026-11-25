@extends('layouts.app')

@section('main_class', 'main-flush')

@section('title', 'Word of Life Camp & Conference Center — Book your stay in Calauan, Laguna')
@section('meta_description', 'Reserve function halls, cabins, pools, sports grounds and riverside spaces at Word of Life Camp & Conference Center, Brgy. Perez, Calauan, Laguna.')

@section('content')
    {{-- ============================ HERO ============================ --}}
    <section class="hero">
        <div class="hero__inner">
            <div>
                <p class="eyebrow" style="color:var(--gold-300)">Brgy. Perez, Calauan, Laguna</p>
                <h1 class="hero__title">Your next retreat starts here.</h1>
                <p class="hero__desc">
                    A lakeside camp and conference center built for retreats, seminars, sports fest and family
                    gatherings. Browse every space, check live availability and reserve in minutes.
                </p>

                <div class="hero__actions">
                    <a href="{{ route('facilities.index') }}" class="btn btn--lg btn--gold">
                        Browse facilities
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="btn btn--lg btn--secondary" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.45)">Create an account</a>
                    @else
                        <a href="{{ route('bookings.index') }}" class="btn btn--lg btn--secondary" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.45)">My bookings</a>
                    @endguest
                </div>

                <div class="hero__stats">
                    <div class="hero__stat">
                        <b>{{ $stats['facilities'] }}</b>
                        <span>Bookable spaces</span>
                    </div>
                    <div class="hero__stat">
                        <b>{{ $facilityTypes->count() }}</b>
                        <span>Space types</span>
                    </div>
                    <div class="hero__stat">
                        <b>{{ $stats['activities'] }}</b>
                        <span>Add-on activities</span>
                    </div>
                </div>
            </div>

            <div class="hero__panel">
                <h2 class="hero__panel-title">Find your space</h2>
                <form action="{{ route('facilities.index') }}" method="GET" class="hero__search">
                    <div class="hero__search-row">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.7" y2="16.7"/></svg>
                        <input type="search" name="search" value="{{ old('search') }}" placeholder="Search by name — pool, hall, cabin…" aria-label="Search facilities">
                    </div>
                    <div class="hero__search-row">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 20V9"/></svg>
                        <select name="facility_type_id" aria-label="Filter by space type">
                            <option value="">Any space type</option>
                            @foreach ($facilityTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->active_count }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn--gold btn--block">Check availability</button>
                </form>

                <p class="hero__panel-sub">Popular right now</p>
                <div class="hero__pills">
                    @foreach ($facilityTypes->take(4) as $type)
                        <a class="hero__pill" href="{{ route('facilities.index', ['facility_type_id' => $type->id]) }}">{{ $type->name }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ======================= FACILITY TYPES ====================== --}}
    <section class="section section--tight">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">What you can book</p>
                <h2 class="display">Every corner of the camp, in one catalogue</h2>
                <p class="lead">Six space types — from a 400-seat auditorium to a quiet riverside cottage.</p>
            </div>

            <div class="grid-auto">
                @foreach ($facilityTypes as $type)
                    <a href="{{ route('facilities.index', ['facility_type_id' => $type->id]) }}" class="tile" style="color:inherit;text-decoration:none">
                        <div class="tile__icon">
                            @include('partials.facility-icon', ['type' => $type->name, 'size' => 26])
                        </div>
                        <h3>{{ $type->name }}</h3>
                        <p>{{ $type->description }}</p>
                        <p class="small strong" style="color:var(--brand-600);margin-top:var(--s-3)">
                            {{ $type->active_count }} {{ \Illuminate\Support\Str::plural('space', $type->active_count) }} available
                        </p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================== FEATURED FACILITIES ==================== --}}
    <section class="section section--alt">
        <div class="container">
            <div class="page-head">
                <div>
                    <p class="eyebrow">Signature spaces</p>
                    <h2 class="display mb-0">Biggest spaces on site</h2>
                </div>
                <a href="{{ route('facilities.index') }}" class="btn btn--secondary">View all facilities</a>
            </div>

            <div class="facility-grid">
                @foreach ($featured as $facility)
                    @include('partials.facility-card', [
                        'facility' => $facility,
                        'bookable' => null,
                        'mealFrom' => $mealFrom,
                    ])
                @endforeach
            </div>
        </div>
    </section>

    {{-- ========================= ACTIVITIES ======================== --}}
    @if ($activities->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <p class="eyebrow">Add to any booking</p>
                    <h2 class="display">Camp activities &amp; adventures</h2>
                    <p class="lead">Attach these to your reservation — most are settled on site.</p>
                </div>

                <div class="grid-auto">
                    @foreach ($activities as $activity)
                        <div class="tile">
                            <div class="tile__icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 3 14h7l-1 8 10-12h-7l1-8Z"/></svg>
                            </div>
                            <h3>{{ $activity->name }}</h3>
                            <p>{{ $activity->description ?: 'Ask reception for the schedule and rates.' }}</p>
                            <p class="small strong" style="color:var(--brand-600);margin-top:var(--s-3)">
                                @if ((float) $activity->price > 0)
                                    &#8369;{{ number_format((float) $activity->price, 2) }} per session
                                @else
                                    Rate on request
                                @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ======================= HOW IT WORKS ======================== --}}
    <section class="section section--alt">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">Booking in four steps</p>
                <h2 class="display">Simple from enquiry to arrival</h2>
            </div>

            <div class="howto">
                <div class="howto__item">
                    <span class="howto__num" aria-hidden="true">01</span>
                    <h3>Pick a space</h3>
                    <p>Filter the catalogue by type, capacity or name and open the facility you like.</p>
                </div>
                <div class="howto__item">
                    <span class="howto__num" aria-hidden="true">02</span>
                    <h3>Check the calendar</h3>
                    <p>Each facility shows a live availability calendar before you commit to dates.</p>
                </div>
                <div class="howto__item">
                    <span class="howto__num" aria-hidden="true">03</span>
                    <h3>Add guests &amp; add-ons</h3>
                    <p>Set your headcount, choose a meal package, a facilitator and any activities.</p>
                </div>
                <div class="howto__item">
                    <span class="howto__num" aria-hidden="true">04</span>
                    <h3>Send the request</h3>
                    <p>Reception reviews and confirms. You are emailed the moment it is approved.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================== CTA ============================= --}}
    <section class="section">
        <div class="container">
            <div class="cta-band">
                <div>
                    <h2 class="display">Ready to reserve your dates?</h2>
                    <p>Log in to see live availability, build your booking with meal packages and activities, and track every request from your dashboard.</p>
                </div>
                <div class="btn-row">
                    @auth
                        <a href="{{ route('bookings.index') }}" class="btn btn--lg btn--gold">Start a booking</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn--lg btn--gold">Log in to book</a>
                        <a href="{{ route('register') }}" class="btn btn--lg btn--secondary" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.45)">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection
