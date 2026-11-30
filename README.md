# Industrade — organização do projeto

Marketplace B2B de maquinário industrial usado (PHP + MySQL + HTML/CSS/JS).

## Onde está cada coisa

```
Industrade/
├── index.php            Entrada do site: só redireciona para paginas/index.php
├── .htaccess            Endereços curtos (/sobre, /ajuda...) para as páginas institucionais
│
├── paginas/             TELAS que o usuário vê
│   ├── index.php            Página inicial (categorias e vitrine)
│   ├── anuncios.php         Catálogo com filtros
│   ├── anuncio.php          Detalhe de um anúncio
│   ├── vendedor.php         Perfil público do vendedor + avaliações
│   ├── cadastro.php         Criar conta (empresa)
│   ├── login.php            Entrar
│   ├── esqueci-senha.php    Recuperar senha (demonstrativo)
│   ├── perfil.php           Perfil da empresa logada
│   ├── perfil_editar.php    Editar dados e senha
│   ├── cadastro-anuncio.php Criar / editar anúncio
│   ├── pagamento.php        Pagamento (demonstrativo)
│   └── pedidos.php          Minhas compras
│
├── institucional/       Páginas do rodapé: sobre, ajuda, frete, termos, privacidade, regras-troca
│
├── acoes/               PROCESSAMENTO dos formulários (recebem POST, gravam no banco e redirecionam)
│   ├── cadastro_process.php   ← paginas/cadastro.php
│   ├── login_process.php      ← paginas/login.php
│   ├── logout.php             ← botão "Sair"
│   ├── anuncio_salvar.php     ← paginas/cadastro-anuncio.php
│   ├── anuncio_excluir.php    ← paginas/perfil.php
│   ├── foto_salvar.php        ← paginas/perfil.php (foto de perfil)
│   ├── compra_finalizar.php   ← paginas/pagamento.php
│   └── avaliacao_salvar.php   ← paginas/vendedor.php (avaliar vendedor)
│
├── api/                 Respostas em JSON lidas pelo JavaScript
│   ├── api_compras.php        Aba "Produtos Comprados" do perfil
│   ├── api_vendas.php         Sino de notificações de vendas
│   └── vendedor_contato.php   Pop-up "Conversar com o Vendedor"
│
├── includes/            Partes REUTILIZADAS (não são abertas direto pelo navegador)
│   ├── conexao.php            Conexão com o MySQL — ajuste usuário/senha aqui
│   ├── sessao.php             Sessão (login) e proteção CSRF
│   ├── protect.php            Exige login
│   ├── nav_cta.php            Botões do menu (Entrar / Perfil / Sair / tema)
│   ├── anuncio_lib.php        Funções de anúncios (cards, preços, categorias)
│   ├── foto_lib.php           Funções da foto de perfil
│   ├── api_lib.php            Funções comuns da pasta api/
│   ├── institucional_topo.php Cabeçalho das páginas institucionais
│   └── institucional_base.php Rodapé das páginas institucionais
│
├── admin/               PAINEL ADMINISTRATIVO (endereço: /admin/login.php)
│   ├── _lib.php               Funções do painel
│   ├── instalar.php           Cria o 1º administrador (só em localhost; apague depois)
│   ├── index.php              Dashboard
│   ├── usuarios.php / usuario.php   Empresas
│   ├── anuncios.php           Moderação de anúncios
│   ├── pedidos.php            Pedidos
│   └── conta.php, login.php, logout.php
│
├── assets/
│   ├── css/             Estilos (styles, header, mobile, tema, forms, modal, notificacoes, extras, visual, admin)
│   ├── js/              Scripts (tema, visual, forms, modal, anuncios, notificacoes, extras, admin, admin-ui)
│   └── img/             Logo e engrenagens das avaliações
│
├── uploads/             Fotos de perfil enviadas pelas empresas (scripts bloqueados)
│
├── banco/               BANCO DE DADOS (bloqueado para o navegador)
│   ├── ddl/                 Estrutura (CREATE)
│   │   ├── 01_industrade_tabelas.sql   12 tabelas do site
│   │   └── 02_admin_tabelas.sql        Tabelas do painel admin
│   └── dml/                 Dados (INSERT / UPDATE / SELECT / DELETE)
│       ├── 01_industrade_carga_inicial.sql      4 empresas, 4 categorias, 20 anúncios + consultas de conferência
│       ├── 02_industrade_exemplos_crud.sql      Exemplos de INSERT/UPDATE/SELECT/DELETE por tabela
│       └── 03_admin_primeiro_administrador.sql  INSERT do 1º admin (comentado)
│
└── _nao_utilizados/     Arquivos que nenhuma página carrega (ver abaixo)
```

A pasta `sessions/` é criada sozinha na primeira visita (guarda os logins).

**Fluxo de um formulário:** a tela em `paginas/` envia para um arquivo em `acoes/`, que grava no banco e redireciona de volta para uma tela.

## Como rodar (XAMPP / WAMP)

1. Copie a pasta `Industrade` para `htdocs`.
2. No MySQL, execute nesta ordem: `banco/ddl/01` → `banco/ddl/02` → `banco/dml/01` (o `dml/02` é opcional, com exemplos de CRUD).
3. Ajuste usuário e senha em `includes/conexao.php`.
4. Abra `http://localhost/Industrade/`.
5. Para o painel: abra `http://localhost/Industrade/admin/instalar.php` e depois apague esse arquivo.

## Itens não utilizados (destacados)

Nada foi apagado. No código, cada item está marcado com **`[NÃO UTILIZADO]`** (procure por esse texto).

### Arquivos
| Item | Situação |
|---|---|
| `_nao_utilizados/assets/css/premium.css` | Nenhuma página carrega este CSS. Foi movido para esta pasta. |

### CSS (regras sem nenhuma página que use a classe)
| Classe | Arquivos |
|---|---|
| `.search-form` | header.css, mobile.css, tema.css, visual.css — a barra de busca está desativada em todas as páginas |
| `.btn-outline-light` | styles.css, tema.css, visual.css |
| `.tag-troca` | styles.css, tema.css, visual.css (selo "Aceita troca", que não existe mais) |
| `.icon` | styles.css |
| `.inst-aviso` | extras.css, visual.css |
| `.grade-3` | forms.css |
| `.vendidos-resumo` | notificacoes.css |

### JavaScript
| Item | Situação |
|---|---|
| `forms.js` — bloco `form[data-destino]` | Nenhum formulário tem `data-destino` (sobra do protótipo em HTML). |

### Banco de dados (não foi alterado: só está listado aqui)
| Item | Situação |
|---|---|
| Tabela `MENSAGEM` | Nenhuma tela grava mensagens. Só é contada no dashboard do admin e checada ao excluir anúncio. As colunas `is_chatbot`, `cnpj_remetente_fk` e `cnpj_destinatario_fk` nunca são lidas (ficam para o ChatBot/chat futuro). |
| `ANUNCIO.condicao_item` | O site não lê nem grava esta coluna: a condição do item é guardada junto em `estado_conservacao` ("Usado / Bom"). |
| `MAQUINARIO.cod_maquinario`, `RECURSO.cod_recurso` | Chaves primárias que o PHP nunca consulta (as buscas usam `id_anuncio_fk`). |
| Situação `CARRINHO` em `PEDIDO` | O site não cria pedidos nessa situação (a compra já nasce como `REALIZADO`); só aparece nos filtros do admin. |

### Atenção (possível erro, não corrigido)
`ANUNCIO.condicao_item` é `NOT NULL` e não tem valor padrão, mas o `INSERT` de `acoes/anuncio_salvar.php` (e o exemplo de `INSERT INTO ANUNCIO` do `banco/dml/02`) não informa essa coluna. Com o MySQL em modo estrito, que é o padrão, **criar um anúncio pelo site pode dar erro**. Para corrigir, escolha uma das opções:
- dar um `DEFAULT` à coluna;
- incluir a coluna no `INSERT`.

## O que mudou nesta reorganização
- Os arquivos foram separados nas pastas acima, sem trocar nomes. Só os caminhos (links, `include`, `action`, redirecionamentos e `fetch`) foram ajustados.
- O SQL foi dividido em DDL e DML **sem alterar nenhuma linha**. Juntar as partes reproduz byte a byte os arquivos originais. Os arquivos de `dml/` ganharam no topo só o `USE industrade;`, copiado do original.
- Comentários enxutos: cada arquivo tem uma linha dizendo para que serve, e os rótulos curtos de seção foram mantidos. Saíram as explicações longas e o HTML comentado (código antigo de barra de busca e menu que não aparecia na tela).
- `includes/` e `banco/` ganharam `.htaccess` que bloqueia o acesso direto pelo navegador. Antes, os `.sql`, que contêm as senhas das contas de teste, podiam ser baixados.
