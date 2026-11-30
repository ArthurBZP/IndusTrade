<?php // Rodapé das páginas institucionais. ?>
      <div class="inst-cta">
        <a class="btn btn-primary" href="../paginas/anuncios.php">Ver anúncios</a>
        <a class="btn btn-ghost" href="../paginas/index.php" style="border-color:var(--cor-preto)">Voltar ao início</a>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="footer-inner">

      <div class="footer-coluna">
        <p class="footer-logo">Industrade</p>
        <p>Marketplace B2B para maquinário industrial usado.</p>
      </div>

      <nav class="footer-coluna" aria-label="Links úteis">
        <h3>Links úteis</h3>
        <ul>
          <li><a href="../institucional/sobre.php">Sobre nós</a></li>
          <li><a href="../institucional/ajuda.php">Central de ajuda</a></li>
          <li><a href="../institucional/frete.php">Políticas de frete e logística</a></li>
        </ul>
      </nav>

      <nav class="footer-coluna" aria-label="Termos legais">
        <h3>Termos legais</h3>
        <ul>
          <li><a href="../institucional/termos.php">Termos de uso</a></li>
          <li><a href="../institucional/privacidade.php">Política de privacidade</a></li>
          <li><a href="../institucional/regras-troca.php">Regras de troca</a></li>
        </ul>
      </nav>

      <div class="footer-coluna">
        <h3>Contato</h3>
        <address>
          <a href="mailto:contato@industrade.com.br">contato@industrade.com.br</a><br>
          <a href="tel:+551140028922">(11) 4002-8922</a>
        </address>
        <ul class="redes-sociais">
          <li><a href="https://instagram.com" aria-label="Industrade no Instagram">Instagram</a></li>
          <li><a href="https://linkedin.com" aria-label="Industrade no LinkedIn">LinkedIn</a></li>
        </ul>
      </div>

    </div>
    <p class="copyright">© 2026 Industrade. Todos os direitos reservados.</p>
  </footer>

  <script>
    // Fecha o menu mobile ao clicar em um link de navegação
    document.querySelectorAll('.primary-nav a').forEach(function (link) {
      link.addEventListener('click', function () {
        document.getElementById('menu-toggle').checked = false;
      });
    });
  </script>
</body>
</html>
