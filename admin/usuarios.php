<?php
// Lista de usuários (empresas): busca, filtro, paginação e verificação.
require_once __DIR__ . "/_lib.php";
$admin = exigirAdmin($pdo);

// ---- Ação: marcar/desmarcar empresa como verificada ----
if (adminRecebeuPost()) {
    $cnpj = preg_replace('/\D/', '', (string)($_POST["cnpj"] ?? ""));
    $acao = (string)($_POST["acao"] ?? "");
    if (strlen($cnpj) === 14 && in_array($acao, ["verificar", "desverificar"], true)) {
        try {
            $st = $pdo->prepare("UPDATE EMPRESA SET verificada = ? WHERE cnpj = ?");
            $st->execute([$acao === "verificar" ? 1 : 0, $cnpj]);
            adminFlash("ok", $acao === "verificar" ? "Empresa marcada como verificada." : "Verificação removida.");
        } catch (PDOException $e) {
            adminFlash("erro", "Não foi possível atualizar a empresa.");
        }
    }
    adminRedirecionar();
}

// ---- Filtros ----
$busca = trim((string)($_GET["q"] ?? ""));
$ver   = (string)($_GET["verificada"] ?? "");
if (!in_array($ver, ["0", "1"], true)) $ver = "";

$onde = [];
$params = [];
if ($busca !== "") {
    $like = likeSeguro($busca);
    $digitos = preg_replace('/\D/', '', $busca);
    $onde[] = "(e.razao_social LIKE ? OR e.nome_fantasia LIKE ? OR e.email LIKE ? OR e.cnpj LIKE ?)";
    array_push($params, $like, $like, $like, $digitos !== "" ? likeSeguro($digitos) : $like);
}
if ($ver !== "") {
    $onde[] = "e.verificada = ?";
    $params[] = (int)$ver;
}
$sqlOnde = $onde ? "WHERE " . implode(" AND ", $onde) : "";

try {
    $total = (int)consultarValor($pdo, "SELECT COUNT(*) FROM EMPRESA e $sqlOnde", $params);
    [$pagina, $totalPaginas, $offset] = adminPagina($total);

    $linhas = consultar($pdo,
        "SELECT e.cnpj, e.razao_social, e.nome_fantasia, e.email, e.telefone, e.verificada, e.data_cadastro,
                en.cidade, en.uf,
                (SELECT COUNT(*) FROM ANUNCIO a WHERE a.cnpj_fk = e.cnpj AND a.condicao <> 'REMOVIDO') AS anuncios,
                (SELECT COUNT(*) FROM PEDIDO p WHERE p.cnpj_comprador_fk = e.cnpj
                    AND p.condicao_atual NOT IN ('CARRINHO','CANCELADO')) AS compras
           FROM EMPRESA e
           JOIN ENDERECO en ON en.id_endereco = e.id_endereco_fk
           $sqlOnde
          ORDER BY e.data_cadastro DESC, e.cnpj DESC
          LIMIT " . ADMIN_POR_PAGINA . " OFFSET " . (int)$offset, $params);
} catch (PDOException $e) {
    $total = 0; $pagina = 1; $totalPaginas = 1; $linhas = [];
    adminFlash("erro", "Não foi possível carregar os usuários.");
}

$paramsLink = array_filter(["q" => $busca, "verificada" => $ver], function ($v) { return $v !== ""; });

adminTopo($admin, "Usuários", "usuarios", inteiro($total) . ($total === 1 ? " empresa encontrada" : " empresas encontradas"));
?>
        <form class="adm-filtros" method="GET" action="usuarios.php" role="search" aria-label="Filtrar usuários">
          <div class="campo">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?php echo h($busca); ?>" placeholder="Nome, CNPJ ou e-mail">
          </div>
          <div class="campo">
            <label for="verificada">Verificação</label>
            <select id="verificada" name="verificada">
              <option value="">Todas</option>
              <option value="1"<?php echo $ver === "1" ? " selected" : ""; ?>>Verificadas</option>
              <option value="0"<?php echo $ver === "0" ? " selected" : ""; ?>>Não verificadas</option>
            </select>
          </div>
          <div class="adm-filtros-acoes">
            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
            <?php if ($paramsLink): ?><a class="btn btn-ghost btn-sm" href="usuarios.php">Limpar</a><?php endif; ?>
          </div>
        </form>

        <section class="adm-card" aria-label="Lista de usuários">
          <?php if ($linhas): ?>
          <div class="adm-tabela-rolagem">
            <table class="adm-tabela">
              <caption class="visually-hidden">Empresas cadastradas</caption>
              <thead>
                <tr>
                  <th scope="col">Empresa</th><th scope="col">Contato</th><th scope="col">Cidade</th>
                  <th scope="col" class="num">Anúncios</th><th scope="col" class="num">Compras</th>
                  <th scope="col">Cadastro</th><th scope="col">Situação</th><th scope="col"><span class="visually-hidden">Ações</span></th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($linhas as $u): ?>
                <tr>
                  <td>
                    <a href="usuario.php?cnpj=<?php echo h($u["cnpj"]); ?>"><strong><?php echo h($u["nome_fantasia"]); ?></strong></a>
                    <small class="adm-sub-linha"><?php echo h(cnpjFmt($u["cnpj"])); ?></small>
                  </td>
                  <td><?php echo h($u["email"]); ?><small class="adm-sub-linha"><?php echo h($u["telefone"]); ?></small></td>
                  <td><?php echo h($u["cidade"] . "/" . $u["uf"]); ?></td>
                  <td class="num"><?php echo inteiro($u["anuncios"]); ?></td>
                  <td class="num"><?php echo inteiro($u["compras"]); ?></td>
                  <td><?php echo h(dataBr($u["data_cadastro"])); ?></td>
                  <td><?php echo badgeVerificada($u["verificada"]); ?></td>
                  <td class="acoes">
                    <a class="btn btn-ghost btn-sm" href="usuario.php?cnpj=<?php echo h($u["cnpj"]); ?>">Detalhes</a>
                    <form method="POST" action="">
                      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                      <input type="hidden" name="cnpj" value="<?php echo h($u["cnpj"]); ?>">
                      <?php if ($u["verificada"]): ?>
                        <input type="hidden" name="acao" value="desverificar">
                        <button type="submit" class="btn btn-ghost btn-sm" data-confirmar="Remover a verificação de <?php echo h($u["nome_fantasia"]); ?>?">Remover verificação</button>
                      <?php else: ?>
                        <input type="hidden" name="acao" value="verificar">
                        <button type="submit" class="btn btn-primary btn-sm">Verificar</button>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php echo adminPaginacao($pagina, $totalPaginas, $paramsLink); ?>
          <?php else: ?>
          <p class="adm-vazio">Nenhuma empresa encontrada com esses filtros.</p>
          <?php endif; ?>
        </section>
<?php adminRodape(); ?>
