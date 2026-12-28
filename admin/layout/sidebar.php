<?php

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

require_once __DIR__ . '/../../config/koneksi.php';

$id_user = (int) ($_SESSION['id_user'] ?? 0);
$userQuery = mysqli_prepare($conn, 'SELECT nama_lengkap, role, foto FROM users WHERE id_user = ? LIMIT 1');
if (!$userQuery) {
    error_log('Sidebar user query could not be prepared: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Profil pengguna gagal dimuat.');
}
mysqli_stmt_bind_param($userQuery, 'i', $id_user);
if (!mysqli_stmt_execute($userQuery)) {
    error_log('Sidebar user query failed: ' . mysqli_stmt_error($userQuery));
    mysqli_stmt_close($userQuery);
    http_response_code(500);
    exit('Profil pengguna gagal dimuat.');
}
mysqli_stmt_bind_result($userQuery, $userName, $userRole, $userPhoto);
if (!mysqli_stmt_fetch($userQuery)) {
    mysqli_stmt_close($userQuery);
    http_response_code(401);
    exit('Akun pengguna tidak ditemukan.');
}
mysqli_stmt_close($userQuery);
$userLogin = [
    'nama_lengkap' => $userName,
    'role' => $userRole,
    'foto' => $userPhoto
];
$currentRole = strtolower(trim((string) $userRole));
$currentPage = basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));
$menuPages = ['menu.php', 'tambah_menu.php', 'edit_menu.php'];
?>

<div class="sidebar" id="sidebar">

    <button class="close-sidebar" id="closeSidebar" type="button" aria-label="Tutup menu">
        <i class="bi bi-x-lg"></i>
    </button>

   <div class="sidebar-profile">

<div class="profile-image">

    <?php if(!empty($userLogin['foto'])){ ?>

        <img
            src="../assets/uploads/profil/<?= htmlspecialchars($userLogin['foto'], ENT_QUOTES, 'UTF-8'); ?>"
            alt="Foto Profil"
            style="
                width:100%;
                height:100%;
                object-fit:cover;
                border-radius:50%;
            "
        >

    <?php } else { ?>

        <i class="bi bi-person-fill"></i>

    <?php } ?>

</div>

<div class="profile-info">
    <h4><?= htmlspecialchars($userLogin['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></h4>
    <p><?= htmlspecialchars(ucfirst($userLogin['role']), ENT_QUOTES, 'UTF-8'); ?></p>
</div>

</div>

    <ul class="sidebar-menu">

        <?php if (in_array($currentRole, ['admin', 'kasir'], true)) { ?>
        <li class="<?= $currentPage === 'index.php' ? 'active' : ''; ?>">
            <a href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-house-door"></i>
                Dashboard
            </a>
        </li>
        <?php } ?>

        <li class="<?= $currentPage === 'pesanan.php' ? 'active' : ''; ?>">
            <a href="pesanan.php" <?= $currentPage === 'pesanan.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-receipt"></i>
                Pesanan
            </a>
        </li>

        <?php if ($currentRole === 'admin') { ?>
        <li class="<?= in_array($currentPage, $menuPages, true) ? 'active' : ''; ?>">
            <a href="menu.php" <?= in_array($currentPage, $menuPages, true) ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-cup-straw"></i>
                Menu
            </a>
        </li>

        <li class="<?= $currentPage === 'stok.php' ? 'active' : ''; ?>">
            <a href="stok.php" <?= $currentPage === 'stok.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-box-seam"></i>
                Stok
            </a>
        </li>
        <?php } ?>

        <?php if (in_array($currentRole, ['admin', 'kasir'], true)) { ?>
        <li class="<?= $currentPage === 'laporan.php' ? 'active' : ''; ?>">
            <a href="laporan.php" <?= $currentPage === 'laporan.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-bar-chart"></i>
                Laporan
            </a>
        </li>
        <?php } ?>

        <?php if ($currentRole === 'admin') { ?>
        <li class="<?= $currentPage === 'pengaturan.php' ? 'active' : ''; ?>">
            <a href="pengaturan.php" <?= $currentPage === 'pengaturan.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-gear-fill"></i>
                Pengaturan
            </a>
        </li>
        <?php } ?>
        <?php if ($currentRole === 'admin') { ?>
        <li class="<?= $currentPage === 'users.php' ? 'active' : ''; ?>">
            <a href="users.php" <?= $currentPage === 'users.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-people-fill"></i>
                Pengguna
            </a>
        </li>
        <li class="<?= $currentPage === 'promos.php' ? 'active' : ''; ?>">
            <a href="promos.php" <?= $currentPage === 'promos.php' ? 'aria-current="page"' : ''; ?>>
                <i class="bi bi-ticket-perforated"></i>
                Promo
            </a>
        </li>
        <?php } ?>

    </ul>

    <div class="sidebar-footer">

        <a href="logout.php" class="logout-btn" id="btnLogout">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>

    </div>

</div>