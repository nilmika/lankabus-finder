// Stop-name autocomplete for the home page search form.
// Calls backend/api/stops.php?q=... and fills the hidden origin / dest fields with the stop id.
(function () {
  var form = document.getElementById('searchForm');
  if (!form) return;
  var api = form.dataset.api;
  var msg = document.getElementById('formMsg');

  function showMsg(t) { msg.textContent = t; msg.hidden = !t; }

  function fetchStops(q, signal) {
    return fetch(api + '?q=' + encodeURIComponent(q), { signal: signal, headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : []; });
  }

  function setup(input) {
    var hidden = document.getElementById(input.dataset.target);
    var list = document.getElementById(input.dataset.list);
    var items = [], active = -1, timer = null, ctrl = null;

    function close() {
      list.hidden = true; active = -1;
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
    }
    function choose(i) {
      var s = items[i]; if (!s) return;
      input.value = s.name; hidden.value = s.stop_id; showMsg(''); close();
    }
    function render() {
      list.innerHTML = '';
      items.forEach(function (s, i) {
        var li = document.createElement('li');
        li.id = list.id + '-' + i; li.setAttribute('role', 'option');
        li.className = 'ac-item' + (i === active ? ' active' : '');
        var b = document.createElement('strong'); b.textContent = s.name; li.appendChild(b);
        if (s.town && s.town !== s.name) { var t = document.createElement('small'); t.textContent = ' \u00B7 ' + s.town; li.appendChild(t); }
        li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(i); });
        list.appendChild(li);
      });
      list.hidden = !items.length;
      input.setAttribute('aria-expanded', String(!!items.length));
      if (active >= 0) input.setAttribute('aria-activedescendant', list.id + '-' + active);
    }

    input.addEventListener('input', function () {
      hidden.value = '';                       // typing again clears the chosen stop
      clearTimeout(timer);
      var q = input.value.trim();
      if (!q) { items = []; close(); return; }
      timer = setTimeout(function () {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        fetchStops(q, ctrl.signal).then(function (data) { items = data; active = -1; render(); }).catch(function () {});
      }, 180);
    });
    input.addEventListener('keydown', function (e) {
      if (list.hidden) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); active = (active + 1) % items.length; render(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); active = (active - 1 + items.length) % items.length; render(); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); choose(active); }
      else if (e.key === 'Escape') close();
    });
    input.addEventListener('blur', function () { setTimeout(close, 120); });

    // Used on submit: if the user typed a full name without picking it, find the stop for them.
    input.resolve = function () {
      if (hidden.value) return Promise.resolve(true);
      var q = input.value.trim();
      if (!q) return Promise.resolve(false);
      return fetchStops(q).then(function (data) {
        var exact = data.filter(function (s) { return s.name.toLowerCase() === q.toLowerCase(); });
        var pick = exact[0] || (data.length === 1 ? data[0] : null);
        if (!pick) return false;
        input.value = pick.name; hidden.value = pick.stop_id; return true;
      }).catch(function () { return false; });
    };
  }

  var inputs = form.querySelectorAll('[data-stop-input]');
  inputs.forEach(setup);

  document.getElementById('swapBtn').addEventListener('click', function () {
    var a = inputs[0], b = inputs[1];
    var t = a.value; a.value = b.value; b.value = t;
    var ha = document.getElementById(a.dataset.target), hb = document.getElementById(b.dataset.target);
    t = ha.value; ha.value = hb.value; hb.value = t;
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    Promise.all(Array.prototype.map.call(inputs, function (i) { return i.resolve(); })).then(function (ok) {
      if (!ok[0] || !ok[1]) { showMsg('Please pick both stops from the suggestions list.'); return; }
      if (document.getElementById('origin').value === document.getElementById('dest').value) {
        showMsg('Origin and destination must be different.'); return;
      }
      showMsg(''); form.submit();
    });
  });
})();
