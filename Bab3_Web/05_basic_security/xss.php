<?php

declare(strict_types=1);

function e(string $text) : string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

// 1. Input jahat yang tersimpan sebagai "judul catatan" atau "komentar"
$input = '<script> alert("XSS") </script>';

echo "SALAH: <p>Halo $input<p>" . PHP_EOL;
echo "BENAR: <p>Halo ". e($input). "<p>" . PHP_EOL;

// 2. Menyusup lewat atribut HTML
$name = '" onmouseover="alert(1)';

echo 'SALAH: <input value="' . $name . ">" . PHP_EOL;
echo 'BENAR: <input value="' . e($name) . ">" . PHP_EOL;

// 3. strip_tags bukan solusi, tidak melindungi konteks atribut dan mudah dilewati
echo 'strip_tags: <input value="' .strip_tags($name) . ">" . PHP_EOL;

// 4. Menyisipkan data ke dalam script gunakan flag HEX
$data = ["name"=>'</script><script>alert(1)</script>'];

echo "SALAH: <script> const d = " . json_encode($data, JSON_UNESCAPED_SLASHES) . ";</script>" . PHP_EOL;
echo "BENAR: <script> const d = "
    . json_encode($data, JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT| JSON_HEX_TAG)
    . ";</script>" . PHP_EOL;

// 5. Escape dilakukan saat MENAMPILKAN, bukan saat menyimpan
// Data di DB tetap asli, tiap konteks (HTML,atrbut,JS) di escape sesuai kebutuhannya
