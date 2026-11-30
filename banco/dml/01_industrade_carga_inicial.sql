-- Executar depois do banco/ddl/01_industrade_tabelas.sql (linhas abaixo copiadas do cabecalho do script original)
USE industrade;
SET NAMES utf8mb4;

-- // INSERTS //

INSERT INTO ENDERECO
(cep, logradouro, numero, complemento, bairro, cidade, uf)
VALUES
('11111-111', 'Rua das Industrias', '450', 'Galpao 02', 'Distrito Industrial', 'Rio Claro', 'SP'),
('22222-222', 'Avenida da Producao', '820', 'Bloco B', 'Jardim Industrial', 'Araras', 'SP'),
('33333-333', 'Rua dos Transportes', '1250', 'Galpao 05', 'Parque Industrial', 'Limeira', 'SP'),
('44444-444', 'Avenida da Energia', '300', 'Sala 04', 'Distrito Empresarial', 'Campinas', 'SP');


-- =====================================================
-- 2. EMPRESAS (USUARIOS)
-- =====================================================

INSERT INTO EMPRESA
(cnpj, razao_social, nome_fantasia, email, telefone,
 senha, nome_responsavel, id_endereco_fk)
VALUES
('11111111000111',
 'Metalurgica Horizonte Ltda.',
 'Horizonte Metais',
 'contato@horizontemetais.example',
 '(19) 90000-0001',
 SHA2('Metal@2026', 256),
 'Ricardo Almeida Santos',
 (SELECT id_endereco FROM ENDERECO WHERE cep = '11111-111')),

('22222222000122',
 'Polimeros Brasil Industria Ltda.',
 'PolyBrasil',
 'comercial@polybrasil.example',
 '(19) 90000-0002',
 SHA2('Plastico@2026', 256),
 'Fernanda Oliveira Costa',
 (SELECT id_endereco FROM ENDERECO WHERE cep = '22222-222')),

('33333333000133',
 'Transmov Equipamentos Industriais Ltda.',
 'Transmov Logistica',
 'vendas@transmov.example',
 '(19) 90000-0003',
 SHA2('Logistica@2026', 256),
 'Marcelo Henrique Ferreira',
 (SELECT id_endereco FROM ENDERECO WHERE cep = '33333-333')),

('44444444000144',
 'EletroPower Solucoes Energeticas Ltda.',
 'EletroPower',
 'atendimento@eletropower.example',
 '(19) 90000-0004',
 SHA2('Energia@2026', 256),
 'Camila Rodrigues Martins',
 (SELECT id_endereco FROM ENDERECO WHERE cep = '44444-444'));


-- =====================================================
-- 3. CATEGORIAS
-- =====================================================

INSERT INTO CATEGORIA (tipo)
VALUES
('Metalmecânica'),
('Movimentação e logística'),
('Embalagem e plástico'),
('Energia');


-- =====================================================
-- 4. ANUNCIOS
-- 20 ANUNCIOS - 5 PARA CADA EMPRESA
-- =====================================================

INSERT INTO ANUNCIO
(nome, descricao, estado_conservacao,
 data_publicacao, condicao, valor, tipo_preco,
 cnpj_fk, id_categoria_fk, condicao_item)
VALUES

-- EMPRESA 1: HORIZONTE METAIS (ANUNCIOS 1 A 5)

( 'Torno CNC Industrial Haas ST-10',
 'Equipamento para usinagem de pecas metalicas cilindricas, com operacoes automatizadas de corte e acabamento.',
 'Bom', CURDATE(), 'ATIVO', 185000.00, 'NEGOCIAVEL',
 '11111111000111', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Usado'),

( 'Empilhadeira Industrial Toyota 8FG25',
 'Empilhadeira utilizada para transportar e elevar cargas, pallets e mercadorias em depositos e centros logisticos.',
 'Excelente', CURDATE(), 'ATIVO', 98000.00, 'FIXO',
 '11111111000111', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Movimentação e logística'), 'Seminovo'),

( 'Inversor Solar Fronius Symo',
 'Inversor trifasico utilizado em sistemas fotovoltaicos comerciais para converter energia eletrica.',
 'Excelente', CURDATE(), 'ATIVO', 14500.00, 'NEGOCIAVEL',
 '11111111000111', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Energia'), 'Novo'),

( 'Chapas de Aco Carbono ASTM A36',
 'Chapas metalicas utilizadas na fabricacao de estruturas, suportes, equipamentos e componentes industriais.',
 'Excelente', CURDATE(), 'ATIVO', 12500.00, 'FIXO',
 '11111111000111', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Novo'),

( 'Resina Termoplastica de Polipropileno',
 'Granulos de polipropileno utilizados na fabricacao de embalagens, recipientes e componentes plasticos.',
 'Excelente', CURDATE(), 'ATIVO', 8900.00, 'NEGOCIAVEL',
 '11111111000111', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Embalagem e plástico'), 'Novo'),


-- EMPRESA 2: POLYBRASIL (ANUNCIOS 6 A 10)

( 'Prensa Dobradeira CNC TRUMPF',
 'Maquina utilizada para dobrar chapas metalicas e fabricar componentes e estruturas industriais.',
 'Bom', CURDATE(), 'ATIVO', 210000.00, 'NEGOCIAVEL',
 '22222222000122', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Revisado'),

( 'Injetora Hidraulica Haitian Mars',
 'Equipamento utilizado para produzir pecas plasticas por injecao de material aquecido em moldes.',
 'Necessita reparos', CURDATE(), 'ATIVO', 32000.00, 'NEGOCIAVEL',
 '22222222000122', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Embalagem e plástico'), 'Para pecas'),

( 'Lote de Cabos Eletricos de Cobre',
 'Cabos com condutores de cobre utilizados em instalacoes eletricas industriais, paineis e sistemas de distribuicao.',
 'Bom', CURDATE(), 'ATIVO', 7800.00, 'FIXO',
 '22222222000122', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Energia'), 'Seminovo'),

( 'Filme Stretch Transparente Industrial',
 'Filme plastico extensivel utilizado para envolver pallets e proteger mercadorias durante transporte e armazenamento.',
 'Excelente', CURDATE(), 'ATIVO', 4200.00, 'FIXO',
 '22222222000122', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Embalagem e plástico'), 'Novo'),

( 'Lote de Pallets de Madeira',
 'Estruturas utilizadas para armazenar, acondicionar e transportar mercadorias em depositos e centros logisticos.',
 'Bom', CURDATE(), 'ATIVO', 3500.00, 'NEGOCIAVEL',
 '22222222000122', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Movimentação e logística'), 'Usado'),


-- EMPRESA 3: TRANSMOV LOGISTICA (ANUNCIOS 11 A 15)

( 'Compressor Atlas Copco GA 15',
 'Compressor industrial utilizado para alimentar ferramentas pneumaticas e sistemas industriais.',
 'Regular', CURDATE(), 'ATIVO', 18500.00, 'NEGOCIAVEL',
 '33333333000133', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Energia'), 'Usado'),

( 'Centro de Usinagem Mazak VCN-430A',
 'Maquina utilizada para fresagem, perfuracao e fabricacao de pecas metalicas com precisao.',
 'Excelente', CURDATE(), 'ATIVO', 280000.00, 'FIXO',
 '33333333000133', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Seminovo'),

( 'Transpaleteira Eletrica Toyota BT Levio',
 'Equipamento utilizado para movimentar pallets e mercadorias em armazens e ambientes industriais.',
 'Bom', CURDATE(), 'ATIVO', 12500.00, 'NEGOCIAVEL',
 '33333333000133', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Movimentação e logística'), 'Usado'),

( 'Lote de Lingotes de Aluminio',
 'Material metalico utilizado como materia-prima em processos de fundicao e fabricacao de componentes industriais.',
 'Excelente', CURDATE(), 'ATIVO', 16500.00, 'FIXO',
 '33333333000133', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Revisado'),

( 'Resina de Polietileno de Alta Densidade',
 'Materia-prima termoplastica utilizada na fabricacao de recipientes, caixas, pallets e embalagens rigidas.',
 'Excelente', CURDATE(), 'ATIVO', 7200.00, 'NEGOCIAVEL',
 '33333333000133', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Embalagem e plástico'), 'Novo'),


-- EMPRESA 4: ELETROPOWER (ANUNCIOS 16 A 20)

( 'Maquina de Corte a Laser TRUMPF TruLaser 1030',
 'Equipamento utilizado para cortar chapas metalicas com tecnologia de laser e controle computadorizado.',
 'Bom', CURDATE(), 'ATIVO', 195000.00, 'NEGOCIAVEL',
 '44444444000144', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Revisado'),

( 'Envasadora Automatica Industrial Krones',
 'Equipamento utilizado em linhas industriais para enchimento e processamento de embalagens de bebidas.',
 'Regular', CURDATE(), 'ATIVO', 85000.00, 'FIXO',
 '44444444000144', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Embalagem e plástico'), 'Usado'),

( 'Resina PET para Embalagens',
 'Resina utilizada na fabricacao de garrafas, recipientes e embalagens plasticas.',
 'Bom', CURDATE(), 'ATIVO', 5600.00, 'NEGOCIAVEL',
 '44444444000144', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Embalagem e plástico'), 'Seminovo'),

( 'Cimento Portland CP II',
 'Material utilizado em aplicacoes de construcao civil industrial, fabricacao de estruturas e obras de infraestrutura.',
 'Regular', CURDATE(), 'ATIVO', 1800.00, 'FIXO',
 '44444444000144', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Usado'),

( 'Chapas de Aco Inoxidavel AISI 304',
 'Chapas de aco inoxidavel utilizadas na fabricacao de equipamentos industriais, tanques, estruturas e componentes.',
 'Necessita reparos', CURDATE(), 'ATIVO', 4900.00, 'NEGOCIAVEL',
 '44444444000144', (SELECT id_categoria FROM CATEGORIA WHERE tipo = 'Metalmecânica'), 'Para pecas');


-- =====================================================
-- 5. MAQUINARIOS (10 REGISTROS)
-- =====================================================

INSERT INTO MAQUINARIO
(marca, modelo, ano_fabricacao,
 peso, dimensao, voltagem, id_anuncio_fk)
VALUES

('Haas', 'ST-10', 2020, 3585.00,
 '320x178x206 cm', '220V/440V', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Torno CNC Industrial Haas ST-10')),

('Toyota', '8FG25', 2023, 3560.00,
 '364x115x216 cm', 'Nao aplicavel', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Empilhadeira Industrial Toyota 8FG25')),

('Fronius', 'Symo Advanced 20.0-3-M', 2024, 43.40,
 '72.5x51x22.5 cm', '380/220V', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Inversor Solar Fronius Symo')),

('TRUMPF', 'TruBend 1060 Comfort', 2022, 5900.00,
 '276x191x250 cm', 'Trifasico', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Prensa Dobradeira CNC TRUMPF')),

('Haitian', 'MA900V/280', 2021, 3100.00,
 '435x116x187 cm', 'Trifasico', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Injetora Hidraulica Haitian Mars')),

('Atlas Copco', 'GA 15', 2019, 421.00,
 '160x80x150 cm', '220V/380V', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Compressor Atlas Copco GA 15')),

('Mazak', 'VCN-430A', 2022, 5500.00,
 '264.8x222x277.8 cm', '220V/380V', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Centro de Usinagem Mazak VCN-430A')),

('Toyota', 'BT Levio LWE160', 2021, 470.00,
 '170x72x130 cm', '24V', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Transpaleteira Eletrica Toyota BT Levio')),

('TRUMPF', 'TruLaser 1030', 2020, 6000.00,
 '450x220x220 cm', 'Trifasico', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Maquina de Corte a Laser TRUMPF TruLaser 1030')),

('Krones', 'Modulfill', 2018, 4500.00,
 '350x200x250 cm', '380V', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Envasadora Automatica Industrial Krones'));


-- =====================================================
-- 6. RECURSOS (10 REGISTROS)
-- =====================================================

INSERT INTO RECURSO
(nome, peso, quantidade,
 unidade_medida, id_anuncio_fk)
VALUES

('Aco carbono ASTM A36',
 2000.00, 2.00, 'Tonelada(t)', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Chapas de Aco Carbono ASTM A36')),

('Polipropileno PP',
 1000.00, 1.00, 'Tonelada(t)', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Resina Termoplastica de Polipropileno')),

('Cabo de cobre',
 200.00, 500.00, 'Metro(m)', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Lote de Cabos Eletricos de Cobre')),

('Filme stretch',
 250.00, 50.00, 'Caixa', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Filme Stretch Transparente Industrial')),

('Pallet de madeira',
 750.00, 50.00, 'Pallet', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Lote de Pallets de Madeira')),

('Aluminio em lingotes',
 1500.00, 1.50, 'Tonelada(t)', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Lote de Lingotes de Aluminio')),

('Polietileno de alta densidade PEAD',
 800.00, 800.00, 'Quilo', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Resina de Polietileno de Alta Densidade')),

('Polietileno tereftalato PET',
 500.00, 500.00, 'Quilo', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Resina PET para Embalagens')),

('Cimento Portland CP II',
 2000.00, 40.00, 'Caixa', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Cimento Portland CP II')),

('Aco inoxidavel AISI 304',
 600.00, 600.00, 'Quilo', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Chapas de Aco Inoxidavel AISI 304'));


INSERT INTO IMAGEM
(link, legenda, id_anuncio_fk)
VALUES
('https://commons.wikimedia.org/wiki/Special:FilePath/Small_CNC_Turning_Center.jpg?width=800', 'Torno CNC Haas ST-10', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Torno CNC Industrial Haas ST-10')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Forklift-Truck.jpg?width=800', 'Empilhadeira Toyota 8FG25', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Empilhadeira Industrial Toyota 8FG25')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Sunny_Boy_3000.jpg?width=800', 'Inversor Fronius Symo Advanced', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Inversor Solar Fronius Symo')),
('https://img.jeawincdn.com/resource/upfiles/173/images/b072cff1-478b-448f-8b20-40a8aa07a30f_zEjXVJ.jpg?fm=webp&q=80&s=8aaf2effe086e59d01c6ad926bc332ab', 'Chapas de aço carbono ASTM A36', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Chapas de Aco Carbono ASTM A36')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Plastic_pellets_for_injection_molding.jpg?width=800', 'Resina de polipropileno PP', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Resina Termoplastica de Polipropileno')),
('https://cdn.werktuigen.com/data/listing/img/vga/ms/45/62/7949447-04.jpg?v=1692132811', 'Prensa dobradeira TRUMPF TruBend 1060', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Prensa Dobradeira CNC TRUMPF')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Injection_moulding_machine.jpg?width=800', 'Injetora Haitian série MARS', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Injetora Hidraulica Haitian Mars')),
('https://m.zmscable.com/uploads/images/2023/10/25/1698207090944167.jpg', 'Cabos elétricos de cobre', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Lote de Cabos Eletricos de Cobre')),
('https://leonis.uz/images/detailed/14/5310.webp', 'Bobinas de filme stretch', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Filme Stretch Transparente Industrial')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Wooden_pallet_with_glove.jpg?width=800', 'Pallets de madeira', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Lote de Pallets de Madeira')),
('https://www.airsupply.co.uk/wp-content/uploads/2022/03/1dce033e-b2b5-4725-a203-2e81090fc099.jpg', 'Compressor Atlas Copco GA 15', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Compressor Atlas Copco GA 15')),
('https://www.mazak.com/adobe/dynamicmedia/deliver/dm-aid--a117f4c3-fe9f-4b99-b4a0-b1937dd14ac1/vcn430a-smoothc-kyoumensyou.png?preferwebp=true&quality=100&width=1920', 'Centro de usinagem Mazak VCN-430A', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Centro de Usinagem Mazak VCN-430A')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Ride-on_pallet_jack.jpg?width=800', 'Transpaleteira elétrica Toyota BT Levio LWE160', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Transpaleteira Eletrica Toyota BT Levio')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Lead_ingots.JPG?width=800', 'Lingotes de alumínio', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Lote de Lingotes de Aluminio')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Pre-production_plastic_pellets_(7656726070).jpg?width=800', 'Resina de polietileno de alta densidade PEAD', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Resina de Polietileno de Alta Densidade')),
('https://www.trumpf.com/filestorage/TRUMPF_Master/_processed_/6/3/csm_TruLaser-1030-fiber-L88-product-picture_54f1257069.jpg', 'Máquina de corte a laser TRUMPF TruLaser 1030', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Maquina de Corte a Laser TRUMPF TruLaser 1030')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Vodka_bottling_machine.jpg?width=800', 'Equipamento industrial Krones de envase', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Envasadora Automatica Industrial Krones')),
('https://commons.wikimedia.org/wiki/Special:FilePath/Plastic_pellets_for_injection_molding.jpg?width=800', 'Resina PET para embalagens', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Resina PET para Embalagens')),
('https://mobileimages.lowes.com/product/converted/723687/723687101012.jpg?size=pdhz', 'Cimento Portland', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Cimento Portland CP II')),
('https://rmi-steel.ru/upload/iblock/0d8/j89lgo3o3le1ltuknikl964cw0iieqx0.png', 'Chapas de aço inoxidável AISI 304', (SELECT id_anuncio FROM ANUNCIO WHERE nome = 'Chapas de Aco Inoxidavel AISI 304'));

COMMIT;


-- =====================================================
-- 7. CONSULTAS PARA CONFERIR OS CADASTROS
-- =====================================================

-- Conferir as quatro empresas

SELECT
    cnpj,
    razao_social,
    nome_fantasia,
    email
FROM EMPRESA;


-- Conferir os 20 anuncios e seus respectivos vendedores

SELECT
    A.id_anuncio,
    A.nome AS anuncio,
    E.nome_fantasia AS empresa,
    C.tipo AS categoria,
    A.condicao_item,
    A.estado_conservacao,
    A.valor
FROM ANUNCIO A
INNER JOIN EMPRESA E
    ON A.cnpj_fk = E.cnpj
INNER JOIN CATEGORIA C
    ON A.id_categoria_fk = C.id_categoria
ORDER BY A.id_anuncio;


-- Conferir a quantidade de anuncios por empresa

SELECT
    E.nome_fantasia,
    COUNT(A.id_anuncio) AS total_anuncios
FROM EMPRESA E
INNER JOIN ANUNCIO A
    ON E.cnpj = A.cnpj_fk
GROUP BY E.cnpj, E.nome_fantasia;


-- Conferir os maquinarios

SELECT
    A.nome,
    M.marca,
    M.modelo,
    M.ano_fabricacao
FROM MAQUINARIO M
INNER JOIN ANUNCIO A
    ON M.id_anuncio_fk = A.id_anuncio;


-- Conferir os recursos

SELECT
    A.nome,
    R.nome AS recurso,
    R.peso,
    R.quantidade,
    R.unidade_medida
FROM RECURSO R
INNER JOIN ANUNCIO A
    ON R.id_anuncio_fk = A.id_anuncio;