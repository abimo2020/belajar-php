<?php

// praktek csrf

declare(strict_types=1);

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => false
]);
session_start();

function e(string $text) : string {
    return htmlspecialchars($text, ENT_SUBSTITUTE | ENT_QUOTES, "UTF-8");
}

function text(string $value, int $status = 200) :never{
    http_response_code($status);
    header("Content-Type: application/json");
    echo $value . PHP_EOL;
    exit;
}

$method = $_SERVER["REQUEST_METHOD"];
$path = parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH);

if ($method === "GET" && $path ==="/login-demo"){
    session_regenerate_id(true);
    $_SESSION["user_id"] = 1;
    $_SESSION["email"] = "abimo@gmail.com";
    text("Login demo berhasil");
}

if (!isset($_SESSION["user_id"])){
    text("Belum login, ke halaman /login-demo dulu", 401);
}

if ($method === "GET" && $path === "/form") {
    $_SESSION["csrf"] ??= bin2hex(random_bytes(32));

    text('<form method="post" action="ubah-email>
        <p> Email sekarang: ' . e($_SESSION["email"]) . '</p>
        <input name="email" value ="">
        <input type="hidden" name="csrf_token" value="' . e($_SESSION["csrf"]) .'">
        <button> Simpan </button>
        </form>');
}

// Action ubah data wajib cek token
if ($method === "POST" && $path === "/ubah-email"){
    $token = (string) ($_POST["csrf_token"]??"");
    $oriToken = (string) ($_SESSION["csrf"]??"");

    if($oriToken === "" || !hash_equals($oriToken,$token)) {
        text("403: Forbidden: token csrf tidak valid",403);
    }

    $email = filter_var(trim((string) ($_POST["email"]??"")),FILTER_VALIDATE_EMAIL);
    if ($email === false) {
        text("422: format email tidak valid",422);
    }

    $_SESSION["email"] = $email;
    text("Email telah diubah menjadi " . e($email));
}

text("404 Not Found",404);