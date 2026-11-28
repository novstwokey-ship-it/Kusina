document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.stat b').forEach(function (el) {
    var t = el.textContent.trim();
    var m = t.match(/^(\D*)([\d,]+(?:\.\d+)?)$/);
    if (!m) return;
    var prefix = m[1], hasDec = m[2].indexOf('.') > -1, end = parseFloat(m[2].replace(/,/g, ''));
    var t0 = null;
    function step(ts) {
      if (!t0) t0 = ts;
      var p = Math.min((ts - t0) / 1100, 1), v = end * (1 - Math.pow(1 - p, 3));
      el.textContent = prefix + v.toLocaleString('en-US', {minimumFractionDigits: hasDec ? 2 : 0, maximumFractionDigits: hasDec ? 2 : 0});
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  });

  document.querySelectorAll('.auth-body input[type=password]').forEach(function (inp) {
    var wrap = document.createElement('div');
    wrap.className = 'pw';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);
    var b = document.createElement('button');
    b.type = 'button';
    b.textContent = '👁';
    b.setAttribute('aria-label', 'Show or hide password');
    b.onclick = function () {
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.textContent = show ? '🙈' : '👁';
    };
    wrap.appendChild(b);
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn');
    if (!btn) return;
    var r = btn.getBoundingClientRect(), d = Math.max(r.width, r.height);
    var s = document.createElement('span');
    s.className = 'ripple';
    s.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
    btn.appendChild(s);
    setTimeout(function () { s.remove(); }, 600);
  });

  document.querySelectorAll('.alert').forEach(function (a) {
    setTimeout(function () {
      a.classList.add('gone');
      setTimeout(function () { a.remove(); }, 600);
    }, 6000);
  });
});
