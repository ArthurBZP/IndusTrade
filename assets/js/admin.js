/* Industrade Admin — admin.js: aplica o tema claro/escuro no painel. */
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
      btn.setAttribute('aria-pressed', tema === 'dark' ? 'true' : 'false');
      var texto = btn.querySelector('[data-tema-texto]');
      if (texto) texto.textContent = destino;
    });
  }

  aplicar(temaSalvo());

  document.addEventListener('DOMContentLoaded', function () {
    aplicar(temaSalvo());
  });

  // Um único ouvinte para qualquer botão de tema
  document.addEventListener('click', function (evento) {
    var botao = evento.target.closest('[data-tema-toggle]');
    if (!botao) return;
    var novo = raiz.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem(CHAVE, novo); } catch (e) { /* vale só nesta página */ }
    aplicar(novo);
  });

  window.addEventListener('storage', function (e) {
    if (e.key === CHAVE || e.key === null) aplicar(temaSalvo());
  });
})();
