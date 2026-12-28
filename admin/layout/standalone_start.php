<?php
$adminPageTitle = is_string($adminPageTitle ?? null) ? $adminPageTitle : 'Panel Admin';
$adminPageIcon = is_string($adminPageIcon ?? null) ? $adminPageIcon : 'bi-grid-1x2-fill';
?>
<div class="main-content">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="mobile-topbar">
        <button id="menuToggle" type="button" aria-label="Buka navigasi">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <h2><?= htmlspecialchars($adminPageTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
        <div class="notif-icon" aria-hidden="true">
            <i class="bi <?= htmlspecialchars($adminPageIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
        </div>
    </div>

    <div class="admin-page-shell">
