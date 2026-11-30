<?php
// Conexão com o banco MySQL (PDO). Ajuste host, usuário e senha aqui.
$usuario = "root";            // usuário do MySQL
$senha   = "";                // senha desse usuário
$host    = "localhost";
$porta   = "3307";
$banco   = "industrade";      // banco criado pelo Industrade.SQL

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Usa prepared statements de verdade (sem emulação do PDO).
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}
