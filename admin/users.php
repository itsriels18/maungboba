<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$usersQuery = mysqli_query(
    $conn,
    'SELECT id_user, username, nama_lengkap, role FROM users ORDER BY id_user'
);
if (!$usersQuery) {
    error_log('User list query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Daftar pengguna gagal dimuat.');
}

$errors = [
    'data' => 'Periksa kembali nama, username, password, dan peran.',
    'duplicate' => 'Username sudah digunakan.',
    'save' => 'Pengguna gagal disimpan.'
];
$errorKey = is_string($_GET['error'] ?? null) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <link href="../assets/css/admin-theme.css?v=6" rel="stylesheet">
</head>
<body class="admin-standalone admin-role">
<?php $adminPageTitle = 'Pengguna'; $adminPageIcon = 'bi-people-fill'; include __DIR__ . '/layout/standalone_start.php'; ?>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Kelola Pengguna</h1>
        <a class="btn btn-outline-secondary" href="index.php">Dashboard</a>
    </div>

    <?php if (isset($_GET['success'])) { ?>
        <div class="alert alert-success">Akun berhasil ditambahkan.</div>
    <?php } elseif (isset($errors[$errorKey])) { ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors[$errorKey], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php } ?>

    <section class="card mb-4">
        <div class="card-header">Tambah akun staf</div>
        <div class="card-body">
            <form action="../process/save_user.php" method="POST" class="row g-3">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="col-md-4">
                    <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                    <input class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" id="username" name="username" maxlength="80" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="password">Password sementara</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="8" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="role">Peran</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="kasir">Kasir</option>
                        <option value="dapur">Dapur</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Tambah pengguna</button>
                </div>
            </form>
        </div>
    </section>

    <section class="card">
        <div class="card-header">Akun terdaftar</div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Nama</th><th>Username</th><th>Peran</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($usersQuery) === 0) { ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada akun staf.</td></tr>
                <?php } ?>
                <?php while ($user = mysqli_fetch_assoc($usersQuery)) { ?>
                    <tr>
                        <td><?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="admin-status is-neutral"><?= htmlspecialchars(ucfirst($user['role']), ENT_QUOTES, 'UTF-8'); ?></span>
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
