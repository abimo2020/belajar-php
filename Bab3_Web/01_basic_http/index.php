<?php

declare(strict_types=1);

// 1. Set header json
header("Content-Type: application/json; charset=utf-8");

// 2. Informasi request
$method = $_SERVER["REQUEST_METHOD"];
$path = parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH);

// 3. Data dari client
$query = $_GET; // query param
$form = $_POST; // body form (x-www-form-urlencoded)
$raw = file_get_contents("php://input"); // raw body (dipakai di json)
$json = json_decode($raw,true); // null kalau invalid json

function response(array $data, int $status = 200) : never {
    http_response_code($status);
    echo json_encode($data,JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Routing sederhana
if ($method === "GET" && $path ==="/"){
    response(["message"=>"Server PHP jalan", "time" => date("c")]);
}

if ($method === "GET" && $path === "/halo"){
    $name = trim($query["name"]??"bro");
    response(["message"=>"Halo, $name!"]);
}

if ($method === "POST" && $path==="/notes"){
    if(!is_array($json) || trim((string) ($json["value"]??""))===""){
        response(["error"=>"field value wajib diisi."],422);
    }

    response([
        "message" => "note diterima",
        "data" => trim((string) ($json["value"])),
    ]);
}

if ($method === "GET" && $path ==="/debug"){
    response([
        "method" => $method,
        "path" => $path,
        "query" => $query,
        "headers" => getallheaders(),
        "body" => $raw,
    ]);
}

// Gaada yang match
response(["error" => "endpoint tidak ditemukan"],404);

