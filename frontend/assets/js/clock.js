// Live local time for the navbar clock and the greeting chip on the home page.
(function () {
  var clock = document.getElementById('clock');
  var now = document.getElementById('now');
  if (!clock && !now) return;
  function tick() {
    var d = new Date(), h = d.getHours();
    if (clock) {
      clock.innerHTML = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }) +
        '<small>' + d.toLocaleDateString([], { weekday: 'short', day: 'numeric', month: 'short' }) + '</small>';
    }
    if (now) {
      now.textContent = '\uD83D\uDD52 ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) +
        ' \u00B7 Good ' + (h < 12 ? 'morning' : h < 18 ? 'afternoon' : 'evening') + '! Where to?';
    }
  }
  tick();
  setInterval(tick, 1000);
})();
