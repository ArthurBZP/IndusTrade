<?php
// Exige login: sem sessão, manda para a tela de login.
require_once __DIR__ . "/sessao.php";

// Se não estiver logado, manda para a tela de login
if (!isset($_SESSION["id"])) {
    header("Location: ../paginas/login.php");
    exit;
}
