/* NGONDO — liseuse du magazine Kalat'a Ngondo (lecture seule) et formulaire de réception du PDF. */
(function () {
  'use strict';

  function pad(n) { return ('00' + n).slice(-3); }

  document.querySelectorAll('.ngd-reader').forEach(function (root) {
    var base = root.getAttribute('data-base');
    var total = parseInt(root.getAttribute('data-pages'), 10) || 1;
    var T = {};
    try { T = JSON.parse(root.getAttribute('data-i18n') || '{}'); } catch (e) {}
    var book = root.querySelector('.ngd-reader__book');
    var input = root.querySelector('.ngd-reader__goto input');
    var range = root.querySelector('.ngd-reader__range');
    var thumbs = root.querySelector('.ngd-reader__thumbs');
    var page = 1, zoom = false, busy = false;

    function spread() { return root.clientWidth >= 860 && !zoom; }
    /* En mode double page : couverture seule, puis pages paires à gauche. */
    function pagesFor(p) {
      if (!spread() || p === 1) return [p];
      var left = p % 2 === 0 ? p : p - 1;
      return left + 1 <= total ? [left, left + 1] : [left];
    }
    function src(n) { return base + 'page-' + pad(n) + '.jpg'; }
    function img(n) {
      var i = new Image();
      i.src = src(n);
      i.alt = (T.page || 'Page') + ' ' + n;
      i.draggable = false;
      i.decoding = 'async';
      i.className = 'ngd-reader__page';
      return i;
    }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function spreadEl(list) {
      var el = document.createElement('div');
      el.className = 'ngd-reader__spread' + (list.length === 1 ? ' is-single' : '');
      list.forEach(function (n) { el.appendChild(n ? img(n) : blank()); });
      var shield = document.createElement('div');
      shield.className = 'ngd-reader__shield';
      el.appendChild(shield);
      return el;
    }
    function blank() { var b = document.createElement('div'); b.className = 'ngd-reader__page ngd-reader__blank'; return b; }
    function face(n, cls) {
      var f = document.createElement('div');
      f.className = 'ngd-reader__face ' + cls;
      if (n) { f.appendChild(img(n)); } else { f.classList.add('is-paper'); }
      var sh = document.createElement('span'); sh.className = 'ngd-reader__shade'; f.appendChild(sh);
      return f;
    }
    function updateUi(list) {
      var shown = list.length > 1 ? list[0] + '–' + list[1] : String(list[0]);
      book.setAttribute('aria-label', (T.page || 'Page') + ' ' + shown + ' ' + (T.of || '/') + ' ' + total);
      input.value = list[0];
      range.value = list[0];
      root.querySelector('.ngd-reader__prev').disabled = list[0] <= 1;
      root.querySelector('.ngd-reader__next').disabled = list[list.length - 1] >= total;
      [list[0] - 2, list[0] - 1, list[list.length - 1] + 1, list[list.length - 1] + 2].forEach(function (n) { if (n >= 1 && n <= total) { var x = new Image(); x.src = src(n); } });
      if (!thumbs.hidden) markThumb();
      try { history.replaceState(null, '', '#page-' + list[0]); } catch (e) {}
    }
    function render() {
      var list = pagesFor(page);
      book.innerHTML = '';
      book.appendChild(spreadEl(list));
      updateUi(list);
    }
    /* Animation « page tournée à la main » : une feuille pivote autour de la reliure. */
    function turn(oldList, newList, dir, done) {
      var both2 = oldList.length === 2 && newList.length === 2;
      var both1 = oldList.length === 1 && newList.length === 1;
      if (reduce || !(both2 || both1)) {
        render();
        var sp = book.firstChild; sp.classList.add('is-fade');
        return done();
      }
      var base, leaf;
      if (both2 && dir === 'next') {
        base = spreadEl([oldList[0], newList[1]]);
        leaf = { side: 'right', front: oldList[1], back: newList[0] };
      } else if (both2) {
        base = spreadEl([newList[0], oldList[1]]);
        leaf = { side: 'left', front: oldList[0], back: newList[1] };
      } else if (dir === 'next') {
        base = spreadEl([newList[0]]);
        leaf = { side: 'single-next', front: oldList[0], back: 0 };
      } else {
        base = spreadEl([oldList[0]]);
        leaf = { side: 'single-prev', front: newList[0], back: 0 };
      }
      var l = document.createElement('div');
      l.className = 'ngd-reader__leaf is-' + leaf.side;
      l.appendChild(face(leaf.front, 'is-front'));
      l.appendChild(face(leaf.back, 'is-back'));
      base.appendChild(l);
      book.innerHTML = '';
      book.appendChild(base);
      updateUi(newList);
      /* Forcer le calcul avant de lancer la rotation. */
      void l.offsetWidth;
      l.classList.add('is-turning');
      var finished = false;
      var end = function () { if (finished) return; finished = true; render(); done(); };
      l.addEventListener('animationend', end);
      setTimeout(end, 1000);
    }
    function go(p, dir) {
      if (busy) return;
      p = Math.max(1, Math.min(total, p));
      var oldList = pagesFor(page);
      var newList = pagesFor(p);
      if (newList[0] === oldList[0]) { page = p; return; }
      page = p;
      if (!dir) { render(); return; }
      busy = true;
      turn(oldList, newList, dir, function () { busy = false; });
    }
    function next() { var l = pagesFor(page); go(l[l.length - 1] + 1, 'next'); }
    function prev() { var l = pagesFor(page); go(l[0] - 1 < 1 ? 1 : (spread() && l[0] - 2 >= 2 ? l[0] - 2 : l[0] - 1), 'prev'); }

    function buildThumbs() {
      if (thumbs.childElementCount) return;
      for (var n = 1; n <= total; n++) {
        (function (k) {
          var b = document.createElement('button');
          b.type = 'button';
          b.setAttribute('aria-label', (T.page || 'Page') + ' ' + k);
          b.innerHTML = '<img src="' + base + 'thumb-' + pad(k) + '.jpg" alt="" loading="lazy" draggable="false"><span>' + k + '</span>';
          b.addEventListener('click', function () { thumbs.hidden = true; go(k); root.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
          thumbs.appendChild(b);
        })(n);
      }
    }
    function markThumb() {
      var cur = pagesFor(page);
      thumbs.querySelectorAll('button').forEach(function (b, i) { b.classList.toggle('is-active', cur.indexOf(i + 1) >= 0); });
    }

    root.addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]');
      if (!b) return;
      var a = b.getAttribute('data-act');
      if (a === 'next') next();
      if (a === 'prev') prev();
      if (a === 'first') go(1, 'prev');
      if (a === 'thumbs') { buildThumbs(); thumbs.hidden = !thumbs.hidden; if (!thumbs.hidden) markThumb(); b.classList.toggle('is-on', !thumbs.hidden); }
      if (a === 'zoom') { zoom = !zoom; root.classList.toggle('is-zoom', zoom); b.classList.toggle('is-on', zoom); render(); }
      if (a === 'full') {
        if (document.fullscreenElement) { document.exitFullscreen(); }
        else if (root.requestFullscreen) { root.requestFullscreen(); }
        else { root.classList.toggle('is-full'); }
      }
    });
    document.addEventListener('fullscreenchange', function () { root.classList.toggle('is-full', document.fullscreenElement === root); render(); });
    input.addEventListener('change', function () { var v = parseInt(input.value, 10) || 1; go(v, v > page ? 'next' : 'prev'); });
    range.addEventListener('input', function () { go(parseInt(range.value, 10) || 1); });
    document.addEventListener('keydown', function (e) {
      if (/INPUT|TEXTAREA|SELECT/.test((e.target.tagName || ''))) return;
      var r = root.getBoundingClientRect();
      if (r.bottom < 80 || r.top > window.innerHeight - 80) return;
      if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev(); }
    });
    var x0 = null;
    book.addEventListener('touchstart', function (e) { if (!zoom) x0 = e.touches[0].clientX; }, { passive: true });
    book.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 45) { if (dx < 0) next(); else prev(); } x0 = null; });
    /* Clic sur la moitié gauche ou droite de la page : page précédente / suivante. */
    book.addEventListener('click', function (e) { if (zoom) return; var r = book.getBoundingClientRect(); if (e.clientX - r.left > r.width / 2) next(); else prev(); });
    ['contextmenu', 'dragstart', 'copy'].forEach(function (ev) { root.addEventListener(ev, function (e) { e.preventDefault(); }); });
    var lastSpread = spread();
    window.addEventListener('resize', function () { if (spread() !== lastSpread) { lastSpread = spread(); render(); } });

    var m = /#page-(\d+)/.exec(location.hash);
    if (m) page = Math.max(1, Math.min(total, parseInt(m[1], 10)));
    render();
  });

  /* ---- Formulaire « Recevoir le magazine » ---- */
  document.querySelectorAll('.ngd-receive__form').forEach(function (f) {
    var msg = f.querySelector('.ngd-receive__msg');
    var email = f.querySelector('.ngd-field--email');
    var wa = f.querySelector('.ngd-field--wa');
    function mode() {
      var isWa = f.querySelector('input[name="via"]:checked').value === 'whatsapp';
      wa.hidden = !isWa;
      email.querySelector('input').required = !isWa;
      wa.querySelector('input').required = isWa;
      email.querySelector('span').textContent = email.querySelector('span').textContent.replace(/ \*$| \(.*\)$/, '') + (isWa ? (document.documentElement.lang.indexOf('en') === 0 ? ' (optional)' : ' (facultatif)') : ' *');
    }
    f.querySelectorAll('input[name="via"]').forEach(function (r) { r.addEventListener('change', mode); });
    mode();
    if (/[?&]lien=expire/.test(location.search)) {
      msg.className = 'ngd-receive__msg is-error';
      msg.textContent = document.documentElement.lang.indexOf('en') === 0 ? 'This download link has expired or has been used too many times. Request a new one below.' : 'Ce lien de téléchargement a expiré ou a déjà trop servi. Demandez-en un nouveau ci-dessous.';
    }
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.reportValidity()) return;
      var btn = f.querySelector('button[type="submit"]');
      btn.disabled = true;
      msg.className = 'ngd-receive__msg';
      msg.textContent = '…';
      var data = new FormData(f);
      data.append('action', 'ngondo_mag_request');
      data.append('nonce', (window.NGONDO_CORE || {}).nonce || '');
      data.append('lang', (window.NGONDO_CORE || {}).lang || 'fr');
      fetch((window.NGONDO_CORE || {}).ajax || '/wp-admin/admin-ajax.php', { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          btn.disabled = false;
          var ok = r && r.success;
          msg.className = 'ngd-receive__msg ' + (ok ? 'is-ok' : 'is-error');
          msg.textContent = (r && r.data && r.data.message) || 'Erreur';
          if (ok) {
            if (r.data.wa) {
              var a = document.createElement('a');
              a.href = r.data.wa; a.target = '_blank'; a.rel = 'noopener';
              a.className = 'ngd-btn ngd-btn--wa';
              a.textContent = document.documentElement.lang.indexOf('en') === 0 ? 'Open WhatsApp' : 'Ouvrir WhatsApp';
              msg.appendChild(document.createElement('br'));
              msg.appendChild(a);
              window.open(r.data.wa, '_blank', 'noopener');
            }
            f.reset(); mode();
          }
        })
        .catch(function () { btn.disabled = false; msg.className = 'ngd-receive__msg is-error'; msg.textContent = 'Erreur réseau. Réessayez.'; });
    });
  });
})();
