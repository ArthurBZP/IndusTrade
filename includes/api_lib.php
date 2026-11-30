<?php
// Funções comuns dos endpoints JSON da pasta api/.
require_once __DIR__ . "/sessao.php";
require_once __DIR__ . "/conexao.php";

function api_responder($dados, $status = 200) {
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_exigir_login() {
    if (!isset($_SESSION["id"])) {
        api_responder(["ok" => false, "erro" => "login"], 401);
    }
    return (string)$_SESSION["id"];
}
