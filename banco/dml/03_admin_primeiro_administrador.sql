-- Executar depois do banco/ddl/02_admin_tabelas.sql (linhas abaixo copiadas do cabecalho do script original)
USE industrade;
SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- (Opção B) Criar o administrador manualmente.
-- 1) Gere o hash da sua senha (no terminal, com PHP instalado):
--      php -r "echo password_hash('SUA_SENHA_FORTE_AQUI', PASSWORD_DEFAULT);"
-- 2) Cole o resultado no lugar de COLE_O_HASH_AQUI e descomente o INSERT:
-- ----------------------------------------------------------------------------
-- INSERT INTO ADMINISTRADOR (nome, email, senha)
-- VALUES ('Administrador', 'admin@seudominio.com.br', 'COLE_O_HASH_AQUI');
