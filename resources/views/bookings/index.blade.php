@extends('layouts.app')

@php
    $statusBadge = [
        'pending' => 'badge--pending',
        'approved' => 'badge--approved',
        'rejected' => 'badge--rejected',
        'cancelled' => 'badge--cancelled',
    ];
@endphp

@section('title', ($isAdmin ? 'Admin Workspace' : 'My Bookings').' — Word of Life Camp')

@push('head')
    <noscript><style>.flow-step { display: block !important; }</style></noscript>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">{{ $isAdmin ? 'Administration / Bookings' : 'My account' }}</p>
            <h1>{{ $isAdmin ? 'Admin Workspace' : 'My Bookings' }}</h1>
            <p class="lead mb-0">
                {{ $isAdmin
                    ? 'Review requests, approve schedules and keep an eye on the whole camp calendar.'
                    : 'Request a space, track your reservations and keep your camp visit on schedule.' }}
            </p>
        </div>
        <a href="{{ route('facilities.index') }}" class="btn btn--secondary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            Browse facilities
        </a>
    </div>

    {{-- ============================== STATS ============================== --}}
    <div class="stat-grid mb-8">
        <div class="stat">
            <div class="stat__icon stat__icon--info">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 9h16"/></svg>
            </div>
            <div>
                <div class="stat__value">{{ $counts['total'] }}</div>
                <div class="stat__label">Total requests</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat__icon stat__icon--pending">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <div>
                <div class="stat__value">{{ $counts['pending'] }}</div>
                <div class="stat__label">Pending</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat__icon stat__icon--approved">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
            <div>
                <div class="stat__value">{{ $counts['approved'] }}</div>
                <div class="stat__label">Confirmed</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat__icon stat__icon--rejected">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/></svg>
            </div>
            <div>
                <div class="stat__value">{{ $counts['rejected'] }}</div>
                <div class="stat__label">Rejected</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat__icon stat__icon--gold">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0-18 0Z"/><path d="M9 12h6"/></svg>
            </div>
            <div>
                <div class="stat__value">{{ $counts['cancelled'] }}</div>
                <div class="stat__label">Cancelled</div>
            </div>
        </div>
    </div>

    {{-- ========================= UPCOMING VISIT ========================= --}}
    @if ($upcoming && ! $isAdmin)
        <div class="card mb-8" style="border-left:4px solid var(--brand-500)">
            <div class="card__head">
                <div>
                    <p class="eyebrow mb-3">Your next visit</p>
                    <h2 class="mb-3">{{ $upcoming->facility->name ?? 'Facility' }}</h2>
                    <p class="muted mb-0">
                        {{ $upcoming->start_time?->format('D, M j, Y · g:i A') }}
                        &nbsp;→&nbsp;
                        {{ $upcoming->end_time?->format('D, M j, Y · g:i A') }}
                    </p>
                </div>
                <span class="badge {{ $statusBadge[$upcoming->status] ?? 'badge--muted' }}">{{ ucfirst($upcoming->status) }}</span>
            </div>
            <div class="flex gap-4 flex-wrap items-center">
                <span class="muted small">
                    <strong>{{ number_format($upcoming->guest_count) }}</strong> guests
                    @if ($upcoming->foodPackage) · {{ $upcoming->foodPackage->name }} @endif
                </span>
                @if ($upcoming->facility)
                    <a href="{{ route('facilities.show', $upcoming->facility) }}" class="btn btn--ghost btn--sm">View facility</a>
                @endif
                @if (in_array($upcoming->status, ['pending', 'approved'], true))
                    <form action="{{ route('bookings.cancel', $upcoming) }}" method="POST" class="ml-auto"
                          data-confirm="Cancel this booking? This cannot be undone.">
                        @csrf
                        <button type="submit" class="btn btn--ghost btn--sm" style="color:var(--rejected)">Cancel booking</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- ===================== ADMIN: PENDING APPROVALS ===================== --}}
    @if ($isAdmin && $pendingQueue->isNotEmpty())
        <div class="card mb-8">
            <div class="card__head">
                <h2 class="mb-0">Waiting for approval</h2>
                <span class="badge badge--pending">{{ $pendingQueue->count() }} oldest pending</span>
            </div>

            @foreach ($pendingQueue as $pending)
                <div class="flex justify-between items-center gap-4 flex-wrap" style="padding:14px 0;border-bottom:1px dashed var(--ink-100)">
                    <div>
                        <div class="strong">{{ $pending->facility->name ?? 'Facility' }}</div>
                        <div class="muted small">
                            {{ $pending->user->full_name ?? $pending->user->email ?? 'Guest' }}
                            · {{ $pending->start_time?->format('M j, Y g:i A') }} – {{ $pending->end_time?->format('g:i A') }}
                            · {{ $pending->guest_count }} guests
                        </div>
                    </div>
                    <div class="flex gap-2 items-center">
                        <form action="{{ route('bookings.approve', $pending) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn--sm">Approve</button>
                        </form>
                        <details>
                            <summary class="btn btn--ghost btn--sm" style="list-style:none;cursor:pointer;color:var(--rejected)">Reject</summary>
                            <form action="{{ route('bookings.reject', $pending) }}" method="POST" class="flex gap-2 mt-3">
                                @csrf
                                <input type="text" name="remarks" placeholder="Reason (required)" required style="min-width:210px">
                                <button type="submit" class="btn btn--danger btn--sm">Send</button>
                            </form>
                        </details>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ======================== REQUEST A BOOKING ======================== --}}
    <div class="card mb-8">
        <div class="card__head">
            <div>
                <h2 class="mb-0">Request a booking</h2>
                <p class="muted small mb-0">Three quick steps — pick a space, add your details, then review.</p>
            </div>
            <span class="badge badge--info">Reservation system</span>
        </div>

        <form id="booking-form" action="{{ route('bookings.store') }}" method="POST">
            @csrf

            <div class="stepper">
                <div class="step is-active" data-step="1"><span class="step__num">1</span><span class="step__label">Space &amp; dates</span></div>
                <span class="step__bar" aria-hidden="true"></span>
                <div class="step" data-step="2"><span class="step__num">2</span><span class="step__label">Your details</span></div>
                <span class="step__bar" aria-hidden="true"></span>
                <div class="step" data-step="3"><span class="step__num">3</span><span class="step__label">Review &amp; send</span></div>
            </div>

            <div class="booking-layout">
                <div>
                    {{-- ---------------------------- STEP 1 ---------------------------- --}}
                    <div class="flow-step is-active" data-step="1">
                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="facility_id">Facility</label>
                                <select id="facility_id" name="facility_id" required>
                                    <option value="">Select a facility…</option>
                                    @foreach ($facilities as $facility)
                                        <option value="{{ $facility->id }}"
                                                data-name="{{ $facility->name }}"
                                                data-capacity="{{ $facility->capacity }}"
                                                @selected(old('facility_id', $selectedFacilityId) == $facility->id)>
                                            {{ $facility->name }} ({{ $facility->facilityType->name ?? '—' }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="hint" id="guest-hint">Pick a space to see its capacity.</span>
                            </div>
                            <div class="form-group">
                                <label for="start_time">Check-in</label>
                                <input id="start_time" type="datetime-local" name="start_time" value="{{ old('start_time') }}" required>
                            </div>
                            <div class="form-group">
                                <label for="end_time">Check-out</label>
                                <input id="end_time" type="datetime-local" name="end_time" value="{{ old('end_time') }}" required>
                            </div>
                            <div class="form-group full">
                                <label for="guest_count">Number of guests</label>
                                <input id="guest_count" type="number" name="guest_count" min="1" value="{{ old('guest_count', 1) }}" required>
                                <span class="hint">We'll check this against the facility capacity.</span>
                            </div>
                            <div class="form-group full">
                                <label class="check" for="guest-breakdown-toggle">
                                    <input id="guest-breakdown-toggle" type="checkbox" @checked(old('pwd_count') || old('children_count') || old('senior_count'))>
                                    <span>
                                        My group includes PWD, children, or senior citizens
                                        <small>Tell us how many so we can prepare the venue and meals.</small>
                                    </span>
                                </label>
                                <div id="guest-breakdown" class="form-grid" style="margin-top:14px" @if (! old('pwd_count') && ! old('children_count') && ! old('senior_count')) hidden @endif>
                                    <div class="form-group">
                                        <label for="pwd_count">PWD</label>
                                        <input id="pwd_count" type="number" name="pwd_count" min="0" value="{{ old('pwd_count', 0) }}">
                                    </div>
                                    <div class="form-group">
                                        <label for="children_count">Children below 7</label>
                                        <input id="children_count" type="number" name="children_count" min="0" value="{{ old('children_count', 0) }}">
                                    </div>
                                    <div class="form-group">
                                        <label for="senior_count">Senior citizens</label>
                                        <input id="senior_count" type="number" name="senior_count" min="0" value="{{ old('senior_count', 0) }}">
                                    </div>
                                    <div class="form-group full">
                                        <span class="hint" id="breakdown-hint">These counts must add up to no more than the total number of guests.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ---------------------------- STEP 2 ---------------------------- --}}
                    <div class="flow-step" data-step="2">
                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="purpose">Purpose of stay</label>
                                <input id="purpose" type="text" name="purpose" value="{{ old('purpose') }}" placeholder="e.g. Church retreat, team building" required>
                            </div>
                            <div class="form-group">
                                <label for="facilitator_id">Facilitator (optional)</label>
                                <select id="facilitator_id" name="facilitator_id">
                                    <option value="">No facilitator</option>
                                    @foreach ($facilitators as $facilitator)
                                        <option value="{{ $facilitator->id }}" @selected(old('facilitator_id') == $facilitator->id)>
                                            {{ $facilitator->name }}@if ($facilitator->specialization) — {{ $facilitator->specialization }}@endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="food_package_id">Meal package (optional)</label>
                                <select id="food_package_id" name="food_package_id">
                                    <option value="">No meal package</option>
                                    @foreach ($foodPackages as $package)
                                        <option value="{{ $package->id }}"
                                                data-price="{{ (float) $package->price_per_head }}"
                                                @selected(old('food_package_id') == $package->id)>
                                            {{ $package->name }} — &#8369;{{ number_format((float) $package->price_per_head, 0) }}/head
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group full" id="food-options-group" hidden>
                                <label>Meal choices</label>
                                <span class="hint" style="margin-bottom:10px">Pick the dishes your group would like — the list is based on the facility's on-site kitchen.</span>
                                <div class="check-grid" id="food-options-list"></div>
                            </div>
                            <div class="form-group full">
                                <label for="allergies">Food allergies &amp; dietary notes (optional)</label>
                                <textarea id="allergies" name="allergies" rows="3" maxlength="1000" placeholder="e.g. Peanut allergy for 2 guests; 1 vegetarian">{{ old('allergies') }}</textarea>
                                <span class="hint">Tell the kitchen about any allergies or dietary needs so we can prepare accordingly.</span>
                            </div>
                            <div class="form-group full">
                                <label for="payment_method_id">Payment method (optional)</label>
                                <select id="payment_method_id" name="payment_method_id">
                                    <option value="">Decide later</option>
                                    @foreach ($paymentMethods as $method)
                                        <option value="{{ $method->id }}" @selected(old('payment_method_id') == $method->id)>{{ $method->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group full">
                                <label>Activities (optional)</label>
                                <div class="check-grid">
                                    @forelse ($activities as $activity)
                                        <label class="check" for="activity-{{ $activity->id }}">
                                            <input id="activity-{{ $activity->id }}" type="checkbox" name="activities[]" value="{{ $activity->id }}"
                                                   data-name="{{ $activity->name }}"
                                                   data-price="{{ (float) $activity->price }}"
                                                   @checked(in_array($activity->id, old('activities', [])))>
                                            <span>
                                                {{ $activity->name }}
                                                <small>{{ (float) $activity->price > 0 ? '₱'.number_format((float) $activity->price, 0).' per person' : 'Rate on request' }}</small>
                                            </span>
                                        </label>
                                    @empty
                                        <span class="muted small">No activities available.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ---------------------------- STEP 3 ---------------------------- --}}
                    <div class="flow-step" data-step="3">
                        <div class="alert alert-info mb-6">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
                            <div>
                                <strong>Almost there.</strong>
                                Check the summary on the right, then send your request. Reception will confirm availability by email.
                            </div>
                        </div>
                        <p class="muted small mb-0">By sending this request you agree to be contacted at your registered email address.</p>
                    </div>

                    {{-- --------------------------- CONTROLS --------------------------- --}}
                    <div class="flex justify-between items-center gap-3 mt-8 flex-wrap">
                        <button type="button" class="btn btn--ghost" data-back>&larr; Back</button>
                        <div class="flex gap-3">
                            <button type="button" class="btn" data-next>Continue &rarr;</button>
                            <button type="submit" class="btn" data-submit style="display:none">Send request</button>
                        </div>
                    </div>
                </div>

                {{-- ---------------------------- SUMMARY ---------------------------- --}}
                <aside class="summary-card" id="summary-card">
                    <div class="rail-card">
                        <h3 class="mb-4">Booking summary</h3>
                        <ul class="summary-list">
                            <li><span class="k">Facility</span><span class="v" data-summary="facility">Not selected</span></li>
                            <li><span class="k">Schedule</span><span class="v" data-summary="schedule">Not set</span></li>
                            <li><span class="k">Guests</span><span class="v" data-summary="guests">Not set</span></li>
                            <li><span class="k">Purpose</span><span class="v" data-summary="purpose">Not set</span></li>
                            <li><span class="k">Facilitator</span><span class="v" data-summary="facilitator">None</span></li>
                            <li><span class="k">Payment</span><span class="v" data-summary="payment">Not set</span></li>
                        </ul>

                        <h4 class="mb-3">Add-ons</h4>
                        <ul class="summary-list" id="summary-breakdown">
                            <li class="muted small">No add-ons selected yet.</li>
                        </ul>

                        <div class="summary-total">
                            <span class="muted small">Estimated total</span>
                            <b data-summary="total">&#8369;0.00</b>
                        </div>
                        <p class="muted small mt-3 mb-0">Estimates only — final rates are confirmed by reception.</p>
                    </div>
                </aside>
            </div>

            <script type="application/json" id="food-options-data">@json($facilityFoodOptions)</script>
        </form>
    </div>

    {{-- ========================= BOOKING HISTORY ========================= --}}
    <div class="card">
        <div class="card__head">
            <h2 class="mb-0">{{ $isAdmin ? 'All bookings' : 'Booking history' }}</h2>
            <form method="GET" action="{{ route('bookings.index') }}">
                <select name="status" aria-label="Filter bookings by status" onchange="this.form.submit()" style="min-width:170px">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'approved', 'rejected', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($bookings->isEmpty())
            <div class="empty-state">
                <div class="empty-state__icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 9h16"/></svg>
                </div>
                <h3>No bookings{{ request('status') ? ' with that status' : ' yet' }}</h3>
                <p>{{ $isAdmin ? 'Nothing matches this filter.' : 'Send your first request above and it will appear here.' }}</p>
                @if (request('status'))
                    <a href="{{ route('bookings.index') }}" class="btn btn--secondary">Show all</a>
                @endif
            </div>
        @else
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Facility</th>
                            @if ($isAdmin)
                                <th>Requested by</th>
                            @endif
                            <th>Schedule</th>
                            <th>Purpose</th>
                            <th>Guests</th>
                            <th>Add-ons</th>
                            <th>Status</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            <tr>
                                <td class="muted small nowrap">#{{ $booking->id }}</td>
                                <td>
                                    <div class="strong">{{ $booking->facility->name ?? '—' }}</div>
                                    <div class="muted small">{{ $booking->facility->facilityType->name ?? '' }}</div>
                                </td>
                                @if ($isAdmin)
                                    <td>
                                        <div>{{ $booking->user->full_name ?? '—' }}</div>
                                        <div class="muted small">{{ $booking->user->email ?? '' }}</div>
                                    </td>
                                @endif
                                <td class="nowrap">
                                    <div class="strong">{{ $booking->start_time?->format('M j, Y') }}</div>
                                    <div class="muted small">{{ $booking->start_time?->format('g:i A') }} – {{ $booking->end_time?->format('g:i A') }}</div>
                                </td>
                                <td class="small">{{ $booking->purpose }}</td>
                                <td class="small nowrap">
                                    {{ number_format($booking->guest_count) }}
                                    @php
                                        $guestBreakdown = array_filter([
                                            $booking->pwd_count ? $booking->pwd_count.' PWD' : null,
                                            $booking->children_count ? $booking->children_count.' child'.($booking->children_count === 1 ? '' : 'ren') : null,
                                            $booking->senior_count ? $booking->senior_count.' senior'.($booking->senior_count === 1 ? '' : 's') : null,
                                        ]);
                                    @endphp
                                    @if ($guestBreakdown)
                                        <div class="muted small">{{ implode(' · ', $guestBreakdown) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="muted small flex flex-col gap-1">
                                        @if ($booking->facilitator) <span><strong>Facilitator:</strong> {{ $booking->facilitator->name }}</span> @endif
                                        @if ($booking->foodPackage) <span><strong>Meal:</strong> {{ $booking->foodPackage->name }}</span> @endif
                                        @if ($booking->foodOptions->isNotEmpty()) <span><strong>Meal choices:</strong> {{ $booking->foodOptions->pluck('name')->join(', ') }}</span> @endif
                                        @if ($booking->allergies) <span><strong>Allergies:</strong> {{ $booking->allergies }}</span> @endif
                                        @if ($booking->paymentMethod) <span><strong>Payment:</strong> {{ $booking->paymentMethod->name }}</span> @endif
                                        @if ($booking->activities->isNotEmpty()) <span><strong>Activities:</strong> {{ $booking->activities->pluck('name')->join(', ') }}</span> @endif
                                        @if (! $booking->facilitator && ! $booking->foodPackage && $booking->foodOptions->isEmpty() && ! $booking->allergies && ! $booking->paymentMethod && $booking->activities->isEmpty())
                                            <span>—</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadge[$booking->status] ?? 'badge--muted' }}">{{ ucfirst($booking->status) }}</span>
                                    @if ($booking->admin_remarks)
                                        <div class="muted small" style="margin-top:6px;max-width:170px">"{{ \Illuminate\Support\Str::limit($booking->admin_remarks, 60) }}"</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2 flex-wrap">
                                        @if ($isAdmin && $booking->status === 'pending')
                                            <form action="{{ route('bookings.approve', $booking) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn--sm">Approve</button>
                                            </form>
                                            <form action="{{ route('bookings.reject', $booking) }}" method="POST"
                                                  data-confirm="Reject this booking request?">
                                                @csrf
                                                <input type="hidden" name="remarks" value="Rejected by admin.">
                                                <button type="submit" class="btn btn--ghost btn--sm" style="color:var(--rejected)">Reject</button>
                                            </form>
                                        @endif
                                        @if (in_array($booking->status, ['pending', 'approved'], true))
                                            <form action="{{ route('bookings.cancel', $booking) }}" method="POST"
                                                  data-confirm="Cancel this booking? This cannot be undone.">
                                                @csrf
                                                <button type="submit" class="btn btn--ghost btn--sm">Cancel</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $bookings])
        @endif
    </div>

    @push('scripts')
        <script>
            /* Show the "Send request" button only on the final step. */
            (function () {
                var form = document.getElementById('booking-form');
                if (!form) return;
                var next = form.querySelector('[data-next]');
                var back = form.querySelector('[data-back]');
                var submit = form.querySelector('[data-submit]');

                function sync() {
                    var activeStep = form.querySelector('.flow-step.is-active');
                    var active = activeStep ? parseInt(activeStep.getAttribute('data-step'), 10) : 1;
                    var last = form.querySelectorAll('.flow-step').length;
                    if (next) next.style.display = active >= last ? 'none' : '';
                    if (back) back.style.display = active <= 1 ? 'none' : '';
                    if (submit) submit.style.display = active >= last ? '' : 'none';
                }

                if (next) next.addEventListener('click', function () { setTimeout(sync, 0); });
                if (back) back.addEventListener('click', function () { setTimeout(sync, 0); });
                sync();
            })();

            /* Guard the datetime fields: check-out must be after check-in. */
            (function () {
                var start = document.getElementById('start_time');
                var end = document.getElementById('end_time');
                if (!start || !end) return;
                function link() {
                    if (start.value) end.min = start.value;
                    if (end.value && start.value && end.value <= start.value) end.value = '';
                }
                start.addEventListener('change', link);
                link();
            })();
        </script>
    @endpush
@endsection
