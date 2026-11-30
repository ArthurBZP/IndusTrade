<?php
// Formulário de login por CNPJ e senha (envia para acoes/login_process.php).
require_once __DIR__ . "/../includes/sessao.php";
if (isset($_SESSION["id"])) { header("Location: perfil.php"); exit; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar | Industrade</title>
  <meta name="description" content="Acesse sua conta na Industrade com CNPJ e senha.">
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link rel="stylesheet" href="../assets/css/header.css">
  <link rel="stylesheet" href="../assets/css/mobile.css">
  <link rel="stylesheet" href="../assets/css/tema.css">
  <script src="../assets/js/tema.js"></script>
  <link rel="stylesheet" href="../assets/css/forms.css">
  <link rel="stylesheet" href="../assets/css/visual.css">
  <script src="../assets/js/visual.js" defer></script>
</head>
<body>

  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>

  <header class="site-header">
    <div class="header-inner">

      <a class="logo" href="index.php" aria-label="Industrade — página inicial">
        <img class="logo-mark" src="../assets/img/Engrenagem no logo.png" width="36" height="36" alt="" aria-hidden="true">
        <span class="logo-text">Industrade</span>
      </a>

      <input type="checkbox" id="menu-toggle" class="menu-toggle-input">
      <label for="menu-toggle" class="menu-toggle-label" aria-hidden="false">
        <span class="visually-hidden">Abrir menu de navegação</span>
        <span class="menu-icon"></span>
      </label>

      <nav class="primary-nav" aria-label="Navegação principal">
        <?php include __DIR__ . "/../includes/nav_cta.php"; ?>
      </nav>

    </div>
  </header>

  <main id="conteudo-principal" class="pagina-interna">
    <div class="section-inner">
      <form class="card-form card-estreito" action="../acoes/login_process.php" method="POST" aria-labelledby="login-titulo">
        <h1 id="login-titulo" class="pagina-titulo">Entrar</h1>
        <p class="pagina-sub">Acesse sua conta com o CNPJ da sua empresa.</p>
        <?php if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'ok'): ?>
          <p role="status" style="color:#1e8449;margin-bottom:var(--space-sm)">
            Conta criada com sucesso! Entre com seu CNPJ e senha.
          </p>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
          <p role="alert" style="color:#c0392b;margin-bottom:var(--space-sm)">
            <?php echo $_GET['error'] === 'invalid_credentials' ? 'CNPJ ou senha incorretos.' : 'Erro no servidor. Tente novamente.'; ?>
          </p>
        <?php endif; ?>
        <div class="grade-campos" style="grid-template-columns:1fr">
          <div class="campo ">
            <label for="cnpj">CNPJ</label>
            <input type="text" id="cnpj" name="cnpj" required data-mask="cnpj" placeholder="00.000.000/0000-00" inputmode="numeric">
          </div>
          <div class="campo ">
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required autocomplete="current-password">
          </div>
        </div>
        <a href="esqueci-senha.php" class="link-discreto" style="display:inline-block;margin-top:var(--space-sm)">Esqueceu sua senha?</a>
        <div class="acoes-form">
          <button type="submit" class="btn btn-primary btn-lg" style="width:100%">Entrar</button>
        </div>
        <p class="texto-apoio">Ainda não tem conta? <a href="cadastro.php">Criar conta</a></p>
      </form>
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
          <li><a href="/sobre">Sobre nós</a></li>
          <li><a href="/ajuda">Central de ajuda</a></li>
          <li><a href="/frete">Políticas de frete e logística</a></li>
        </ul>
      </nav>

      <nav class="footer-coluna" aria-label="Termos legais">
        <h3>Termos legais</h3>
        <ul>
          <li><a href="/termos">Termos de uso</a></li>
          <li><a href="/privacidade">Política de privacidade</a></li>
          <li><a href="/regras-troca">Regras de troca</a></li>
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
  <script src="../assets/js/forms.js"></script>

</body>
</html>
