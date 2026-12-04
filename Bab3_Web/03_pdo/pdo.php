<?php

declare(strict_types=1);

function loadEnv(string $path) : array {
    if(!file_exists($path)){
        throw new RuntimeException("File .env tidak ditemukan");
    }

    return parse_ini_file($path) ? : [];
}

function connect(array $env) : PDO{
    $dsn = sprintf(
        "pgsql:host=%s;port=%s;dbname=%s",
        $env["DB_HOST"],
        $env["DB_PORT"],
        $env["DB_NAME"],
    );

    return new PDO($dsn,$env["DB_USER"],$env["DB_PASS"],[
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Error jadi exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Hasil assoc array
        PDO::ATTR_EMULATE_PREPARES => false, // prepare statement asli dari database
    ]);
}

try {
    $pdo = connect(loadEnv(__DIR__ . "/../.env"));

    echo "Terhubung ke POSTGRESQL" . PHP_EOL;

    // ------ 1. exec: perintah tanpa input pengguna (DDL) -----
    $pdo->exec("DROP TABLE IF EXISTS latihan_notes");
    $pdo->exec("
        CREATE TABLE latihan_notes(
            id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            title varchar(100) NOT NULL,
            is_done BOOL NOT NULL DEFAULT FALSE
        )
    ");

    // ------ 2. INSERT dengan prepared statement (placeholder ?) ------
    $stmt = $pdo->prepare("INSERT INTO latihan_notes (title) VALUES (?) RETURNING id");
    $stmt->execute(["Belajar PDO"]);
    $id = (int) $stmt->fetchColumn();
    echo "Insert pertama, id: $id" . PHP_EOL;

    // ----- 3. Placeholder bername (:name) dan bindValue -------
    $stmt = $pdo->prepare("INSERT INTO latihan_notes (title,is_done) VALUES (:title,:is_done) RETURNING id");
    $stmt->bindValue(":title","Belajar 2");
    $stmt->bindValue(":is_done",true, PDO::PARAM_BOOL);
    $stmt->execute();
    $id2 = (int) $stmt->fetchColumn();

    // Statement yang sama bisa dipake berulang
    $stmt = $pdo->prepare("INSERT INTO latihan_notes (title) VALUES (?)");
    foreach(["Belajar JOIN","Belajar Transaksi"] as $judul) {
        $stmt->execute([$judul]);
    }

    // ----- 4. SELECT: fetchAll, fetch, fetchColumn ------
    $all = $pdo->query("SELECT * FROM latihan_notes ORDER BY id")->fetchAll();
    foreach($all as $row) {
        $mark = $row["is_done"]?"[x]":"[ ]";
        echo "{$row['id']}. $mark {$row['title']}" . PHP_EOL;
    }

    $stmt = $pdo->prepare("SELECT * FROM latihan_notes WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    echo "Ditemukan: {$row['title']}" . PHP_EOL;

    $stmt->execute([9999]);
    var_dump($stmt->fetch());
    
    $total = (int) $pdo->query("SELECT COUNT(*) FROM latihan_notes")->fetchColumn();
    echo "Total row: $total" . PHP_EOL;

    // ----- 5. UPDATE dan DELETE: rowCount() = jumlah baris terdampak
    $stmt = $pdo->prepare("UPDATE latihan_notes SET is_done = :done WHERE id = :id");
    $stmt->bindValue(":done", true, PDO::PARAM_BOOL);
    $stmt->bindValue(":id",$id, PDO::PARAM_INT);
    $stmt->execute();
    echo "Baris diubah: " . $stmt->rowCount() . PHP_EOL;

    $stmt = $pdo->prepare("DELETE FROM latihan_notes WHERE id = ?");
    $stmt->execute([9999]);
    echo "Baris dihapus: " . $stmt->rowCount() . PHP_EOL;

    // ------ 6. Daftar nilai dinamis (IN) ------
    $ids = [$id,$id2];
    $placeholder = implode(", ", array_fill(0, count($ids),"?"));
    $stmt = $pdo->prepare("SELECT title FROM latihan_notes WHERE id IN ($placeholder)");
    $stmt->execute($ids);
    echo implode(" | ", $stmt->fetchAll(PDO::FETCH_COLUMN)) . PHP_EOL;

    // ----- 7. SQL Injection: cara yang salah dan benar ------
    $badInput = "' OR '1' = '1";

    // SALAH: input digabung langsung ke teks SQL
    $sql = "SELECT * FROM latihan_notes WHERE title = '$badInput'";
    echo "Query berbahaya $sql" . PHP_EOL;
    $bocor = $pdo->query($sql)->fetchAll();
    echo "Cara salah mengembalikan " . count($bocor) . " baris (seharusnya 0!)" . PHP_EOL;

    // BENAR: input dikirim terpisah 
    $stmt = $pdo->prepare("SELECT * FROM latihan_notes WHERE title = ?");
    $stmt->execute([$badInput]);
    echo "Cara benar mengembalikan " . count($stmt->fetchAll()) . " baris" . PHP_EOL;

    // Pencaria dengan like, tanda % ditambahkan di code bukan di query
    $keyword = "belajar";
    $stmt = $pdo->prepare("SELECT * FROM latihan_notes WHERE title ILIKE ?");
    $stmt->execute(["%$keyword%"]);
    echo count($stmt->fetchAll()) . " judul mengandung kata: $keyword" . PHP_EOL;

    // ------ 8. Transaction ---------
    try{
        $pdo->beginTransaction();

        $pdo->prepare("INSERT INTO latihan_notes (title) VALUES (?)")->execute(["Dalam transaksi A"]);
        $pdo->prepare("INSERT into latihan_notes (title) VALUES (?)")->execute([null]);

        $pdo->commit();
    }catch(PDOException $e){
        $pdo->rollBack();
        echo "Transaction canceled: " . $e->getMessage() . PHP_EOL;
    }

}catch(PDOException $e){
    echo "Error DB: " . $e->getMessage() . PHP_EOL;
    exit(1);
}catch(RuntimeException $e){
    echo $e->getMessage() . PHP_EOL;
    exit(1);
}