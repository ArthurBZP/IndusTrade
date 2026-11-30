<?php
// Cabeçalho das páginas institucionais (sobre, ajuda, frete, termos, privacidade, regras de troca).
require_once __DIR__ . "/sessao.php";
function inst_e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }

$instPaginas = [
    "sobre"        => ["../institucional/sobre.php",        "Sobre nós"],
    "ajuda"        => ["../institucional/ajuda.php",        "Central de ajuda"],
    "frete"        => ["../institucional/frete.php",        "Frete e logística"],
    "termos"       => ["../institucional/termos.php",       "Termos de uso"],
    "privacidade"  => ["../institucional/privacidade.php",  "Privacidade"],
    "regras-troca" => ["../institucional/regras-troca.php", "Regras de troca"],
];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo inst_e($inst["titulo"]); ?> | Industrade</title>
  <meta name="description" content="<?php echo inst_e($inst["descricao"]); ?>">
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link rel="stylesheet" href="../assets/css/header.css">
  <link rel="stylesheet" href="../assets/css/mobile.css">
  <link rel="stylesheet" href="../assets/css/tema.css">
  <script src="../assets/js/tema.js"></script>
  <link rel="stylesheet" href="../assets/css/forms.css">
  <link rel="stylesheet" href="../assets/css/extras.css">
  <link rel="stylesheet" href="../assets/css/visual.css">
  <script src="../assets/js/visual.js" defer></script>
</head>
<body>

  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>

  <header class="site-header">
    <div class="header-inner">

      <a class="logo" href="../paginas/index.php" aria-label="Industrade — página inicial">
        <img class="logo-mark" src="../assets/img/Engrenagem no logo.png" width="36" height="36" alt="" aria-hidden="true">
        <span class="logo-text">Industrade</span>
      </a>

      <input type="checkbox" id="menu-toggle" class="menu-toggle-input">
      <label for="menu-toggle" class="menu-toggle-label" aria-hidden="false">
        <span class="visually-hidden">Abrir menu de navegação</span>
        <span class="menu-icon"></span>
      </label>

      <nav class="primary-nav" aria-label="Navegação principal">
        <?php include __DIR__ . "/nav_cta.php"; ?>
      </nav>

    </div>
  </header>

  <main id="conteudo-principal" class="pagina-interna">
    <div class="section-inner">
      <div class="inst-topo">
        <span class="inst-selo"><?php echo inst_e($inst["selo"]); ?></span>
        <h1 class="pagina-titulo"><?php echo inst_e($inst["titulo"]); ?></h1>
        <p class="inst-intro"><?php echo inst_e($inst["intro"]); ?></p>
      </div>

      <nav aria-label="Páginas institucionais">
        <ul class="inst-nav">
          <?php foreach ($instPaginas as $chave => $p): ?>
          <li><a href="<?php echo inst_e($p[0]); ?>"<?php echo $chave === $inst["chave"] ? ' aria-current="page"' : ""; ?>><?php echo inst_e($p[1]); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
