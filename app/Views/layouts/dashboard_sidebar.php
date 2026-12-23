<?php

$currentUser = Session::user();

$role = $currentUser['nama_peran'] ?? '';

$currentPage = $_GET['page'] ?? 'dashboard';

// Daftar menu berdasarkan peran pengguna
$menus = [

    // Menu Admin
    'Admin' => [

        [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer2',
            'page' => 'admin-dashboard'
        ],
        [
            'label' => 'Pengelolaan Pengguna',
            'icon' => 'bi-people',
            'page' => 'pengguna'
        ],
        [
            'label' => 'Kategori',
            'icon' => 'bi-tags',
            'page' => 'kategori'
        ],
        [
            'label' => 'Peralatan',
            'icon' => 'bi-backpack',
            'page' => 'peralatan'
        ],
        [
            'label' => 'Verifikasi Laporan',
            'icon' => 'bi-clipboard-check',
            'page' => 'laporan-kerusakan'
        ],
        [
            'label' => 'Persetujuan Denda',
            'icon' => 'bi-wallet2',
            'page' => 'denda'
        ],
        [
            'label' => 'Laporan Usaha',
            'icon' => 'bi-bar-chart',
            'page' => null
        ]

    ],

    // Menu Petugas Administrasi
    'Petugas Administrasi' => [

        [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer2',
            'page' => 'administrasi-dashboard'
        ],
        [
            'label' => 'Data Penyewaan',
            'icon' => 'bi-calendar-event',
            'page' => null
        ],
        [
            'label' => 'Konfirmasi Penyewaan',
            'icon' => 'bi-clipboard-check',
            'page' => 'konfirmasi-penyewaan'
        ],
        [
            'label' => 'Verifikasi Pembayaran',
            'icon' => 'bi-credit-card',
            'page' => 'verifikasi-pembayaran'
        ],
        [
            'label' => 'Data Pelanggan',
            'icon' => 'bi-people',
            'page' => null
        ]

    ],

    // Menu Petugas Gudang
    'Petugas Gudang' => [

        [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer2',
            'page' => 'gudang-dashboard'
        ],
        [
            'label' => 'Unit Inventaris',
            'icon' => 'bi-box-seam',
            'page' => 'unit-inventaris'
        ],
        [
            'label' => 'Alokasi Unit',
            'icon' => 'bi-clipboard-data',
            'page' => 'alokasi-unit'
        ],
        [
            'label' => 'Penyerahan Peralatan',
            'icon' => 'bi-box-arrow-up',
            'page' => 'penyerahan'
        ],
        [
            'label' => 'Pengembalian Peralatan',
            'icon' => 'bi-box-arrow-in-down',
            'page' => 'pengembalian'
        ],
        [
            'label' => 'Pemeriksaan Kondisi',
            'icon' => 'bi-search',
            'page' => null
        ],
        [
            'label' => 'Kerusakan dan Kehilangan',
            'icon' => 'bi-exclamation-triangle',
            'page' => 'laporan-kerusakan'
        ],
        [
            'label' => 'Pengajuan Denda',
            'icon' => 'bi-wallet2',
            'page' => 'denda'
        ]
    ],

    // Menu Pelanggan
    'Pelanggan' => [

        [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer2',
            'page' => 'pelanggan-dashboard'
        ],
        [
            'label' => 'Katalog Peralatan',
            'icon' => 'bi-backpack',
            'page' => 'katalog'
        ],
        [
            'label' => 'Pengajuan Penyewaan',
            'icon' => 'bi-calendar-plus',
            'page' => 'penyewaan-create'
        ],
        [
            'label' => 'Pembayaran',
            'icon' => 'bi-credit-card',
            'page' => null
        ],
        [
            'label' => 'Riwayat Penyewaan',
            'icon' => 'bi-clock-history',
            'page' => 'penyewaan'
        ],
        [
            'label' => 'Informasi Denda',
            'icon' => 'bi-exclamation-circle',
            'page' => 'denda-pelanggan'
        ]

    ]

];

// Mengambil menu sesuai peran pengguna
$roleMenus = $menus[$role] ?? [];

?>

<!-- Sidebar Dashboard -->
<aside class="dashboard-sidebar"
       id="dashboardSidebar">

    <!-- Brand Website -->
    <div class="sidebar-brand">

        <a href="index.php"
           class="text-decoration-none text-white">

            <i class="bi bi-tree-fill me-2"></i>

            Hiking Rental

        </a>

    </div>

    <!-- Informasi Peran -->
    <div class="sidebar-role">

        <i class="bi bi-person-badge me-2"></i>

        <?= htmlspecialchars(
            $role,
            ENT_QUOTES,
            'UTF-8'
        ); ?>

    </div>

    <!-- Navigasi Sidebar -->
    <nav class="sidebar-navigation">

        <div class="sidebar-label">

            MENU UTAMA

        </div>

        <?php foreach ($roleMenus as $menu): ?>

            <?php

            $isActive = $menu['page'] !== null
                && $currentPage === $menu['page'];

            ?>

            <?php if ($menu['page'] !== null): ?>

                <a href="index.php?page=<?= htmlspecialchars(
                        $menu['page'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                   class="sidebar-link <?= $isActive
                       ? 'active'
                       : ''; ?>"
                   <?= $isActive
                       ? 'aria-current="page"'
                       : ''; ?>>

                    <i class="bi <?= htmlspecialchars(
                        $menu['icon'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"></i>

                    <span>

                        <?= htmlspecialchars(
                            $menu['label'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </span>

                </a>

            <?php else: ?>

                <!-- Menu belum diimplementasikan -->
                <span class="sidebar-link disabled"
                      aria-disabled="true">

                    <i class="bi <?= htmlspecialchars(
                        $menu['icon'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"></i>

                    <span>

                        <?= htmlspecialchars(
                            $menu['label'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </span>

                </span>

            <?php endif; ?>

        <?php endforeach; ?>

        <div class="sidebar-label mt-4">

            MENU LAINNYA

        </div>

        <!-- Kembali ke Beranda -->
        <a href="index.php"
           class="sidebar-link">

            <i class="bi bi-house-door"></i>

            <span>Kembali ke Beranda</span>

        </a>

        <!-- Logout -->
        <form method="POST"
              action="index.php?page=logout">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(
                       Session::csrfToken(),
                       ENT_QUOTES,
                       'UTF-8'
                   ); ?>">

            <button type="submit"
                    class="sidebar-link sidebar-logout">

                <i class="bi bi-box-arrow-right"></i>

                <span>Keluar</span>

            </button>

        </form>

    </nav>

</aside>

<!-- Overlay Sidebar pada Smartphone -->
<div class="sidebar-overlay"
     id="sidebarOverlay">
</div>
