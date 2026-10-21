(function () {
  var root = document.documentElement;

  // Műszakváltás (téma)
  var toggle = document.getElementById('themeToggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var next = root.dataset.theme === 'sotet' ? 'vilagos' : 'sotet';
      root.dataset.theme = next;
      try { localStorage.setItem('af-theme', next); } catch (e) {}
    });
  }

  // Mobil menü
  var btn = document.getElementById('menuBtn');
  var nav = document.getElementById('mainNav');
  if (btn && nav) {
    btn.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Törlés-megerősítő modal (form data-confirm="...")
  var modal, modalText, pendingForm;
  function ensureModal() {
    if (modal) return;
    modal = document.createElement('div');
    modal.className = 'amodal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.innerHTML =
      '<div class="amodal-box">' +
        '<div class="amodal-tag mono">MEGERŐSÍTÉS</div>' +
        '<p class="amodal-text"></p>' +
        '<div class="amodal-btns">' +
          '<button class="btn danger" type="button" data-ok>Törlés</button>' +
          '<button class="btn ghost" type="button" data-cancel>Mégse</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(modal);
    modalText = modal.querySelector('.amodal-text');
    modal.querySelector('[data-ok]').addEventListener('click', function () {
      var f = pendingForm;
      closeConfirm();
      if (f) f.submit();
    });
    modal.querySelector('[data-cancel]').addEventListener('click', closeConfirm);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeConfirm(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeConfirm(); });
  }
  function openConfirm(text) {
    ensureModal();
    modalText.textContent = text;
    modal.classList.add('open');
  }
  function closeConfirm() {
    if (modal) modal.classList.remove('open');
    pendingForm = null;
  }
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (f.matches && f.matches('form[data-confirm]')) {
      ev.preventDefault();
      pendingForm = f;
      openConfirm(f.dataset.confirm || 'Biztosan törlöd?');
    }
  });

  // Vissza az elejére gomb
  var toTop = document.getElementById('toTop');
  if (toTop) {
    var onScroll = function () {
      toTop.classList.toggle('show', window.scrollY > 500);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    toTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Alkatrész-szűrő (alkatreszek.php)
  var pker = document.getElementById('pker');
  var cards = document.querySelectorAll('.pcard');
  if (pker && cards.length) {
    var chips = document.querySelectorAll('.pf-chips .chip');
    var noRes = document.getElementById('pnoresult');
    var jar = '';
    var pmoreBtns = document.querySelectorAll('.pmore');
    function pfilter() {
      var q = pker.value.trim().toLowerCase();
      var filtering = q !== '' || jar !== '';
      var n = 0;
      cards.forEach(function (c) {
        var ok = (!q || (c.dataset.k || '').indexOf(q) !== -1) && (!jar || c.dataset.j === jar);
        var collapsed = c.dataset.xtra === '1' && c.parentElement.dataset.collapsed === '1';
        var show = ok && (filtering || !collapsed);
        c.hidden = !show;
        if (show) n++;
      });
      if (noRes) noRes.style.display = n ? 'none' : 'block';
      // Szűrés közben minden találat látszik — a „mutasd mindet" gomb felesleges
      pmoreBtns.forEach(function (btn) {
        var p = btn._pmoreP || (btn._pmoreP = btn.closest('p'));
        if (!p) return;
        p.style.display = filtering ? 'none'
          : (p.previousElementSibling && p.previousElementSibling.dataset.collapsed === '1' ? '' : 'none');
      });
    }
    pmoreBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var list = btn.closest('p').previousElementSibling;
        if (list && list.classList.contains('plist')) {
          list.removeAttribute('data-collapsed');
          pfilter();
        }
        btn.closest('p').remove();
      });
    });
    pker.addEventListener('input', pfilter);
    chips.forEach(function (ch) {
      ch.addEventListener('click', function () {
        chips.forEach(function (x) { x.classList.remove('sel'); });
        ch.classList.add('sel');
        jar = ch.dataset.j;
        pfilter();
      });
    });

    // ?jarmu=szemely|haszon a kezdőlapi kártyákból
    var qs = new URLSearchParams(location.search);
    var j0 = qs.get('jarmu');
    if (j0) {
      var pre = document.querySelector('.pf-chips .chip[data-j="' + j0 + '"]');
      if (pre) pre.click();
    }

    // ?q=... a kezdőlapi hero-keresőből
    var q0 = qs.get('q');
    if (q0) {
      pker.value = q0;
      pfilter();
      pker.scrollIntoView({ block: 'center' });
    }
  }

  // Lightbox a kártyák fotóihoz
  var lb = null, lbImgs = [], lbIdx = 0;
  function lbClose() { if (lb) { lb.remove(); lb = null; } document.body.classList.remove('lb-open'); }
  function lbShow(i) {
    lbIdx = (i + lbImgs.length) % lbImgs.length;
    lb.querySelector('img').src = lbImgs[lbIdx];
    lb.querySelector('.lb-n').textContent = (lbIdx + 1) + ' / ' + lbImgs.length;
    lb.querySelector('.lb-prev').style.display = lb.querySelector('.lb-next').style.display = lbImgs.length > 1 ? '' : 'none';
  }
  document.addEventListener('click', function (e) {
    var th = e.target.closest ? e.target.closest('.thumb[data-fotos]') : null;
    if (!th) return;
    lbImgs = th.dataset.fotos.split('|').filter(Boolean);
    if (!lbImgs.length) return;
    lb = document.createElement('div');
    lb.className = 'lb';
    lb.innerHTML = '<div class="lb-box"><button class="lb-x" type="button" aria-label="Bezárás">×</button>' +
      '<img src="" alt=""><button class="lb-prev" type="button" aria-label="Előző">‹</button>' +
      '<button class="lb-next" type="button" aria-label="Következő">›</button><div class="lb-n mono"></div></div>';
    document.body.appendChild(lb);
    document.body.classList.add('lb-open');
    lb.querySelector('.lb-x').addEventListener('click', lbClose);
    lb.querySelector('.lb-prev').addEventListener('click', function () { lbShow(lbIdx - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { lbShow(lbIdx + 1); });
    lb.addEventListener('click', function (ev) { if (ev.target === lb) lbClose(); });
    lbShow(0);
  });
  document.addEventListener('keydown', function (e) {
    if (!lb) return;
    if (e.key === 'Escape') lbClose();
    if (e.key === 'ArrowLeft') lbShow(lbIdx - 1);
    if (e.key === 'ArrowRight') lbShow(lbIdx + 1);
  });

  // Toast visszajelzés (admin flash)
  var toast = document.getElementById('toast');
  if (toast) {
    var hide = function () { toast.classList.add('out'); setTimeout(function () { toast.remove(); }, 400); };
    var tt = setTimeout(hide, 3500);
    toast.addEventListener('click', function () { clearTimeout(tt); hide(); });
  }

  // Típus-regiszter: motorkód automatikus kitöltése datalist-választáskor
  var tdl = document.getElementById('fordtipusok');
  if (tdl) {
    document.querySelectorAll('input[list="fordtipusok"]').forEach(function (inp) {
      inp.addEventListener('change', function () {
        var opt = tdl.querySelector('option[value="' + inp.value.replace(/"/g, '\\"') + '"]');
        var mk = inp.form ? inp.form.querySelector('input[name="motorkod"]') : null;
        if (opt && mk && !mk.value && opt.dataset.m) mk.value = opt.dataset.m;
      });
    });
  }

  // Süti-tájékoztató sáv
  var cbar = document.getElementById('cookieBar');
  if (cbar) {
    try {
      if (!localStorage.getItem('af-cookie-ok')) cbar.hidden = false;
    } catch (e) { cbar.hidden = false; }
    document.getElementById('cookieOk').addEventListener('click', function () {
      try { localStorage.setItem('af-cookie-ok', '1'); } catch (e) {}
      cbar.hidden = true;
    });
  }

  // VIN-dekódolás az űrlapokon (NHTSA vPIC API, kliensoldali)
  document.querySelectorAll('input[name="vin"]').forEach(function (vin) {
    var info = document.createElement('div');
    info.className = 'mono vin-info';
    info.style.cssText = 'font-size:11px;letter-spacing:.5px;margin-top:5px;color:var(--mut);min-height:14px';
    vin.insertAdjacentElement('afterend', info);
    var tm = null, ctrl = null;
    vin.addEventListener('input', function () {
      clearTimeout(tm);
      var v = vin.value.trim().toUpperCase();
      if (v.length !== 17) { info.textContent = ''; return; }
      info.textContent = 'VIN AZONOSÍTÁS…';
      tm = setTimeout(function () {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        fetch('https://vpic.nhtsa.dot.gov/api/vehicles/decodevinvalues/' + encodeURIComponent(v) + '?format=json', { signal: ctrl.signal })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            var row = d && d.Results && d.Results[0] ? d.Results[0] : {};
            var bits = [row.Make, row.Model, row.ModelYear].filter(Boolean);
            info.textContent = bits.length ? 'ÉSZLELT: ' + bits.join(' · ').toUpperCase() : 'A VIN nem azonosítható — ellenőrizd a beírást.';
            info.style.color = bits.length ? 'var(--ok, var(--accent))' : 'var(--danger)';
            var tipus = document.getElementById('a-tipus') || document.querySelector('input[name="tipus"]');
            if (tipus && !tipus.value && row.Model) tipus.value = row.Model;
          })
          .catch(function () { info.textContent = ''; });
      }, 600);
    });
  });
})();
