<?php
// Pedidos: lista com filtros e detalhe (itens, partes envolvidas, histórico, mudança de situação).
require_once __DIR__ . "/_lib.php";
$admin = exigirAdmin($pdo);

$idDetalhe = (int)($_GET["id"] ?? 0);
$nomesStatus = [
    "REALIZADO" => "Realizado", "ENVIADO" => "Enviado", "ENTREGUE" => "Entregue",
    "CANCELADO" => "Cancelado", "CARRINHO" => "Carrinho",
];
$transicoes = [
    "REALIZADO" => ["ENVIADO", "CANCELADO"],
    "ENVIADO"   => ["ENTREGUE", "CANCELADO"],
];

// ---- Ação: mudar a situação de um pedido ----
if (adminRecebeuPost()) {
    $id   = (int)($_POST["id_pedido"] ?? 0);
    $novo = (string)($_POST["novo_status"] ?? "");
    try {
        $pdo->beginTransaction();
        $atual = consultarValor($pdo, "SELECT condicao_atual FROM PEDIDO WHERE id_pedido = ? FOR UPDATE", [$id]);
        if ($atual && in_array($novo, $transicoes[$atual] ?? [], true)) {
            $pdo->prepare("UPDATE PEDIDO SET condicao_atual = ? WHERE id_pedido = ?")->execute([$novo, $id]);
            $pdo->prepare("INSERT INTO HISTORICO_STATUS_PEDIDO (condicao, data_hora, id_pedido_fk) VALUES (?, ?, ?)")
                ->execute([$novo, date("Y-m-d H:i:s"), $id]);
            // Pedido cancelado: os anúncios dele voltam à vitrine
            if ($novo === "CANCELADO") {
                $pdo->prepare(
                    "UPDATE ANUNCIO SET condicao = 'ATIVO'
                      WHERE condicao = 'VENDIDO'
                        AND id_anuncio IN (SELECT id_anuncio_pk_fk FROM ITEM_PEDIDO WHERE id_pedido_pk_fk = ?)"
                )->execute([$id]);
            }
            $pdo->commit();
            adminFlash("ok", "Pedido #" . $id . " atualizado para " . mb_strtolower($nomesStatus[$novo]) . ".");
        } else {
            $pdo->rollBack();
            adminFlash("erro", "Essa mudança de situação não é permitida para o pedido.");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        adminFlash("erro", "Não foi possível atualizar o pedido.");
    }
    adminRedirecionar();
}

// ============================================================ DETALHE DO PEDIDO
if ($idDetalhe > 0) {
    $pedido = null;
    try {
        $pedido = consultarUma($pdo,
            "SELECT p.id_pedido, p.data_criacao, p.condicao_atual, p.valor_total,
                    comp.cnpj AS comp_cnpj, comp.nome_fantasia AS comp_nome, comp.email AS comp_email, comp.telefone AS comp_tel
               FROM PEDIDO p JOIN EMPRESA comp ON comp.cnpj = p.cnpj_comprador_fk
              WHERE p.id_pedido = ?", [$idDetalhe]);
        if ($pedido) {
            $itens = consultar($pdo,
                "SELECT a.id_anuncio, a.nome, ip.quantidade, ip.valor_unitario,
                        v.cnpj AS vend_cnpj, v.nome_fantasia AS vend_nome
                   FROM ITEM_PEDIDO ip
                   JOIN ANUNCIO a ON a.id_anuncio = ip.id_anuncio_pk_fk
                   JOIN EMPRESA v ON v.cnpj = a.cnpj_fk
                  WHERE ip.id_pedido_pk_fk = ?", [$idDetalhe]);
            $historico = consultar($pdo,
                "SELECT condicao, data_hora FROM HISTORICO_STATUS_PEDIDO WHERE id_pedido_fk = ? ORDER BY data_hora, id_historico",
                [$idDetalhe]);
        }
    } catch (PDOException $e) {
        $pedido = null;
    }

    if (!$pedido) {
        http_response_code(404);
        adminTopo($admin, "Pedido não encontrado", "pedidos");
        echo '<p class="adm-vazio">Não encontramos esse pedido.</p><p><a class="btn btn-ghost btn-sm" href="pedidos.php">← Voltar para pedidos</a></p>';
        adminRodape();
        exit;
    }

    adminTopo($admin, "Pedido #" . (int)$pedido["id_pedido"], "pedidos", "Feito em " . dataBr($pedido["data_criacao"]));
    $proximos = $transicoes[$pedido["condicao_atual"]] ?? [];
?>
        <p><a class="adm-ver-todos" href="pedidos.php">← Voltar para pedidos</a></p>

        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-resumo">
            <div class="adm-card-topo">
              <h2 id="t-resumo">Resumo</h2>
              <?php echo badgeStatus($pedido["condicao_atual"]); ?>
            </div>
            <dl class="adm-dados">
              <div><dt>Valor total</dt><dd><strong><?php echo h(moeda($pedido["valor_total"])); ?></strong></dd></div>
              <div><dt>Data</dt><dd><?php echo h(dataBr($pedido["data_criacao"])); ?></dd></div>
              <div><dt>Comprador</dt><dd><a href="usuario.php?cnpj=<?php echo h($pedido["comp_cnpj"]); ?>"><?php echo h($pedido["comp_nome"]); ?></a></dd></div>
              <div><dt>Contato</dt><dd><?php echo h($pedido["comp_email"]); ?> · <?php echo h($pedido["comp_tel"]); ?></dd></div>
            </dl>

            <?php if ($proximos): ?>
            <form method="POST" action="pedidos.php?id=<?php echo (int)$pedido["id_pedido"]; ?>" class="adm-acoes-linha">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="id_pedido" value="<?php echo (int)$pedido["id_pedido"]; ?>">
              <?php foreach ($proximos as $novo): ?>
                <?php if ($novo === "CANCELADO"): ?>
                  <button type="submit" name="novo_status" value="CANCELADO" class="btn btn-perigo btn-sm" data-confirmar="Cancelar este pedido? Os anúncios dele voltam para a vitrine.">Cancelar pedido</button>
                <?php else: ?>
                  <button type="submit" name="novo_status" value="<?php echo h($novo); ?>" class="btn btn-primary btn-sm">Marcar como <?php echo h(mb_strtolower($nomesStatus[$novo])); ?></button>
                <?php endif; ?>
              <?php endforeach; ?>
            </form>
            <?php endif; ?>
          </section>

          <section class="adm-card" aria-labelledby="t-hist">
            <h2 id="t-hist">Histórico</h2>
            <?php if ($historico): ?>
            <ol class="adm-linha-tempo">
              <?php foreach ($historico as $hItem): ?>
              <li><?php echo badgeStatus($hItem["condicao"]); ?> <time datetime="<?php echo h($hItem["data_hora"]); ?>"><?php echo h(dataHoraBr($hItem["data_hora"])); ?></time></li>
              <?php endforeach; ?>
            </ol>
            <?php else: ?><p class="adm-vazio">Sem histórico registrado.</p><?php endif; ?>
          </section>
        </div>

        <section class="adm-card" aria-labelledby="t-itens">
          <h2 id="t-itens">Itens do pedido</h2>
          <div class="adm-tabela-rolagem">
            <table class="adm-tabela">
              <caption class="visually-hidden">Itens do pedido</caption>
              <thead><tr><th scope="col">Anúncio</th><th scope="col">Vendedor</th><th scope="col" class="num">Quantidade</th><th scope="col" class="num">Valor unitário</th><th scope="col" class="num">Subtotal</th></tr></thead>
              <tbody>
              <?php foreach ($itens as $i): ?>
                <tr>
                  <td class="truncar"><?php echo h($i["nome"]); ?></td>
                  <td><a href="usuario.php?cnpj=<?php echo h($i["vend_cnpj"]); ?>"><?php echo h($i["vend_nome"]); ?></a></td>
                  <td class="num"><?php echo h(rtrim(rtrim(number_format((float)$i["quantidade"], 2, ",", "."), "0"), ",")); ?></td>
                  <td class="num"><?php echo h(moeda($i["valor_unitario"])); ?></td>
                  <td class="num"><?php echo h(moeda((float)$i["quantidade"] * (float)$i["valor_unitario"])); ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
<?php
    adminRodape();
    exit;
}

// ================================================================ LISTA DE PEDIDOS
$busca  = trim((string)($_GET["q"] ?? ""));
$status = (string)($_GET["status"] ?? "");
if (!isset($nomesStatus[$status])) $status = "";

$onde = ["p.condicao_atual <> 'CARRINHO'"];   // carrinho ainda não é pedido de verdade
$params = [];
if ($status !== "") { $onde[] = "p.condicao_atual = ?"; $params[] = $status; }
if ($busca !== "") {
    $onde[] = "(comp.nome_fantasia LIKE ? OR comp.razao_social LIKE ? OR p.id_pedido = ?)";
    array_push($params, likeSeguro($busca), likeSeguro($busca), (int)ltrim($busca, "#"));
}
$sqlOnde = "WHERE " . implode(" AND ", $onde);

try {
    $total = (int)consultarValor($pdo,
        "SELECT COUNT(*) FROM PEDIDO p JOIN EMPRESA comp ON comp.cnpj = p.cnpj_comprador_fk $sqlOnde", $params);
    [$pagina, $totalPaginas, $offset] = adminPagina($total);

    $linhas = consultar($pdo,
        "SELECT p.id_pedido, p.data_criacao, p.condicao_atual, p.valor_total,
                comp.cnpj AS comp_cnpj, comp.nome_fantasia AS comprador,
                (SELECT GROUP_CONCAT(DISTINCT v.nome_fantasia SEPARATOR ', ')
                   FROM ITEM_PEDIDO ip
                   JOIN ANUNCIO a ON a.id_anuncio = ip.id_anuncio_pk_fk
                   JOIN EMPRESA v ON v.cnpj = a.cnpj_fk
                  WHERE ip.id_pedido_pk_fk = p.id_pedido) AS vendedores,
                (SELECT COUNT(*) FROM ITEM_PEDIDO ip WHERE ip.id_pedido_pk_fk = p.id_pedido) AS qtd_itens
           FROM PEDIDO p
           JOIN EMPRESA comp ON comp.cnpj = p.cnpj_comprador_fk
           $sqlOnde
          ORDER BY p.data_criacao DESC, p.id_pedido DESC
          LIMIT " . ADMIN_POR_PAGINA . " OFFSET " . (int)$offset, $params);
} catch (PDOException $e) {
    $total = 0; $pagina = 1; $totalPaginas = 1; $linhas = [];
    adminFlash("erro", "Não foi possível carregar os pedidos.");
}

$paramsLink = array_filter(["q" => $busca, "status" => $status], function ($v) { return $v !== ""; });

adminTopo($admin, "Pedidos", "pedidos", inteiro($total) . ($total === 1 ? " pedido encontrado" : " pedidos encontrados"));
?>
        <form class="adm-filtros" method="GET" action="pedidos.php" role="search" aria-label="Filtrar pedidos">
          <div class="campo">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?php echo h($busca); ?>" placeholder="Comprador ou nº do pedido">
          </div>
          <div class="campo">
            <label for="status">Situação</label>
            <select id="status" name="status">
              <option value="">Todas</option>
              <?php foreach ($nomesStatus as $v => $r): if ($v === "CARRINHO") continue; ?>
              <option value="<?php echo h($v); ?>"<?php echo $status === $v ? " selected" : ""; ?>><?php echo h($r); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="adm-filtros-acoes">
            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
            <?php if ($paramsLink): ?><a class="btn btn-ghost btn-sm" href="pedidos.php">Limpar</a><?php endif; ?>
          </div>
        </form>

        <section class="adm-card" aria-label="Lista de pedidos">
          <?php if ($linhas): ?>
          <div class="adm-tabela-rolagem">
            <table class="adm-tabela">
              <caption class="visually-hidden">Pedidos da plataforma</caption>
              <thead>
                <tr>
                  <th scope="col">Pedido</th><th scope="col">Data</th><th scope="col">Comprador</th><th scope="col">Vendedor</th>
                  <th scope="col" class="num">Itens</th><th scope="col" class="num">Valor</th><th scope="col">Situação</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($linhas as $p): ?>
                <tr>
                  <td><a href="pedidos.php?id=<?php echo (int)$p["id_pedido"]; ?>"><strong>#<?php echo (int)$p["id_pedido"]; ?></strong></a></td>
                  <td><?php echo h(dataBr($p["data_criacao"])); ?></td>
                  <td><a href="usuario.php?cnpj=<?php echo h($p["comp_cnpj"]); ?>"><?php echo h($p["comprador"]); ?></a></td>
                  <td class="truncar"><?php echo h($p["vendedores"] ?? "—"); ?></td>
                  <td class="num"><?php echo inteiro($p["qtd_itens"]); ?></td>
                  <td class="num"><?php echo h(moeda($p["valor_total"])); ?></td>
                  <td><?php echo badgeStatus($p["condicao_atual"]); ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php echo adminPaginacao($pagina, $totalPaginas, $paramsLink); ?>
          <?php else: ?>
          <p class="adm-vazio">Nenhum pedido encontrado com esses filtros.</p>
          <?php endif; ?>
        </section>
<?php adminRodape(); ?>
