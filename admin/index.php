<?php
// Dashboard: visão geral da plataforma.
require_once __DIR__ . "/_lib.php";
$admin = exigirAdmin($pdo);

$VALIDO = "condicao_atual NOT IN ('CARRINHO','CANCELADO')";   // pedido que conta como venda

try {
    // ---- Usuários (empresas) ----
    $emp = consultarUma($pdo,
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(verificada = 1), 0) AS verificadas,
                COALESCE(SUM(data_cadastro >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS novas30,
                COALESCE(SUM(data_cadastro >= DATE_SUB(NOW(), INTERVAL 60 DAY)
                         AND data_cadastro <  DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS novas_ant
           FROM EMPRESA");

    // ---- Anúncios ----
    $anu = consultarUma($pdo,
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(condicao = 'ATIVO'), 0)    AS ativos,
                COALESCE(SUM(condicao = 'PAUSADO'), 0)  AS pausados,
                COALESCE(SUM(condicao = 'VENDIDO'), 0)  AS vendidos,
                COALESCE(SUM(condicao = 'REMOVIDO'), 0) AS removidos,
                COALESCE(SUM(CASE WHEN condicao = 'ATIVO' THEN valor ELSE 0 END), 0) AS valor_ativo,
                COALESCE(SUM(data_publicacao >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)), 0) AS novos30
           FROM ANUNCIO");

    // ---- Vendas (pedidos que não são carrinho nem cancelados) ----
    $ven = consultarUma($pdo,
        "SELECT COUNT(*) AS pedidos,
                COALESCE(SUM(valor_total), 0) AS receita,
                COALESCE(AVG(valor_total), 0) AS ticket,
                COALESCE(SUM(data_criacao >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)), 0) AS pedidos30,
                COALESCE(SUM(CASE WHEN data_criacao >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN valor_total ELSE 0 END), 0) AS receita30,
                COALESCE(SUM(CASE WHEN data_criacao >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
                                   AND data_criacao <  DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN valor_total ELSE 0 END), 0) AS receita_ant,
                COALESCE(SUM(data_criacao >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
                         AND data_criacao <  DATE_SUB(CURDATE(), INTERVAL 30 DAY)), 0) AS pedidos_ant
           FROM PEDIDO WHERE $VALIDO");

    $aval = consultarUma($pdo, "SELECT COUNT(*) AS n, COALESCE(AVG(nota), 0) AS media FROM AVALIACAO");
    $msg  = consultarUma($pdo,
        "SELECT COUNT(*) AS total, COALESCE(SUM(data_hora >= DATE_SUB(NOW(), INTERVAL 7 DAY)), 0) AS semana FROM MENSAGEM");

    // ---- Séries dos últimos 12 meses ----
    $meses = [];
    for ($i = 11; $i >= 0; $i--) {
        $meses[] = date("Y-m", strtotime("first day of -$i month"));
    }
    $inicioSerie = $meses[0] . "-01";

    $serieVendas = array_fill_keys($meses, 0.0);
    $serieQtd    = array_fill_keys($meses, 0);
    foreach (consultar($pdo,
        "SELECT DATE_FORMAT(data_criacao, '%Y-%m') AS mes, COUNT(*) AS n, SUM(valor_total) AS valor
           FROM PEDIDO
          WHERE $VALIDO AND data_criacao >= ?
          GROUP BY DATE_FORMAT(data_criacao, '%Y-%m')", [$inicioSerie]) as $r) {
        if (isset($serieVendas[$r["mes"]])) {
            $serieVendas[$r["mes"]] = (float)$r["valor"];
            $serieQtd[$r["mes"]]    = (int)$r["n"];
        }
    }

    $serieUsuarios = array_fill_keys($meses, 0);
    foreach (consultar($pdo,
        "SELECT DATE_FORMAT(data_cadastro, '%Y-%m') AS mes, COUNT(*) AS n
           FROM EMPRESA WHERE data_cadastro >= ?
          GROUP BY DATE_FORMAT(data_cadastro, '%Y-%m')", [$inicioSerie]) as $r) {
        if (isset($serieUsuarios[$r["mes"]])) $serieUsuarios[$r["mes"]] = (int)$r["n"];
    }

    $serieAnuncios = array_fill_keys($meses, 0);
    foreach (consultar($pdo,
        "SELECT DATE_FORMAT(data_publicacao, '%Y-%m') AS mes, COUNT(*) AS n
           FROM ANUNCIO WHERE data_publicacao >= ?
          GROUP BY DATE_FORMAT(data_publicacao, '%Y-%m')", [$inicioSerie]) as $r) {
        if (isset($serieAnuncios[$r["mes"]])) $serieAnuncios[$r["mes"]] = (int)$r["n"];
    }

    // ---- Distribuições ----
    $pedidosPorStatus = consultar($pdo,
        "SELECT condicao_atual AS status, COUNT(*) AS n FROM PEDIDO GROUP BY condicao_atual");

    $categorias = consultar($pdo,
        "SELECT c.tipo, COUNT(a.id_anuncio) AS total, COALESCE(SUM(a.condicao = 'ATIVO'), 0) AS ativos
           FROM CATEGORIA c
           LEFT JOIN ANUNCIO a ON a.id_categoria_fk = c.id_categoria
          GROUP BY c.id_categoria, c.tipo
          ORDER BY total DESC, c.tipo");

    $receitaCategoria = consultar($pdo,
        "SELECT c.tipo, COALESCE(SUM(ip.quantidade * ip.valor_unitario), 0) AS receita
           FROM ITEM_PEDIDO ip
           JOIN PEDIDO p    ON p.id_pedido = ip.id_pedido_pk_fk AND p.$VALIDO
           JOIN ANUNCIO a   ON a.id_anuncio = ip.id_anuncio_pk_fk
           JOIN CATEGORIA c ON c.id_categoria = a.id_categoria_fk
          GROUP BY c.id_categoria, c.tipo
          ORDER BY receita DESC");

    // ---- Rankings e listas ----
    $topVendedores = consultar($pdo,
        "SELECT e.cnpj, e.nome_fantasia,
                COUNT(DISTINCT p.id_pedido) AS vendas,
                SUM(ip.quantidade * ip.valor_unitario) AS receita
           FROM ITEM_PEDIDO ip
           JOIN PEDIDO p  ON p.id_pedido = ip.id_pedido_pk_fk AND p.$VALIDO
           JOIN ANUNCIO a ON a.id_anuncio = ip.id_anuncio_pk_fk
           JOIN EMPRESA e ON e.cnpj = a.cnpj_fk
          GROUP BY e.cnpj, e.nome_fantasia
          ORDER BY receita DESC
          LIMIT 5");

    $ultimosPedidos = consultar($pdo,
        "SELECT p.id_pedido, p.data_criacao, p.condicao_atual, p.valor_total,
                comp.nome_fantasia AS comprador,
                (SELECT GROUP_CONCAT(a.nome SEPARATOR ', ')
                   FROM ITEM_PEDIDO ip JOIN ANUNCIO a ON a.id_anuncio = ip.id_anuncio_pk_fk
                  WHERE ip.id_pedido_pk_fk = p.id_pedido) AS itens
           FROM PEDIDO p
           JOIN EMPRESA comp ON comp.cnpj = p.cnpj_comprador_fk
          WHERE p.condicao_atual <> 'CARRINHO'
          ORDER BY p.data_criacao DESC, p.id_pedido DESC
          LIMIT 6");

    $ultimosCadastros = consultar($pdo,
        "SELECT e.cnpj, e.nome_fantasia, e.data_cadastro, e.verificada, en.cidade, en.uf
           FROM EMPRESA e JOIN ENDERECO en ON en.id_endereco = e.id_endereco_fk
          ORDER BY e.data_cadastro DESC, e.cnpj DESC
          LIMIT 6");

    $ultimosAnuncios = consultar($pdo,
        "SELECT a.id_anuncio, a.nome, a.valor, a.condicao, a.data_publicacao, e.nome_fantasia
           FROM ANUNCIO a JOIN EMPRESA e ON e.cnpj = a.cnpj_fk
          ORDER BY a.data_publicacao DESC, a.id_anuncio DESC
          LIMIT 6");

    $aguardandoEnvio = (int)consultarValor($pdo, "SELECT COUNT(*) FROM PEDIDO WHERE condicao_atual = 'REALIZADO'");
} catch (PDOException $e) {
    adminTopo($admin, "Visão geral", "painel");
    echo '<p class="adm-aviso adm-aviso-erro" role="alert">Não foi possível carregar os indicadores. Confira a conexão com o banco de dados.</p>';
    adminRodape();
    exit;
}

// ---- Indicadores derivados ----
$naoVerificadas = (int)$emp["total"] - (int)$emp["verificadas"];
$publicadosValidos = (int)$anu["total"] - (int)$anu["removidos"];
$taxaVenda = $publicadosValidos > 0 ? ((int)$anu["vendidos"] / $publicadosValidos) * 100 : 0;
$varReceita = variacao($ven["receita30"], $ven["receita_ant"]);
$varPedidos = variacao($ven["pedidos30"], $ven["pedidos_ant"]);
$varUsuarios = variacao($emp["novas30"], $emp["novas_ant"]);

// Texto + seta da variação em relação aos 30 dias anteriores
function textoVariacao($v) {
    if ($v === null) return '<span class="kpi-var kpi-var-neutro">sem base de comparação</span>';
    $classe = $v > 0 ? "alta" : ($v < 0 ? "baixa" : "neutro");
    $seta = $v > 0 ? "▲" : ($v < 0 ? "▼" : "•");
    $leitura = $v > 0 ? "alta" : ($v < 0 ? "queda" : "estável");
    return '<span class="kpi-var kpi-var-' . $classe . '"><span aria-hidden="true">' . $seta . " "
         . number_format(abs($v), 0, ",", ".") . '%</span><span class="visually-hidden">' . $leitura . " de "
         . number_format(abs($v), 0, ",", ".") . '%</span> vs. 30 dias anteriores</span>';
}

function kpi($rotulo, $valor, $detalhe, $destaque = false) {
    return '<article class="kpi' . ($destaque ? " kpi-destaque" : "") . '"><h3 class="kpi-rotulo">' . h($rotulo)
         . '</h3><p class="kpi-valor">' . $valor . '</p><p class="kpi-detalhe">' . $detalhe . "</p></article>";
}

$nomesStatus = [
    "REALIZADO" => "Realizado", "ENVIADO" => "Enviado", "ENTREGUE" => "Entregue",
    "CANCELADO" => "Cancelado", "CARRINHO" => "Carrinho",
];
$fatiasPedidos = [];
foreach (["REALIZADO", "ENVIADO", "ENTREGUE", "CANCELADO", "CARRINHO"] as $st) {
    foreach ($pedidosPorStatus as $p) {
        if ($p["status"] === $st) {
            $fatiasPedidos[] = ["rotulo" => $nomesStatus[$st], "valor" => (int)$p["n"], "classe" => strtolower($st)];
        }
    }
}
$fatiasAnuncios = [
    ["rotulo" => "Ativos",    "valor" => (int)$anu["ativos"],    "classe" => "ativo"],
    ["rotulo" => "Pausados",  "valor" => (int)$anu["pausados"],  "classe" => "pausado"],
    ["rotulo" => "Vendidos",  "valor" => (int)$anu["vendidos"],  "classe" => "vendido"],
    ["rotulo" => "Removidos", "valor" => (int)$anu["removidos"], "classe" => "removido"],
];

$rotulosMeses = array_map("mesCurto", $meses);

$itensCategoria = [];
foreach ($categorias as $c) {
    $itensCategoria[] = ["rotulo" => $c["tipo"], "valor" => (int)$c["total"],
                         "texto" => inteiro($c["total"]) . " (" . inteiro($c["ativos"]) . " ativos)"];
}
$itensReceitaCat = [];
foreach ($receitaCategoria as $c) {
    $itensReceitaCat[] = ["rotulo" => $c["tipo"], "valor" => (float)$c["receita"], "texto" => moeda($c["receita"])];
}

adminTopo($admin, "Visão geral", "painel", "Resumo da plataforma em " . date("d/m/Y") . ".");
?>

        <?php if ($naoVerificadas > 0 || $aguardandoEnvio > 0 || (int)$anu["pausados"] > 0): ?>
        <section class="adm-atencao" aria-labelledby="t-atencao">
          <h2 id="t-atencao" class="visually-hidden">Pontos de atenção</h2>
          <ul>
            <?php if ($aguardandoEnvio > 0): ?>
            <li><a href="pedidos.php?status=REALIZADO"><strong><?php echo inteiro($aguardandoEnvio); ?></strong> <?php echo $aguardandoEnvio === 1 ? "pedido aguardando envio" : "pedidos aguardando envio"; ?></a></li>
            <?php endif; ?>
            <?php if ($naoVerificadas > 0): ?>
            <li><a href="usuarios.php?verificada=0"><strong><?php echo inteiro($naoVerificadas); ?></strong> <?php echo $naoVerificadas === 1 ? "empresa aguardando verificação" : "empresas aguardando verificação"; ?></a></li>
            <?php endif; ?>
            <?php if ((int)$anu["pausados"] > 0): ?>
            <li><a href="anuncios.php?condicao=PAUSADO"><strong><?php echo inteiro($anu["pausados"]); ?></strong> <?php echo (int)$anu["pausados"] === 1 ? "anúncio pausado" : "anúncios pausados"; ?></a></li>
            <?php endif; ?>
          </ul>
        </section>
        <?php endif; ?>

        <section aria-labelledby="t-kpis">
          <h2 id="t-kpis" class="visually-hidden">Indicadores principais</h2>
          <div class="kpi-grade">
            <?php
            echo kpi("Receita total (vendas)", moeda($ven["receita"]), textoVariacao($varReceita) , true);
            echo kpi("Vendas realizadas", inteiro($ven["pedidos"]), textoVariacao($varPedidos));
            echo kpi("Anúncios ativos", inteiro($anu["ativos"]), inteiro($anu["total"]) . " no total · " . inteiro($anu["novos30"]) . " novos em 30 dias");
            echo kpi("Usuários (empresas)", inteiro($emp["total"]), inteiro($emp["novas30"]) . " novos em 30 dias · " . textoVariacao($varUsuarios));
            echo kpi("Ticket médio", moeda($ven["ticket"]), "Receita em 30 dias: " . moeda($ven["receita30"]));
            echo kpi("Valor em estoque ativo", moeda($anu["valor_ativo"]), "Soma dos anúncios ativos");
            echo kpi("Taxa de venda", number_format($taxaVenda, 1, ",", ".") . "%", inteiro($anu["vendidos"]) . " vendidos de " . inteiro($publicadosValidos) . " anúncios");
            echo kpi("Avaliação média", $aval["n"] > 0 ? number_format((float)$aval["media"], 1, ",", ".") . " / 5" : "—", inteiro($aval["n"]) . " avaliações · " . inteiro($msg["semana"]) . " mensagens em 7 dias");
            ?>
          </div>
        </section>

        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-receita">
            <h2 id="t-receita">Receita por mês</h2>
            <p class="adm-card-sub">Últimos 12 meses, em reais (pedidos não cancelados).</p>
            <?php echo svgBarras($rotulosMeses, array_values($serieVendas), "Receita por mês nos últimos 12 meses", true); ?>
          </section>
          <section class="adm-card" aria-labelledby="t-vendas-mes">
            <h2 id="t-vendas-mes">Vendas por mês</h2>
            <p class="adm-card-sub">Quantidade de pedidos nos últimos 12 meses.</p>
            <?php echo svgBarras($rotulosMeses, array_values($serieQtd), "Quantidade de vendas por mês nos últimos 12 meses"); ?>
          </section>
        </div>

        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-novos-usuarios">
            <h2 id="t-novos-usuarios">Novos usuários por mês</h2>
            <p class="adm-card-sub">Empresas cadastradas nos últimos 12 meses.</p>
            <?php echo svgBarras($rotulosMeses, array_values($serieUsuarios), "Novos usuários por mês nos últimos 12 meses"); ?>
          </section>
          <section class="adm-card" aria-labelledby="t-novos-anuncios">
            <h2 id="t-novos-anuncios">Anúncios publicados por mês</h2>
            <p class="adm-card-sub">Anúncios criados nos últimos 12 meses.</p>
            <?php echo svgBarras($rotulosMeses, array_values($serieAnuncios), "Anúncios publicados por mês nos últimos 12 meses"); ?>
          </section>
        </div>

        <div class="adm-tres">
          <section class="adm-card" aria-labelledby="t-status-anuncios">
            <h2 id="t-status-anuncios">Anúncios por situação</h2>
            <?php echo svgRosca($fatiasAnuncios, "Anúncios por situação", inteiro($anu["total"])); ?>
          </section>
          <section class="adm-card" aria-labelledby="t-status-pedidos">
            <h2 id="t-status-pedidos">Pedidos por situação</h2>
            <?php echo svgRosca($fatiasPedidos, "Pedidos por situação"); ?>
          </section>
          <section class="adm-card" aria-labelledby="t-cat">
            <h2 id="t-cat">Anúncios por categoria</h2>
            <?php echo barrasHorizontais($itensCategoria); ?>
          </section>
        </div>

        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-receita-cat">
            <h2 id="t-receita-cat">Receita por categoria</h2>
            <?php echo barrasHorizontais($itensReceitaCat); ?>
          </section>
          <section class="adm-card" aria-labelledby="t-top">
            <h2 id="t-top">Maiores vendedores</h2>
            <?php if ($topVendedores): ?>
            <div class="adm-tabela-rolagem">
              <table class="adm-tabela">
                <caption class="visually-hidden">Empresas com maior receita em vendas</caption>
                <thead><tr><th scope="col">Empresa</th><th scope="col" class="num">Vendas</th><th scope="col" class="num">Receita</th></tr></thead>
                <tbody>
                <?php foreach ($topVendedores as $v): ?>
                  <tr>
                    <td><a href="usuario.php?cnpj=<?php echo h($v["cnpj"]); ?>"><?php echo h($v["nome_fantasia"]); ?></a></td>
                    <td class="num"><?php echo inteiro($v["vendas"]); ?></td>
                    <td class="num"><?php echo h(moeda($v["receita"])); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php else: ?><p class="adm-vazio">Ainda não há vendas.</p><?php endif; ?>
          </section>
        </div>

        <section class="adm-card" aria-labelledby="t-pedidos">
          <div class="adm-card-topo">
            <h2 id="t-pedidos">Últimos pedidos</h2>
            <a class="adm-ver-todos" href="pedidos.php">Ver todos</a>
          </div>
          <?php if ($ultimosPedidos): ?>
          <div class="adm-tabela-rolagem">
            <table class="adm-tabela">
              <caption class="visually-hidden">Pedidos mais recentes</caption>
              <thead><tr><th scope="col">Pedido</th><th scope="col">Data</th><th scope="col">Comprador</th><th scope="col">Itens</th><th scope="col" class="num">Valor</th><th scope="col">Situação</th></tr></thead>
              <tbody>
              <?php foreach ($ultimosPedidos as $p): ?>
                <tr>
                  <td><a href="pedidos.php?id=<?php echo (int)$p["id_pedido"]; ?>">#<?php echo (int)$p["id_pedido"]; ?></a></td>
                  <td><?php echo h(dataBr($p["data_criacao"])); ?></td>
                  <td><?php echo h($p["comprador"]); ?></td>
                  <td class="truncar"><?php echo h($p["itens"] ?? "—"); ?></td>
                  <td class="num"><?php echo h(moeda($p["valor_total"])); ?></td>
                  <td><?php echo badgeStatus($p["condicao_atual"]); ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?><p class="adm-vazio">Nenhum pedido ainda.</p><?php endif; ?>
        </section>

        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-cadastros">
            <div class="adm-card-topo">
              <h2 id="t-cadastros">Últimos cadastros</h2>
              <a class="adm-ver-todos" href="usuarios.php">Ver todos</a>
            </div>
            <?php if ($ultimosCadastros): ?>
            <div class="adm-tabela-rolagem">
              <table class="adm-tabela">
                <caption class="visually-hidden">Empresas cadastradas recentemente</caption>
                <thead><tr><th scope="col">Empresa</th><th scope="col">Cidade</th><th scope="col">Cadastro</th><th scope="col">Situação</th></tr></thead>
                <tbody>
                <?php foreach ($ultimosCadastros as $c): ?>
                  <tr>
                    <td><a href="usuario.php?cnpj=<?php echo h($c["cnpj"]); ?>"><?php echo h($c["nome_fantasia"]); ?></a></td>
                    <td><?php echo h($c["cidade"] . "/" . $c["uf"]); ?></td>
                    <td><?php echo h(dataBr($c["data_cadastro"])); ?></td>
                    <td><?php echo badgeVerificada($c["verificada"]); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php else: ?><p class="adm-vazio">Nenhuma empresa cadastrada.</p><?php endif; ?>
          </section>

          <section class="adm-card" aria-labelledby="t-anuncios-recentes">
            <div class="adm-card-topo">
              <h2 id="t-anuncios-recentes">Anúncios recentes</h2>
              <a class="adm-ver-todos" href="anuncios.php">Ver todos</a>
            </div>
            <?php if ($ultimosAnuncios): ?>
            <div class="adm-tabela-rolagem">
              <table class="adm-tabela">
                <caption class="visually-hidden">Anúncios publicados recentemente</caption>
                <thead><tr><th scope="col">Anúncio</th><th scope="col">Empresa</th><th scope="col" class="num">Valor</th><th scope="col">Situação</th></tr></thead>
                <tbody>
                <?php foreach ($ultimosAnuncios as $a): ?>
                  <tr>
                    <td class="truncar"><?php echo h($a["nome"]); ?></td>
                    <td><?php echo h($a["nome_fantasia"]); ?></td>
                    <td class="num"><?php echo h(moeda($a["valor"])); ?></td>
                    <td><?php echo badgeStatus($a["condicao"]); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php else: ?><p class="adm-vazio">Nenhum anúncio publicado.</p><?php endif; ?>
          </section>
        </div>

<?php adminRodape(); ?>
