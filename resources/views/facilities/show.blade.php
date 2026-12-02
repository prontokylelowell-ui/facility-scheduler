@extends('layouts.app')

@php
    $typeName = $facility->facilityType->name ?? 'Facility';
    $mealFrom = $foodPackages->min('price_per_head');
    $photos = array_values(array_filter([$facility->image_url]));

    // Collapse operating hours into readable ranges (Mon–Fri 6:00 AM – 10:00 PM).
    $dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
    $hours = $facility->operatingHours->sortBy('day_of_week');
    $hourRows = [];
    foreach ($hours as $h) {
        $from = \Carbon\Carbon::parse($h->open_time)->format('g:i A');
        $to = \Carbon\Carbon::parse($h->close_time)->format('g:i A');
        $key = $from.'|'.$to;
        $last = count($hourRows) ? $hourRows[count($hourRows) - 1] : null;
        if ($last && $last['key'] === $key && $last['to_day'] === $h->day_of_week - 1) {
            $hourRows[count($hourRows) - 1]['to_day'] = $h->day_of_week;
            $hourRows[count($hourRows) - 1]['days'][] = $h->day_of_week;
        } else {
            $hourRows[] = ['key' => $key, 'from_day' => $h->day_of_week, 'to_day' => $h->day_of_week, 'days' => [$h->day_of_week], 'from' => $from, 'to' => $to];
        }
    }
@endphp

@section('title', $facility->name.' — Word of Life Camp')

@section('meta_description', \Illuminate\Support\Str::limit($facility->notes ?: 'Book '.$facility->name.' at Word of Life Camp & Conference Center, Calauan, Laguna.', 150))

@section('content')
    <p class="breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('facilities.index') }}">Facilities</a>
        <span aria-hidden="true">/</span>
        <span>{{ $facility->name }}</span>
    </p>

    {{-- ============================== HERO ============================== --}}
    <div class="detail-hero">
        <div>
            <p class="eyebrow">{{ $typeName }}</p>
            <h1>{{ $facility->name }}</h1>
            <div class="detail-hero__meta">
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/></svg>
                    {{ $facility->location ?: 'Word of Life Camp' }}
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                    Up to {{ number_format($facility->capacity) }} guests
                </span>
                <span>
                    @if ($bookableNow)
                        <span class="badge badge--approved">Available now</span>
                    @else
                        <span class="badge badge--rejected">Booked right now</span>
                    @endif
                </span>
            </div>
        </div>

        <div class="detail-hero__price">
            @if ($mealFrom !== null)
                <b>&#8369;{{ number_format((float) $mealFrom, 0) }}</b>
                <small>Meal packages from, per head</small>
            @else
                <b>On request</b>
                <small>Rates quoted by reception</small>
            @endif
        </div>
    </div>

    <div class="detail-layout">
        {{-- ============================= MAIN ============================= --}}
        <div class="stack">
            {{-- Gallery --}}
            <div class="gallery">
                <div class="gallery__main">
                    @if (count($photos))
                        <img src="{{ $photos[0] }}" alt="{{ $facility->name }} at Word of Life Camp" data-gallery-main>
                    @else
                        <div class="media-ph" data-gallery-main>
                            @include('partials.facility-icon', ['type' => $typeName, 'size' => 72])
                        </div>
                    @endif

                    <div class="facility-card__badges">
                        <span class="badge badge--info">{{ $typeName }}</span>
                        @if (! $facility->is_active)
                            <span class="badge badge--muted">Inactive</span>
                        @endif
                    </div>
                </div>

                @if (count($photos) > 1)
                    <div class="gallery__thumbs">
                        @foreach ($photos as $i => $src)
                            <button type="button" class="gallery__thumb {{ $i === 0 ? 'is-active' : '' }}"
                                    data-gallery-thumb="{{ $src }}"
                                    aria-label="View photo {{ $i + 1 }}">
                                <img src="{{ $src }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- About --}}
            <section class="card">
                <h2>About this space</h2>
                <p class="mb-0">{{ $facility->notes ?: 'A '.strtolower($typeName).' at Word of Life Camp & Conference Center, ideal for retreats, camps and group gatherings.' }}</p>

                <div class="fact-grid mt-6">
                    <div class="fact">
                        <div class="fact__icon">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                        </div>
                        <div>
                            <div class="fact__k">Capacity</div>
                            <div class="fact__v">{{ number_format($facility->capacity) }} guests</div>
                        </div>
                    </div>
                    <div class="fact">
                        <div class="fact__icon">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        </div>
                        <div>
                            <div class="fact__k">Space type</div>
                            <div class="fact__v">{{ $typeName }}</div>
                        </div>
                    </div>
                    <div class="fact">
                        <div class="fact__icon">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/></svg>
                        </div>
                        <div>
                            <div class="fact__k">Location</div>
                            <div class="fact__v">{{ $facility->location ?: 'Word of Life Camp' }}</div>
                        </div>
                    </div>
                    <div class="fact">
                        <div class="fact__icon">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 3v8a3 3 0 0 0 3 3v7"/><path d="M7 3v8"/><path d="M17 3c-1.7 1.6-2.5 3.6-2.5 6s.8 4 2.5 4V21"/></svg>
                        </div>
                        <div>
                            <div class="fact__k">On-site meals</div>
                            <div class="fact__v">{{ $facility->foodOptions->count() }} option{{ $facility->foodOptions->count() === 1 ? '' : 's' }}</div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Availability calendar --}}
            <section class="cal-card">
                <div class="cal-head">
                    <h3>{{ $month->format('F Y') }} availability</h3>
                    <div class="cal-nav">
                        <a href="{{ route('facilities.show', ['facility' => $facility, 'month' => $prevMonth->format('Y-m')]) }}" aria-label="Previous month">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                        </a>
                        <a href="{{ route('facilities.show', ['facility' => $facility, 'month' => $nextMonth->format('Y-m')]) }}" aria-label="Next month">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                        </a>
                    </div>
                </div>

                <div class="cal-grid" role="grid" aria-label="Availability for {{ $month->format('F Y') }}">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)
                        <div class="cal-dow" role="columnheader">{{ $dow }}</div>
                    @endforeach

                    @foreach ($calendar as $week)
                        @foreach ($week as $cell)
                            @if ($cell === null)
                                <div class="cal-day cal-day--empty" role="gridcell" aria-hidden="true"></div>
                            @else
                                @php
                                    $label = ['free' => 'Available', 'busy' => 'Fully booked', 'closed' => 'Closed'][$cell['state']];
                                @endphp
                                <div class="cal-day cal-day--{{ $cell['state'] }} {{ $cell['today'] ? 'cal-day--today' : '' }}"
                                     role="gridcell" title="{{ $cell['date'] }} — {{ $label }}">
                                    <span class="cal-day__num">{{ $cell['day'] }}</span>
                                </div>
                            @endif
                        @endforeach
                    @endforeach
                </div>

                <div class="cal-legend">
                    <span><i style="background:var(--approved-bg);border:1px solid var(--approved)"></i> Available</span>
                    <span><i style="background:var(--rejected-bg);border:1px solid var(--rejected)"></i> Fully booked</span>
                    <span><i style="background:var(--ink-100);border:1px solid var(--ink-200)"></i> Closed / no hours</span>
                </div>
            </section>

            {{-- On-site meals --}}
            @if ($facility->foodOptions->isNotEmpty())
                <section class="card">
                    <h2>On-site meals</h2>
                    <p class="muted">Served on the property and bundled into the camp's meal packages.</p>
                    <ul class="chip-list">
                        @foreach ($facility->foodOptions as $option)
                            <li class="chip">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 3v8a3 3 0 0 0 3 3v7"/><path d="M7 3v8"/><path d="M17 3c-1.7 1.6-2.5 3.6-2.5 6s.8 4 2.5 4V21"/></svg>
                                {{ $option->name }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Packages --}}
            @if ($foodPackages->isNotEmpty())
                <section class="card">
                    <h2>Booking packages</h2>
                    <p class="muted">Published group rates you can attach to this booking.</p>
                    @foreach ($foodPackages as $package)
                        <div class="meal-row">
                            <div>
                                <div class="meal-row__name">{{ $package->name }}</div>
                                <div class="meal-row__desc">{{ $package->inclusions ?: $package->description }}</div>
                            </div>
                            <div class="meal-row__price">
                                &#8369;{{ number_format((float) $package->price_per_head, 0) }}
                                <small>per head</small>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            {{-- Activities --}}
            @if ($activities->isNotEmpty())
                <section class="card">
                    <h2>Activities you can add</h2>
                    <p class="muted">Optional adventures around the camp — pick them while booking.</p>
                    <ul class="chip-list">
                        @foreach ($activities as $activity)
                            <li class="chip">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 3 2.6 5.9 6.4.6-4.8 4.3 1.4 6.3L12 17l-5.6 3.1 1.4-6.3L3 9.5l6.4-.6Z"/></svg>
                                {{ $activity->name }}
                                @if ((float) $activity->price > 0)
                                    <strong>&#8369;{{ number_format((float) $activity->price, 0) }}</strong>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Hours + location --}}
            <section class="card">
                <h2>Operating hours &amp; location</h2>
                <div class="grid-2">
                    <div>
                        <h4 class="mb-3">Open</h4>
                        @forelse ($hourRows as $row)
                            <div class="flex justify-between gap-3" style="padding:7px 0;border-bottom:1px dashed var(--ink-100)">
                                <span class="strong">
                                    {{ $row['from_day'] === $row['to_day']
                                        ? $dayNames[$row['from_day']]
                                        : $dayNames[$row['from_day']].'–'.$dayNames[$row['to_day']] }}
                                </span>
                                <span class="muted">{{ $row['from'] }} – {{ $row['to'] }}</span>
                            </div>
                        @empty
                            <p class="muted small mb-0">No operating hours published yet.</p>
                        @endforelse
                    </div>
                    <div>
                        <h4 class="mb-3">Where to find it</h4>
                        <p class="mb-3">{{ $facility->address ?: 'Brgy. Perez, Calauan, Laguna 4012' }}</p>
                        @if ($facility->map_url)
                            <a href="{{ $facility->map_url }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 20 3 17V4l6 3 6-3 6 3v13l-6-3-6 3Z"/><path d="M9 7v13M15 4v13"/></svg>
                                Open in Google Maps
                            </a>
                        @endif
                        <p class="muted small mt-3 mb-0">Word of Life Camp &amp; Conference Center, Calauan, Laguna.</p>
                    </div>
                </div>
            </section>
        </div>

        {{-- ============================= RAIL ============================= --}}
        <aside class="detail-rail">
            <div class="rail-card">
                <div class="rail-card__price">
                    <b>&#8369;{{ $mealFrom !== null ? number_format((float) $mealFrom, 0) : '—' }}</b>
                    <small>{{ $mealFrom !== null ? 'meal package / head' : 'rates on request' }}</small>
                </div>

                @if ($bookableNow)
                    <span class="badge badge--approved mb-4">Available right now</span>
                @else
                    <span class="badge badge--rejected mb-4">Currently booked</span>
                @endif

                @auth
                    <a href="{{ route('bookings.index', ['facility' => $facility->id]) }}" class="btn btn--lg w-full justify-center">
                        Reserve this space
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn--lg w-full justify-center">
                        Sign in to reserve
                    </a>
                    <p class="muted small mt-3 mb-0 text-center">New here? <a href="{{ route('register') }}">Create an account</a></p>
                @endauth

                <div class="rail-note">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
                    <span>Requests are reviewed by reception. Pick your dates and we'll confirm availability by email.</span>
                </div>

                <div class="rail-note">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 9h16"/></svg>
                    <span>Questions? Call Laguna Camp at <a href="tel:+63495575924">(049) 557 5924</a> or email <a href="mailto:lagunacamp@wolphilippines.org">lagunacamp@wolphilippines.org</a>.</span>
                </div>
            </div>

            <div class="rail-card">
                <h4 class="mb-3">Quick facts</h4>
                <ul class="summary-list">
                    <li><span class="k">Type</span><span class="v">{{ $typeName }}</span></li>
                    <li><span class="k">Capacity</span><span class="v">{{ number_format($facility->capacity) }} guests</span></li>
                    <li><span class="k">Location</span><span class="v">{{ $facility->location ?: 'Camp' }}</span></li>
                    <li><span class="k">Meal options</span><span class="v">{{ $facility->foodOptions->count() }}</span></li>
                    <li><span class="k">Status</span><span class="v">{{ $facility->is_active ? 'Active' : 'Inactive' }}</span></li>
                </ul>
            </div>
        </aside>
    </div>

    {{-- Similar spaces --}}
    @php
        $similar = \App\Models\Facility::with(['facilityType', 'foodOptions'])
            ->where('id', '!=', $facility->id)
            ->where('facility_type_id', $facility->facility_type_id)
            ->where('is_active', true)
            ->take(3)
            ->get();
    @endphp

    @if ($similar->isNotEmpty())
        <section class="section section--tight">
            <div class="section-head">
                <p class="eyebrow">More like this</p>
                <h2>Other {{ \Illuminate\Support\Str::plural($typeName) }}</h2>
            </div>
            <div class="facility-grid">
                @foreach ($similar as $item)
                    @include('partials.facility-card', ['facility' => $item, 'bookable' => null, 'mealFrom' => $mealFrom])
                @endforeach
            </div>
        </section>
    @endif
@endsection
