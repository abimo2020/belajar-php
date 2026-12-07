<?php

declare(strict_types=1);

$pw = "passwordku123";

// 1. Hash: satu arah ga bisa dibalikin jadi password asli
$hashed = password_hash($pw,PASSWORD_DEFAULT);
echo "Hash1: $hashed" . PHP_EOL;

// 2. Password yang sama akan selalu menghasilkan hash yang berbeda (ada "salt" acak di hash)
echo "Hash2: " . password_hash($pw,PASSWORD_DEFAULT) . PHP_EOL;

// 3. Validasi menggunakan password_verify bukan pakai '==='
var_dump(password_verify($pw,$hashed));
var_dump(password_verify("asdasda",$hashed));

// 4. Anatomi hash: algoritma, cost, salt, dan hasil, semuanya ada didalam string
print_r(password_get_info($hashed));

// 5. Cost: makin tinggi makin lambat, sengaja dilakukan agar sulit ditebak massal
foreach([4,10,12] as $cost) {
    $start = microtime(true);
    password_hash($pw,PASSWORD_BCRYPT,["cost"=>$cost]);
    $duration = round((microtime(true)-$start)*1000);
    echo "Cost $cost: $duration ms" . PHP_EOL;
}

// 6. Hash lama bisa diupgrade saat user login
$oldHash = password_hash($pw,PASSWORD_BCRYPT,["cost"=>4]);
var_dump(password_needs_rehash($oldHash,PASSWORD_DEFAULT));

// 7. Perbandingan dengan cara yang salah
echo "md5: " . md5($pw) . PHP_EOL; // cepat tanpa salt
echo "sha1: " . sha1($pw) . PHP_EOL; // sama
echo "md5 selalu sama? " . (md5($pw) === md5($pw) ? "ya" : "tidak") . PHP_EOL; // ya
echo "sha1 selalu sama? " . (sha1($pw) === sha1($pw) ? "ya" : "tidak") . PHP_EOL; // ya

// 8. Random token (untuk login API, reset Password, dll)
$token = bin2hex(random_bytes(32)); // 64 karakter hex, aman secara kriptografi
echo "Token: $token" . PHP_EOL;

// Simpan hash dari token di DB, bukan token aslinya
$tokenHash = hash("sha256",$token);

// Bandingkan dengan hash_equals, tahan serangan timing
var_dump(hash_equals($tokenHash,hash("sha256",$token)));
var_dump(hash_equals($tokenHash,hash("sha256","token_salah")));