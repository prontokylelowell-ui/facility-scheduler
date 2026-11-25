@extends('layouts.app')

@section('title', 'Facilities — Word of Life Camp')

@section('content')
    @php($isAdmin = Auth::user()->isAdmin())

    <div class="page-head">
        <div>
            <p class="eyebrow">{{ $isAdmin ? 'Administration / Facilities' : 'Browse &amp; reserve' }}</p>
            <h1 class="mb-0">Facilities</h1>
            <p class="lead mb-0">
                {{ $isAdmin
                    ? 'Manage every bookable space, its capacity and its photo.'
                    : 'Find the space that fits your retreat — then open it to see live availability.' }}
            </p>
        </div>
        <span class="badge badge--info">{{ $facilities->total() }} {{ \Illuminate\Support\Str::plural('space', $facilities->total()) }}</span>
    </div>

    {{-- ============================ FILTERS ============================ --}}
    <form method="GET" action="{{ route('facilities.index') }}" class="filter-bar" role="search">
        <div>
            <label class="field-label" for="facility-search">Search</label>
            <input id="facility-search" type="search" name="search" value="{{ request('search') }}" placeholder="Search by facility name…">
        </div>
        <div>
            <label class="field-label" for="facility-type">Space type</label>
            <select id="facility-type" name="facility_type_id">
                <option value="">All types</option>
                @foreach ($facilityTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) request('facility_type_id') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn">Search</button>
            @if (request()->filled('search') || request()->filled('facility_type_id'))
                <a href="{{ route('facilities.index') }}" class="btn btn--ghost">Clear</a>
            @endif
        </div>
    </form>

    {{-- ======================= ADMIN: ADD FACILITY ======================= --}}
    @if ($isAdmin)
        <details class="card mb-8" {{ ($errors->any() && ! request()->filled('edit')) ? 'open' : '' }}>
            <summary style="cursor:pointer;font-weight:600;color:var(--brand-800);list-style:none;display:flex;align-items:center;gap:10px">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add a facility
                <span class="badge badge--muted" style="margin-left:auto">Admin only</span>
            </summary>

            <form action="{{ route('facilities.store') }}" method="POST" class="mt-6">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Riverside Cottage" required>
                    </div>
                    <div class="form-group">
                        <label for="facility_type_id">Type</label>
                        <select id="facility_type_id" name="facility_type_id" required>
                            <option value="">Select a type</option>
                            @foreach ($facilityTypes as $type)
                                <option value="{{ $type->id }}" @selected(old('facility_type_id') == $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="location">Location</label>
                        <input id="location" type="text" name="location" value="{{ old('location') }}" placeholder="e.g. Cabin Area" required>
                    </div>
                    <div class="form-group">
                        <label for="capacity">Capacity</label>
                        <input id="capacity" type="number" name="capacity" min="1" value="{{ old('capacity') }}" placeholder="Number of guests" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address (optional)</label>
                        <input id="address" type="text" name="address" value="{{ old('address', 'Brgy. Perez, Calauan, Laguna 4012') }}">
                    </div>
                    <div class="form-group">
                        <label for="map_url">Map link (optional)</label>
                        <input id="map_url" type="url" name="map_url" value="{{ old('map_url') }}" placeholder="https://maps.google.com/...">
                    </div>
                    <div class="form-group full">
                        <label for="image">Photo path (optional)</label>
                        <input id="image" type="text" name="image" value="{{ old('image') }}" placeholder="images/facilities/riverside-cottage.jpg">
                        <span class="hint">Path relative to the <code>public/</code> folder. Leave blank to show the branded placeholder.</span>
                    </div>
                    <div class="form-group full">
                        <label for="notes">Notes (optional)</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Anything guests should know about this space">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex justify-between items-center">
                    <span class="muted small">New facilities start as <strong>active</strong>.</span>
                    <button type="submit" class="btn">Create facility</button>
                </div>
            </form>
        </details>
    @endif

    {{-- =========================== RESULTS =========================== --}}
    @if ($facilities->isEmpty())
        <div class="empty-state">
            <div class="empty-state__icon">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.7" y2="16.7"/></svg>
            </div>
            <h3>No facilities match your search</h3>
            <p>
                @if (request()->filled('search') || request()->filled('facility_type_id'))
                    Try a different keyword or clear the filters to see all {{ $facilities->total() }} spaces.
                @else
                    No facilities have been added yet.
                @endif
            </p>
            @if (request()->filled('search') || request()->filled('facility_type_id'))
                <a href="{{ route('facilities.index') }}" class="btn btn--secondary">Clear filters</a>
            @endif
        </div>
    @else
        <div class="facility-grid mb-8">
            @foreach ($facilities as $facility)
                <div class="facility-item">
                    @include('partials.facility-card', [
                        'facility' => $facility,
                        'bookable' => $bookable->has($facility->id),
                        'mealFrom' => $mealFrom,
                    ])

                    @if ($isAdmin)
                        @php($facilityJson = json_encode([
                            'name' => $facility->name,
                            'facility_type_id' => $facility->facility_type_id,
                            'location' => $facility->location,
                            'address' => $facility->address,
                            'map_url' => $facility->map_url,
                            'image' => $facility->image,
                            'capacity' => $facility->capacity,
                            'notes' => $facility->notes,
                        ], JSON_HEX_APOS | JSON_HEX_QUOT))
                        <div class="facility-item__actions">
                            <button type="button" class="btn btn--ghost btn--sm" data-edit-facility
                                data-action="{{ route('facilities.update', $facility) }}"
                                data-facility="{{ $facilityJson }}">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                                Edit
                            </button>

                            <form action="{{ route('facilities.destroy', $facility) }}" method="POST"
                                  data-confirm="Delete &quot;{{ $facility->name }}&quot;? This cannot be undone.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--ghost btn--sm" style="color:var(--rejected);border-color:#F5C6C2">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    Delete
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $facilities])
    @endif

    {{-- ===================== ADMIN: EDIT FACILITY MODAL ===================== --}}
    @if ($isAdmin)
        <div class="modal-overlay" id="facility-edit-modal" hidden>
            <div class="modal-card modal-card--wide">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="mb-0">Edit facility</h2>
                    <button type="button" class="btn btn--ghost btn--sm" data-close-edit aria-label="Close">&times;</button>
                </div>

                <form method="POST" id="facility-edit-form">
                    @csrf
                    @method('PUT')
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="edit-name">Name</label>
                            <input id="edit-name" type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit-type">Type</label>
                            <select id="edit-type" name="facility_type_id" required>
                                @foreach ($facilityTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit-location">Location</label>
                            <input id="edit-location" type="text" name="location" required>
                        </div>
                        <div class="form-group">
                            <label for="edit-capacity">Capacity</label>
                            <input id="edit-capacity" type="number" name="capacity" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="edit-address">Address</label>
                            <input id="edit-address" type="text" name="address">
                        </div>
                        <div class="form-group">
                            <label for="edit-map">Map link</label>
                            <input id="edit-map" type="url" name="map_url">
                        </div>
                        <div class="form-group full">
                            <label for="edit-image">Photo path</label>
                            <input id="edit-image" type="text" name="image" placeholder="images/facilities/name.jpg">
                        </div>
                        <div class="form-group full">
                            <label for="edit-notes">Notes</label>
                            <textarea id="edit-notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-actions" style="justify-content:flex-end">
                        <button type="button" class="btn btn--ghost" data-close-edit>Cancel</button>
                        <button type="submit" class="btn">Save changes</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                (function () {
                    var modal = document.getElementById('facility-edit-modal');
                    var form = document.getElementById('facility-edit-form');
                    if (!modal || !form) return;

                    function close() { modal.hidden = true; document.body.style.overflow = ''; }

                    document.querySelectorAll('[data-edit-facility]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var data = JSON.parse(btn.getAttribute('data-facility') || '{}');
                            form.action = btn.getAttribute('data-action');
                            form.querySelector('[name="name"]').value = data.name || '';
                            form.querySelector('[name="facility_type_id"]').value = data.facility_type_id || '';
                            form.querySelector('[name="location"]').value = data.location || '';
                            form.querySelector('[name="address"]').value = data.address || '';
                            form.querySelector('[name="map_url"]').value = data.map_url || '';
                            form.querySelector('[name="image"]').value = data.image || '';
                            form.querySelector('[name="capacity"]').value = data.capacity || '';
                            form.querySelector('[name="notes"]').value = data.notes || '';
                            modal.hidden = false;
                            document.body.style.overflow = 'hidden';
                            form.querySelector('[name="name"]').focus();
                        });
                    });

                    document.querySelectorAll('[data-close-edit]').forEach(function (btn) {
                        btn.addEventListener('click', close);
                    });
                    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
                    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
                })();
            </script>
        @endpush
    @endif
@endsection
