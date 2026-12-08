/* Fills the "The Guardian Gazette" section on the main home page with the newest articles. */
(function () {
  function run() {
    var h = [].find.call(document.querySelectorAll('h2'), function (x) { return x.textContent.trim() === 'The Guardian Gazette'; });
    var sec = h && h.closest('section'), grid = sec && sec.querySelector('.grid');
    if (!grid || grid.children.length) return;
    fetch('/gazette/latest.php?n=4').then(function (r) { return r.json(); }).then(function (list) {
      list.forEach(function (a) {
        var card = document.createElement('a');
        card.href = a.url;
        card.style.cssText = 'display:block;background:#fff;border:1px solid rgba(30,27,29,.1);border-radius:12px;padding:18px;color:#1e1b1d;text-decoration:none;transition:box-shadow .2s';
        card.onmouseenter = function () { card.style.boxShadow = '0 6px 20px rgba(0,0,0,.08)'; };
        card.onmouseleave = function () { card.style.boxShadow = ''; };
        var t = document.createElement('p'); t.textContent = a.topic;
        t.style.cssText = 'margin:0;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#a96420';
        var ti = document.createElement('h3'); ti.textContent = a.title;
        ti.style.cssText = 'margin:8px 0 6px;font-size:17px;font-weight:700;line-height:1.3';
        var s = document.createElement('p'); s.textContent = a.summary;
        s.style.cssText = 'margin:0 0 10px;font-size:14px;line-height:1.5;color:rgba(30,27,29,.75)';
        var d = document.createElement('p'); d.textContent = a.date + ' · Read →';
        d.style.cssText = 'margin:0;font-size:13px;font-weight:600;color:rgba(30,27,29,.6)';
        card.append(t, ti, s, d);
        grid.appendChild(card);
      });
    }).catch(function () {});
  }
  // Wait until the page has finished loading so the site's own scripts are done first.
  if (document.readyState === 'complete') setTimeout(run, 50);
  else window.addEventListener('load', function () { setTimeout(run, 50); });
})();
