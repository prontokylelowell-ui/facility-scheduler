/* ==========================================================================
   Word of Life Camp & Conference Center — UI behaviours
   Vanilla JS, no dependencies. Each block no-ops when its markup is absent.
   ========================================================================== */
(function () {
    'use strict';

    var $  = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ----------------------------------------------------------------------
       Header: scroll shadow + mobile navigation
       ---------------------------------------------------------------------- */
    var header = $('.site-header');
    if (header) {
        var onScroll = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 6);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    var navToggle = $('.nav-toggle');
    var siteNav = $('.site-nav');
    if (navToggle && siteNav) {
        navToggle.addEventListener('click', function () {
            var open = siteNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && siteNav.classList.contains('is-open')) {
                siteNav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.focus();
            }
        });
        document.addEventListener('click', function (e) {
            if (!siteNav.classList.contains('is-open')) return;
            if (siteNav.contains(e.target) || navToggle.contains(e.target)) return;
            siteNav.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        });
    }

    /* ----------------------------------------------------------------------
       Password show / hide toggles
       ---------------------------------------------------------------------- */
    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-toggle-password]');
        if (!toggle) return;

        var input = document.getElementById(toggle.getAttribute('data-toggle-password'));
        if (!input) return;

        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');

        var eye = toggle.querySelector('.icon-eye');
        var eyeOff = toggle.querySelector('.icon-eye-off');
        if (eye) eye.hidden = show;
        if (eyeOff) eyeOff.hidden = !show;
    });

    /* ----------------------------------------------------------------------
       Flash alerts: dismiss button + auto fade
       ---------------------------------------------------------------------- */
    $$('.alert[data-dismissible]').forEach(function (alert) {
        var close = alert.querySelector('[data-dismiss]');
        if (close) close.addEventListener('click', function () { alert.remove(); });
        window.setTimeout(function () {
            alert.style.transition = 'opacity .4s ease, transform .4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            window.setTimeout(function () { alert.remove(); }, 400);
        }, 6000);
    });

    /* ----------------------------------------------------------------------
       Confirmation modal for destructive actions (data-confirm)
       ---------------------------------------------------------------------- */
    function confirmAction(message, onConfirm) {
        var overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML =
            '<div class="modal-card">' +
                '<div class="modal-icon" style="background:var(--rejected-bg);color:var(--rejected)" aria-hidden="true">' +
                    '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">' +
                        '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>' +
                        '<line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>' +
                    '</svg>' +
                '</div>' +
                '<h2 class="modal-title">Are you sure?</h2>' +
                '<p class="modal-text"></p>' +
                '<div class="modal-actions">' +
                    '<button type="button" class="btn btn--ghost" data-cancel>Keep it</button>' +
                    '<button type="button" class="btn btn--danger" data-ok>Yes, continue</button>' +
                '</div>' +
            '</div>';

        overlay.querySelector('.modal-text').textContent = message;
        document.body.appendChild(overlay);

        var okBtn = overlay.querySelector('[data-ok]');
        okBtn.focus();

        function close() {
            overlay.remove();
            document.removeEventListener('keydown', onKey);
        }
        function onKey(e) { if (e.key === 'Escape') close(); }

        overlay.querySelector('[data-cancel]').addEventListener('click', close);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
        document.addEventListener('keydown', onKey);
        okBtn.addEventListener('click', function () { close(); onConfirm(); });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches('[data-confirm]')) return;
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        confirmAction(form.getAttribute('data-confirm') || 'This action cannot be undone.', function () {
            form.dataset.confirmed = '1';
            form.submit();
        });
    });

    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-confirm]');
        if (!link) return;
        e.preventDefault();
        confirmAction(link.getAttribute('data-confirm'), function () {
            window.location.href = link.href;
        });
    });

    /* ----------------------------------------------------------------------
       Session popup (booking confirmation)
       ---------------------------------------------------------------------- */
    (function () {
        var overlay = document.getElementById('app-modal');
        if (!overlay) return;

        var closeButton = overlay.querySelector('#app-modal-close');

        function closePopup() { overlay.remove(); }

        if (closeButton) {
            closeButton.addEventListener('click', closePopup);
            closeButton.focus();
        }
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) closePopup();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closePopup();
        });
    })();

    /* ----------------------------------------------------------------------
       Facility detail gallery (thumbnail swap)
       ---------------------------------------------------------------------- */
    (function () {
        var main = document.querySelector('[data-gallery-main]');
        if (!main) return;
        $$('[data-gallery-thumb]').forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                main.src = thumb.getAttribute('data-gallery-thumb');
                $$('[data-gallery-thumb]').forEach(function (t) { t.classList.remove('is-active'); });
                thumb.classList.add('is-active');
            });
        });
    })();

    /* ----------------------------------------------------------------------
       Multi-step booking flow + live summary
       ---------------------------------------------------------------------- */
    var bookingForm = document.getElementById('booking-form');
    if (bookingForm) {

        var steps = $$('.flow-step', bookingForm);
        var stepNodes = $$('.step', document.querySelector('.stepper') || document);
        var current = 1;

        var $$num = function (v) { return isFinite(parseFloat(v)) ? parseFloat(v) : 0; };
        var peso = function (v) { return '\u20B1' + $$num(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        var setText = function (key, value) {
            $$('[data-summary="' + key + '"]').forEach(function (el) { el.textContent = value; });
        };

        function renderStep() {
            steps.forEach(function (s) {
                s.classList.toggle('is-active', parseInt(s.getAttribute('data-step'), 10) === current);
            });
            stepNodes.forEach(function (n) {
                var i = parseInt(n.getAttribute('data-step'), 10);
                n.classList.toggle('is-active', i === current);
                n.classList.toggle('is-done', i < current);
            });
            var y = document.getElementById('summary-card');
            if (y && window.innerWidth > 1024) {
                window.scrollTo({ top: bookingForm.offsetTop - 100, behavior: 'smooth' });
            }
        }

        function validateStep(step) {
            var valid = true;
            $$('[required]', step).forEach(function (input) {
                if (!input.checkValidity()) valid = false;
            });
            if (!valid) {
                var firstInvalid = $$('[required]', step).find(function (i) { return !i.checkValidity(); });
                if (firstInvalid) {
                    firstInvalid.reportValidity();
                    firstInvalid.focus();
                }
            }
            return valid;
        }

        $$('[data-next]', bookingForm).forEach(function (btn) {
            btn.addEventListener('click', function () {
                var step = steps.find(function (s) { return parseInt(s.getAttribute('data-step'), 10) === current; });
                if (step && !validateStep(step)) return;
                current = Math.min(current + 1, steps.length);
                renderStep();
            });
        });
        $$('[data-back]', bookingForm).forEach(function (btn) {
            btn.addEventListener('click', function () {
                current = Math.max(current - 1, 1);
                renderStep();
            });
        });

        /* --- Live summary --- */
        function updateSummary() {
            var facilitySel = bookingForm.querySelector('[name="facility_id"]');
            var foodSel = bookingForm.querySelector('[name="food_package_id"]');
            var paySel = bookingForm.querySelector('[name="payment_method_id"]');
            var facSel = bookingForm.querySelector('[name="facilitator_id"]');
            var purpose = bookingForm.querySelector('[name="purpose"]');
            var guests = bookingForm.querySelector('[name="guest_count"]');
            var start = bookingForm.querySelector('[name="start_time"]');
            var end = bookingForm.querySelector('[name="end_time"]');

            var facilityOpt = facilitySel ? facilitySel.selectedOptions[0] : null;
            var facName = facilityOpt && facilityOpt.value ? facilityOpt.getAttribute('data-name') : 'Not selected';
            setText('facility', facName || 'Not selected');

            // Capacity guard
            var cap = facilityOpt ? parseInt(facilityOpt.getAttribute('data-capacity'), 10) : 0;
            if (guests && cap > 0) {
                guests.max = cap;
                var ghost = document.getElementById('guest-hint');
                if (ghost) {
                    ghost.textContent = 'Up to ' + cap + ' guests for this facility.';
                }
            }

            var count = guests ? $$num(guests.value) : 0;
            setText('guests', count > 0 ? count + ' guest' + (count === 1 ? '' : 's') : 'Not set');

            var fmt = function (v) {
                if (!v) return 'Not set';
                var d = new Date(v);
                if (isNaN(d.getTime())) return v;
                return d.toLocaleString('en-PH', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
            };
            setText('schedule', (start && start.value ? fmt(start.value) : 'Not set') + (end && end.value ? '  \u2192  ' + fmt(end.value) : ''));

            setText('purpose', purpose && purpose.value.trim() ? purpose.value.trim() : 'Not set');
            setText('facilitator', facSel && facSel.selectedOptions[0] && facSel.value ? facSel.selectedOptions[0].textContent.trim() : 'None');

            var total = 0;
            var breakdown = [];

            if (foodSel && foodSel.value) {
                var price = $$num(foodSel.selectedOptions[0].getAttribute('data-price'));
                var fpName = foodSel.selectedOptions[0].textContent.trim();
                if (price > 0) {
                    var sub = price * Math.max(count, 0);
                    total += sub;
                    breakdown.push({ name: fpName + ' \u00D7 ' + count, amount: sub });
                } else {
                    breakdown.push({ name: fpName, amount: 'On request' });
                }
            }

            $$('[name="activities[]"]:checked', bookingForm).forEach(function (cb) {
                var p = $$num(cb.getAttribute('data-price'));
                var n = cb.getAttribute('data-name') || cb.value;
                if (p > 0) {
                    total += p;
                    breakdown.push({ name: n + ' (flat)', amount: p });
                } else {
                    breakdown.push({ name: n, amount: 'On request' });
                }
            });

            var listEl = document.getElementById('summary-breakdown');
            if (listEl) {
                if (!breakdown.length) {
                    listEl.innerHTML = '<li class="muted small">No add-ons selected yet.</li>';
                } else {
                    listEl.innerHTML = breakdown.map(function (b) {
                        var amount = typeof b.amount === 'number' ? peso(b.amount) : b.amount;
                        return '<li><span class="k">' + b.name + '</span><span class="v">' + amount + '</span></li>';
                    }).join('');
                }
            }
            setText('total', peso(total));
            setText('payment', paySel && paySel.selectedOptions[0] && paySel.value ? paySel.selectedOptions[0].textContent.trim() : 'Not set');
        }

        bookingForm.addEventListener('input', updateSummary);
        bookingForm.addEventListener('change', updateSummary);
        updateSummary();
        renderStep();
    }

    /* ----------------------------------------------------------------------
       Booking form: guest breakdown + meal choices
       ---------------------------------------------------------------------- */
    (function () {
        var form = document.getElementById('booking-form');
        if (!form) return;

        /* --- Guest breakdown: reveal the fields + keep them under the total --- */
        var toggle = document.getElementById('guest-breakdown-toggle');
        var breakdown = document.getElementById('guest-breakdown');
        var guestInput = form.querySelector('[name="guest_count"]');
        var pwd = form.querySelector('[name="pwd_count"]');
        var children = form.querySelector('[name="children_count"]');
        var seniors = form.querySelector('[name="senior_count"]');
        var hint = document.getElementById('breakdown-hint');
        var fields = [pwd, children, seniors];

        var num = function (el) { return el ? (parseInt(el.value, 10) || 0) : 0; };

        function syncBreakdown() {
            if (breakdown && toggle) breakdown.hidden = !toggle.checked;
        }

        function checkBreakdown() {
            if (!hint) return;
            var total = guestInput ? (parseInt(guestInput.value, 10) || 0) : 0;
            var sum = num(pwd) + num(children) + num(seniors);
            if (sum > total) {
                hint.textContent = 'Breakdown (' + sum + ') is more than the ' + total + ' guest' + (total === 1 ? '' : 's') + ' you entered — please adjust.';
                hint.style.color = 'var(--rejected)';
            } else {
                hint.textContent = 'These counts must add up to no more than the total number of guests.';
                hint.style.color = '';
            }
        }

        if (toggle) {
            toggle.addEventListener('change', function () {
                syncBreakdown();
                if (!toggle.checked) {
                    fields.forEach(function (el) { if (el) el.value = 0; });
                }
                checkBreakdown();
            });
        }
        fields.concat([guestInput]).forEach(function (el) {
            if (el) el.addEventListener('input', checkBreakdown);
        });
        syncBreakdown();
        checkBreakdown();

        /* --- Meal choices: show the facility's food options once a package is picked --- */
        var dataEl = document.getElementById('food-options-data');
        var optionsGroup = document.getElementById('food-options-group');
        var optionsList = document.getElementById('food-options-list');
        var facilitySel = form.querySelector('[name="facility_id"]');
        var foodSel = form.querySelector('[name="food_package_id"]');
        var map = {};
        if (dataEl) {
            try { map = JSON.parse(dataEl.textContent) || {}; } catch (e) { map = {}; }
        }

        function selectedOptionIds() {
            var out = {};
            if (!optionsList) return out;
            Array.prototype.slice.call(optionsList.querySelectorAll('input[type="checkbox"]')).forEach(function (i) {
                if (i.checked) out[i.value] = true;
            });
            return out;
        }

        function renderFoodOptions() {
            if (!optionsGroup || !optionsList) return;
            if (!foodSel || !foodSel.value) {
                optionsGroup.hidden = true;
                optionsList.innerHTML = '';
                return;
            }
            optionsGroup.hidden = false;

            var chosen = selectedOptionIds();
            var list = (facilitySel && facilitySel.value && map[facilitySel.value]) ? map[facilitySel.value] : [];

            if (!list.length) {
                optionsList.innerHTML = '<span class="muted small">' +
                    (facilitySel && facilitySel.value
                        ? 'No listed meal options for this facility — the kitchen will coordinate with you.'
                        : 'Select a facility to see its on-site meal options.') +
                    '</span>';
                return;
            }

            optionsList.innerHTML = list.map(function (o) {
                var meta = o.description
                    ? '<small>' + o.description + '</small>'
                    : (o.price > 0 ? '<small>\u20B1' + Number(o.price).toFixed(2) + '</small>' : '');
                var checked = chosen[o.id] ? ' checked' : '';
                return '<label class="check" for="food-option-' + o.id + '">' +
                    '<input id="food-option-' + o.id + '" type="checkbox" name="food_options[]" value="' + o.id + '"' + checked + '>' +
                    '<span>' + o.name + meta + '</span></label>';
            }).join('');
        }

        if (facilitySel) facilitySel.addEventListener('change', renderFoodOptions);
        if (foodSel) foodSel.addEventListener('change', renderFoodOptions);
        renderFoodOptions();
    })();

    /* ----------------------------------------------------------------------
       Service worker-free: nothing else required.
       ---------------------------------------------------------------------- */
})();
