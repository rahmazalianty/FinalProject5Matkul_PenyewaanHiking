
<?php

$currentUser = Session::user();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars(
        str_replace(
            'Hiking Rental',
            'Rentara',
            $pageTitle ?? 'Dashboard - Rentara'
        ),
        ENT_QUOTES,
        'UTF-8'
    ); ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- Rentara Typography -->
    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Custom CSS Dashboard -->
    <link rel="stylesheet"
        href="assets/css/dashboard.css?v=3">

</head>

<body>

<div class="dashboard-wrapper">

    <!-- Sidebar Dashboard -->
    <?php require __DIR__ . '/dashboard_sidebar.php'; ?>

    <!-- Area Utama Dashboard -->
    <div class="dashboard-main">

        <!-- Topbar Dashboard -->
        <header class="dashboard-topbar">

            <div class="dashboard-topbar-heading
                        d-flex align-items-center gap-3">

                <!-- Tombol Sidebar -->
                <button type="button"
                        class="btn sidebar-toggle"
                        id="sidebarToggle"
                        aria-label="Buka atau tutup sidebar"
                        aria-controls="dashboardSidebar"
                        aria-expanded="false">

                    <i class="bi bi-list fs-4"></i>

                </button>

                <!-- Judul Halaman -->
                <div class="dashboard-heading-text">

                    <h5 class="dashboard-page-title
                               mb-0 fw-bold">

                        <?= htmlspecialchars(
                            $dashboardTitle ?? 'Dashboard',
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </h5>

                    <small class="dashboard-page-subtitle
                                  text-secondary">

                        Rentara Management System

                    </small>

                </div>

            </div>

            <!-- Informasi Pengguna -->
            <div class="dashboard-user">

                <div class="user-avatar">

                    <i class="bi bi-person-fill"></i>

                </div>

                <div class="dashboard-user-info
                            d-none d-sm-block">

                    <div class="dashboard-user-name
                                fw-semibold">

                        <?= htmlspecialchars(
                            $currentUser['nama_lengkap'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </div>

                    <small class="dashboard-user-role
                                  text-secondary">

                        <?= htmlspecialchars(
                            $currentUser['nama_peran'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </small>

                </div>

            </div>

        </header>

        <!-- Konten Dashboard -->
        <main class="dashboard-content">