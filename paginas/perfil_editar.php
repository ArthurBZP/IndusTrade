<?php
// Edição dos dados da empresa logada e troca de senha.
include(__DIR__ . "/../includes/protect.php");
require_once __DIR__ . "/../includes/conexao.php";

function h($v) { return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8"); }

$cnpj = preg_replace('/\D/', '', (string)$_SESSION["id"]);

$ufs = ["AC","AL","AP","AM","BA","CE","DF","ES","GO","MA","MT","MS","MG","PA","PB",
        "PR","PE","PI","RJ","RN","RS","RO","RR","SC","SP","SE","TO"];

$errosDados = [
    "campos_obrigatorios" => "Preencha todos os campos obrigatórios.",
    "email_invalido"      => "E-mail inválido.",
    "telefone_invalido"   => "Telefone inválido.",
    "cep_invalido"        => "CEP inválido: informe os 8 dígitos.",
    "uf_invalida"         => "Selecione uma UF válida.",
    "email_existente"     => "Este e-mail já está em uso por outra empresa.",
    "csrf"                => "Sessão expirada. Atualize a página e tente novamente.",
    "server_error"        => "Não foi possível salvar. Tente novamente.",
];
$errosSenha = [
    "senha_atual_errada" => "A senha atual está incorreta.",
    "senha_curta"        => "A nova senha precisa ter pelo menos 8 caracteres.",
    "senha_diferente"    => "A confirmação não confere com a nova senha.",
    "senha_igual"        => "A nova senha precisa ser diferente da atual.",
    "senha_csrf"         => "Sessão expirada. Atualize a página e tente novamente.",
    "senha_erro"         => "Não foi possível alterar a senha. Tente novamente.",
];

// Volta para o formulário mantendo o que foi digitado
function voltarDados($erro) {
    $_SESSION["perfil_dados"] = $_POST;
    header("Location: perfil_editar.php?error=" . $erro);
    exit;
}
function voltarSenha($erro) {
    header("Location: perfil_editar.php?error=" . $erro . "#senha");
    exit;
}

// ============================================================ SALVAR (POST)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";

    // ---------------------------------------------------------- dados da empresa
    if ($acao === "dados") {
        if (!csrf_valido()) voltarDados("csrf");

        $razao       = trim($_POST["razao"] ?? "");
        $fantasia    = trim($_POST["fantasia"] ?? "");
        $email       = trim($_POST["email"] ?? "");
        $telefone    = trim($_POST["telefone"] ?? "");
        $responsavel = trim($_POST["responsavel"] ?? "");
        $responsavel = $responsavel === "" ? null : $responsavel;

        $cepNum      = preg_replace('/\D/', '', $_POST["cep"] ?? "");
        $cep         = substr($cepNum, 0, 5) . "-" . substr($cepNum, 5);
        $logradouro  = trim($_POST["logradouro"] ?? "");
        $numero      = trim($_POST["numero"] ?? "");
        $complemento = trim($_POST["complemento"] ?? "");
        $complemento = $complemento === "" ? null : $complemento;
        $bairro      = trim($_POST["bairro"] ?? "");
        $cidade      = trim($_POST["cidade"] ?? "");
        $uf          = strtoupper(trim($_POST["uf"] ?? ""));

        // Mesmos limites das colunas do banco
        if ($razao === "" || $fantasia === "" || $logradouro === "" || $numero === ""
            || $bairro === "" || $cidade === ""
            || mb_strlen($razao) > 150 || mb_strlen($fantasia) > 150 || mb_strlen($email) > 150
            || mb_strlen($logradouro) > 100 || mb_strlen($numero) > 10 || mb_strlen($bairro) > 80
            || mb_strlen($cidade) > 80 || mb_strlen((string)$complemento) > 60
            || mb_strlen((string)$responsavel) > 100)           voltarDados("campos_obrigatorios");
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))          voltarDados("email_invalido");
        if (strlen(preg_replace('/\D/', '', $telefone)) < 10 || mb_strlen($telefone) > 20) voltarDados("telefone_invalido");
        if (strlen($cepNum) !== 8)                               voltarDados("cep_invalido");
        if (!in_array($uf, $ufs, true))                          voltarDados("uf_invalida");

        $msgFinal = "dados_ok";
        try {
            $stmt = $pdo->prepare("SELECT cnpj FROM EMPRESA WHERE email = ? AND cnpj <> ?");
            $stmt->execute([$email, $cnpj]);
            if ($stmt->fetch()) voltarDados("email_existente");

            $pdo->beginTransaction();

            // Trava a linha da empresa enquanto salva
            $stmt = $pdo->prepare("SELECT razao_social, verificada, id_endereco_fk FROM EMPRESA WHERE cnpj = ? FOR UPDATE");
            $stmt->execute([$cnpj]);
            $atual = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$atual) {
                $pdo->rollBack();
                header("Location: ../acoes/logout.php");
                exit;
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM EMPRESA WHERE id_endereco_fk = ?");
            $stmt->execute([$atual["id_endereco_fk"]]);
            if ((int)$stmt->fetchColumn() > 1) {
                $pdo->prepare(
                    "INSERT INTO ENDERECO (cep, logradouro, numero, complemento, bairro, cidade, uf)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                )->execute([$cep, $logradouro, $numero, $complemento, $bairro, $cidade, $uf]);
                $idEndereco = (int)$pdo->lastInsertId();
            } else {
                $pdo->prepare(
                    "UPDATE ENDERECO SET cep = ?, logradouro = ?, numero = ?, complemento = ?,
                                         bairro = ?, cidade = ?, uf = ?
                      WHERE id_endereco = ?"
                )->execute([$cep, $logradouro, $numero, $complemento, $bairro, $cidade, $uf, $atual["id_endereco_fk"]]);
                $idEndereco = (int)$atual["id_endereco_fk"];
            }

            $verificada = (int)$atual["verificada"];
            if ($verificada === 1 && mb_strtolower(trim($atual["razao_social"])) !== mb_strtolower($razao)) {
                $verificada = 0;
                $msgFinal = "dados_ok_reverificar";
            }

            $pdo->prepare(
                "UPDATE EMPRESA SET razao_social = ?, nome_fantasia = ?, email = ?, telefone = ?,
                                    nome_responsavel = ?, verificada = ?, id_endereco_fk = ?
                  WHERE cnpj = ?"
            )->execute([$razao, $fantasia, $email, $telefone, $responsavel, $verificada, $idEndereco, $cnpj]);

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $codigoMySQL = $e->errorInfo[1] ?? 0;
            voltarDados($codigoMySQL == 1062 ? "email_existente" : "server_error");
        }

        $_SESSION["nome"] = $fantasia;           // o nome no menu acompanha a mudança
        unset($_SESSION["perfil_dados"]);
        header("Location: perfil.php?msg=" . $msgFinal);
        exit;
    }

    // ------------------------------------------------------------------- senha
    if ($acao === "senha") {
        if (!csrf_valido()) voltarSenha("senha_csrf");

        $atualDigitada = (string)($_POST["senha_atual"] ?? "");
        $nova          = (string)($_POST["senha_nova"] ?? "");
        $confirma      = (string)($_POST["senha_confirma"] ?? "");

        try {
            $stmt = $pdo->prepare("SELECT senha FROM EMPRESA WHERE cnpj = ?");
            $stmt->execute([$cnpj]);
            $hash = $stmt->fetchColumn();

            if (!$hash || !password_verify($atualDigitada, $hash)) voltarSenha("senha_atual_errada");
            if (mb_strlen($nova) < 8)                              voltarSenha("senha_curta");
            if ($nova !== $confirma)                               voltarSenha("senha_diferente");
            if ($nova === $atualDigitada)                          voltarSenha("senha_igual");

            $pdo->prepare("UPDATE EMPRESA SET senha = ? WHERE cnpj = ?")
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $cnpj]);
        } catch (PDOException $e) {
            voltarSenha("senha_erro");
        }

        session_regenerate_id(true);
        header("Location: perfil.php?msg=senha_ok");
        exit;
    }

    header("Location: perfil_editar.php");
    exit;
}

// ============================================================== EXIBIR (GET)
try {
    $stmt = $pdo->prepare(
        "SELECT e.cnpj, e.razao_social, e.nome_fantasia, e.email, e.telefone, e.nome_responsavel, e.verificada,
                en.cep, en.logradouro, en.numero, en.complemento, en.bairro, en.cidade, en.uf
           FROM EMPRESA e
           JOIN ENDERECO en ON en.id_endereco = e.id_endereco_fk
          WHERE e.cnpj = ?"
    );
    $stmt->execute([$cnpj]);
    $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro ao carregar os dados.");
}
if (!$empresa) {
    header("Location: ../acoes/logout.php");
    exit;
}

$digitado = $_SESSION["perfil_dados"] ?? null;
unset($_SESSION["perfil_dados"]);
$valores = [
    "razao"       => $empresa["razao_social"],
    "fantasia"    => $empresa["nome_fantasia"],
    "email"       => $empresa["email"],
    "telefone"    => $empresa["telefone"],
    "responsavel" => $empresa["nome_responsavel"],
    "cep"         => $empresa["cep"],
    "logradouro"  => $empresa["logradouro"],
    "numero"      => $empresa["numero"],
    "complemento" => $empresa["complemento"],
    "bairro"      => $empresa["bairro"],
    "cidade"      => $empresa["cidade"],
    "uf"          => $empresa["uf"],
];
if (is_array($digitado)) {
    foreach ($valores as $campo => $_) {
        if (isset($digitado[$campo])) $valores[$campo] = $digitado[$campo];
    }
}
function v($campo) {
    global $valores;
    return h($valores[$campo] ?? "");
}

$erroCodigo = $_GET["error"] ?? "";
$erroDados = $errosDados[$erroCodigo] ?? null;
$erroSenha = $errosSenha[$erroCodigo] ?? null;
$cnpjFmt   = preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $empresa["cnpj"]);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar dados | Industrade</title>
  <meta name="description" content="Atualize os dados da sua empresa na Industrade: nome, contato, endereço e senha.">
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
      <p><a class="link-discreto" href="perfil.php">← Voltar ao perfil</a></p>
      <h1 class="pagina-titulo">Editar dados</h1>
      <p class="pagina-sub">Mantenha as informações da sua empresa atualizadas para compradores e vendedores entrarem em contato.</p>

      <form class="card-form card-medio" action="perfil_editar.php" method="POST">
        <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
        <input type="hidden" name="acao" value="dados">

        <?php if ($erroDados): ?>
          <p role="alert" style="color:#c0392b;margin-bottom:var(--space-sm)"><?php echo h($erroDados); ?></p>
        <?php endif; ?>

        <fieldset>
          <legend>Identificação</legend>
          <div class="grade-campos">
            <div class="campo">
              <label for="cnpj">CNPJ</label>
              <input type="text" id="cnpj" value="<?php echo h($cnpjFmt); ?>" disabled aria-describedby="cnpj-dica">
              <span class="campo-dica" id="cnpj-dica">O CNPJ identifica a sua conta e não pode ser alterado.</span>
            </div>
          </div>
        </fieldset>

        <fieldset style="margin-top:var(--space-md)">
          <legend>Dados da empresa</legend>
          <div class="grade-campos">
            <div class="campo">
              <label for="razao">Razão Social</label>
              <input type="text" id="razao" name="razao" required maxlength="150" value="<?php echo v('razao'); ?>"<?php echo $empresa["verificada"] ? ' aria-describedby="razao-dica"' : ""; ?>>
              <?php if ($empresa["verificada"]): ?>
              <span class="campo-dica" id="razao-dica">Sua empresa está verificada. Se você alterar a razão social, será preciso verificar de novo.</span>
              <?php endif; ?>
            </div>
            <div class="campo">
              <label for="fantasia">Nome Fantasia</label>
              <input type="text" id="fantasia" name="fantasia" required maxlength="150" value="<?php echo v('fantasia'); ?>">
            </div>
            <div class="campo">
              <label for="responsavel">Nome do responsável <span class="opcional">(opcional)</span></label>
              <input type="text" id="responsavel" name="responsavel" maxlength="100" autocomplete="name" value="<?php echo v('responsavel'); ?>">
            </div>
            <div class="campo">
              <label for="email">E-mail de contato</label>
              <input type="email" id="email" name="email" required maxlength="150" autocomplete="email" value="<?php echo v('email'); ?>">
            </div>
            <div class="campo">
              <label for="telefone">Telefone</label>
              <input type="tel" id="telefone" name="telefone" required data-mask="tel" placeholder="(00) 00000-0000" autocomplete="tel" value="<?php echo v('telefone'); ?>">
            </div>
          </div>
        </fieldset>

        <fieldset style="margin-top:var(--space-md)">
          <legend>Endereço</legend>
          <div class="grade-campos">
            <div class="campo">
              <label for="cep">CEP</label>
              <input type="text" id="cep" name="cep" required data-mask="cep" placeholder="00000-000" inputmode="numeric" autocomplete="postal-code" value="<?php echo v('cep'); ?>">
            </div>
            <div class="campo">
              <label for="logradouro">Logradouro</label>
              <input type="text" id="logradouro" name="logradouro" required maxlength="100" autocomplete="address-line1" value="<?php echo v('logradouro'); ?>">
            </div>
            <div class="campo">
              <label for="numero">Número</label>
              <input type="text" id="numero" name="numero" required maxlength="10" value="<?php echo v('numero'); ?>">
            </div>
            <div class="campo">
              <label for="complemento">Complemento <span class="opcional">(opcional)</span></label>
              <input type="text" id="complemento" name="complemento" maxlength="60" autocomplete="address-line2" value="<?php echo v('complemento'); ?>">
            </div>
            <div class="campo">
              <label for="bairro">Bairro</label>
              <input type="text" id="bairro" name="bairro" required maxlength="80" value="<?php echo v('bairro'); ?>">
            </div>
            <div class="campo">
              <label for="cidade">Cidade</label>
              <input type="text" id="cidade" name="cidade" required maxlength="80" autocomplete="address-level2" value="<?php echo v('cidade'); ?>">
            </div>
            <div class="campo">
              <label for="uf">UF</label>
              <select id="uf" name="uf" required>
                <option value="">Selecione</option>
                <?php foreach ($ufs as $sigla): ?>
                <option<?php echo ($valores["uf"] ?? "") === $sigla ? " selected" : ""; ?>><?php echo $sigla; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </fieldset>

        <div class="acoes-form">
          <button type="submit" class="btn btn-primary btn-lg">Salvar alterações</button>
          <a class="btn btn-ghost btn-lg" href="perfil.php">Cancelar</a>
        </div>
      </form>

      <form class="card-form card-medio" id="senha" action="perfil_editar.php" method="POST">
        <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
        <input type="hidden" name="acao" value="senha">

        <fieldset>
          <legend>Alterar senha</legend>
          <?php if ($erroSenha): ?>
            <p role="alert" style="color:#c0392b;margin-bottom:var(--space-sm)"><?php echo h($erroSenha); ?></p>
          <?php endif; ?>
          <div class="grade-campos">
            <div class="campo">
              <label for="senha_atual">Senha atual</label>
              <input type="password" id="senha_atual" name="senha_atual" required autocomplete="current-password">
            </div>
            <div class="campo">
              <label for="senha_nova">Nova senha <span class="opcional">(mínimo 8 caracteres)</span></label>
              <input type="password" id="senha_nova" name="senha_nova" required minlength="8" autocomplete="new-password">
            </div>
            <div class="campo">
              <label for="senha_confirma">Repita a nova senha</label>
              <input type="password" id="senha_confirma" name="senha_confirma" required minlength="8" autocomplete="new-password">
            </div>
          </div>
        </fieldset>

        <div class="acoes-form">
          <button type="submit" class="btn btn-outline-preto btn-lg">Alterar senha</button>
        </div>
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
