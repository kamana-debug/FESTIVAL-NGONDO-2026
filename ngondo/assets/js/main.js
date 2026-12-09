/* NGONDO — menu mobile, recherche, visionneuse photo, apparitions. */
(function () {
  'use strict';

  var navBtn = document.querySelector('.ngd-nav-toggle');
  var nav = document.getElementById('ngd-nav');
  var mq = window.matchMedia('(max-width: 900px)');
  if (navBtn && nav) {
    var navIcon = navBtn.innerHTML;
    var closeIcon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    function setNav(open) {
      var hd = document.getElementById('ngd-header');
      if (hd) nav.style.setProperty('--ngd-navtop', Math.max(0, hd.querySelector('.ngd-header__in').getBoundingClientRect().bottom) + 'px');
      nav.classList.toggle('is-open', open);
      document.documentElement.classList.toggle('ngd-navopen', open);
      navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      navBtn.innerHTML = open ? closeIcon : navIcon;
    }
    navBtn.addEventListener('click', function () { setNav(!nav.classList.contains('is-open')); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav.classList.contains('is-open')) setNav(false); });
    mq.addEventListener && mq.addEventListener('change', function () { if (!mq.matches) setNav(false); });
    /* Sous-menus en accordéon sur mobile. */
    nav.querySelectorAll('.ngd-menu > li').forEach(function (li) {
      var sub = li.querySelector(':scope > .ngd-mega, :scope > .sub-menu');
      if (!sub) return;
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'ngd-subtoggle';
      b.setAttribute('aria-expanded', 'false');
      b.setAttribute('aria-label', (document.documentElement.lang || '').indexOf('en') === 0 ? 'Show sub-menu' : 'Afficher le sous-menu');
      b.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
      li.insertBefore(b, sub);
      b.addEventListener('click', function () {
        var open = !li.classList.contains('is-sub-open');
        nav.querySelectorAll('.ngd-menu > li.is-sub-open').forEach(function (o) { if (o !== li) { o.classList.remove('is-sub-open'); o.querySelector('.ngd-subtoggle').setAttribute('aria-expanded', 'false'); } });
        li.classList.toggle('is-sub-open', open);
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    });
  }

  var sBtn = document.querySelector('.ngd-search-toggle');
  var sBox = document.getElementById('ngd-search');
  if (sBtn && sBox) {
    sBtn.addEventListener('click', function () {
      var open = sBox.hidden;
      sBox.hidden = !open;
      sBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        var i = sBox.querySelector('input[type="search"]');
        if (i) i.focus();
      }
    });
  }

  /* Visionneuse (diaporama) : liens .ngd-lightbox et galeries WordPress. */
  var EN = (document.documentElement.lang || '').indexOf('en') === 0;
  var L = EN ? { close: 'Close', prev: 'Previous', next: 'Next', dl: 'Download', of: 'of' } : { close: 'Fermer', prev: 'Précédente', next: 'Suivante', dl: 'Télécharger', of: 'sur' };
  var allLinks = Array.prototype.slice.call(document.querySelectorAll('a.ngd-lightbox, .ngd-gallery a, .wp-block-gallery a, .gallery a')).filter(function (a) {
    return /\.(jpe?g|png|webp|gif)(\?|$)/i.test(a.getAttribute('href') || '');
  });
  var GROUP = '.gallery, .wp-block-gallery, .ngd-gallery, .ngd-galerie, .ngd-mx-hero, .ngd-mx-cands, .ngd-mx-posters, .ngd-mx-road, .ngd-mx-trio, .ngd-prose, main';
  var svg = function (d) { return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + d + '"/></svg>'; };
  var box = null, set = [], idx = 0, lastFocus = null;
  function thumbOf(a) { var im = a.querySelector('img'); return im ? (im.currentSrc || im.src) : a.href; }
  function capOf(a) { var im = a.querySelector('img'); return a.getAttribute('data-caption') || (im ? im.alt : ''); }
  function show(i) {
    idx = (i + set.length) % set.length;
    var a = set[idx], img = box.querySelector('.ngd-lb__img');
    img.classList.add('is-loading');
    var pre = new Image();
    pre.onload = pre.onerror = function () { img.src = a.href; img.alt = capOf(a); img.classList.remove('is-loading'); };
    pre.src = a.href;
    box.querySelector('.ngd-lb__cap').textContent = capOf(a);
    box.querySelector('.ngd-lb__count').textContent = (idx + 1) + ' ' + L.of + ' ' + set.length;
    box.querySelector('.ngd-lb__dl').href = a.href;
    box.querySelectorAll('.ngd-lb__thumbs button').forEach(function (t, k) { t.classList.toggle('is-active', k === idx); if (k === idx) t.scrollIntoView({ block: 'nearest', inline: 'center' }); });
    [idx - 1, idx + 1].forEach(function (k) { var p = set[(k + set.length) % set.length]; if (p) { var x = new Image(); x.src = p.href; } });
    var multi = set.length > 1;
    box.querySelector('.ngd-lb__prev').hidden = !multi;
    box.querySelector('.ngd-lb__next').hidden = !multi;
    box.querySelector('.ngd-lb__thumbs').hidden = !multi;
  }
  function close() {
    if (!box) return;
    box.remove(); box = null;
    document.documentElement.classList.remove('ngd-noscroll');
    if (lastFocus) lastFocus.focus();
  }
  function open(a) {
    var g = a.closest(GROUP);
    set = allLinks.filter(function (x) { return x.closest(GROUP) === g; });
    if (!set.length) set = [a];
    lastFocus = a;
    box = document.createElement('div');
    box.className = 'ngd-lb';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', EN ? 'Photo viewer' : 'Visionneuse photo');
    box.innerHTML =
      '<div class="ngd-lb__bar"><span class="ngd-lb__count"></span><span class="ngd-lb__tools">' +
      '<a class="ngd-lb__btn ngd-lb__dl" download aria-label="' + L.dl + '" title="' + L.dl + '">' + svg('M12 4v11M7 10l5 5 5-5M5 20h14') + '</a>' +
      '<button type="button" class="ngd-lb__btn ngd-lb__close" aria-label="' + L.close + '" title="' + L.close + ' (Échap)">' + svg('M6 6l12 12M18 6L6 18') + '</button></span></div>' +
      '<figure class="ngd-lb__stage"><img class="ngd-lb__img" alt=""><figcaption class="ngd-lb__cap"></figcaption></figure>' +
      '<button type="button" class="ngd-lb__nav ngd-lb__prev" aria-label="' + L.prev + '">' + svg('M15 5l-7 7 7 7') + '</button>' +
      '<button type="button" class="ngd-lb__nav ngd-lb__next" aria-label="' + L.next + '">' + svg('M9 5l7 7-7 7') + '</button>' +
      '<div class="ngd-lb__thumbs"></div>';
    var th = box.querySelector('.ngd-lb__thumbs');
    set.forEach(function (x, k) {
      var b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', (k + 1) + ' — ' + capOf(x));
      b.innerHTML = '<img src="' + thumbOf(x) + '" alt="" loading="lazy">';
      b.addEventListener('click', function () { show(k); });
      th.appendChild(b);
    });
    document.body.appendChild(box);
    document.documentElement.classList.add('ngd-noscroll');
    box.querySelector('.ngd-lb__close').addEventListener('click', close);
    box.querySelector('.ngd-lb__prev').addEventListener('click', function () { show(idx - 1); });
    box.querySelector('.ngd-lb__next').addEventListener('click', function () { show(idx + 1); });
    box.querySelector('.ngd-lb__stage').addEventListener('click', function (e) { if (e.target.tagName !== 'IMG') close(); });
    var x0 = null;
    box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 45) show(idx + (dx < 0 ? 1 : -1)); x0 = null; });
    show(set.indexOf(a) < 0 ? 0 : set.indexOf(a));
    box.querySelector('.ngd-lb__close').focus();
  }
  allLinks.forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); open(a); });
  });
  document.addEventListener('keydown', function (e) {
    if (!box) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') show(idx - 1);
    if (e.key === 'ArrowRight') show(idx + 1);
    if (e.key === 'Tab') { var f = box.querySelectorAll('button:not([hidden]), a[href]'); if (!f.length) return; var first = f[0], last = f[f.length - 1]; if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); } else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); } }
  });

  /* Images toujours entières : fond flouté de la même image derrière. */
  var IMG_FIT = '.ngd-card__media img, .ngd-editorial__photo img, .ngd-canton-mini__img img, .ngd-canton__img img, .ngd-chief img, .ngd-mosaic img, .ngd-gallery img, .gallery img, .ngd-cand__photo img, .ngd-article__cover img, .ngd-landing__media img, .ngd-parcours__img img, .ngd-galerie__item img, .ngd-step img, .ngd-mx-hero__main img, .ngd-mx-thumb img, .ngd-mx-card__media img:first-child, .ngd-mx-step__img img';
  var BG_FIT = '.ngd-hero, .ngd-phero.has-image, .ngd-slide, .ngd-banner, .ngd-tile, .ngd-dos__img, .ngd-chef__img, .ngd-mega__img, .ngd-event__img, .ngd-tl__img, .ngd-heritage__item, .ngd-quick__item.is-photo';
  function urlOf(el) {
    var src = (getComputedStyle(el).backgroundImage || '') + ' ' + (el.style.getPropertyValue('--img') || '');
    var m = /url\(["']?([^"')]+)["']?\)/.exec(src);
    return m ? m[1] : '';
  }
  function layer(el, url, blurOnly) {
    if (!url || el.querySelector(':scope > .ngd-fitlayer')) return;
    var cs = getComputedStyle(el);
    if (cs.position === 'static') el.style.position = 'relative';
    el.style.isolation = 'isolate';
    var l = document.createElement('span');
    l.className = 'ngd-fitlayer';
    l.setAttribute('aria-hidden', 'true');
    l.innerHTML = '<span class="ngd-fitlayer__blur"></span>' + (blurOnly ? '' : '<span class="ngd-fitlayer__img"></span>');
    l.style.setProperty('--fit', 'url("' + url.replace(/"/g, '%22') + '")');
    el.insertBefore(l, el.firstChild);
    el.classList.add(blurOnly ? 'ngd-fit' : 'ngd-fitbg');
  }
  function fitAll(root) {
    (root || document).querySelectorAll(BG_FIT).forEach(function (el) { layer(el, urlOf(el)); });
    (root || document).querySelectorAll(IMG_FIT).forEach(function (img) {
      var p = img.parentElement;
      if (!p) return;
      /* Si le conteneur porte aussi du texte, le fond flouté reste limité à l'image. */
      if ((p.textContent || '').trim().length > 40 && getComputedStyle(img).position !== 'absolute' && !p.classList.contains('ngd-fitwrap')) {
        var wrap = document.createElement('span');
        wrap.className = 'ngd-fitwrap';
        p.insertBefore(wrap, img);
        wrap.appendChild(img);
        p = wrap;
      }
      if (getComputedStyle(p).display === 'inline') p.style.display = 'block';
      img.classList.add('ngd-fit__img');
      layer(p, img.getAttribute('src') || img.currentSrc, true);
    });
  }
  fitAll();
  window.addEventListener('load', function () { fitAll(); });
  window.ngdFit = fitAll;

  /* Partage : copier le lien. */
  document.querySelectorAll('.ngd-share .is-copy').forEach(function (b) {
    b.addEventListener('click', function () {
      var box = b.closest('.ngd-share');
      var url = box.getAttribute('data-share-url') || location.href;
      var done = function () { var t = b.textContent; b.textContent = b.getAttribute('data-copied'); b.classList.add('is-done'); setTimeout(function () { b.textContent = t; b.classList.remove('is-done'); }, 2200); };
      if (navigator.clipboard) { navigator.clipboard.writeText(url).then(done, done); } else { var i = document.createElement('input'); i.value = url; document.body.appendChild(i); i.select(); try { document.execCommand('copy'); } catch (e) {} i.remove(); done(); }
    });
  });

  /* Bouton « haut de page ». */
  var top = document.querySelector('.ngd-totop');
  if (top) {
    var onScroll = function () { var show = window.scrollY > 500; if (top.hidden === show) top.hidden = !show; top.classList.toggle('is-visible', show); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    top.addEventListener('click', function () {
      var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
      var logo = document.querySelector('.ngd-brand'); if (logo) logo.focus({ preventScroll: true });
    });
  }

  /* Apparition douce des sections. */
  if ('IntersectionObserver' in window) {
    var els = document.querySelectorAll('.ngd-section .ngd-wrap > *, .ngd-band .ngd-wrap > *');
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    els.forEach(function (el) {
      if (el.getBoundingClientRect().top > window.innerHeight) {
        el.classList.add('ngd-reveal');
        io.observe(el);
      }
    });
    /* Sécurité : tout est visible après 4 s, même sans défilement. */
    setTimeout(function () { els.forEach(function (el) { el.classList.add('is-in'); }); }, 4000);
  }

  /* ---- Diaporama « À la une » ---- */
  document.querySelectorAll('[data-ngd-slider]').forEach(function (root) {
    var slides = root.querySelectorAll('.ngd-slide');
    var dots = root.querySelectorAll('.ngd-slider__dot');
    var bar = root.querySelector('.ngd-slider__progress');
    if (slides.length < 2) { var nv = root.querySelector('.ngd-slider__nav'); if (nv) nv.hidden = true; return; }
    var cur = 0, timer = null, DUR = 6500;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function go(n) {
      cur = (n + slides.length) % slides.length;
      slides.forEach(function (sl, i) { var on = i === cur; sl.classList.toggle('is-active', on); if (on) { sl.removeAttribute('aria-hidden'); } else { sl.setAttribute('aria-hidden', 'true'); } });
      dots.forEach(function (d, i) { d.classList.toggle('is-active', i === cur); d.setAttribute('aria-current', i === cur ? 'true' : 'false'); });
      restart();
    }
    function restart() {
      clearTimeout(timer);
      if (bar) { bar.style.transition = 'none'; bar.style.width = '0'; void bar.offsetWidth; }
      if (reduce || root.matches(':hover') || root.contains(document.activeElement)) return;
      if (bar) { bar.style.transition = 'width ' + DUR + 'ms linear'; bar.style.width = '100%'; }
      timer = setTimeout(function () { go(cur + 1); }, DUR);
    }
    root.querySelector('[data-prev]').addEventListener('click', function () { go(cur - 1); });
    root.querySelector('[data-next]').addEventListener('click', function () { go(cur + 1); });
    dots.forEach(function (d) { d.addEventListener('click', function () { go(parseInt(d.getAttribute('data-go'), 10)); }); });
    root.addEventListener('mouseenter', function () { clearTimeout(timer); if (bar) { bar.style.transition = 'none'; bar.style.width = '0'; } });
    root.addEventListener('mouseleave', restart);
    var x0 = null;
    root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(cur + (dx < 0 ? 1 : -1)); x0 = null; });
    document.addEventListener('visibilitychange', function () { if (document.hidden) clearTimeout(timer); else restart(); });
    restart();
  });
})();
