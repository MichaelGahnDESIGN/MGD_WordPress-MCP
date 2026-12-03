/* MGD Umschalter Automatisch / Hell / Dunkel (Kit 1.21), gilt fuer alle .mgd-ui auf der Seite, merkt sich die Wahl im Browser */
(function () {
  var KEY = 'mgd-mode';
  function get() {
    try { var m = localStorage.getItem(KEY); return m === 'light' || m === 'dark' ? m : 'auto'; } catch (e) { return 'auto'; }
  }
  function apply(m) {
    var all = document.querySelectorAll('.mgd-ui');
    for (var i = 0; i < all.length; i++) {
      if (m === 'auto') { all[i].removeAttribute('data-mgd-theme'); } else { all[i].setAttribute('data-mgd-theme', m); }
    }
    var btns = document.querySelectorAll('[data-mgd-mode]');
    for (var j = 0; j < btns.length; j++) { btns[j].setAttribute('aria-pressed', btns[j].getAttribute('data-mgd-mode') === m ? 'true' : 'false'); }
  }
  function set(m) {
    try { if (m === 'auto') { localStorage.removeItem(KEY); } else { localStorage.setItem(KEY, m); } } catch (e) { /* privat-modus, gilt dann nur bis neu laden */ }
    apply(m);
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target && ev.target.closest ? ev.target.closest('[data-mgd-mode]') : null;
    if (b) { ev.preventDefault(); set(b.getAttribute('data-mgd-mode')); }
  });
  // Shopware baut die Seite spaeter (Vue) > nachziehen
  window.mgdMode = { apply: function () { apply(get()); }, set: set, get: get };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { apply(get()); }); } else { apply(get()); }
})();
