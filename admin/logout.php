<?php
// Encerra só a sessão do admin (não mexe no login de empresa do site).
require_once __DIR__ . "/_lib.php";
adminCabecalhosSeguros();

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && csrf_valido()) {
    unset($_SESSION["admin_id"], $_SESSION["admin_ultimo"], $_SESSION["admin_flash"]);
    session_regenerate_id(true);
}
header("Location: login.php");
exit;
