/* Industrade Admin — admin-ui.js: Pede confirmação antes de ações sensíveis. */
(function () {
  'use strict';

  document.addEventListener('submit', function (evento) {
    var enviador = evento.submitter;
    var pergunta = enviador && enviador.getAttribute('data-confirmar');
    if (pergunta && !window.confirm(pergunta)) {
      evento.preventDefault();
    }
  });
})();
