-- Hak akses basis data produksi TAWNA (MySQL 8.4).
-- Migrasi dijalankan dengan akun terpisah yang memiliki hak DDL.
-- Akun aplikasi tidak boleh mengubah atau menghapus log audit (KNF-09),
-- sehingga hak diberikan per tabel, bukan per skema.

CREATE USER IF NOT EXISTS 'tawna_app'@'%' IDENTIFIED BY 'GANTI_KATA_SANDI';

-- 1. Hasilkan GRANT untuk semua tabel kecuali log_audit, lalu jalankan keluarannya.
SELECT CONCAT('GRANT SELECT, INSERT, UPDATE, DELETE ON `', table_schema, '`.`', table_name, '` TO ''tawna_app''@''%'';') AS perintah
FROM information_schema.tables
WHERE table_schema = 'tawna' AND table_name <> 'log_audit';

-- 2. log_audit: hanya baca dan tambah.
GRANT SELECT, INSERT ON tawna.log_audit TO 'tawna_app'@'%';
