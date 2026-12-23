/* Small usability helpers for every page: password show/hide. */
(function () {
  document.querySelectorAll('input[type=password]').forEach(function (input) {
    if (input.inputMode === 'numeric') return;               // PIN boxes stay hidden
    if (input.closest('.pwbox')) return;
    var wrap = document.createElement('div');
    wrap.className = 'pwbox';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    input.style.paddingRight = '72px';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pwtoggle';
    btn.textContent = 'Show';
    btn.setAttribute('aria-label', 'Show or hide password');
    btn.addEventListener('click', function () {
      var hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Hide' : 'Show';
    });
    wrap.appendChild(btn);
  });
})();
