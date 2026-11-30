<?php
// Detalhes de uma empresa: dados, indicadores, anúncios e pedidos.
require_once __DIR__ . "/_lib.php";
$admin = exigirAdmin($pdo);

$cnpj = preg_replace('/\D/', '', (string)($_GET["cnpj"] ?? ""));

if (adminRecebeuPost()) {
    $acao = (string)($_POST["acao"] ?? "");
    if (in_array($acao, ["verificar", "desverificar"], true) && strlen($cnpj) === 14) {
        try {
            $pdo->prepare("UPDATE EMPRESA SET verificada = ? WHERE cnpj = ?")
                ->execute([$acao === "verificar" ? 1 : 0, $cnpj]);
            adminFlash("ok", $acao === "verificar" ? "Empresa marcada como verificada." : "Verificação removida.");
        } catch (PDOException $e) {
            adminFlash("erro", "Não foi possível atualizar a empresa.");
        }
    }
    adminRedirecionar();
}

$empresa = null;
try {
    if (strlen($cnpj) === 14) {
        $empresa = consultarUma($pdo,
            "SELECT e.cnpj, e.razao_social, e.nome_fantasia, e.email, e.telefone, e.nome_responsavel,
                    e.data_cadastro, e.verificada,
                    en.cep, en.logradouro, en.numero, en.complemento, en.bairro, en.cidade, en.uf
               FROM EMPRESA e JOIN ENDERECO en ON en.id_endereco = e.id_endereco_fk
              WHERE e.cnpj = ?", [$cnpj]);
    }
    if ($empresa) {
        $ind = consultarUma($pdo,
            "SELECT
               (SELECT COUNT(*) FROM ANUNCIO WHERE cnpj_fk = ? AND condicao = 'ATIVO')   AS ativos,
               (SELECT COUNT(*) FROM ANUNCIO WHERE cnpj_fk = ? AND condicao = 'VENDIDO') AS vendidos,
               (SELECT COALESCE(SUM(ip.quantidade * ip.valor_unitario), 0)
                  FROM ITEM_PEDIDO ip
                  JOIN PEDIDO p  ON p.id_pedido = ip.id_pedido_pk_fk AND p.condicao_atual NOT IN ('CARRINHO','CANCELADO')
                  JOIN ANUNCIO a ON a.id_anuncio = ip.id_anuncio_pk_fk
                 WHERE a.cnpj_fk = ?) AS receita,
               (SELECT COUNT(*) FROM PEDIDO WHERE cnpj_comprador_fk = ?
                   AND condicao_atual NOT IN ('CARRINHO','CANCELADO')) AS compras,
               (SELECT COALESCE(AVG(nota), 0) FROM AVALIACAO WHERE cnpj_avaliado_fk = ?) AS nota,
               (SELECT COUNT(*) FROM AVALIACAO WHERE cnpj_avaliado_fk = ?) AS avaliacoes",
            [$cnpj, $cnpj, $cnpj, $cnpj, $cnpj, $cnpj]);

        $anuncios = consultar($pdo,
            "SELECT a.id_anuncio, a.nome, a.valor, a.condicao, a.data_publicacao, c.tipo AS categoria
               FROM ANUNCIO a JOIN CATEGORIA c ON c.id_categoria = a.id_categoria_fk
              WHERE a.cnpj_fk = ?
              ORDER BY a.data_publicacao DESC, a.id_anuncio DESC LIMIT 20", [$cnpj]);

        $compras = consultar($pdo,
            "SELECT id_pedido, data_criacao, condicao_atual, valor_total
               FROM PEDIDO WHERE cnpj_comprador_fk = ? AND condicao_atual <> 'CARRINHO'
              ORDER BY data_criacao DESC, id_pedido DESC LIMIT 10", [$cnpj]);

        $vendas = consultar($pdo,
            "SELECT DISTINCT p.id_pedido, p.data_criacao, p.condicao_atual, p.valor_total, comp.nome_fantasia AS comprador
               FROM PEDIDO p
               JOIN ITEM_PEDIDO ip ON ip.id_pedido_pk_fk = p.id_pedido
               JOIN ANUNCIO a      ON a.id_anuncio = ip.id_anuncio_pk_fk
               JOIN EMPRESA comp   ON comp.cnpj = p.cnpj_comprador_fk
              WHERE a.cnpj_fk = ? AND p.condicao_atual <> 'CARRINHO'
              ORDER BY p.data_criacao DESC, p.id_pedido DESC LIMIT 10", [$cnpj]);
    }
} catch (PDOException $e) {
    $empresa = null;
}

if (!$empresa) {
    http_response_code(404);
    adminTopo($admin, "Empresa não encontrada", "usuarios");
    echo '<p class="adm-vazio">Não encontramos essa empresa.</p><p><a class="btn btn-ghost btn-sm" href="usuarios.php">← Voltar para usuários</a></p>';
    adminRodape();
    exit;
}

adminTopo($admin, $empresa["nome_fantasia"], "usuarios", "CNPJ " . cnpjFmt($empresa["cnpj"]));
$endereco = $empresa["logradouro"] . ", " . $empresa["numero"]
          . ($empresa["complemento"] ? " — " . $empresa["complemento"] : "")
          . " · " . $empresa["bairro"] . " · " . $empresa["cidade"] . "/" . $empresa["uf"] . " · CEP " . $empresa["cep"];
?>
        <p><a class="adm-ver-todos" href="usuarios.php">← Voltar para usuários</a></p>

        <div class="kpi-grade kpi-grade-compacta">
          <article class="kpi"><h3 class="kpi-rotulo">Anúncios ativos</h3><p class="kpi-valor"><?php echo inteiro($ind["ativos"]); ?></p><p class="kpi-detalhe"><?php echo inteiro($ind["vendidos"]); ?> vendidos</p></article>
          <article class="kpi kpi-destaque"><h3 class="kpi-rotulo">Receita em vendas</h3><p class="kpi-valor"><?php echo h(moeda($ind["receita"])); ?></p><p class="kpi-detalhe">Pedidos não cancelados</p></article>
          <article class="kpi"><h3 class="kpi-rotulo">Compras feitas</h3><p class="kpi-valor"><?php echo inteiro($ind["compras"]); ?></p><p class="kpi-detalhe">Como comprador</p></article>
          <article class="kpi"><h3 class="kpi-rotulo">Avaliação</h3><p class="kpi-valor"><?php echo (int)$ind["avaliacoes"] > 0 ? number_format((float)$ind["nota"], 1, ",", ".") . " / 5" : "—"; ?></p><p class="kpi-detalhe"><?php echo inteiro($ind["avaliacoes"]); ?> avaliações</p></article>
        </div>

        <section class="adm-card" aria-labelledby="t-dados">
          <div class="adm-card-topo">
            <h2 id="t-dados">Dados da empresa</h2>
            <?php echo badgeVerificada($empresa["verificada"]); ?>
          </div>
          <dl class="adm-dados">
            <div><dt>Razão social</dt><dd><?php echo h($empresa["razao_social"]); ?></dd></div>
            <div><dt>Nome fantasia</dt><dd><?php echo h($empresa["nome_fantasia"]); ?></dd></div>
            <div><dt>Responsável</dt><dd><?php echo h($empresa["nome_responsavel"] ?: "—"); ?></dd></div>
            <div><dt>E-mail</dt><dd><?php echo h($empresa["email"]); ?></dd></div>
            <div><dt>Telefone</dt><dd><?php echo h($empresa["telefone"]); ?></dd></div>
            <div><dt>Cadastro</dt><dd><?php echo h(dataHoraBr($empresa["data_cadastro"])); ?></dd></div>
            <div class="adm-dados-largo"><dt>Endereço</dt><dd><?php echo h($endereco); ?></dd></div>
          </dl>
          <form method="POST" action="usuario.php?cnpj=<?php echo h($empresa["cnpj"]); ?>" class="adm-acoes-linha">
            <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
            <?php if ($empresa["verificada"]): ?>
              <input type="hidden" name="acao" value="desverificar">
              <button type="submit" class="btn btn-ghost btn-sm" data-confirmar="Remover a verificação desta empresa?">Remover verificação</button>
            <?php else: ?>
              <input type="hidden" name="acao" value="verificar">
              <button type="submit" class="btn btn-primary btn-sm">Marcar como verificada</button>
            <?php endif; ?>
          </form>
        </section>

        <section class="adm-card" aria-labelledby="t-an">
          <h2 id="t-an">Anúncios da empresa</h2>
          <?php if ($anuncios): ?>
          <div class="adm-tabela-rolagem">
            <table class="adm-tabela">
              <caption class="visually-hidden">Anúncios publicados pela empresa</caption>
              <thead><tr><th scope="col">Anúncio</th><th scope="col">Categoria</th><th scope="col" class="num">Valor</th><th scope="col">Publicado</th><th scope="col">Situação</th></tr></thead>
              <tbody>
              <?php foreach ($anuncios as $a): ?>
                <tr>
                  <td class="truncar"><?php echo h($a["nome"]); ?></td>
                  <td><?php echo h($a["categoria"]); ?></td>
                  <td class="num"><?php echo h(moeda($a["valor"])); ?></td>
                  <td><?php echo h(dataBr($a["data_publicacao"])); ?></td>
                  <td><?php echo badgeStatus($a["condicao"]); ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?><p class="adm-vazio">Esta empresa ainda não publicou anúncios.</p><?php endif; ?>
        </section>

        <div class="adm-duas">
          <section class="adm-card" aria-labelledby="t-vendas">
            <h2 id="t-vendas">Últimas vendas</h2>
            <?php if ($vendas): ?>
            <div class="adm-tabela-rolagem">
              <table class="adm-tabela">
                <caption class="visually-hidden">Pedidos em que a empresa vendeu</caption>
                <thead><tr><th scope="col">Pedido</th><th scope="col">Data</th><th scope="col">Comprador</th><th scope="col" class="num">Valor</th><th scope="col">Situação</th></tr></thead>
                <tbody>
                <?php foreach ($vendas as $p): ?>
                  <tr>
                    <td><a href="pedidos.php?id=<?php echo (int)$p["id_pedido"]; ?>">#<?php echo (int)$p["id_pedido"]; ?></a></td>
                    <td><?php echo h(dataBr($p["data_criacao"])); ?></td>
                    <td><?php echo h($p["comprador"]); ?></td>
                    <td class="num"><?php echo h(moeda($p["valor_total"])); ?></td>
                    <td><?php echo badgeStatus($p["condicao_atual"]); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php else: ?><p class="adm-vazio">Nenhuma venda.</p><?php endif; ?>
          </section>

          <section class="adm-card" aria-labelledby="t-compras">
            <h2 id="t-compras">Últimas compras</h2>
            <?php if ($compras): ?>
            <div class="adm-tabela-rolagem">
              <table class="adm-tabela">
                <caption class="visually-hidden">Pedidos em que a empresa comprou</caption>
                <thead><tr><th scope="col">Pedido</th><th scope="col">Data</th><th scope="col" class="num">Valor</th><th scope="col">Situação</th></tr></thead>
                <tbody>
                <?php foreach ($compras as $p): ?>
                  <tr>
                    <td><a href="pedidos.php?id=<?php echo (int)$p["id_pedido"]; ?>">#<?php echo (int)$p["id_pedido"]; ?></a></td>
                    <td><?php echo h(dataBr($p["data_criacao"])); ?></td>
                    <td class="num"><?php echo h(moeda($p["valor_total"])); ?></td>
                    <td><?php echo badgeStatus($p["condicao_atual"]); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php else: ?><p class="adm-vazio">Nenhuma compra.</p><?php endif; ?>
          </section>
        </div>
<?php adminRodape(); ?>
