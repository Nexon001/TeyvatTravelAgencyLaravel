/*
 * Booking page: nation -> itinerary -> departure (or a custom start date) -> travellers -> details.
 * A package is booked on one of its scheduled departures and takes one seat per traveller.
 * A custom route has no departure: the traveller proposes a start date and a length.
 */
(function () {
  'use strict';

  var root = document.getElementById('booking-app');
  if (!root) return;

  var cfg = {};
  try { cfg = JSON.parse(root.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }

  var form = document.getElementById('bk-form');
  var submitBtn = document.getElementById('bk-submit');
  var defaultPreview = document.getElementById('sum-image').getAttribute('src');
  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

  function $(id) { return document.getElementById(id); }
  function all(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
  function peso(n) { return '\u20B1' + Number(n).toLocaleString('en-US'); }
  function plural(n, word) { return n + ' ' + word + (n === 1 ? '' : 's'); }

  // "2027-03-12" -> "Mar 12, 2027" (read as plain numbers, so the visitor's timezone never shifts the day)
  function fmt(ymd) {
    var p = String(ymd || '').split('-');
    if (p.length !== 3) return '\u2014';
    return MONTHS[parseInt(p[1], 10) - 1] + ' ' + parseInt(p[2], 10) + ', ' + p[0];
  }

  function addDays(ymd, n) {
    var p = ymd.split('-');
    var d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2] + n));
    return d.getUTCFullYear() + '-' + ('0' + (d.getUTCMonth() + 1)).slice(-2) + '-' + ('0' + d.getUTCDate()).slice(-2);
  }

  var state = {
    nation: null, nationName: '',
    itinerary: null,          // { id, title, days, price } or { id: 'custom' }
    departures: [],           // from the server for the chosen itinerary
    departure: null,          // the chosen one
    customDate: '', customDays: 0,
    travelers: 1,
    loadToken: 0              // ignores a slow answer for an itinerary that is no longer selected
  };

  function isCustom() { return !!state.itinerary && state.itinerary.id === 'custom'; }

  // ---------- nation and itinerary ----------
  function selectedRadio(name) { return form.querySelector('input[name="' + name + '"]:checked'); }

  function onNation() {
    var r = selectedRadio('nation');
    state.nation = r ? r.value : null;
    state.nationName = r ? r.getAttribute('data-name') : '';

    all('.bk-trip-group').forEach(function (g) { g.hidden = g.getAttribute('data-nation') !== state.nation; });
    $('bk-trips-empty').hidden = !!state.nation;
    $('bk-trip-custom').hidden = !state.nation;

    // A different nation drops the itinerary chosen under the old one.
    var it = selectedRadio('itinerary');
    if (it && it.value !== 'custom' && it.getAttribute('data-nation') !== state.nation) it.checked = false;
    onItinerary();
  }

  function onItinerary() {
    var r = selectedRadio('itinerary');
    state.departure = null;
    state.departures = [];

    if (!r || !state.nation) {
      state.itinerary = null;
    } else if (r.value === 'custom') {
      state.itinerary = { id: 'custom', title: 'Custom route' };
    } else {
      state.itinerary = {
        id: r.value, title: r.getAttribute('data-title'),
        days: parseInt(r.getAttribute('data-days'), 10), price: parseInt(r.getAttribute('data-price'), 10)
      };
    }

    $('bk-dates-empty').hidden = !!state.itinerary;
    $('bk-departures-panel').hidden = !state.itinerary || isCustom();
    $('bk-custom-panel').hidden = !isCustom();
    $('bk-dates-note').textContent = !state.itinerary ? 'Pick an itinerary first'
      : isCustom() ? 'Tell us roughly when and for how long' : 'Choose one of the scheduled departures';

    if (state.itinerary && !isCustom()) loadDepartures(); else renderDepartures();
    update();
  }

  // ---------- departures ----------
  function loadDepartures(keepId) {
    var token = ++state.loadToken;
    var grid = $('bk-departures');
    grid.innerHTML = '';
    $('bk-dep-status').textContent = 'Loading departures\u2026';

    fetch(cfg.departuresUrl + '/' + encodeURIComponent(state.itinerary.id), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (res) { if (!res.ok) throw new Error('bad'); return res.json(); })
      .then(function (body) {
        if (token !== state.loadToken) return;
        state.departures = body.departures || [];
        state.departure = keepId ? (state.departures.filter(function (d) { return d.id === keepId && d.seats_left > 0; })[0] || null) : null;
        renderDepartures();
        update();
      })
      .catch(function () {
        if (token !== state.loadToken) return;
        $('bk-dep-status').textContent = 'We could not load the departures. Please refresh the page, or email ' + (cfg.deskEmail || 'our desk') + '.';
      });
  }

  function renderDepartures() {
    var grid = $('bk-departures');
    var status = $('bk-dep-status');
    grid.innerHTML = '';

    if (!state.itinerary || isCustom()) { status.textContent = ''; return; }

    if (!state.departures.length) {
      status.textContent = 'No departures are open for booking right now. Please check again soon, or choose a custom route.';
      return;
    }
    status.textContent = '';

    state.departures.forEach(function (d) {
      var label = document.createElement('label');
      label.className = 'bk-opt';
      var input = document.createElement('input');
      input.type = 'radio'; input.name = 'dep'; input.value = String(d.id);
      input.disabled = d.seats_left <= 0;
      input.checked = !!state.departure && state.departure.id === d.id;

      var body = document.createElement('span');
      body.className = 'bk-opt__body';
      var title = document.createElement('strong');
      title.textContent = fmt(d.departs_on) + ' \u2192 ' + fmt(d.ends_on);
      var seats = document.createElement('span');
      if (d.seats_left <= 0) seats.textContent = 'Full';
      else seats.textContent = d.availability === 'low' ? 'Almost full: ' + plural(d.seats_left, 'seat') + ' left' : plural(d.seats_left, 'seat') + ' left';
      var run = document.createElement('span');
      run.className = 'bk-opt__run';
      run.textContent = d.guaranteed ? 'Guaranteed to run' : 'Needs ' + plural(d.travelers_needed, 'more traveller') + ' to run';

      body.appendChild(title); body.appendChild(seats); body.appendChild(run);
      label.appendChild(input); label.appendChild(body);
      grid.appendChild(label);

      input.addEventListener('change', function () {
        state.departure = d;
        clampTravelers();
        update();
      });
    });
  }

  // ---------- travellers ----------
  function maxTravelers() {
    var cap = cfg.maxTravelers || 10;
    if (state.departure) cap = Math.min(cap, Math.max(1, state.departure.seats_left));
    return cap;
  }

  function clampTravelers() {
    var n = parseInt($('bk-trav-count').value, 10);
    if (isNaN(n)) n = state.travelers || 1;
    state.travelers = Math.max(1, Math.min(maxTravelers(), n));
    $('bk-trav-count').value = state.travelers;
  }

  // ---------- summary ----------
  function ready() {
    if (!state.nation || !state.itinerary) return false;
    if (isCustom()) {
      return !!state.customDate && state.customDate >= cfg.earliest && state.customDate <= cfg.latest
        && state.customDays >= cfg.minDays && state.customDays <= cfg.maxCustomDays;
    }
    return !!state.departure && state.departure.seats_left >= state.travelers;
  }

  function update() {
    var custom = isCustom();
    var d = state.departure;
    var inDate = '', outDate = '', days = 0;

    if (custom) {
      days = state.customDays;
      if (state.customDate) { inDate = state.customDate; outDate = addDays(inDate, days - 1); }
    } else if (state.itinerary) {
      days = state.itinerary.days;
      if (d) { inDate = d.departs_on; outDate = d.ends_on; }
    }

    var hasTrip = !!state.itinerary;
    var step = !hasTrip ? 1 : (!inDate ? 2 : 3);
    all('[data-booking-step]').forEach(function (link) {
      var number = Number(link.getAttribute('data-booking-step'));
      link.classList.toggle('is-complete', number < step);
      if (number === step) link.setAttribute('aria-current', 'step');
      else link.removeAttribute('aria-current');
    });
    var nation = selectedRadio('nation');
    var preview = nation ? nation.getAttribute('data-image') : defaultPreview;
    if ($('sum-image').getAttribute('src') !== preview) $('sum-image').setAttribute('src', preview);
    $('sum-image-label').textContent = state.nationName || 'Your destination';
    var trav = $('bk-trav-count');
    trav.disabled = !hasTrip || (!custom && !d);
    all('[data-for="travelers"]').forEach(function (b) { b.disabled = trav.disabled; });
    trav.max = String(maxTravelers());
    clampTravelers();
    all('[data-for="travelers"]').forEach(function (b) {
      var step = parseInt(b.getAttribute('data-step'), 10);
      b.disabled = trav.disabled || (step < 0 && state.travelers <= 1) || (step > 0 && state.travelers >= maxTravelers());
    });

    $('sum-length').textContent = !hasTrip ? 'Choose an itinerary'
      : (days ? plural(days, 'day') + ', ' + plural(Math.max(0, days - 1), 'night') : (state.itinerary.title || ''));
    $('sum-dest').textContent = hasTrip ? (state.nationName + ' \u00B7 ' + state.itinerary.title) : '\u2014';
    $('sum-in').textContent = inDate ? fmt(inDate) : '\u2014';
    $('sum-out').textContent = outDate ? fmt(outDate) : '\u2014';

    var unit = $('sum-unit'), total = $('sum-total');
    if (hasTrip && !custom) {
      unit.textContent = peso(state.itinerary.price);
      total.textContent = peso(state.itinerary.price * state.travelers);
    } else if (custom) {
      unit.textContent = 'Quoted by our desk'; total.textContent = 'Quoted by our desk';
    } else { unit.textContent = '\u2014'; total.textContent = '\u2014'; }

    var badge = $('sum-badge'), msg = $('sum-msg');
    badge.className = 'bk-badge';
    if (!hasTrip) { badge.classList.add('bk-badge--idle'); badge.textContent = 'Choose an itinerary'; msg.textContent = ''; }
    else if (custom) {
      badge.classList.add(ready() ? 'bk-badge--ok' : 'bk-badge--idle');
      badge.textContent = ready() ? 'Request ready' : 'Choose a start date';
      msg.textContent = 'Custom routes are planned by our desk. You will get a plan and a price by email.';
    } else if (!d) { badge.classList.add('bk-badge--idle'); badge.textContent = 'Choose a departure'; msg.textContent = ''; }
    else {
      badge.classList.add(d.seats_left <= 3 ? 'bk-badge--warn' : 'bk-badge--ok');
      badge.textContent = d.guaranteed ? 'Guaranteed to run' : 'Needs ' + plural(d.travelers_needed, 'more traveller');
      msg.textContent = plural(d.seats_left, 'seat') + ' left on this departure. It goes ahead once ' + d.min_travelers
        + ' travellers have booked; if it does not reach that, the Director will move you to another date or cancel.';
    }

    var ok = ready();
    submitBtn.disabled = !ok;
    $('bar-title').textContent = $('sum-length').textContent;
    $('bar-sub').textContent = ok ? (plural(state.travelers, 'traveller') + (inDate ? ' \u00B7 ' + fmt(inDate) : '')) : badge.textContent;
    $('bar-btn').disabled = !ok;

    // The hidden fields the server reads.
    $('bk-departure-id').value = !custom && d ? d.id : '';
    $('bk-travelers').value = state.travelers;
    $('bk-check-in').value = custom ? state.customDate : '';
    $('bk-days').value = custom ? state.customDays : '';
  }

  // ---------- steppers and custom inputs ----------
  function bindSteppers() {
    all('.bk-stepper button').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var step = parseInt(btn.getAttribute('data-step'), 10);
        if (btn.getAttribute('data-for') === 'days') {
          var v = Math.max(cfg.minDays, Math.min(cfg.maxCustomDays, (parseInt($('bk-custom-days').value, 10) || cfg.minDays) + step));
          $('bk-custom-days').value = v; state.customDays = v;
        } else {
          $('bk-trav-count').value = (parseInt($('bk-trav-count').value, 10) || 1) + step;
        }
        update();
      });
    });

    $('bk-trav-count').addEventListener('input', update);
    $('bk-custom-days').addEventListener('input', function () {
      var v = parseInt(this.value, 10);
      state.customDays = isNaN(v) ? 0 : v;
      update();
    });
    $('bk-custom-date').addEventListener('input', function () { state.customDate = this.value; update(); });
  }

  // ---------- submit ----------
  function clearErrors() {
    all('[data-error-for]').forEach(function (el) { el.textContent = ''; });
    var box = $('bk-form-error'); box.hidden = true; box.textContent = '';
  }

  function showErrors(errors) {
    var general = [];
    Object.keys(errors || {}).forEach(function (key) {
      var slot = form.querySelector('[data-error-for="' + key + '"]');
      if (slot) { slot.textContent = errors[key][0]; } else { general.push(errors[key][0]); }
    });
    if (general.length) { var box = $('bk-form-error'); box.textContent = general.join(' '); box.hidden = false; }
  }

  function formError(text) { var box = $('bk-form-error'); box.textContent = text; box.hidden = false; }

  function refreshToken() {
    return fetch(cfg.csrfUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (b) {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', b.token);
        var field = form.querySelector('input[name="_token"]');
        if (field) field.value = b.token;
        return b.token;
      });
  }

  function post(retried) {
    var data = new FormData(form);
    var token = form.querySelector('input[name="_token"]');
    data.delete('_token');
    return fetch(form.action, {
      method: 'POST', body: data, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.value : '' }
    }).then(function (res) {
      if (res.status === 419 && !retried && cfg.csrfUrl) return refreshToken().then(function () { return post(true); });
      return res.json().catch(function () { return {}; }).then(function (body) { return { status: res.status, body: body }; });
    });
  }

  function onSubmit(event) {
    event.preventDefault();
    clearErrors();
    if (!ready()) return;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Booking\u2026';

    post(false).then(function (res) {
      if (res.status === 201) return showDone(res.body);
      submitBtn.textContent = 'Book my seats';
      var errs = res.body && res.body.errors;
      if (res.status === 422 && errs) {
        showErrors(errs);
        // The seats changed under us: reload the list so the traveller sees what is left.
        if (!isCustom() && (errs.departure_id || errs.travelers)) loadDepartures(null);
      } else if (res.status === 429) {
        formError(res.body.limit === 'daily' && res.body.message ? res.body.message : 'Too many attempts. Please wait a minute and try again.');
      } else if (res.status === 419) {
        formError('Your session expired. Please reload the page and try again.');
      } else {
        formError((res.body && res.body.message) || 'Something went wrong. Please try again, or email our desk.');
      }
      update();
    }).catch(function () {
      submitBtn.textContent = 'Book my seats';
      formError('We could not reach the server. Check your connection and try again.');
      update();
    });
  }

  function showDone(b) {
    var first = String(b.name || '').split(' ')[0];
    $('bk-done-title').textContent = 'Check your email';
    $('done-lead').textContent = (first ? 'Thanks, ' + first + '. ' : '') + 'We sent a confirmation link to ' + b.email
      + '. Open it within ' + plural(b.confirm_within_hours, 'hour') + ' to confirm your booking; until then we hold your seats. '
      + 'Bookings with plenty of seats confirm automatically. Nearly full departures and custom routes need the Director’s review. Check your spam folder if the link does not arrive.';
    $('done-ref').textContent = b.reference;
    $('done-dest').textContent = (b.nation || '') + ' \u00B7 ' + b.itinerary_title;
    $('done-length').textContent = plural(b.days, 'day') + ', ' + plural(b.nights, 'night');
    $('done-in').textContent = fmt(b.check_in);
    $('done-out').textContent = fmt(b.check_out);
    $('done-travelers').textContent = String(b.travelers);
    $('done-total').textContent = b.total_price != null ? peso(b.total_price) : 'Quoted by our desk';

    $('bk-steps').hidden = true; $('bk-bar').hidden = true;
    var done = $('bk-done'); done.hidden = false; done.focus();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function bookAnother() {
    form.reset();
    state.departure = null; state.travelers = 1; state.customDate = ''; state.customDays = cfg.minDays + 2;
    $('bk-custom-days').value = state.customDays;
    submitBtn.textContent = 'Book my seats';
    $('bk-done').hidden = true; $('bk-steps').hidden = false; $('bk-bar').hidden = false;
    onNation();
  }

  // ---------- start ----------
  function init() {
    root.classList.remove('no-js');
    state.customDays = parseInt($('bk-custom-days').value, 10) || cfg.minDays;

    all('input[name="nation"]').forEach(function (r) { r.addEventListener('change', onNation); });
    all('input[name="itinerary"]').forEach(function (r) { r.addEventListener('change', onItinerary); });
    bindSteppers();
    form.addEventListener('submit', onSubmit);
    $('bk-again').addEventListener('click', bookAnother);
    $('bar-btn').addEventListener('click', function () {
      var d = $('details'); d.scrollIntoView({ behavior: 'smooth', block: 'start' });
      var name = $('bk-name'); if (name) name.focus({ preventScroll: true });
    });

    // "Back" returns to the page the traveller came from, when there is one on this site.
    var back = $('bk-back');
    if (back) {
      back.addEventListener('click', function (e) {
        var ref = document.referrer;
        if (ref && ref.indexOf(location.origin) === 0 && history.length > 1) { e.preventDefault(); history.back(); }
      });
    }

    onNation();    // picks up a destination chosen by the link the traveller came from
  }

  init();
})();
