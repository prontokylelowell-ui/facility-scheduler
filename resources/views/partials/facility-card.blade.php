@php
    /**
     * Facility card.
     *
     * @var \App\Models\Facility $facility
     * @var bool|null $bookable  true = free now, false = not bookable now, null = unknown (badge hidden)
     * @var float|null $mealFrom cheapest meal-package rate per head, shown as a "from" price
     */
    $bookable = $bookable ?? null;
    $mealFrom = $mealFrom ?? null;
    $typeName = $facility->facilityType->name ?? 'Facility';
@endphp

<article class="facility-card">
    <div class="facility-card__media">
        @if ($facility->image_url)
            <img src="{{ $facility->image_url }}" alt="{{ $facility->name }} at Word of Life Camp" loading="lazy">
        @else
            <div class="media-ph">
                @include('partials.facility-icon', ['type' => $typeName, 'size' => 52])
            </div>
        @endif

        <div class="facility-card__badges">
            @if ($bookable === true)
                <span class="badge badge--approved">Available now</span>
            @elseif ($bookable === false)
                <span class="badge badge--rejected">Unavailable now</span>
            @endif
            @if (! $facility->is_active)
                <span class="badge badge--muted">Inactive</span>
            @endif
        </div>

        <span class="facility-card__type">{{ $typeName }}</span>
    </div>

    <div class="facility-card__body">
        <h3 class="facility-card__title">
            <a href="{{ route('facilities.show', $facility) }}">{{ $facility->name }}</a>
        </h3>

        <p class="facility-card__loc">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/></svg>
            {{ $facility->location ?: ($facility->address ?: 'Word of Life Camp') }}
        </p>

        <div class="facility-card__meta">
            <span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                Up to {{ number_format($facility->capacity) }} guests
            </span>
            @if ($facility->foodOptions->isNotEmpty())
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 3v8a3 3 0 0 0 3 3v7"/><path d="M7 3v8"/><path d="M17 3c-1.7 1.6-2.5 3.6-2.5 6s.8 4 2.5 4V21"/></svg>
                    {{ $facility->foodOptions->count() }} meal {{ \Illuminate\Support\Str::plural('option', $facility->foodOptions->count()) }}
                </span>
            @endif
        </div>

        <div class="facility-card__foot">
            <div class="facility-card__price">
                @if ($mealFrom !== null)
                    <b>&#8369;{{ number_format($mealFrom, 0) }}</b>
                    <small>Meal packages from /head</small>
                @else
                    <small>Rates on request</small>
                @endif
            </div>
            <div class="flex gap-2">
                <a href="{{ route('facilities.show', $facility) }}" class="btn btn--ghost btn--sm">Details</a>
                <a href="{{ route('bookings.index', ['facility' => $facility->id]) }}" class="btn btn--sm">Book</a>
            </div>
        </div>
    </div>
</article>
