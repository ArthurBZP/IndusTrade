<?php
// Login do administrador. Endereço: /admin/login.php (não há link para ele no site).
require_once __DIR__ . "/_lib.php";
adminCabecalhosSeguros();

$erro = "";
$emailDigitado = "";
$ip = $_SERVER["REMOTE_ADDR"] ?? "0.0.0.0";

// Já está logado? Vai direto para o painel.
if (adminAtual($pdo)) {
    header("Location: index.php");
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    $emailDigitado = trim((string)($_POST["email"] ?? ""));
    $senha = (string)($_POST["senha"] ?? "");

    try {
        // Limpa tentativas antigas e confere se este IP está bloqueado
        $pdo->prepare("DELETE FROM ADMIN_TENTATIVA WHERE criado_em < DATE_SUB(NOW(), INTERVAL 1 DAY)")->execute();
        $falhas = (int)consultarValor($pdo,
            "SELECT COUNT(*) FROM ADMIN_TENTATIVA WHERE ip = ? AND criado_em > DATE_SUB(NOW(), INTERVAL " . ADMIN_JANELA_MIN . " MINUTE)",
            [$ip]);

        if (!csrf_valido()) {
            $erro = "Sessão expirada. Atualize a página e tente de novo.";
        } elseif ($falhas >= ADMIN_TENTATIVAS_MAX) {
            $erro = "Muitas tentativas. Aguarde " . ADMIN_JANELA_MIN . " minutos e tente novamente.";
        } else {
            $admin = consultarUma($pdo, "SELECT id_admin, nome, senha FROM ADMINISTRADOR WHERE email = ?", [$emailDigitado]);

            $hash = $admin ? $admin["senha"] : password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
            $ok = password_verify($senha, $hash) && $admin;

            if ($ok) {
                session_regenerate_id(true);
                $_SESSION["admin_id"] = (int)$admin["id_admin"];
                $_SESSION["admin_ultimo"] = time();
                $pdo->prepare("DELETE FROM ADMIN_TENTATIVA WHERE ip = ?")->execute([$ip]);
                if (password_needs_rehash($admin["senha"], PASSWORD_DEFAULT)) {
                    $pdo->prepare("UPDATE ADMINISTRADOR SET senha = ? WHERE id_admin = ?")
                        ->execute([password_hash($senha, PASSWORD_DEFAULT), $admin["id_admin"]]);
                }
                $pdo->prepare("UPDATE ADMINISTRADOR SET ultimo_acesso = NOW() WHERE id_admin = ?")
                    ->execute([$admin["id_admin"]]);
                header("Location: index.php");
                exit;
            }

            $pdo->prepare("INSERT INTO ADMIN_TENTATIVA (ip, email) VALUES (?, ?)")
                ->execute([$ip, mb_substr($emailDigitado, 0, 150)]);
            $erro = "E-mail ou senha incorretos.";
        }
    } catch (PDOException $e) {
        $erro = "O painel ainda não foi instalado. Abra admin/instalar.php neste computador ou rode o arquivo banco/ddl/02_admin_tabelas.sql e banco/dml/03_admin_primeiro_administrador.sql.";
    }
}

adminHead("Entrar");
?>
<body class="admin admin-login">
  <main class="login-pagina" id="conteudo-principal">
    <div class="login-cartao">
      <a class="adm-marca" href="../paginas/index.php" aria-label="Voltar ao site Industrade">
        <img src="../assets/img/Engrenagem no logo.png" width="40" height="40" alt="" aria-hidden="true">
        <span>Industrade <small>Admin</small></span>
      </a>

      <h1>Acesso restrito</h1>
      <p class="adm-sub">Área exclusiva para administradores da plataforma.</p>

      <form method="POST" action="login.php" novalidate>
        <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">

        <?php if ($erro !== ""): ?>
        <p class="adm-aviso adm-aviso-erro" role="alert"><?php echo h($erro); ?></p>
        <?php endif; ?>

        <div class="campo">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" required autocomplete="username" autofocus value="<?php echo h($emailDigitado); ?>">
        </div>
        <div class="campo">
          <label for="senha">Senha</label>
          <input type="password" id="senha" name="senha" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn btn-primary btn-lg login-botao">Entrar no painel</button>
      </form>

      <p class="texto-apoio"><a href="../paginas/index.php">← Voltar ao site</a></p>
    </div>
  </main>
  <script src="../assets/js/admin-ui.js" defer></script>
</body>
</html>
