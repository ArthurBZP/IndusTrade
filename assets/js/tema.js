/* Industrade — tema.js: tema claro/escuro. */
(function () {
  'use strict';

  var CHAVE = 'industrade.tema';
  var raiz = document.documentElement;

  function temaSalvo() {
    try { return localStorage.getItem(CHAVE) === 'dark' ? 'dark' : 'light'; } catch (e) { return 'light'; }
  }

  function aplicar(tema) {
    raiz.setAttribute('data-theme', tema);
    document.querySelectorAll('[data-tema-toggle]').forEach(function (btn) {
      var destino = tema === 'dark' ? 'Tema claro' : 'Tema escuro';
      btn.setAttribute('aria-label', 'Mudar para o ' + destino.toLowerCase());
      btn.setAttribute('title', 'Mudar para o ' + destino.toLowerCase());
      var texto = btn.querySelector('.tema-toggle-texto');
      if (texto) texto.textContent = destino;
    });
  }

  aplicar(temaSalvo());

  document.addEventListener('DOMContentLoaded', function () {
    aplicar(temaSalvo());

    document.querySelectorAll('[data-tema-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var novo = raiz.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(CHAVE, novo); } catch (e) { /* sem storage: vale só nesta página */ }
        aplicar(novo);
      });
    });
  });

  window.addEventListener('storage', function (e) {
    if (e.key === CHAVE || e.key === null) aplicar(temaSalvo());
  });
  (function () {
    var atual = document.currentScript && document.currentScript.src;
    if (!atual) return;
    var head = document.head || document.documentElement;
    if (!document.querySelector('link[href$="css/extras.css"]')) {
      var css = document.createElement('link');
      css.rel = 'stylesheet';
      css.href = new URL('../css/extras.css', atual).href;
      head.appendChild(css);
    }
    if (!document.querySelector('script[src$="js/extras.js"]')) {
      var js = document.createElement('script');
      js.src = new URL('extras.js', atual).href;
      js.defer = true;
      head.appendChild(js);
    }
  })();
})();
