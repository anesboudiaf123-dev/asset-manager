/* ===== Advanced intro: preloader curtain (login, once per tab), text scramble ===== */
(function () {
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var BASE = (document.currentScript && document.currentScript.src || '').replace(/[^\/]*$/, '');
  window.__introMs = 0;
  // adaptive quality: on a computer that cannot keep 60 fps the site switches itself to a lighter mode (add ?fx=full or ?fx=lite to the address to force one)
  var FX = ''; try { FX = localStorage.getItem('iris-fx') || ''; } catch (e) {}
  var qm = location.search.match(/[?&]fx=(lite|full)/); if (qm) { FX = qm[1]; try { localStorage.setItem('iris-fx', FX); } catch (e) {} }
  if (FX === 'lite') { document.documentElement.classList.add('fx-lite'); }
  // hide the page from the very first paint when the intro is going to play (otherwise the login page flashes for a moment before the intro)
  var wantIntro = !calm;
  try { if (wantIntro && !/[?&]intro/.test(location.search) && sessionStorage.getItem('iris-intro')) { wantIntro = false; } } catch (e) {}
  if (wantIntro) { document.documentElement.classList.add('intro-pre'); setTimeout(function () { document.documentElement.classList.remove('intro-pre'); }, 3500); }
  function pauseSvg(on) { try { var s = document.querySelectorAll('svg'); for (var i = 0; i < s.length; i++) { if (on) { s[i].pauseAnimations && s[i].pauseAnimations(); } else { s[i].unpauseAnimations && s[i].unpauseAnimations(); } } } catch (e) {} }
  try { var pre = new Image(); pre.src = BASE + 'login-bg.jpg'; if (pre.decode) { pre.decode().catch(function () {}); } } catch (e) {}   // photo is decoded while the curtain is still closed
  var GL = 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789#/<>+*';
  // text decodes letter by letter: random glyphs first, then the real letter locks in (layout never moves: real letters hold the space)
  window.__scr = function (el, text, o) {
    o = o || {}; var step = o.step || 34, spread = o.spread || 280;
    el.textContent = ''; el.setAttribute('aria-label', text); el.style.visibility = 'hidden';
    var spans = [], words = text.split(' ');
    words.forEach(function (w, wi) {
      var sw = document.createElement('span'); sw.className = 'sw'; sw.setAttribute('aria-hidden', 'true');
      for (var i = 0; i < w.length; i++) {
        var s = document.createElement('span'); s.className = 'sc u'; s.textContent = w[i];
        s.setAttribute('data-g', GL.charAt(Math.random() * GL.length | 0)); s._t = spans.length * step * 0.55 + Math.random() * spread;
        sw.appendChild(s); spans.push(s);
      }
      el.appendChild(sw); if (wi < words.length - 1) { el.appendChild(document.createTextNode(' ')); }
    });
    var t0 = performance.now() + (o.delay || 0);
    (function f(now) {
      var e = now - t0;
      if (e < 0) { requestAnimationFrame(f); return; }
      el.style.visibility = '';
      var left = 0, fr = (now / 50) | 0;
      for (var k = 0; k < spans.length; k++) {
        var s = spans[k]; if (s._ok) { continue; }
        if (e >= s._t) { s.classList.remove('u'); s._ok = true; }
        else { left++; if (fr !== s._f) { s._f = fr; s.setAttribute('data-g', GL.charAt(Math.random() * GL.length | 0)); } }
      }
      if (left) { requestAnimationFrame(f); } else if (o.done) { o.done(); }
    })(performance.now());
  };

  document.addEventListener('DOMContentLoaded', function () {
    if (calm || !document.querySelector('body.auth .panel')) { document.documentElement.classList.remove('intro-pre'); return; }
    var force = /[?&]intro/.test(location.search);
    try { if (!force && sessionStorage.getItem('iris-intro')) { document.documentElement.classList.remove('intro-pre'); return; } sessionStorage.setItem('iris-intro', '1'); } catch (e) {}
    var root = document.documentElement; root.classList.add('intro-on', 'intro-lock');
    var NAME = 'IRIS LOGISTICS'.split('').map(function (ch, i) { return '<span style="animation-delay:' + (650 + i * 55) + 'ms">' + (ch === ' ' ? '&nbsp;' : ch) + '</span>'; }).join('') +
      '<em style="animation-delay:1500ms">SETIF</em>';
    var el = document.createElement('div'); el.className = 'intro'; el.setAttribute('aria-hidden', 'true');
    el.innerHTML = '<div class="wipe"><i class="w3"></i><i class="w2"></i><i class="w1"></i></div><div class="shutter"></div>' +
      '<div class="core"><div class="mark"><img alt="" src="' + BASE + 'iris-mark.svg"><b class="beam"></b></div><div class="name">' + NAME + '</div><div class="bar"><i></i></div><span class="pct">0</span></div>';
    document.body.appendChild(el);
    root.classList.remove('intro-pre');                // the curtain is in place: from now on it is what the first paint shows
    var fill = el.querySelector('.bar i'), pct = el.querySelector('.pct'), T = 2100, t0 = performance.now();
    pauseSvg(true);                                   // walking dot etc. wait while the intro plays: less work for every frame
    var slow = 0, tot = 0, lastT = t0;
    window.__introMs = 2370;
    (function tick(now) {
      var p = Math.min(1, (now - t0) / T), v = 1 - Math.pow(1 - p, 2.2);
      if (now - t0 > 500) { tot++; if (now - lastT > 25) { slow++; } }
      lastT = now;
      if (p >= 1 && FX !== 'full' && tot > 20 && slow / tot > .2 && !root.classList.contains('fx-lite')) { root.classList.add('fx-lite'); try { localStorage.setItem('iris-fx', 'lite'); } catch (e) {} }
      fill.style.transform = 'scaleX(' + v.toFixed(3) + ')'; pct.textContent = Math.round(v * 100);
      if (p < 1) { requestAnimationFrame(tick); }
    })(t0);
    // the logo itself travels from the middle of the screen to its place in the login box (shared-element transition), then the real one takes over
    function flyLogo() {
      var mark = el.querySelector('.mark'), tgt = document.querySelector('.auth .box .login-eye') || document.querySelector('.auth .box');
      function done() { root.classList.remove('intro-fly'); if (mark) { mark.style.visibility = 'hidden'; } }
      if (!mark || !tgt || !tgt.getBoundingClientRect().width || !mark.animate) { done(); return; }
      var f = mark.getBoundingClientRect();
      function dest() {                       // where the real logo is (without its own entrance offset)
        var g = tgt.getBoundingClientRect(), x = 0, y = 0;
        try { var m = new DOMMatrixReadOnly(getComputedStyle(tgt).transform); x = m.e; y = m.f; } catch (e) {}
        return { x: g.left - x, y: g.top - y, w: g.width };
      }
      function tf(T) { return 'translate3d(' + (T.x - f.left).toFixed(2) + 'px,' + (T.y - f.top).toFixed(2) + 'px,0) scale(' + (T.w / f.width).toFixed(4) + ')'; }
      var T0 = dest(), end = tf(T0);
      mark.style.transformOrigin = '0 0'; mark.style.willChange = 'transform';
      // the flight runs on the graphics card (Web Animations: transform only), so it cannot stutter when the page is busy
      var an = mark.animate([{ transform: 'translate3d(0,0,0) scale(1)' }, { transform: end }], { duration: 1250, easing: 'cubic-bezier(.65,0,.2,1)', fill: 'forwards' });
      an.onfinish = function () {
        mark.style.transform = end; an.cancel();
        var T = dest(), fin = tf(T);                                  // if the page moved a little meanwhile, close the gap softly
        if (fin !== end) { mark.style.transition = 'transform .16s ease-out'; mark.style.transform = fin; setTimeout(done, 190); } else { requestAnimationFrame(done); }
      };
    }
    setTimeout(function () {
      requestAnimationFrame(function () { el.classList.add('end', 'open'); setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 1500); });
      setTimeout(function () { root.classList.remove('intro-on'); }, 120);          // layers are already prepared under the curtain, so starting is cheap
    }, 2250);
    setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 4400);   // safety
    setTimeout(function () { root.classList.remove('intro-lock'); if (!root.classList.contains('fx-lite')) { pauseSvg(false); } }, 4600);                      // scrolling (and its bar) is locked while the intro plays
  });
})();

/* Light / dark mode button. Add <script src="theme.js"></script> inside <head> of header.php, login.php and setup.php. */
(function () {
  var KEY = 'iris-theme', root = document.documentElement;
  function ready(fn) { if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); } else { fn(); } }
  function saved() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function save(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }
  function apply(v) { if (v === 'dark') { root.setAttribute('data-theme', 'dark'); } else { root.removeAttribute('data-theme'); } }

  apply(saved());   // run right away so the page does not flash white

  var LABEL = { en: 'Light / dark mode', fr: 'Mode clair / sombre', ar: 'الوضع الفاتح / الداكن' };
  var ICONS = '<svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>' +
              '<svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/></svg>';

  document.addEventListener('DOMContentLoaded', function () {
    var host = document.querySelector('.nav') || document.querySelector('.panel') || document.querySelector('body.auth');
    if (!host || document.querySelector('.theme-toggle')) { return; }
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'theme-toggle';
    b.innerHTML = ICONS;
    var l = LABEL[(root.lang || 'en').slice(0, 2)] || LABEL.en;
    b.setAttribute('aria-label', l);
    b.title = l;
    b.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      if (!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        root.classList.add('theme-anim'); b.classList.remove('spin'); void b.offsetWidth; b.classList.add('spin');
        setTimeout(function () { root.classList.remove('theme-anim'); b.classList.remove('spin'); }, 650);
      }
      apply(next); save(next);
    });
    host.appendChild(b);
  });


  /* ======================= The IRIS eye =======================
     1) top bar logo: blinks on every page, looks at the field you click
     2) every eye falls asleep after a while without activity, wakes on any move
     3) login: the eye shakes its head when the password is wrong
     Everything is skipped for people who asked for reduced motion. */
  var SLEEP_MS = window.irisSleepMs || 120000;        // 2 minutes
  var TPL = '<svg class="iris-live __CLS__" viewBox="0 0 143 125" role="img" aria-label="IRIS"><rect width="143" height="125" rx="10" fill="#111110"/><g class="eye"><path fill="#e9540d" fill-rule="evenodd" d="M121.8 40.0 L121.6 39.4 L120.6 37.9 L117.6 34.0 L115.3 31.4 L111.1 27.3 L107.6 24.4 L102.9 21.1 L100.1 19.4 L98.1 18.7 L98.6 19.6 L104.8 26.0 L109.7 32.2 L111.9 35.5 L113.8 38.9 L114.0 40.2 L113.6 41.0 L110.9 44.2 L107.2 47.9 L105.0 49.8 L99.4 53.8 L93.9 56.8 L88.4 59.0 L85.5 59.9 L81.2 60.9 L74.7 61.7 L69.2 61.7 L64.8 60.8 L62.5 59.9 L59.0 57.9 L57.1 56.4 L54.4 53.6 L52.9 51.5 L51.2 48.2 L49.9 43.7 L49.7 42.1 L49.8 37.1 L50.9 32.6 L52.0 30.1 L53.8 27.4 L54.0 26.6 L53.3 26.6 L49.8 28.4 L46.8 30.3 L44.8 31.9 L44.1 33.4 L43.4 37.7 L43.5 43.3 L44.1 46.6 L45.3 50.5 L47.4 54.7 L49.5 57.7 L51.0 59.4 L53.0 61.3 L55.3 63.1 L57.7 64.6 L59.9 65.7 L62.5 66.7 L65.9 67.6 L71.5 68.1 L78.4 67.7 L85.0 66.5 L88.4 65.6 L94.0 63.6 L98.2 61.7 L100.6 60.4 L105.3 57.5 L111.4 52.7 L117.4 46.5 L121.6 40.8ZM99.4 38.4 L98.5 32.9 L97.5 29.8 L95.6 25.9 L94.0 23.5 L92.3 21.4 L90.1 19.2 L88.0 17.5 L84.3 15.2 L79.6 13.3 L73.8 12.2 L68.1 12.2 L60.7 13.1 L55.5 14.3 L52.0 15.4 L47.4 17.2 L41.5 20.2 L36.5 23.4 L30.6 28.2 L27.3 31.5 L24.4 34.9 L21.3 39.2 L21.0 40.4 L22.3 42.5 L25.3 46.4 L28.1 49.5 L31.3 52.6 L37.3 57.4 L42.1 60.5 L44.6 61.6 L44.7 61.3 L38.9 55.3 L33.9 49.2 L30.2 43.6 L28.9 41.1 L28.8 39.9 L29.8 38.4 L32.8 35.0 L37.9 30.3 L40.8 28.1 L44.2 25.9 L49.8 23.0 L54.4 21.2 L58.9 19.9 L64.9 18.8 L71.6 18.4 L75.5 18.8 L79.3 19.9 L81.8 21.1 L84.8 23.1 L88.0 26.2 L90.1 29.1 L91.8 32.6 L92.7 35.7 L93.0 37.4 L93.1 42.0 L92.8 44.2 L91.9 47.5 L90.8 50.0 L88.8 53.2 L88.8 53.6 L89.0 53.7 L89.8 53.5 L93.2 51.7 L96.4 49.6 L98.0 48.3 L98.6 47.1 L99.3 42.8Z"/><g class="pupil-pos"><path class="pupil" fill="#e9540d" fill-rule="evenodd" d="M69.5 25.3 L66.9 25.9 L64.1 27.1 L61.7 28.8 L59.7 30.9 L58.5 32.7 L57.1 36.0 L56.6 39.1 L56.7 42.1 L57.2 44.6 L58.5 47.6 L60.4 50.2 L62.9 52.4 L65.4 53.8 L68.0 54.7 L70.5 55.0 L74.4 54.8 L77.5 53.8 L79.5 52.7 L81.0 51.6 L83.5 48.9 L84.9 46.5 L85.8 44.1 L86.3 40.7 L86.1 37.8 L85.5 35.2 L84.3 32.6 L82.9 30.6 L80.7 28.4 L79.1 27.3 L76.9 26.2 L75.6 25.8 L72.5 25.2ZM70.9 31.6 L72.0 31.6 L74.1 32.0 L76.7 33.5 L78.0 34.8 L78.8 35.9 L79.9 38.9 L79.8 41.8 L79.0 44.0 L77.9 45.6 L76.9 46.6 L75.3 47.7 L73.5 48.4 L71.8 48.7 L70.3 48.6 L68.4 48.1 L66.2 46.8 L64.9 45.5 L64.1 44.4 L63.0 41.5 L63.1 38.2 L63.7 36.6 L64.7 35.0 L65.8 33.8 L67.3 32.7 L69.1 31.9Z"/></g></g><path fill="#fff" fill-rule="evenodd" d="M74.8 74.4 L74.1 74.8 L73.8 75.6 L73.8 110.2 L74.0 110.7 L74.7 111.2 L80.0 111.2 L80.5 111.0 L80.9 110.4 L80.9 75.3 L80.6 74.7 L79.8 74.4ZM33.1 74.8 L32.8 76.0 L32.8 79.0 L33.1 80.0 L33.5 80.3 L54.1 80.3 L57.4 80.5 L59.7 81.0 L61.1 81.8 L62.2 83.1 L62.8 85.0 L62.7 86.8 L61.9 88.6 L60.6 89.8 L58.3 90.6 L56.0 90.9 L34.0 90.8 L33.3 91.0 L32.9 91.5 L32.8 109.9 L32.9 110.5 L33.4 111.1 L39.0 111.2 L39.7 110.8 L39.9 110.4 L39.9 97.7 L40.5 96.9 L41.1 96.7 L50.5 96.7 L51.2 96.9 L52.0 97.6 L60.4 109.5 L61.6 110.9 L62.5 111.2 L69.3 111.2 L69.7 111.0 L69.8 110.3 L60.8 98.1 L60.2 96.9 L60.6 96.2 L63.1 95.6 L65.0 94.7 L66.6 93.5 L67.6 92.4 L68.6 90.9 L69.4 88.9 L69.8 87.0 L69.8 83.7 L69.6 82.3 L68.6 79.6 L67.7 78.3 L66.8 77.4 L65.4 76.4 L63.3 75.5 L61.5 75.0 L58.7 74.6 L55.4 74.4 L33.8 74.4ZM21.8 74.4 L21.2 74.6 L20.8 75.0 L20.6 75.6 L20.6 110.1 L20.8 110.7 L21.6 111.2 L26.9 111.2 L27.4 111.0 L27.8 110.3 L27.8 75.4 L27.3 74.6 L26.6 74.4ZM89.2 76.5 L87.6 77.8 L86.4 79.3 L85.3 81.7 L85.1 82.6 L85.0 85.3 L85.2 86.8 L86.1 88.9 L87.6 90.8 L89.9 92.5 L92.2 93.6 L94.4 94.3 L97.1 94.9 L108.3 96.4 L111.5 97.2 L113.4 98.2 L114.3 99.1 L114.9 100.1 L115.0 101.3 L114.7 102.2 L113.7 103.5 L111.2 105.0 L108.8 105.7 L106.8 106.0 L101.3 106.0 L99.7 105.8 L96.7 105.0 L94.6 104.0 L93.1 102.9 L92.1 101.9 L90.6 99.9 L90.0 99.7 L84.6 101.3 L84.0 101.9 L84.0 102.7 L84.3 103.4 L86.3 106.2 L87.9 107.7 L89.3 108.7 L93.2 110.6 L98.0 111.8 L103.0 112.2 L109.2 111.9 L112.5 111.2 L115.8 110.0 L117.4 109.1 L118.7 108.1 L119.8 107.0 L120.8 105.6 L121.7 103.5 L122.0 101.9 L122.0 98.6 L121.6 97.0 L120.6 95.1 L118.8 93.2 L117.5 92.3 L115.3 91.2 L112.2 90.2 L105.9 89.1 L104.3 89.0 L97.3 87.9 L94.7 87.1 L93.3 86.3 L92.4 85.3 L92.1 84.5 L92.1 83.6 L92.6 82.5 L93.6 81.4 L95.9 80.2 L99.7 79.5 L104.3 79.5 L107.9 80.0 L111.0 81.2 L112.2 82.0 L113.6 83.4 L114.7 85.1 L115.1 85.3 L115.8 85.3 L120.4 83.8 L121.1 83.2 L121.1 82.4 L120.8 81.6 L118.8 78.8 L117.1 77.3 L115.4 76.2 L112.9 75.1 L109.2 74.1 L104.6 73.6 L100.8 73.5 L95.9 74.0 L91.6 75.2Z"/></svg>';
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var eyes = [];

  function make(cls) {
    var w = document.createElement('div');
    w.innerHTML = TPL.replace('__CLS__', cls);
    return w.firstChild;
  }
  function Eye(svg, maxX, maxY) {
    this.svg = svg; this.pos = svg.querySelector('.pupil-pos');
    this.maxX = maxX; this.maxY = maxY; this.tx = 0; this.ty = 0; this.cx = 0; this.cy = 0; this.busy = false;
    eyes.push(this);
  }
  Eye.prototype.look = function (nx, ny) {              // nx, ny between -1 and 1
    this.tx = nx * this.maxX; this.ty = ny * this.maxY;
    if (this.busy) { return; }
    this.busy = true; var me = this;
    (function step() {
      me.cx += (me.tx - me.cx) * 0.18; me.cy += (me.ty - me.cy) * 0.18;
      me.pos.setAttribute('transform', 'translate(' + me.cx.toFixed(2) + ' ' + me.cy.toFixed(2) + ')');
      if (Math.abs(me.tx - me.cx) > 0.02 || Math.abs(me.ty - me.cy) > 0.02) { requestAnimationFrame(step); } else { me.busy = false; }
    })();
  };
  Eye.prototype.towards = function (x, y) {             // look at a point of the screen
    var r = this.svg.getBoundingClientRect();
    var dx = x - (r.left + r.width / 2), dy = y - (r.top + r.height / 2);
    var d = Math.sqrt(dx * dx + dy * dy) || 1, k = Math.min(1, d / 260);
    this.look(dx / d * k, dy / d * k);
  };
  function blink(svg) { svg.classList.remove('animate'); void svg.getBoundingClientRect(); svg.classList.add('animate'); }
  // Blink by itself every 5 to 9 seconds (sometimes twice), except while asleep or when the tab is hidden
  function autoBlink(svg) {
    setTimeout(function () {
      if (!document.hidden && !svg.classList.contains('sleep') && !svg.classList.contains('shy')) {
        blink(svg);
        if (Math.random() < 0.25) { setTimeout(function () { blink(svg); }, 650); }
      }
      autoBlink(svg);
    }, 5000 + Math.random() * 4000);
  }

  ready(function () {
    if (calm) { return; }

    /* ---- 1) top bar eye (pages after login) ---- */
    var dot = document.querySelector('.topbar .brand-dot');
    if (dot && !dot.querySelector('.iris-live')) {
      var s = make('bar-eye'); dot.appendChild(s); dot.classList.add('has-eye');
      var bar = new Eye(s, 5.5, 3.4);
      setTimeout(function () { blink(s); }, 500);        // blink on every page load
      autoBlink(s);
      document.addEventListener('focusin', function (e) {
        var t = e.target; if (!t || !t.getBoundingClientRect || !/^(INPUT|SELECT|TEXTAREA)$/.test(t.tagName)) { return; }
        var r = t.getBoundingClientRect(); bar.towards(r.left + r.width / 2, r.top + r.height / 2);
      });
      document.addEventListener('focusout', function () { bar.look(0, 0); });
      s.addEventListener('click', function () { blink(s); });
    }

    /* ---- login and setup: big eye follows the mouse, shakes its head on an error ---- */
    var box = document.querySelector('.auth .box');
    if (box && !box.querySelector('.iris-live')) {
      var big = make('login-eye'); box.insertBefore(big, box.firstChild); box.classList.add('has-eye');
      var login = new Eye(big, 5.5, 3.4);
      var IM = window.__introMs || 0;
      setTimeout(function () { blink(big); }, 500 + IM);
      [[950, -1, .15], [1550, 1, -.1], [2150, 0, 0]].forEach(function (s) { setTimeout(function () { if (!document.activeElement || document.activeElement.tagName !== 'INPUT') { login.look(s[1], s[2]); } }, s[0] + IM); });
      autoBlink(big);
      big.addEventListener('click', function () { blink(big); });
      var typing = function () { var a = document.activeElement; return a && /^(INPUT)$/.test(a.tagName) && box.contains(a); };
      document.addEventListener('pointermove', function (e) { if (!typing()) { login.towards(e.clientX, e.clientY); } });
      function watch(inp) {                                // looks at the field, follows the text while you type
        function aim() {
          var r = inp.getBoundingClientRect(), n = Math.min(inp.value.length, 24) / 24;
          login.towards(r.left + 20 + n * (r.width - 40), r.top + r.height / 2);
        }
        inp.addEventListener('focus', function () {          // the eye looks at the field; on the password it half closes (squints)
          if (inp.type === 'password') { big.classList.add('shy'); } else { big.classList.remove('shy'); }
          aim();
        });
        inp.addEventListener('input', aim);                  // and follows the text (or the dots) while you type
        inp.addEventListener('blur', function () { big.classList.remove('shy'); login.look(0, 0); });
      }
      var fields = box.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=checkbox])');
      for (var q = 0; q < fields.length; q++) { watch(fields[q]); }
      /* ---- login: floating labels, one-by-one entrance, button spinner, shake, typing headline ---- */
      var kids = box.children; for (var ki = 0; ki < kids.length; ki++) { kids[ki].style.setProperty('--i', ki); }
      var frm = box.querySelector('form') || box, sbtn = box.querySelector('button[type=submit], button:not([type]), input[type=submit]');
      if (frm.addEventListener && sbtn) {
        frm.addEventListener('submit', function () { sbtn.classList.add('loading'); sbtn.setAttribute('aria-busy', 'true'); });
        window.addEventListener('pageshow', function (e) { if (e.persisted) { sbtn.classList.remove('loading'); } });
      }
      if (document.querySelector('.auth .msg.err')) { box.classList.add('shake'); setTimeout(function () { box.classList.remove('shake'); }, 700); }

      var h2 = document.querySelector('.hero h2');
      if (h2 && !calm) {
        var lang = (document.documentElement.lang || 'en').slice(0, 2);
        var MORE = {
          en: ['Give, track and export in seconds.', 'One register for the whole company.'],
          fr: ['Affectez, suivez et exportez en quelques secondes.', 'Un seul registre pour toute l’entreprise.'],
          ar: ['سلّم وتتبّع وصدّر في ثوانٍ.', 'سجل واحد للشركة بأكملها.']
        };
        var phrases = [h2.textContent.trim()].concat(MORE[lang] || []);
        var hh = 0; phrases.forEach(function (p) { h2.textContent = p; hh = Math.max(hh, h2.offsetHeight); });
        h2.style.minHeight = hh + 'px'; h2.textContent = '';
        var pi = 0;
        // each phrase: the words rise one by one out of a mask, stay, then lift away; next phrase follows
        (function show() {
          h2.classList.remove('out'); h2.textContent = '';
          var ws = phrases[pi].split(' ');
          ws.forEach(function (w, i) {
            var o = document.createElement('span'); o.className = 'w';
            var n = document.createElement('span'); n.className = 'wi'; n.style.setProperty('--k', i); n.textContent = w;
            o.appendChild(n); h2.appendChild(o); if (i < ws.length - 1) { h2.appendChild(document.createTextNode(' ')); }
          });
          setTimeout(function () {
            h2.classList.add('out');
            setTimeout(function () { pi = (pi + 1) % phrases.length; show(); }, 300 + ws.length * 45 + 450);
          }, 700 + ws.length * 90 + 3000);
        })();
      }

      if (document.querySelector('.auth .msg.err')) {    // 3) wrong password / locked
        big.classList.add('no');
        setTimeout(function () { big.classList.remove('no'); }, 2400);
      }
    }


    /* ---- login photo: the IRIS eye "scans" the room and asset tags appear on the objects ---- */
    (function () {
      var hero = document.querySelector('body.auth .hero'); if (!hero || calm) { return; }
      var lang = (document.documentElement.lang || 'en').slice(0, 2);
      var TXT = {
        en: { monitor: 'Monitor', chair: 'Office chair', cabinet: 'Cabinet', use: 'In use', free: 'Free', bad: 'Broken' },
        fr: { monitor: 'Écran', chair: 'Chaise', cabinet: 'Armoire', use: 'Attribué', free: 'Libre', bad: 'En panne' },
        ar: { monitor: 'شاشة', chair: 'كرسي', cabinet: 'خزانة', use: 'قيد الاستخدام', free: 'متاح', bad: 'معطّل' }
      }[lang] || null;
      if (!TXT) { TXT = { monitor: 'Monitor', chair: 'Office chair', cabinet: 'Cabinet', use: 'In use', free: 'Free', bad: 'Broken' }; }
      // positions are fractions of the photo (1225 x 700), so the tags stay on the objects at any size
      var IW = 1225, IH = 700;
      var TARGETS = [
        { x: .433, y: .512, name: TXT.monitor, state: TXT.use, cls: 'use' },
        { x: .478, y: .60,  name: TXT.chair,   state: TXT.free, cls: 'free' },
        { x: .38,  y: .625, name: TXT.cabinet, state: TXT.bad, cls: 'bad' }
      ];
      var layer = document.createElement('div'); layer.className = 'scanner'; layer.setAttribute('aria-hidden', 'true');
      layer.innerHTML = '<i class="beam"></i>';
      var nodes = TARGETS.map(function (g) {
        var n = document.createElement('div'); n.className = 'atag ' + g.cls;
        n.innerHTML = '<svg class="ret" viewBox="0 0 40 40"><path d="M3 13V3h10M27 3h10v10M37 27v10H27M13 37H3V27"/></svg><i class="pin"></i>' +
                      '<span class="chip"><b>' + g.name + '</b><em><i class="dot"></i>' + g.state + '</em></span>';
        layer.appendChild(n); return n;
      });
      hero.insertBefore(layer, hero.firstChild.nextSibling || null);
      function place() {
        var w = hero.clientWidth, h = hero.clientHeight, s = Math.max(w / IW, h / IH), ox = (w - IW * s) / 2, oy = (h - IH * s) / 2;
        TARGETS.forEach(function (g, i) { nodes[i].style.left = (ox + g.x * IW * s).toFixed(1) + 'px'; nodes[i].style.top = (oy + g.y * IH * s).toFixed(1) + 'px'; });
        layer.style.setProperty('--hw', w + 'px');
      }
      place(); window.addEventListener('resize', place);
      var k = 0;
      function cycle() {
        layer.classList.remove('sweep'); void layer.offsetWidth; layer.classList.add('sweep');   // the light sweeps across the room
        var n = nodes[k % nodes.length]; k++;
        setTimeout(function () { n.classList.add('on'); }, 900);
        setTimeout(function () { n.classList.remove('on'); }, 900 + 3600);
        setTimeout(cycle, 900 + 3600 + 700);
      }
      setTimeout(cycle, 1800 + (window.__introMs || 0));   // scan + tags wait until the curtain has opened
    })();

    /* ---- search / link / export pages that have no banner yet get one (title + line under it) ---- */
    (function () {
      if (document.querySelector('.banner') || !document.querySelector('.topbar, header.top')) { return; }
      var h1 = document.querySelector('main h1'); if (!h1) { return; }
      var sub = h1.nextElementSibling; if (sub && !sub.classList.contains('sub')) { sub = null; }
      var bn = document.createElement('div'); bn.className = 'banner';
      h1.parentNode.insertBefore(bn, h1); bn.appendChild(h1); if (sub) { bn.appendChild(sub); }
    })();

    /* ---- route lines over the photos ----
       Login photo: a point travels along the route all the time.
       Other pages: each page has its own stop. When you open another page the point walks to that stop,
       forward when you go on, backward when you go back (it remembers where it was in this browser tab). */
    var NS = 'http://www.w3.org/2000/svg', RKEY = 'iris-route';
    var rtl = document.documentElement.dir === 'rtl';
    var PAGE_STOP = { 'manage': 1, 'departments': 1, 'materials': 1, 'people': 1, 'users': 1, 'link': 1, 'search': 2, 'export': 3 };   // points 2, 3, 4 (point 1 is the start)
    // A normal user has no Manage pages in the menu: Search = point 2, Link = point 3, Export = point 4
    var menuLinks = document.querySelectorAll('.topbar a[href], header a[href], .nav a[href]'), isAdminMenu = false;
    for (var mi = 0; mi < menuLinks.length; mi++) { if (/(^|\/)(manage|materials|people|departments|users)(\.php|\.html)?(\?|#|$)/i.test(menuLinks[mi].getAttribute('href'))) { isAdminMenu = true; break; } }
    if (!isAdminMenu) { PAGE_STOP = { 'search': 1, 'link': 2, 'export': 3 }; }
    var base = (location.pathname.split('/').pop() || '').replace(/\.(php|html)$/i, '').toLowerCase();
    var to = PAGE_STOP.hasOwnProperty(base) ? PAGE_STOP[base] : null, from = null;
    try { var sv = sessionStorage.getItem(RKEY); if (sv !== null && sv !== '') { from = parseInt(sv, 10); } } catch (e) {}
    if (to === null) { to = (from === null || isNaN(from)) ? 0 : from; }
    if (from === null || isNaN(from)) { from = to; }
    try { sessionStorage.setItem(RKEY, String(to)); } catch (e) {}
    var walked = false;

    function el(n, a) { var e = document.createElementNS(NS, n); for (var k in a) { e.setAttribute(k, a[k]); } return e; }
    function frac(spec) { return spec.map(function (p) { return [rtl ? 1 - p[0] : p[0], p[1]]; }); }

    function loopRoute(host, spec) {                                 // login photo: endless travelling point
      var w = host.clientWidth, h = host.clientHeight; if (!w || !h) { return; }
      var svg = el('svg', { 'class': 'routes', viewBox: '0 0 ' + w + ' ' + h, 'aria-hidden': 'true' });
      var P = spec.map(function (p) { return [p[0] * w, p[1] * h]; }), d = '';
      for (var i = 0; i < P.length; i++) {
        if (i === 0) { d += 'M' + P[0][0] + ' ' + P[0][1]; continue; }
        var a = P[i - 1], b = P[i], mx = (a[0] + b[0]) / 2;
        d += ' C' + mx + ' ' + a[1] + ' ' + mx + ' ' + b[1] + ' ' + b[0] + ' ' + b[1];
      }
      var path = el('path', { d: d, 'class': 'route-line', id: 'rl' + Math.round(Math.random() * 1e6) }); svg.appendChild(path);
      P.forEach(function (p) { svg.appendChild(el('circle', { cx: p[0], cy: p[1], r: 3.5, 'class': 'route-stop' })); });
      var dot = el('circle', { r: 4.5, 'class': 'route-dot' });
      var m = el('animateMotion', { dur: '7s', repeatCount: 'indefinite' });
      var mp = el('mpath', {}); mp.setAttributeNS('http://www.w3.org/1999/xlink', 'href', '#' + path.id); m.appendChild(mp); dot.appendChild(m);
      svg.appendChild(dot); host.insertBefore(svg, host.firstChild);
    }

    function walkRoute(host, spec, animate) {                        // pages after login: one stop per page
      var old = host.querySelector(':scope > .routes'); if (old) { host.removeChild(old); }
      var w = host.clientWidth, h = host.clientHeight; if (!w || !h) { return; }
      var svg = el('svg', { 'class': 'routes', viewBox: '0 0 ' + w + ' ' + h, 'aria-hidden': 'true' });
      var P = frac(spec).map(function (p) { return [p[0] * w, p[1] * h]; }), segs = [], lens = [];
      for (var i = 1; i < P.length; i++) {
        var a = P[i - 1], b = P[i], mx = (a[0] + b[0]) / 2;
        var s = el('path', { d: 'M' + a[0] + ' ' + a[1] + ' C' + mx + ' ' + a[1] + ' ' + mx + ' ' + b[1] + ' ' + b[0] + ' ' + b[1], 'class': 'route-line' });
        svg.appendChild(s); segs.push(s); lens.push(s.getTotalLength ? 0 : 0);
      }
      var stops = P.map(function (p) { var c = el('circle', { cx: p[0], cy: p[1], r: 3.8, 'class': 'route-stop' }); svg.appendChild(c); return c; });
      var ring = el('circle', { r: 4, 'class': 'route-ring' }), dot = el('circle', { r: 4.8, 'class': 'route-dot' });
      svg.appendChild(ring); svg.appendChild(dot); host.insertBefore(svg, host.firstChild);
      for (var q = 0; q < segs.length; q++) { lens[q] = segs[q].getTotalLength(); }
      function paint(pos) {                                          // stops and lines already passed are filled
        var f = Math.floor(pos + 1e-6);
        stops.forEach(function (s, j) { s.classList.toggle('done', j <= f); });
        segs.forEach(function (s, j) { s.classList.toggle('done', j + 1 <= f); });
      }
      function at(pos) {
        var sidx = Math.max(0, Math.min(segs.length - 1, Math.floor(pos))), tt = Math.max(0, Math.min(1, pos - sidx));
        var p = segs[sidx].getPointAtLength(lens[sidx] * tt);
        dot.setAttribute('cx', p.x); dot.setAttribute('cy', p.y); ring.setAttribute('cx', p.x); ring.setAttribute('cy', p.y);
      }
      function rest() { paint(to); at(to); ring.classList.add('on'); }
      if (!animate || from === to) { rest(); return; }
      paint(from); at(from);
      var dist = Math.abs(to - from), DUR = Math.min(2600, 700 + dist * 650), t0 = null;
      function frame(ts) {
        if (t0 === null) { t0 = ts; }
        var k = Math.min(1, (ts - t0) / DUR), e = k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2, pos = from + (to - from) * e;
        at(pos); paint(pos);
        if (k < 1) { requestAnimationFrame(frame); } else { rest(); }
      }
      setTimeout(function () { requestAnimationFrame(frame); }, 450);   // starts when the new page has faded in
    }

    var WALK = [[.46, .78], [.62, .30], [.78, .66], [.95, .24]];
    var LOOP = [[.08, .20], [.40, .12], [.58, .34], [.92, .26]];
    function drawRoutes(again) {
      var bn = document.querySelector('.banner'); if (bn) { walkRoute(bn, WALK, !again && !walked); }
      var hero = document.querySelector('.hero');
      if (hero) { var oh = hero.querySelector(':scope > .routes'); if (oh) { hero.removeChild(oh); } loopRoute(hero, LOOP); }
      walked = true;
    }
    drawRoutes(false);
    var rt = null; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { drawRoutes(true); }, 200); });

    /* ---- page change: the page fades out, the next one fades in, the logo eye blinks ---- */
    document.addEventListener('click', function (e) {
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
      var href = a.getAttribute('href');
      if (!href || href.charAt(0) === '#' || /^(javascript:|mailto:|tel:)/i.test(href) || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('onclick')) { return; }
      if (a.origin && a.origin !== location.origin) { return; }
      e.preventDefault();
      document.documentElement.classList.add('leaving');
      var be = document.querySelector('.topbar .iris-live'); if (be) { blink(be); }
      setTimeout(function () { location.href = a.href; }, 230);
      setTimeout(function () { document.documentElement.classList.remove('leaving'); }, 1800);   // downloads (export) do not leave the page: show it again
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { document.documentElement.classList.remove('leaving'); } });



    /* ---- scan beam: a light sweeps over the banner once when the page opens (the IRIS eye "scans" the page) ---- */
    var bnr = document.querySelector('.banner');
    if (bnr) { bnr.style.setProperty('--bw', bnr.clientWidth + 'px'); var sc = document.createElement('div'); sc.className = 'scan'; sc.setAttribute('aria-hidden', 'true'); bnr.appendChild(sc); }

    /* ---- numbers on the cards count up ---- */
    var nums = document.querySelectorAll('.card .count');
    for (var ni = 0; ni < nums.length; ni++) {
      (function (box) {
        var tn = null; for (var c = box.firstChild; c; c = c.nextSibling) { if (c.nodeType === 3 && /^\s*\d+\s*$/.test(c.nodeValue)) { tn = c; break; } }
        if (!tn) { return; }
        var end = parseInt(tn.nodeValue, 10), t0 = null; if (end < 2) { return; }
        tn.nodeValue = '0';
        function step(ts) {
          if (t0 === null) { t0 = ts + 350; }                           // starts when the page has faded in
          var k = Math.max(0, Math.min(1, (ts - t0) / 1000)), e = 1 - Math.pow(1 - k, 3);
          tn.nodeValue = String(Math.round(end * e));
          if (k < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
      })(nums[ni]);
    }

    /* ---- cards tilt towards the mouse and catch the light ---- */
    var cards = document.querySelectorAll('.grid > .card');
    for (var ci = 0; ci < cards.length; ci++) {
      (function (cd) {
        cd.addEventListener('pointermove', function (e) {
          var r = cd.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
          cd.style.setProperty('--ry', ((x - .5) * 10 * (rtl ? -1 : 1)).toFixed(2) + 'deg');
          cd.style.setProperty('--rx', ((.5 - y) * 8).toFixed(2) + 'deg');
          cd.style.setProperty('--gx', (x * 100).toFixed(1) + '%'); cd.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
          cd.classList.add('tilt');
        });
        cd.addEventListener('pointerleave', function () { cd.classList.remove('tilt'); cd.style.setProperty('--rx', '0deg'); cd.style.setProperty('--ry', '0deg'); });
      })(cards[ci]);
    }

    /* ---- background spotlight: a soft light follows the mouse (moved with transform, so it stays smooth) ---- */
    // Same motion as the first version: pages glide with the easing 0.12; on the login page the lines follow the mouse directly.
    function spotFor(host, radius, ease, sx, sy) {
      var size = radius * 2;
      var hot = document.createElement('div'); hot.className = 'spot-lines'; hot.setAttribute('aria-hidden', 'true'); hot.style.width = hot.style.height = size + 'px';
      var inner = document.createElement('i'); hot.appendChild(inner);       // the same lines as the background, only brighter, shown through a round window
      host.insertBefore(hot, host.firstChild);
      var isBody = host === document.body;
      function fit() { inner.style.width = (isBody ? window.innerWidth : host.clientWidth) + 'px'; inner.style.height = (isBody ? window.innerHeight : host.clientHeight) + 'px'; }
      fit(); window.addEventListener('resize', fit);
      var cx = (isBody ? window.innerWidth : host.clientWidth) * sx, cy = (isBody ? window.innerHeight : host.clientHeight) * sy, tx = cx, ty = cy, run = false;
      function put() {
        var x = (cx - radius).toFixed(1), y = (cy - radius).toFixed(1);
        hot.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
        inner.style.transform = 'translate3d(' + (-x) + 'px,' + (-y) + 'px,0)';
      }
      function glide() {
        cx += (tx - cx) * ease; cy += (ty - cy) * ease; put();
        if (Math.abs(tx - cx) > .5 || Math.abs(ty - cy) > .5) { requestAnimationFrame(glide); } else { run = false; }
      }
      put();
      window.addEventListener('pointermove', function (e) {
        var r = isBody ? { left: 0, top: 0 } : host.getBoundingClientRect();
        tx = e.clientX - r.left; ty = e.clientY - r.top;
        if (!run) { run = true; requestAnimationFrame(glide); }
      }, { passive: true });
    }
    var authPanel = document.querySelector('body.auth .panel');
    if (authPanel) { spotFor(authPanel, 240, 1, .8, .3); }
    else if (!document.querySelector('body.auth')) { spotFor(document.body, 300, .12, .78, .3); }

    /* ---- 2) sleep after a while without activity ---- */
    var timer = null;
    function sleep() { for (var k = 0; k < eyes.length; k++) { eyes[k].svg.classList.add('sleep'); } }
    function wake() {
      for (var k = 0; k < eyes.length; k++) { eyes[k].svg.classList.remove('sleep'); }
      clearTimeout(timer); timer = setTimeout(sleep, SLEEP_MS);
    }
    ['pointermove', 'keydown', 'pointerdown', 'scroll', 'touchstart'].forEach(function (ev) { window.addEventListener(ev, wake, { passive: true }); });
    wake();
  });
})();

/* ===== Intro text: letters (or words in Arabic) rise one by one on every page ===== */
(function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  function go() {
    var rtl = (document.documentElement.lang || 'en').slice(0, 2) === 'ar';
    function split(el, base, step) {
      if (!el || el.childElementCount || !el.textContent.trim()) { return; }
      var txt = el.textContent.trim(); el.setAttribute('aria-label', txt); el.textContent = '';
      var byWord = rtl && /[\u0600-\u06FF]/.test(txt), parts = byWord ? txt.split(' ') : txt.split(''), c = 0;
      if (rtl && !byWord) { el.style.direction = 'ltr'; el.style.unicodeBidi = 'isolate'; }   // Latin letters keep their order inside an Arabic page
      parts.forEach(function (p, i) {
        var s = document.createElement('span'); s.className = 'ch'; s.setAttribute('aria-hidden', 'true');
        s.textContent = p === ' ' ? ' ' : p; s.style.animationDelay = (base + c * step) + 'ms'; c++;
        el.appendChild(s); if (byWord && i < parts.length - 1) { el.appendChild(document.createTextNode(' ')); }
      });
    }
    var hb = document.querySelector('.hero .brand');
    if (hb) {
      var tn = null; for (var i = 0; i < hb.childNodes.length; i++) { if (hb.childNodes[i].nodeType === 3 && hb.childNodes[i].nodeValue.trim()) { tn = hb.childNodes[i]; } }
      if (tn) { var sp = document.createElement('span'); sp.className = 'brand-text'; sp.textContent = tn.nodeValue.trim(); hb.replaceChild(sp, tn); }
    }
    var bh = document.querySelector('.banner h1');
    split(bh, 180, 40);
    var tb = document.querySelector('.topbar .brand'); // top bar name too
    if (tb) {
      var tt = null; for (var j = 0; j < tb.childNodes.length; j++) { if (tb.childNodes[j].nodeType === 3 && tb.childNodes[j].nodeValue.trim()) { tt = tb.childNodes[j]; } }
      if (tt) { var sp2 = document.createElement('span'); sp2.textContent = tt.nodeValue.trim(); tb.replaceChild(sp2, tt); split(sp2, 120, 30); }
    }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', go); } else { go(); }
})();