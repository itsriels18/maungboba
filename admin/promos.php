<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$promos = mysqli_query($conn, "
    SELECT *,
        CASE
            WHEN aktif <> 1 THEN 'Nonaktif'
            WHEN mulai_pada > NOW() THEN 'Belum mulai'
            WHEN berakhir_pada < NOW() THEN 'Kedaluwarsa'
            WHEN batas_penggunaan IS NOT NULL
                 AND jumlah_penggunaan >= batas_penggunaan THEN 'Kuota habis'
            ELSE 'Tampil untuk pelanggan'
        END AS visibilitas_customer
    FROM promo
    ORDER BY dibuat_pada DESC
");
if (!$promos) {
    error_log('Promo list query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Daftar promo gagal dimuat.');
}

$errors = [
    'data' => 'Periksa kembali kode, diskon, masa berlaku, dan batas penggunaan.',
    'duplicate' => 'Kode promo sudah digunakan.',
    'save' => 'Promo gagal disimpan.'
];
$errorKey = is_string($_GET['error'] ?? null) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Promo</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <link href="../assets/css/admin-theme.css?v=6" rel="stylesheet">
</head>
<body class="admin-standalone admin-role">
<?php $adminPageTitle = 'Promo'; $adminPageIcon = 'bi-ticket-perforated'; include __DIR__ . '/layout/standalone_start.php'; ?>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Kelola Promo</h1>
        <a class="btn btn-outline-secondary" href="index.php">Dashboard</a>
    </div>
    <?php if (isset($_GET['success'])) { ?>
        <div class="alert alert-success">Promo berhasil diperbarui.</div>
    <?php } elseif (isset($errors[$errorKey])) { ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors[$errorKey], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php } ?>

    <section class="card mb-4">
        <div class="card-header">Buat voucher</div>
        <div class="card-body">
            <form action="../process/save_promo.php" method="POST" class="row g-3">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="create">
                <div class="col-md-4">
                    <label class="form-label" for="kode">Kode voucher</label>
                    <input class="form-control text-uppercase" id="kode" name="kode" maxlength="50" pattern="[A-Za-z0-9_-]+" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tipe">Jenis diskon</label>
                    <select class="form-select" id="tipe" name="tipe_diskon">
                        <option value="persen">Persen</option>
                        <option value="nominal">Nominal rupiah</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="nilai">Nilai diskon</label>
                    <input class="form-control" id="nilai" name="nilai_diskon" type="number" min="1" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="minimum">Minimum belanja (Rp)</label>
                    <input class="form-control" id="minimum" name="minimal_belanja" type="number" min="0" value="0" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="maksimum">Maksimum diskon (Rp, opsional)</label>
                    <input class="form-control" id="maksimum" name="maksimal_diskon" type="number" min="1">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="batas">Batas pemakaian (opsional)</label>
                    <input class="form-control" id="batas" name="batas_penggunaan" type="number" min="1">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mulai">Mulai</label>
                    <input class="form-control" id="mulai" name="mulai_pada" type="datetime-local" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="berakhir">Berakhir</label>
                    <input class="form-control" id="berakhir" name="berakhir_pada" type="datetime-local" required>
                </div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Simpan promo</button></div>
            </form>
        </div>
    </section>

    <section class="card">
        <div class="card-header">Voucher terdaftar</div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead><tr><th>Kode</th><th>Diskon</th><th>Masa berlaku</th><th>Penggunaan</th><th>Status</th><th>Visibilitas customer</th><th></th></tr></thead>
                <tbody>
        <?php if (mysqli_num_rows($promos) === 0) { ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada voucher yang dibuat.</td></tr>
        <?php } ?>
                <?php while ($promo = mysqli_fetch_assoc($promos)) {
                    $usageLimitText = $promo['batas_penggunaan'] === null
                        ? (int) $promo['jumlah_penggunaan'] . ' / tanpa batas'
                        : (int) $promo['jumlah_penggunaan'] . ' / ' . (int) $promo['batas_penggunaan'];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($promo['kode'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= $promo['tipe_diskon'] === 'persen'
                            ? (int) $promo['nilai_diskon'] . '%'
                            : 'Rp ' . number_format((int) $promo['nilai_diskon'], 0, ',', '.'); ?></td>
                        <td><?= htmlspecialchars($promo['mulai_pada'] . ' — ' . $promo['berakhir_pada'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($usageLimitText, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="admin-status <?= (int) $promo['aktif'] === 1 ? 'is-active' : 'is-inactive'; ?>">
                                <?= (int) $promo['aktif'] === 1 ? 'Aktif' : 'Nonaktif'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="admin-status <?= $promo['visibilitas_customer'] === 'Tampil untuk pelanggan' ? 'is-active' : 'is-inactive'; ?>">
                                <?= htmlspecialchars($promo['visibilitas_customer'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td>
                            <form action="../process/save_promo.php" method="POST">
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $promo['id_promo']; ?>">
                                <button class="btn btn-sm btn-outline-secondary" type="submit">
                                    <?= (int) $promo['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/layout/standalone_end.php'; ?>
</body>
</html>
