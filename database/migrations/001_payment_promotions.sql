ALTER TABLE pesanan
    MODIFY COLUMN status_pesanan VARCHAR(24) NULL DEFAULT 'menunggu',
    ADD COLUMN status_pembayaran VARCHAR(24) NOT NULL DEFAULT 'menunggu_verifikasi',
    ADD COLUMN dibayar_pada DATETIME NULL,
    ADD COLUMN dibayar_oleh INT NULL,
    ADD COLUMN refund_pada DATETIME NULL,
    ADD COLUMN refund_oleh INT NULL,
    ADD COLUMN dibatalkan_pada DATETIME NULL,
    ADD COLUMN alasan_pembatalan VARCHAR(255) NULL,
    ADD COLUMN subtotal_harga BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN diskon_harga BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN kode_promo VARCHAR(50) NULL;

ALTER TABLE users
    MODIFY COLUMN role VARCHAR(20) NULL;

UPDATE pesanan
SET status_pembayaran = 'dibayar'
WHERE status_pesanan IN ('diproses', 'selesai');

CREATE INDEX idx_pesanan_payment_period ON pesanan (status_pembayaran, metode_pembayaran, tanggal);
CREATE INDEX idx_pesanan_status_recent ON pesanan (status_pesanan, id_pesanan);

CREATE TABLE promo (
    id_promo INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(50) NOT NULL,
    tipe_diskon ENUM('persen', 'nominal') NOT NULL,
    nilai_diskon BIGINT UNSIGNED NOT NULL,
    minimal_belanja BIGINT UNSIGNED NOT NULL DEFAULT 0,
    maksimal_diskon BIGINT UNSIGNED NULL,
    mulai_pada DATETIME NOT NULL,
    berakhir_pada DATETIME NOT NULL,
    batas_penggunaan INT UNSIGNED NULL,
    jumlah_penggunaan INT UNSIGNED NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    dibuat_oleh INT UNSIGNED NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_promo),
    UNIQUE KEY uq_promo_kode (kode),
    KEY idx_promo_active_dates (aktif, mulai_pada, berakhir_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promo_pemakaian (
    id_pemakaian BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_promo INT UNSIGNED NOT NULL,
    id_pesanan INT NOT NULL,
    digunakan_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pemakaian),
    UNIQUE KEY uq_promo_pesanan (id_promo, id_pesanan),
    KEY idx_promo_usage (id_promo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
