<?php

declare(strict_types=1);

/**
 * @return array{0: array, 1:array<string, string>} {data, error}
 */

function validateNote(array $input) : array {
    $errors = [];

    // Text wajib: trim, tidak boleh kosong, batas panjang
    $title = trim((string) ($input["title"]??""));
    if ($title === ""){
        $errors["title"] = "Judul tidak boleh kosong.";
    }elseif (mb_strlen($title) > 100){
        $errors["title"] = "Judul tidak boleh lebih dari 100 karakter.";
    }

    // Text optional
    $body = trim((string) ($input["body"]??""));
    if (mb_strlen($body)>5000) {
        $errors["body"] = "Isi maksimal 5000 karakter.";
    }

    // Numeric: filter_var dengan rentang
    $priority = filter_var(
        $input["priority"]??1,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range"=>1, "max_range"=>3]]
    );
    if($priority === false) {
        $errors["priority"] = "Prioritas harus berisi angka 1 sampai 3";
    }

    // BOOLEAN: FILTER_NULL_ON_FAILURE membedakan "false" dari bukan boolean
    $isDone = filter_var($input["is_done"]??false,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
    if ($isDone === null) {
        $errors["is_done"] = "is_done harus berupa true atau false";
    }

    // Email optional
    $email = trim((string) ($input["email"]??""));
    if($email !== "" && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors["email"] = "Format email tidak valid";
    }

    $data = [
        "title" => $title,
        "body" => $body,
        "priority" => $priority,
        "is_done" => $isDone,
        "email" => $email === "" ? null: $email
    ];

    return [$data,$errors];
}

$case = [
    "valid" => ["title" => "Catatan 1", "body" => "Catatan hari pertama", "priority" => 1, "is_done" => false, "email" => "abim@gmail.com"],
    "salah semua" => ["title" => "  ", "body" => str_repeat("a",5001), "priority" => 9, "is_done" => "mungkin", "email" => "bukan-email"],
    "tipe salah" => ["title" => ["bukan","string"], "priority" => "absd"]
];

foreach($case as $key => $value) {
    echo "=== $key ===" . PHP_EOL;

    try {
        [$data,$errors] = validateNote($value);
    }catch(Throwable $e) {
        echo " Error tak terduga: " . get_class($e) . PHP_EOL;
        continue;
    }
    echo $errors === []
        ? " OK: " . json_encode($data, JSON_UNESCAPED_UNICODE) . PHP_EOL
        : " 422: " . json_encode($errors, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

function orderColumn(string $asked) : string {
    $allowed = ["id", "title", "created_at"];

    return in_array($asked,$allowed,true) ? $asked:"id";
}

echo orderColumn("title") . PHP_EOL;
echo orderColumn("title; DROP TABLE book") . PHP_EOL;