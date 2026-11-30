<?php
// Instalação do painel: cria as tabelas e o PRIMEIRO administrador.
require_once __DIR__ . "/_lib.php";
adminCabecalhosSeguros();

$ip = $_SERVER["REMOTE_ADDR"] ?? "";
$local = in_array($ip, ["127.0.0.1", "::1"], true);

$bloqueio = "";
$erro = "";
$feito = false;
$dados = ["nome" => "", "email" => ""];

if (!$local) {
    http_response_code(403);
    $bloqueio = "Por segurança, a instalação só pode ser feita abrindo o site neste mesmo computador (localhost). Em um servidor online, use o arquivo banco/ddl/02_admin_tabelas.sql e banco/dml/03_admin_primeiro_administrador.sql.";
} else {
    try {
        garantirTabelasAdmin($pdo);
        if ((int)consultarValor($pdo, "SELECT COUNT(*) FROM ADMINISTRADOR") > 0) {
            http_response_code(403);
            $bloqueio = "O painel já foi instalado. Por segurança, apague o arquivo admin/instalar.php.";
        }
    } catch (PDOException $e) {
        $bloqueio = "Não foi possível acessar o banco de dados. Confira o arquivo conexao.php.";
    }
}

if ($bloqueio === "" && ($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    $dados["nome"]  = trim((string)($_POST["nome"] ?? ""));
    $dados["email"] = trim((string)($_POST["email"] ?? ""));
    $senha  = (string)($_POST["senha"] ?? "");
    $senha2 = (string)($_POST["senha2"] ?? "");

    if (!csrf_valido())                                        $erro = "Sessão expirada. Atualize a página.";
    elseif ($dados["nome"] === "")                             $erro = "Informe o nome do administrador.";
    elseif (!filter_var($dados["email"], FILTER_VALIDATE_EMAIL)) $erro = "Informe um e-mail válido.";
    elseif (mb_strlen($senha) < 10)                            $erro = "A senha precisa ter pelo menos 10 caracteres.";
    elseif ($senha !== $senha2)                                $erro = "As senhas não conferem.";
    else {
        try {
            $pdo->prepare("INSERT INTO ADMINISTRADOR (nome, email, senha) VALUES (?, ?, ?)")
                ->execute([$dados["nome"], $dados["email"], password_hash($senha, PASSWORD_DEFAULT)]);
            $feito = true;
        } catch (PDOException $e) {
            $erro = "Não foi possível criar o administrador. Tente novamente.";
        }
    }
}

adminHead("Instalar painel");
?>
<body class="admin admin-login">
  <main class="login-pagina" id="conteudo-principal">
    <div class="login-cartao">
      <a class="adm-marca" href="../paginas/index.php">
        <img src="../assets/img/Engrenagem no logo.png" width="40" height="40" alt="" aria-hidden="true">
        <span>Industrade <small>Admin</small></span>
      </a>
      <h1>Instalar o painel</h1>

      <?php if ($bloqueio !== ""): ?>
        <p class="adm-aviso adm-aviso-erro" role="alert"><?php echo h($bloqueio); ?></p>
        <p class="texto-apoio"><a href="login.php">Ir para o login</a></p>

      <?php elseif ($feito): ?>
        <p class="adm-aviso adm-aviso-ok" role="status">Administrador criado com sucesso.</p>
        <p class="adm-sub">Agora <strong>apague o arquivo <code>admin/instalar.php</code></strong> e entre no painel.</p>
        <a class="btn btn-primary btn-lg login-botao" href="login.php">Ir para o login</a>

      <?php else: ?>
        <p class="adm-sub">Crie o primeiro administrador. Esta página só funciona neste computador e só uma vez.</p>
        <form method="POST" action="instalar.php" novalidate>
          <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
          <?php if ($erro !== ""): ?><p class="adm-aviso adm-aviso-erro" role="alert"><?php echo h($erro); ?></p><?php endif; ?>
          <div class="campo">
            <label for="nome">Nome</label>
            <input type="text" id="nome" name="nome" required maxlength="100" autocomplete="name" value="<?php echo h($dados["nome"]); ?>">
          </div>
          <div class="campo">
            <label for="email">E-mail de acesso</label>
            <input type="email" id="email" name="email" required maxlength="150" autocomplete="username" value="<?php echo h($dados["email"]); ?>">
          </div>
          <div class="campo">
            <label for="senha">Senha <span class="opcional">(mínimo 10 caracteres)</span></label>
            <input type="password" id="senha" name="senha" required minlength="10" autocomplete="new-password">
          </div>
          <div class="campo">
            <label for="senha2">Repita a senha</label>
            <input type="password" id="senha2" name="senha2" required minlength="10" autocomplete="new-password">
          </div>
          <button type="submit" class="btn btn-primary btn-lg login-botao">Criar administrador</button>
        </form>
      <?php endif; ?>
    </div>
  </main>
  <script src="../assets/js/admin-ui.js" defer></script>
</body>
</html>
