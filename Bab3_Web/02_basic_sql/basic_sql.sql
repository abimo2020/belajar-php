-- ============================================
-- 1. Membuat tabel (DDL)
-- ============================================
DROP TABLE IF EXISTS notes;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id          INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,   -- nomor urut otomatis
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(255) NOT NULL UNIQUE,                       -- tidak boleh kembar
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE notes (
    id          INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,   -- foreign key
    title       VARCHAR(100) NOT NULL,
    body        TEXT NOT NULL DEFAULT '',
    is_done     BOOLEAN NOT NULL DEFAULT FALSE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- ============================================
-- 2. CREATE: INSERT
-- ============================================
INSERT INTO users (name, email) VALUES
    ('Budi',  'budi@contoh.com'),
    ('Sari',  'sari@contoh.com'),
    ('Andi',  'andi@contoh.com');

INSERT INTO notes (user_id, title, body, is_done) VALUES
    (1, 'Belajar PHP',      'Bab 1 dan Bab 2',  TRUE),
    (1, 'Belajar SQL',      'CRUD dan JOIN',    FALSE),
    (1, 'Belajar PDO',      '',                 FALSE),
    (2, 'Belanja bulanan',  'Beras, minyak',    FALSE),
    (2, 'Bayar listrik',    '',                 TRUE);

-- RETURNING: minta database mengembalikan baris yang baru dibuat (khas PostgreSQL)
INSERT INTO users (name, email) VALUES ('Dewi', 'dewi@contoh.com') RETURNING id, name;

-- ============================================
-- 3. READ: SELECT
-- ============================================
SELECT * FROM users;
SELECT id, name FROM users ORDER BY name ASC;
SELECT * FROM notes WHERE is_done = FALSE;
SELECT * FROM notes WHERE user_id = 1 AND is_done = FALSE;
SELECT * FROM notes WHERE title ILIKE '%belajar%';        -- cari teks, abaikan besar-kecil
SELECT * FROM notes ORDER BY created_at DESC LIMIT 3;     -- 3 terbaru
SELECT * FROM notes ORDER BY id LIMIT 2 OFFSET 2;         -- halaman ke-2 (2 data per halaman)

-- Fungsi agregat
SELECT COUNT(*) AS total FROM notes;
SELECT COUNT(*) FILTER (WHERE is_done) AS selesai FROM notes;

-- Mengelompokkan: jumlah catatan per user
SELECT user_id, COUNT(*) AS jumlah
FROM notes
GROUP BY user_id
ORDER BY jumlah DESC;

-- ============================================
-- 4. UPDATE dan DELETE (SELALU pakai WHERE!)
-- ============================================
UPDATE notes SET is_done = TRUE WHERE id = 2;
UPDATE notes SET title = 'Belajar PDO dengan PostgreSQL', body = 'Prepared statement' WHERE id = 3
RETURNING id, title;

DELETE FROM notes WHERE id = 5;

-- ============================================
-- 5. JOIN: menggabungkan tabel
-- ============================================
-- INNER JOIN: hanya baris yang punya pasangan di kedua tabel
SELECT u.name, n.title, n.is_done
FROM notes n
JOIN users u ON u.id = n.user_id
ORDER BY u.name, n.id;

-- LEFT JOIN: semua user, termasuk yang belum punya catatan (kolom catatan jadi NULL)
SELECT u.name, COUNT(n.id) AS jumlah_catatan
FROM users u
LEFT JOIN notes n ON n.user_id = u.id
GROUP BY u.id, u.name
ORDER BY jumlah_catatan DESC;

-- ============================================
-- 6. Index: mempercepat pencarian
-- ============================================
CREATE INDEX idx_notes_user_id ON notes (user_id);

-- Lihat cara PostgreSQL menjalankan query
EXPLAIN SELECT * FROM notes WHERE user_id = 1;

-- ============================================
-- 7. Constraint melindungi data
-- ============================================
-- Coba satu per satu (masing-masing akan GAGAL, itu memang tujuannya):
-- INSERT INTO users (name, email) VALUES ('Budi Lagi', 'budi@contoh.com');   -- email kembar
-- INSERT INTO notes (user_id, title) VALUES (999, 'Yatim');                   -- user tidak ada
-- INSERT INTO notes (user_id, title) VALUES (1, NULL);                        -- title wajib

-- ON DELETE CASCADE: hapus user, catatannya ikut terhapus
DELETE FROM users WHERE id = 2;
SELECT * FROM notes WHERE user_id = 2;                    -- kosong

-- ============================================
-- 8. Transaksi: semua berhasil, atau tidak sama sekali
-- ============================================
BEGIN;
UPDATE notes SET is_done = TRUE WHERE user_id = 1;
-- ROLLBACK;    -- ganti COMMIT dengan ini untuk membatalkan semua perubahan di atas
COMMIT;

SELECT n.title, n.is_done FROM notes n WHERE user_id = 1;