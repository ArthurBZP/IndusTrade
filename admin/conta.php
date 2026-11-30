<?php
// Conta do administrador: alterar nome e senha.
require_once __DIR__ . "/_lib.php";
$admin = exigirAdmin($pdo);

if (adminRecebeuPost()) {
    $acao = (string)($_POST["acao"] ?? "");

    if ($acao === "nome") {
        $nome = trim((string)($_POST["nome"] ?? ""));
        if ($nome === "" || mb_strlen($nome) > 100) {
            adminFlash("erro", "Informe um nome de até 100 caracteres.");
        } else {
            try {
                $pdo->prepare("UPDATE ADMINISTRADOR SET nome = ? WHERE id_admin = ?")->execute([$nome, $admin["id_admin"]]);
                adminFlash("ok", "Nome atualizado.");
            } catch (PDOException $e) {
                adminFlash("erro", "Não foi possível atualizar o nome.");
            }
        }
    } elseif ($acao === "senha") {
        $atual = (string)($_POST["senha_atual"] ?? "");
        $nova  = (string)($_POST["senha_nova"] ?? "");
        $conf  = (string)($_POST["senha_conf"] ?? "");
        try {
            $hash = consultarValor($pdo, "SELECT senha FROM ADMINISTRADOR WHERE id_admin = ?", [$admin["id_admin"]]);
            if (!$hash || !password_verify($atual, $hash)) {
                adminFlash("erro", "A senha atual está incorreta.");
            } elseif (mb_strlen($nova) < 10) {
                adminFlash("erro", "A nova senha precisa ter pelo menos 10 caracteres.");
            } elseif ($nova !== $conf) {
                adminFlash("erro", "A confirmação não confere com a nova senha.");
            } elseif ($nova === $atual) {
                adminFlash("erro", "A nova senha precisa ser diferente da atual.");
            } else {
                $pdo->prepare("UPDATE ADMINISTRADOR SET senha = ? WHERE id_admin = ?")
                    ->execute([password_hash($nova, PASSWORD_DEFAULT), $admin["id_admin"]]);
                session_regenerate_id(true);
                adminFlash("ok", "Senha alterada com sucesso.");
            }
        } catch (PDOException $e) {
            adminFlash("erro", "Não foi possível alterar a senha.");
        }
    }
    adminRedirecionar();
}

adminTopo($admin, "Minha conta", "conta", "Dados de acesso ao painel.");
?>
        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-nome">
            <h2 id="t-nome">Dados do administrador</h2>
            <form method="POST" action="conta.php" class="adm-form">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="acao" value="nome">
              <div class="campo">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" required maxlength="100" autocomplete="name" value="<?php echo h($admin["nome"]); ?>">
              </div>
              <div class="campo">
                <label for="email">E-mail de acesso</label>
                <input type="email" id="email" value="<?php echo h($admin["email"]); ?>" disabled>
                <span class="campo-dica">Para trocar o e-mail, altere a tabela ADMINISTRADOR no banco de dados.</span>
              </div>
              <div class="acoes-form"><button type="submit" class="btn btn-primary">Salvar nome</button></div>
            </form>
          </section>

          <section class="adm-card" aria-labelledby="t-senha">
            <h2 id="t-senha">Alterar senha</h2>
            <form method="POST" action="conta.php" class="adm-form">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="acao" value="senha">
              <div class="campo">
                <label for="senha_atual">Senha atual</label>
                <input type="password" id="senha_atual" name="senha_atual" required autocomplete="current-password">
              </div>
              <div class="campo">
                <label for="senha_nova">Nova senha <span class="opcional">(mínimo 10 caracteres)</span></label>
                <input type="password" id="senha_nova" name="senha_nova" required minlength="10" autocomplete="new-password">
              </div>
              <div class="campo">
                <label for="senha_conf">Repita a nova senha</label>
                <input type="password" id="senha_conf" name="senha_conf" required minlength="10" autocomplete="new-password">
              </div>
              <div class="acoes-form"><button type="submit" class="btn btn-primary">Alterar senha</button></div>
            </form>
          </section>
        </div>
<?php adminRodape(); ?>
