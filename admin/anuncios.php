<?php
// Moderação de anúncios: busca, filtros, paginação e mudança de situação.
require_once __DIR__ . "/_lib.php";
$admin = exigirAdmin($pdo);

// ---- Ações de moderação ----
if (adminRecebeuPost()) {
    $id   = (int)($_POST["id_anuncio"] ?? 0);
    $acao = (string)($_POST["acao"] ?? "");
    $sqls = [
        // acao => [SQL, mensagem de sucesso]
        "pausar"    => ["UPDATE ANUNCIO SET condicao = 'PAUSADO'  WHERE id_anuncio = ? AND condicao = 'ATIVO'",
                        "Anúncio pausado. Ele deixou de aparecer na vitrine."],
        "reativar"  => ["UPDATE ANUNCIO SET condicao = 'ATIVO'    WHERE id_anuncio = ? AND condicao = 'PAUSADO'",
                        "Anúncio reativado."],
        "remover"   => ["UPDATE ANUNCIO SET condicao = 'REMOVIDO' WHERE id_anuncio = ? AND condicao IN ('ATIVO','PAUSADO')",
                        "Anúncio removido da plataforma."],
        "restaurar" => ["UPDATE ANUNCIO SET condicao = 'ATIVO'    WHERE id_anuncio = ? AND condicao = 'REMOVIDO'
                           AND NOT EXISTS (SELECT 1 FROM ITEM_PEDIDO ip WHERE ip.id_anuncio_pk_fk = ANUNCIO.id_anuncio)",
                        "Anúncio restaurado."],
    ];
    if ($id > 0 && isset($sqls[$acao])) {
        try {
            $st = $pdo->prepare($sqls[$acao][0]);
            $st->execute([$id]);
            if ($st->rowCount() === 1) adminFlash("ok", $sqls[$acao][1]);
            else adminFlash("erro", "Essa ação não se aplica à situação atual do anúncio.");
        } catch (PDOException $e) {
            adminFlash("erro", "Não foi possível atualizar o anúncio.");
        }
    }
    adminRedirecionar();
}

// ---- Filtros ----
$busca = trim((string)($_GET["q"] ?? ""));
$cond  = (string)($_GET["condicao"] ?? "");
if (!in_array($cond, ["ATIVO", "PAUSADO", "VENDIDO", "REMOVIDO"], true)) $cond = "";
$cat   = (int)($_GET["categoria"] ?? 0);

$onde = [];
$params = [];
if ($busca !== "") {
    $like = likeSeguro($busca);
    $onde[] = "(a.nome LIKE ? OR e.nome_fantasia LIKE ? OR e.razao_social LIKE ?)";
    array_push($params, $like, $like, $like);
}
if ($cond !== "") { $onde[] = "a.condicao = ?"; $params[] = $cond; }
if ($cat > 0)     { $onde[] = "a.id_categoria_fk = ?"; $params[] = $cat; }
$sqlOnde = $onde ? "WHERE " . implode(" AND ", $onde) : "";

$categorias = [];
try {
    $categorias = consultar($pdo, "SELECT id_categoria, tipo FROM CATEGORIA ORDER BY tipo");
    $total = (int)consultarValor($pdo,
        "SELECT COUNT(*) FROM ANUNCIO a JOIN EMPRESA e ON e.cnpj = a.cnpj_fk $sqlOnde", $params);
    [$pagina, $totalPaginas, $offset] = adminPagina($total);

    $linhas = consultar($pdo,
        "SELECT a.id_anuncio, a.nome, a.valor, a.tipo_preco, a.condicao, a.data_publicacao,
                e.cnpj, e.nome_fantasia, c.tipo AS categoria,
                (SELECT COUNT(*) FROM ITEM_PEDIDO ip WHERE ip.id_anuncio_pk_fk = a.id_anuncio) AS pedidos
           FROM ANUNCIO a
           JOIN EMPRESA e   ON e.cnpj = a.cnpj_fk
           JOIN CATEGORIA c ON c.id_categoria = a.id_categoria_fk
           $sqlOnde
          ORDER BY a.data_publicacao DESC, a.id_anuncio DESC
          LIMIT " . ADMIN_POR_PAGINA . " OFFSET " . (int)$offset, $params);
} catch (PDOException $e) {
    $total = 0; $pagina = 1; $totalPaginas = 1; $linhas = [];
    adminFlash("erro", "Não foi possível carregar os anúncios.");
}

$paramsLink = array_filter(["q" => $busca, "condicao" => $cond, "categoria" => $cat > 0 ? (string)$cat : ""],
                           function ($v) { return $v !== ""; });

adminTopo($admin, "Anúncios", "anuncios", inteiro($total) . ($total === 1 ? " anúncio encontrado" : " anúncios encontrados"));
?>
        <form class="adm-filtros" method="GET" action="anuncios.php" role="search" aria-label="Filtrar anúncios">
          <div class="campo">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?php echo h($busca); ?>" placeholder="Anúncio ou empresa">
          </div>
          <div class="campo">
            <label for="condicao">Situação</label>
            <select id="condicao" name="condicao">
              <option value="">Todas</option>
              <?php foreach (["ATIVO" => "Ativos", "PAUSADO" => "Pausados", "VENDIDO" => "Vendidos", "REMOVIDO" => "Removidos"] as $v => $r): ?>
              <option value="<?php echo $v; ?>"<?php echo $cond === $v ? " selected" : ""; ?>><?php echo $r; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo">
            <label for="categoria">Categoria</label>
            <select id="categoria" name="categoria">
              <option value="">Todas</option>
              <?php foreach ($categorias as $c): ?>
              <option value="<?php echo (int)$c["id_categoria"]; ?>"<?php echo $cat === (int)$c["id_categoria"] ? " selected" : ""; ?>><?php echo h($c["tipo"]); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="adm-filtros-acoes">
            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
            <?php if ($paramsLink): ?><a class="btn btn-ghost btn-sm" href="anuncios.php">Limpar</a><?php endif; ?>
          </div>
        </form>

        <section class="adm-card" aria-label="Lista de anúncios">
          <?php if ($linhas): ?>
          <div class="adm-tabela-rolagem">
            <table class="adm-tabela">
              <caption class="visually-hidden">Anúncios da plataforma</caption>
              <thead>
                <tr>
                  <th scope="col">Anúncio</th><th scope="col">Empresa</th><th scope="col">Categoria</th>
                  <th scope="col" class="num">Valor</th><th scope="col">Publicado</th><th scope="col">Situação</th>
                  <th scope="col"><span class="visually-hidden">Ações</span></th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($linhas as $a): ?>
                <tr>
                  <td class="truncar">
                    <?php if ($a["condicao"] === "ATIVO"): ?>
                      <a href="../paginas/anuncio.php?id=<?php echo (int)$a["id_anuncio"]; ?>" target="_blank" rel="noopener"><?php echo h($a["nome"]); ?></a>
                    <?php else: ?>
                      <?php echo h($a["nome"]); ?>
                    <?php endif; ?>
                    <small class="adm-sub-linha">#<?php echo (int)$a["id_anuncio"]; ?></small>
                  </td>
                  <td><a href="usuario.php?cnpj=<?php echo h($a["cnpj"]); ?>"><?php echo h($a["nome_fantasia"]); ?></a></td>
                  <td><?php echo h($a["categoria"]); ?></td>
                  <td class="num"><?php echo h(moeda($a["valor"])); ?><small class="adm-sub-linha"><?php echo $a["tipo_preco"] === "NEGOCIAVEL" ? "negociável" : "preço fixo"; ?></small></td>
                  <td><?php echo h(dataBr($a["data_publicacao"])); ?></td>
                  <td><?php echo badgeStatus($a["condicao"]); ?></td>
                  <td class="acoes">
                    <form method="POST" action="">
                      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                      <input type="hidden" name="id_anuncio" value="<?php echo (int)$a["id_anuncio"]; ?>">
                      <?php if ($a["condicao"] === "ATIVO"): ?>
                        <button type="submit" name="acao" value="pausar" class="btn btn-ghost btn-sm">Pausar</button>
                        <button type="submit" name="acao" value="remover" class="btn btn-perigo btn-sm" data-confirmar="Remover este anúncio da plataforma?">Remover</button>
                      <?php elseif ($a["condicao"] === "PAUSADO"): ?>
                        <button type="submit" name="acao" value="reativar" class="btn btn-primary btn-sm">Reativar</button>
                        <button type="submit" name="acao" value="remover" class="btn btn-perigo btn-sm" data-confirmar="Remover este anúncio da plataforma?">Remover</button>
                      <?php elseif ($a["condicao"] === "REMOVIDO" && (int)$a["pedidos"] === 0): ?>
                        <button type="submit" name="acao" value="restaurar" class="btn btn-ghost btn-sm">Restaurar</button>
                      <?php else: ?>
                        <span class="adm-sem-acao">—</span>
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
          <p class="adm-vazio">Nenhum anúncio encontrado com esses filtros.</p>
          <?php endif; ?>
        </section>
<?php adminRodape(); ?>
