/* NGONDO Core — compte à rebours, programme, vote, formulaires, fenêtre d'accueil. */
(function () {
  'use strict';
  var C = window.NGONDO_CORE || {};
  var nonceP = null;

  function freshNonce() {
    if (!nonceP) {
      nonceP = fetch(C.ajax + '?action=ngondo_nonce', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) { return (j && j.success) ? j.data.nonce : C.nonce; })
        .catch(function () { return C.nonce; });
    }
    return nonceP;
  }

  function post(action, data) {
    return freshNonce().then(function (nonce) {
      var fd = new FormData();
      fd.append('action', action);
      fd.append('nonce', nonce);
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
      return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
        return r.json().catch(function () { return { success: false, data: { message: 'Erreur réseau.' } }; });
      });
    });
  }

  /* ---- Compte à rebours ---- */
  document.querySelectorAll('.ngd-countdown[data-target]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-target'), 10);
    var u = {};
    el.querySelectorAll('[data-u]').forEach(function (b) { u[b.getAttribute('data-u')] = b; });
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
      var s = Math.max(0, Math.floor((target - Date.now()) / 1000));
      var d = Math.floor(s / 86400); s -= d * 86400;
      var h = Math.floor(s / 3600); s -= h * 3600;
      var m = Math.floor(s / 60); s -= m * 60;
      if (u.d) u.d.textContent = d;
      if (u.h) u.h.textContent = pad(h);
      if (u.m) u.m.textContent = pad(m);
      if (u.s) u.s.textContent = pad(s);
    }
    tick();
    setInterval(tick, 1000);
  });

  /* ---- Programme : pastilles de jours + filtres ---- */
  document.querySelectorAll('.ngd-programme').forEach(function (root) {
    var day = root.getAttribute('data-default') || 'all';
    var cat = 'all';
    var days = root.querySelectorAll('.ngd-day');
    var cats = root.querySelectorAll('.ngd-cat');
    var items = root.querySelectorAll('.ngd-event');
    var head = root.querySelector('.ngd-day-head__label');
    var count = root.querySelector('.ngd-day-head__count');
    var empty = root.querySelector('.ngd-events-empty');
    var isEn = C.lang === 'en';

    function render() {
      var n = 0;
      items.forEach(function (it) {
        var okDay = day === 'all' || it.getAttribute('data-day') === day;
        var okCat = cat === 'all' || (' ' + it.getAttribute('data-cats') + ' ').indexOf(' ' + cat + ' ') > -1;
        var show = okDay && okCat;
        it.hidden = !show;
        if (show) n++;
      });
      days.forEach(function (b) {
        var on = b.getAttribute('data-day') === day;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (on && head) head.textContent = b.getAttribute('data-label') || (isEn ? 'Full programme' : 'Programme complet');
      });
      cats.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-cat') === cat); });
      if (count) count.textContent = n + (isEn ? (n > 1 ? ' activities' : ' activity') : (n > 1 ? ' activités' : ' activité'));
      if (empty) empty.hidden = n > 0;
    }
    days.forEach(function (b) { b.addEventListener('click', function () { day = b.getAttribute('data-day'); render(); }); });
    cats.forEach(function (b) { b.addEventListener('click', function () { cat = b.getAttribute('data-cat'); render(); }); });
    render();
  });

  /* ---- Vote Miss Ngondo ---- */
  document.querySelectorAll('.ngd-vote').forEach(function (root) {
    var msg = root.querySelector('.ngd-vote__msg');
    var hp = root.querySelector('input[name="ngd_website"]');
    var ts = root.getAttribute('data-ts');
    var loadTs = Math.floor(Date.now() / 1000);
    root.querySelectorAll('.ngd-cand__vote').forEach(function (btn) {
      btn.addEventListener('click', function () {
        btn.disabled = true;
        var wait = Math.max(0, 2100 - (Date.now() - loadTs * 1000));
        new Promise(function (r) { setTimeout(r, wait); }).then(function () {
          return post('ngondo_vote', { id: btn.getAttribute('data-id'), ts: ts, ngd_website: hp ? hp.value : '' });
        })
          .then(function (j) {
            var ok = j && j.success;
            msg.textContent = (j && j.data && j.data.message) || '';
            msg.className = 'ngd-vote__msg ' + (ok ? 'is-ok' : 'is-err');
            if (ok) {
              btn.textContent = C.lang === 'en' ? 'Voted ✓' : 'Voté ✓';
              btn.classList.add('is-done');
              if (j.data.total) {
                var c = root.querySelector('[data-count="' + j.data.id + '"]');
                if (c) c.textContent = j.data.total;
              }
            } else {
              btn.disabled = false;
            }
          });
      });
    });
  });

  /* ---- Formulaires (newsletter, contact) ---- */
  document.querySelectorAll('form.ngd-form[data-action]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = form.querySelector('.ngd-form__msg');
      var btn = form.querySelector('button[type="submit"]');
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }
      var data = {};
      new FormData(form).forEach(function (v, k) { data[k] = v; });
      btn.disabled = true;
      post(form.getAttribute('data-action'), data).then(function (j) {
        var ok = j && j.success;
        msg.textContent = (j && j.data && j.data.message) || '';
        msg.className = 'ngd-form__msg ' + (ok ? 'is-ok' : 'is-err');
        btn.disabled = false;
        if (ok) form.reset();
      });
    });
  });

  /* ---- Fenêtre d'accueil ---- */
  var L = document.getElementById('ngd-landing');
  if (L) {
    var key = 'ngd_landing_' + L.getAttribute('data-version');
    var freq = L.getAttribute('data-freq');
    var ttl = freq === 'week' ? 7 * 864e5 : 864e5;
    var store = freq === 'session' ? window.sessionStorage : window.localStorage;
    var seen = null;
    try { seen = store.getItem(key); } catch (err) { seen = null; }
    var due = !seen || (freq !== 'session' && Date.now() - parseInt(seen, 10) > ttl);
    var lastFocus = null;
    function close() {
      L.hidden = true;
      document.documentElement.classList.remove('ngd-noscroll');
      try { store.setItem(key, String(Date.now())); } catch (err) { /* stockage indisponible */ }
      if (lastFocus) lastFocus.focus();
      document.dispatchEvent(new CustomEvent('ngd:landing-closed'));
    }
    var delay = parseInt(L.getAttribute('data-delay') || '0', 10) * 1000;
    var wait = 1200;
    if (delay > 0) {
      var t0 = null;
      try { t0 = parseInt(sessionStorage.getItem('ngd_t0'), 10); if (!t0) { t0 = Date.now(); sessionStorage.setItem('ngd_t0', String(t0)); } } catch (err) { t0 = Date.now(); }
      wait = Math.max(1200, delay - (Date.now() - t0));
    }
    window.ngdLandingDue = due && delay === 0;
    if (due) {
      setTimeout(function () {
        lastFocus = document.activeElement;
        L.hidden = false;
        document.documentElement.classList.add('ngd-noscroll');
        var f = L.querySelector('.ngd-landing__close');
        if (f) f.focus();
      }, wait);
    }
    L.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', close); });
    var a = L.querySelector('.ngd-landing__actions a');
    if (a) a.addEventListener('click', function () { try { store.setItem(key, String(Date.now())); } catch (err) { /* rien */ } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !L.hidden) close(); });
  }

  /* ---------- Cookies : choix du visiteur ---------- */
  var CK = document.getElementById('ngd-cookies');
  var CONSENT_KEY = 'ngd_consent';
  function readConsent() {
    var m = document.cookie.match(/(?:^|; )ngd_consent=([^;]*)/);
    return m ? decodeURIComponent(m[1]) : null;
  }
  function writeConsent(cats) {
    var v = ['ok'].concat(cats).join('.');
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = CONSENT_KEY + '=' + encodeURIComponent(v) + '; Max-Age=' + (180 * 86400) + '; Path=/; SameSite=Lax' + secure;
    document.dispatchEvent(new CustomEvent('ngd:consent', { detail: cats }));
  }
  window.ngdConsent = {
    ok: function (cat) { var v = readConsent(); return !!v && v.split('.').indexOf(cat) !== -1; },
    open: function () { if (CK) { CK.hidden = false; var b = CK.querySelector('[data-consent="all"]'); if (b) b.focus(); } }
  };
  if (CK) {
    var prefs = CK.querySelector('.ngd-cookies__prefs');
    var custom = CK.querySelector('[data-consent="custom"]');
    var current = readConsent();
    if (current) {
      CK.querySelectorAll('[data-cat]').forEach(function (c) { c.checked = current.split('.').indexOf(c.getAttribute('data-cat')) !== -1; });
    }
    function hideCk() { CK.hidden = true; }
    CK.addEventListener('click', function (e) {
      var b = e.target.closest('[data-consent]');
      if (!b) return;
      var mode = b.getAttribute('data-consent');
      if (mode === 'all') {
        writeConsent(['mesure', 'social']); hideCk();
      } else if (mode === 'none') {
        writeConsent([]); hideCk();
      } else if (prefs.hidden) {
        prefs.hidden = false;
        custom.textContent = (window.NGONDO_CORE && NGONDO_CORE.lang === 'en') ? 'Save my choices' : 'Enregistrer mes choix';
      } else {
        var cats = [];
        CK.querySelectorAll('[data-cat]').forEach(function (c) { if (c.checked) cats.push(c.getAttribute('data-cat')); });
        writeConsent(cats); hideCk();
      }
    });
    if (!current) {
      if (window.ngdLandingDue) {
        document.addEventListener('ngd:landing-closed', function () { setTimeout(window.ngdConsent.open, 400); }, { once: true });
      } else {
        setTimeout(window.ngdConsent.open, 800);
      }
    }
  }
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-ngd-cookies-open]');
    if (o) { e.preventDefault(); window.ngdConsent.open(); }
  });

  /* ---------- Galerie filtrable ---------- */
  document.querySelectorAll('[data-ngd-galerie]').forEach(function (g) {
    var items = g.querySelectorAll('.ngd-galerie__item');
    g.querySelectorAll('.ngd-filter').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var sc = btn.getAttribute('data-scene');
        g.querySelectorAll('.ngd-filter').forEach(function (x) { x.classList.toggle('is-active', x === btn); x.setAttribute('aria-pressed', x === btn ? 'true' : 'false'); });
        items.forEach(function (it) { it.hidden = !(sc === '*' || it.getAttribute('data-scene') === sc); });
      });
    });
  });

  /* ---------- NGONDO TV ---------- */
  document.querySelectorAll('[data-ngd-tv]').forEach(function (tv) {
    var screen = tv.querySelector('.ngd-tv__screen');
    function load(id) {
      screen.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1" title="Vidéo" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen loading="lazy"></iframe>';
      screen.classList.add('is-playing');
    }
    function overlay(b) {
      screen.classList.remove('is-playing');
      screen.style.backgroundImage = 'url(' + b.getAttribute('data-poster') + ')';
      screen.innerHTML = tv.__ov;
      screen.querySelector('[data-title]').textContent = b.getAttribute('data-title');
      screen.querySelector('[data-credit]').textContent = b.getAttribute('data-credit');
      bindPlay();
    }
    tv.__ov = screen.innerHTML;
    function bindPlay() {
      var p = screen.querySelector('[data-play]');
      if (p) p.addEventListener('click', function () { load(screen.getAttribute('data-id')); });
    }
    bindPlay();
    tv.querySelectorAll('.ngd-tv__item').forEach(function (b) {
      b.addEventListener('click', function () {
        tv.querySelectorAll('.ngd-tv__item').forEach(function (x) { x.classList.toggle('is-active', x === b); });
        var id = b.getAttribute('data-id');
        screen.setAttribute('data-id', id);
        var src = tv.querySelector('[data-source]');
        src.href = b.getAttribute('data-url') || ('https://www.youtube.com/watch?v=' + id);
        src.textContent = b.getAttribute('data-credit');
        tv.querySelector('[data-yt]').href = 'https://www.youtube.com/watch?v=' + id;
        if (screen.classList.contains('is-playing') || (window.ngdConsent && window.ngdConsent.ok('social'))) { load(id); } else { overlay(b); }
        if (window.innerWidth < 900) screen.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });
  });

  /* ---------- Titres « fantômes » derrière les grandes rubriques ---------- */
  document.querySelectorAll('.ngd-sechead').forEach(function (h) {
    var k = h.querySelector('.ngd-kicker');
    if (k && !h.hasAttribute('data-ghost')) h.setAttribute('data-ghost', k.textContent.trim().split(/[\s&,]+/)[0]);
  });
})();
