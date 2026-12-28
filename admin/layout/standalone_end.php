    </div>
</div>

<nav class="bottom-navbar" aria-label="Navigasi cepat">
    <a href="index.php"><i class="bi bi-house-door" aria-hidden="true"></i><span>Dashboard</span></a>
    <a href="pesanan.php"><i class="bi bi-receipt" aria-hidden="true"></i><span>Pesanan</span></a>
    <a href="menu.php"><i class="bi bi-cup-straw" aria-hidden="true"></i><span>Menu</span></a>
    <a href="laporan.php"><i class="bi bi-bar-chart" aria-hidden="true"></i><span>Laporan</span></a>
</nav>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const closeSidebar = document.getElementById('closeSidebar');

menuToggle?.addEventListener('click', () => sidebar?.classList.add('active'));
closeSidebar?.addEventListener('click', () => sidebar?.classList.remove('active'));
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('btnLogout')?.addEventListener('click', function (event) {
    if (typeof Swal === 'undefined') {
        return;
    }

    event.preventDefault();
    Swal.fire({
        title: 'Keluar dari panel?',
        text: 'Sesi admin akan diakhiri.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, logout',
        cancelButtonText: 'Batal'
    }).then(result => {
        if (result.isConfirmed) {
            window.location.href = this.href;
        }
    });
});
</script>
