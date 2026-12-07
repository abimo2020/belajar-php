<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => false,
]);

session_start();

header("Content-Type: application/json; charset=utf-8");

function response(array $data, int $status = 200): never{
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$oriPassword = "password123";
$users = [
    "abimo@gmail.com" => [
        "id" => 1,
        "name"=> "Bimo",
        "hash" => password_hash($oriPassword,PASSWORD_DEFAULT)
    ]
];

$method = $_SERVER["REQUEST_METHOD"];
$path = parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH);
$body = json_decode(file_get_contents("php://input"),true) ?? [];

// ---- LOGIN ----
if ($method === "POST" && $path === "/login") {
    $email = trim((string) ($body["email"]??""));
    $password = (string) ($body["password"]??"");

    $user = $users[$email] ?? null;

    $usedHash = $user["hash"] ?? password_hash("cadangan",PASSWORD_DEFAULT);
    $isMatch = password_verify($password,$usedHash) && $user != null;

    if(!$isMatch) {
        response(["error"=>"email atau password tidak cocok"],401);
    }

    session_regenerate_id(true); // ganti id session setelah login (cegah session fixation)
    $_SESSION["user_id"] = $user["id"];
    $_SESSION["name"] = $user["name"];

    response(["response"=>"Login berhasil", "name" => $user["name"]]);
}

if ($method === "GET" && $path === "/me"){
    if(!isset($_SESSION["user_id"])){
        response(["error"=>"unauthorized"],401);
    }
    response(["user_id"=>$_SESSION["user_id"], "name"=> $_SESSION["name"]]);
}

if ($method === "GET" && $path === "/hitung"){
    $_SESSION["hitung"] = ($_SESSION["hitung"]??0) +1;
    response(["kunjungan ke-"=>$_SESSION["hitung"],"session_id"=>session_id()]);
}

if ($method === "POST" && $path === "/logout") {
    $_SESSION =[];
    $param = session_get_cookie_params();
    setcookie(
        session_name(), "", [
            "expires" => time() - 3600,
            "path" => $param["path"],
            "httponly" => $param["httponly"],
            "samesite" => $param["samesite"],   
        ]
    );
    session_destroy();

    response(["message" => "logout berhasil"]);
}

response(["error" => "notfound endpoint"],404);