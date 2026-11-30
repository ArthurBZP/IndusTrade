<?php
// Industrade — Painel administrativo: funções compartilhadas.
require_once __DIR__ . "/../includes/sessao.php";
require_once __DIR__ . "/../includes/conexao.php";   // cria $pdo

const ADMIN_OCIOSO_MAX     = 7200;   // segundos sem uso até pedir login de novo
const ADMIN_TENTATIVAS_MAX = 5;      // falhas de login permitidas por IP...
const ADMIN_JANELA_MIN     = 15;     // ...dentro desta janela, em minutos
const ADMIN_POR_PAGINA     = 15;

// ---------------------------------------------------------------- formatação
function h($v) { return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8"); }
function moeda($v) { return "R$\u{00A0}" . number_format((float)$v, 2, ",", "."); }
function inteiro($v) { return number_format((int)$v, 0, ",", "."); }
function dataBr($d) { return $d ? date("d/m/Y", strtotime($d)) : "—"; }
function dataHoraBr($d) { return $d ? date("d/m/Y H:i", strtotime($d)) : "—"; }
function cnpjFmt($c) {
    return preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', (string)$c);
}
function mesCurto($ym) {   // "2026-11" -> "nov/26"
    $nomes = ["jan","fev","mar","abr","mai","jun","jul","ago","set","out","nov","dez"];
    $p = explode("-", $ym);
    return $nomes[(int)$p[1] - 1] . "/" . substr($p[0], 2);
}
function abreviar($v) {
    $v = (float)$v;
    if ($v >= 1000000) return number_format($v / 1000000, 1, ",", ".") . " mi";
    if ($v >= 1000)    return number_format($v / 1000, 0, ",", ".") . " mil";
    return number_format($v, 0, ",", ".");
}
function variacao($atual, $anterior) {
    $anterior = (float)$anterior;
    if ($anterior <= 0) return null;
    return (((float)$atual - $anterior) / $anterior) * 100;
}

// ------------------------------------------------------------------ banco
function consultar(PDO $pdo, $sql, array $params = []) {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}
function consultarUma(PDO $pdo, $sql, array $params = []) {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}
function consultarValor(PDO $pdo, $sql, array $params = []) {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

function garantirTabelasAdmin(PDO $pdo) {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS ADMINISTRADOR (
            id_admin       INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nome           VARCHAR(100) NOT NULL,
            email          VARCHAR(150) NOT NULL,
            senha          VARCHAR(255) NOT NULL,
            criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ultimo_acesso  DATETIME NULL,
            CONSTRAINT uq_admin_email UNIQUE (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS ADMIN_TENTATIVA (
            id_tentativa  INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ip            VARCHAR(45)  NOT NULL,
            email         VARCHAR(150) NULL,
            criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin_tentativa_ip (ip, criado_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

// ------------------------------------------------------------ sessão do admin
function adminCabecalhosSeguros() {
    if (headers_sent()) return;
    header("Cache-Control: no-store, max-age=0");
    header("X-Robots-Tag: noindex, nofollow");
    header("X-Frame-Options: DENY");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: same-origin");
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
         . "style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; "
         . "frame-ancestors 'none'; base-uri 'self'");
}

// Devolve o admin logado (array) ou null
function adminAtual(PDO $pdo) {
    static $cache = false;
    if ($cache !== false) return $cache;
    $cache = null;

    if (empty($_SESSION["admin_id"])) return null;
    if (time() - (int)($_SESSION["admin_ultimo"] ?? 0) > ADMIN_OCIOSO_MAX) {
        unset($_SESSION["admin_id"], $_SESSION["admin_ultimo"]);
        return null;
    }
    try {
        $a = consultarUma($pdo, "SELECT id_admin, nome, email FROM ADMINISTRADOR WHERE id_admin = ?",
                          [(int)$_SESSION["admin_id"]]);
    } catch (PDOException $e) {
        return null;
    }
    if (!$a) {
        unset($_SESSION["admin_id"], $_SESSION["admin_ultimo"]);
        return null;
    }
    $_SESSION["admin_ultimo"] = time();
    $cache = $a;
    return $a;
}

// Chame no topo de toda página protegida
function exigirAdmin(PDO $pdo) {
    adminCabecalhosSeguros();
    $a = adminAtual($pdo);
    if (!$a) {
        header("Location: login.php");
        exit;
    }
    return $a;
}

function adminFlash($tipo, $msg) { $_SESSION["admin_flash"] = [$tipo, $msg]; }

// Volta para a própria página (mantendo filtros/página da URL)
function adminRedirecionar($destino = null) {
    if ($destino === null) {
        $q = $_SERVER["QUERY_STRING"] ?? "";
        $destino = basename($_SERVER["SCRIPT_NAME"]) . ($q !== "" ? "?" . $q : "");
    }
    header("Location: " . $destino);
    exit;
}

// true se é um POST válido; token inválido volta com aviso
function adminRecebeuPost() {
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") return false;
    if (!csrf_valido()) {
        adminFlash("erro", "Sessão expirada. Atualize a página e tente de novo.");
        adminRedirecionar();
    }
    return true;
}

// ------------------------------------------------------------------- layout
function adminHead($titulo) {
    ?><!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo h($titulo); ?> | Industrade Admin</title>
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link rel="stylesheet" href="../assets/css/tema.css">
  <link rel="stylesheet" href="../assets/css/forms.css">
  <link rel="stylesheet" href="../assets/css/visual.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <script src="../assets/js/admin.js"></script>
</head>
<?php
}

function iconeAdmin($nome) {
    $icones = [
        "painel"   => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        "usuarios" => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.4c2.2.7 3.5 2.6 3.5 5.6"/>',
        "anuncios" => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>',
        "pedidos"  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        "conta"    => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
         . ($icones[$nome] ?? "") . '</svg>';
}

function adminTopo(array $admin, $titulo, $ativa, $sub = "") {
    $flash = $_SESSION["admin_flash"] ?? null;
    unset($_SESSION["admin_flash"]);
    $itens = [
        "painel"   => ["index.php",    "Visão geral"],
        "usuarios" => ["usuarios.php", "Usuários"],
        "anuncios" => ["anuncios.php", "Anúncios"],
        "pedidos"  => ["pedidos.php",  "Pedidos"],
        "conta"    => ["conta.php",    "Minha conta"],
    ];
    adminHead($titulo);
    ?>
<body class="admin">
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>

  <div class="adm-shell">
    <aside class="adm-lateral">
      <a class="adm-marca" href="index.php" aria-label="Industrade Admin — visão geral">
        <img src="../assets/img/Engrenagem no logo.png" width="34" height="34" alt="" aria-hidden="true">
        <span>Industrade <small>Admin</small></span>
      </a>

      <nav class="adm-nav" aria-label="Administração">
        <ul>
          <?php foreach ($itens as $chave => $item): ?>
          <li>
            <a href="<?php echo h($item[0]); ?>"<?php echo $chave === $ativa ? ' aria-current="page"' : ""; ?>>
              <?php echo iconeAdmin($chave); ?>
              <span><?php echo h($item[1]); ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <div class="adm-lateral-rodape">
        <button type="button" class="tema-toggle" data-tema-toggle aria-pressed="false">
          <svg class="icone-lua" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"></path></svg>
          <svg class="icone-sol" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
          <span class="tema-toggle-texto" data-tema-texto>Tema escuro</span>
        </button>
        <a class="adm-link-site" href="../paginas/index.php">Ver o site</a>
      </div>
    </aside>

    <div class="adm-corpo">
      <header class="adm-topo">
        <div>
          <h1><?php echo h($titulo); ?></h1>
          <?php if ($sub !== ""): ?><p class="adm-sub"><?php echo h($sub); ?></p><?php endif; ?>
        </div>
        <div class="adm-usuario">
          <span class="adm-usuario-nome"><?php echo h($admin["nome"]); ?></span>
          <form method="POST" action="logout.php">
            <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
            <button type="submit" class="btn btn-ghost btn-sm">Sair</button>
          </form>
        </div>
      </header>

      <main id="conteudo-principal" class="adm-main">
        <?php if ($flash): ?>
        <p class="adm-aviso adm-aviso-<?php echo $flash[0] === "ok" ? "ok" : "erro"; ?>" role="<?php echo $flash[0] === "ok" ? "status" : "alert"; ?>"><?php echo h($flash[1]); ?></p>
        <?php endif; ?>
<?php
}

function adminRodape() {
    ?>
      </main>
    </div>
  </div>
  <script src="../assets/js/admin-ui.js" defer></script>
</body>
</html>
<?php
}

// --------------------------------------------------------------- componentes
function badgeStatus($cond) {
    $mapa = [
        "ATIVO"     => ["Ativo", "ok"],
        "PAUSADO"   => ["Pausado", "neutro"],
        "VENDIDO"   => ["Vendido", "preto"],
        "REMOVIDO"  => ["Removido", "erro"],
        "CARRINHO"  => ["Carrinho", "neutro"],
        "REALIZADO" => ["Realizado", "amarelo"],
        "ENVIADO"   => ["Enviado", "preto"],
        "ENTREGUE"  => ["Entregue", "ok"],
        "CANCELADO" => ["Cancelado", "erro"],
    ];
    $m = $mapa[$cond] ?? [$cond, "neutro"];
    return '<span class="adm-badge adm-badge-' . $m[1] . '">' . h($m[0]) . '</span>';
}

function badgeVerificada($v) {
    return $v ? '<span class="adm-badge adm-badge-ok">Verificada</span>'
              : '<span class="adm-badge adm-badge-neutro">Não verificada</span>';
}

function adminPaginacao($pagina, $totalPaginas, array $params) {
    if ($totalPaginas <= 1) return "";
    $link = function ($p, $texto, $atual = false, $rotulo = "") use ($params) {
        $q = http_build_query(array_merge($params, ["pagina" => $p]));
        return '<a href="?' . h($q) . '"' . ($atual ? ' aria-current="page"' : "")
             . ($rotulo !== "" ? ' aria-label="' . h($rotulo) . '"' : "") . '>' . h($texto) . '</a>';
    };
    $html = '<nav class="adm-paginacao" aria-label="Paginação"><ul>';
    if ($pagina > 1) $html .= "<li>" . $link($pagina - 1, "‹ Anterior", false, "Página anterior") . "</li>";
    $ini = max(1, $pagina - 2);
    $fim = min($totalPaginas, $pagina + 2);
    for ($p = $ini; $p <= $fim; $p++) {
        $html .= "<li>" . $link($p, (string)$p, $p === $pagina, "Página " . $p) . "</li>";
    }
    if ($pagina < $totalPaginas) $html .= "<li>" . $link($pagina + 1, "Próxima ›", false, "Próxima página") . "</li>";
    return $html . "</ul></nav>";
}

// Lê a página atual (>=1) e calcula offset
function adminPagina($total, $porPagina = ADMIN_POR_PAGINA) {
    $totalPaginas = max(1, (int)ceil($total / $porPagina));
    $pagina = (int)($_GET["pagina"] ?? 1);
    if ($pagina < 1) $pagina = 1;
    if ($pagina > $totalPaginas) $pagina = $totalPaginas;
    return [$pagina, $totalPaginas, ($pagina - 1) * $porPagina];
}

// "%texto%" para LIKE, protegendo os curingas
function likeSeguro($texto) {
    return "%" . addcslashes($texto, "%_\\") . "%";
}

function svgBarras(array $rotulos, array $valores, $titulo, $dinheiro = false) {
    static $n = 0;
    $n++;
    $id = "graf" . $n;
    $qtd = count($valores);
    if ($qtd === 0) return '<p class="adm-vazio">Sem dados ainda.</p>';

    $L = 600; $A = 240; $mEsq = 12; $mDir = 12; $mTop = 26; $mBase = 30;
    $max = max($valores);
    if ($max <= 0) $max = 1;
    $areaL = $L - $mEsq - $mDir;
    $areaA = $A - $mTop - $mBase;
    $passo = $areaL / $qtd;
    $larg  = $passo * 0.62;

    $partes = [];
    foreach ($rotulos as $i => $r) {
        $partes[] = $r . ": " . ($dinheiro ? moeda($valores[$i]) : inteiro($valores[$i]));
    }

    $svg  = '<svg class="grafico" viewBox="0 0 ' . $L . " " . $A . '" role="img" aria-labelledby="' . $id . '-t ' . $id . '-d">';
    $svg .= '<title id="' . $id . '-t">' . h($titulo) . "</title>";
    $svg .= '<desc id="' . $id . '-d">' . h(implode("; ", $partes)) . "</desc>";

    for ($g = 0; $g <= 3; $g++) {
        $y = $mTop + $areaA - ($areaA * $g / 3);
        $svg .= '<line class="grade" x1="' . $mEsq . '" x2="' . ($L - $mDir) . '" y1="' . number_format($y, 2, ".", "") . '" y2="' . number_format($y, 2, ".", "") . '"/>';
    }

    foreach ($valores as $i => $v) {
        $alt = $areaA * ((float)$v / $max);
        $x   = $mEsq + $i * $passo + ($passo - $larg) / 2;
        $y   = $mTop + $areaA - $alt;
        $cx  = $x + $larg / 2;
        $svg .= '<rect class="barra" x="' . number_format($x, 2, ".", "") . '" y="' . number_format($y, 2, ".", "")
              . '" width="' . number_format($larg, 2, ".", "") . '" height="' . number_format(max($alt, 0), 2, ".", "") . '" rx="3"/>';
        if ((float)$v > 0) {
            $svg .= '<text class="valor" x="' . number_format($cx, 2, ".", "") . '" y="' . number_format($y - 6, 2, ".", "") . '" text-anchor="middle">'
                  . h(abreviar($v)) . "</text>";
        }
        $svg .= '<text class="rotulo-x" x="' . number_format($cx, 2, ".", "") . '" y="' . ($A - 10) . '" text-anchor="middle">' . h($rotulos[$i]) . "</text>";
    }
    return $svg . "</svg>";
}

function svgRosca(array $fatias, $titulo, $centro = "") {
    static $n = 0;
    $n++;
    $id = "rosca" . $n;
    $total = 0;
    foreach ($fatias as $f) $total += (float)$f["valor"];
    if ($total <= 0) return '<p class="adm-vazio">Sem dados ainda.</p>';

    $partes = [];
    foreach ($fatias as $f) $partes[] = $f["rotulo"] . ": " . inteiro($f["valor"]);

    $svg  = '<svg class="rosca" viewBox="0 0 42 42" role="img" aria-labelledby="' . $id . '-t ' . $id . '-d">';
    $svg .= '<title id="' . $id . '-t">' . h($titulo) . "</title>";
    $svg .= '<desc id="' . $id . '-d">' . h(implode("; ", $partes)) . "</desc>";
    $svg .= '<circle class="rosca-fundo" cx="21" cy="21" r="15.9155"/>';
    $deslocamento = 25;   // começa no topo
    foreach ($fatias as $f) {
        $pct = (float)$f["valor"] / $total * 100;
        if ($pct <= 0) continue;
        $svg .= '<circle class="fatia fatia-' . h($f["classe"]) . '" cx="21" cy="21" r="15.9155"'
              . ' stroke-dasharray="' . number_format($pct, 3, ".", "") . " " . number_format(100 - $pct, 3, ".", "") . '"'
              . ' stroke-dashoffset="' . number_format($deslocamento, 3, ".", "") . '"/>';
        $deslocamento -= $pct;
    }
    if ($centro !== "") {
        $svg .= '<text class="rosca-centro" x="21" y="22.5" text-anchor="middle">' . h($centro) . "</text>";
    }
    $svg .= "</svg>";

    $leg = '<ul class="legenda">';
    foreach ($fatias as $f) {
        $pct = (float)$f["valor"] / $total * 100;
        $leg .= '<li><span class="legenda-cor fatia-' . h($f["classe"]) . '" aria-hidden="true"></span>'
              . '<span class="legenda-nome">' . h($f["rotulo"]) . "</span>"
              . '<span class="legenda-valor">' . inteiro($f["valor"]) . ' <small>(' . number_format($pct, 0, ",", ".") . "%)</small></span></li>";
    }
    $leg .= "</ul>";

    return '<div class="rosca-bloco">' . $svg . $leg . "</div>";
}

function barrasHorizontais(array $itens) {
    if (!$itens) return '<p class="adm-vazio">Sem dados ainda.</p>';
    $max = 0;
    foreach ($itens as $i) $max = max($max, (float)$i["valor"]);
    if ($max <= 0) $max = 1;
    $html = '<ul class="hbarras">';
    foreach ($itens as $i) {
        $p = number_format(((float)$i["valor"] / $max) * 100, 1, ".", "");
        $html .= '<li><div class="hbarra-topo"><span>' . h($i["rotulo"]) . '</span><strong>' . h($i["texto"]) . "</strong></div>"
               . '<div class="hbarra-trilho"><div class="hbarra-preenchimento" style="width:' . $p . '%"></div></div></li>';
    }
    return $html . "</ul>";
}
