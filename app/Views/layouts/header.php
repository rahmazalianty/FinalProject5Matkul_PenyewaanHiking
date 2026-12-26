
<?php

$isLoggedIn = Session::isLoggedIn();
$currentUser = Session::user();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars(
        $pageTitle ?? 'Hiking Rental',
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

    <!-- Custom CSS -->
    <link rel="stylesheet"
          href="assets/css/style.css">

</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark"
     style="background-color: #234D35;">

    <div class="container">

        <!-- Brand Website -->
        <a class="navbar-brand fw-bold"
           href="index.php">

            <i class="bi bi-tree-fill me-2"></i>

            Hiking Rental

        </a>

        <!-- Tombol Hamburger -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu"
                aria-controls="navbarMenu"
                aria-expanded="false"
                aria-label="Buka menu navigasi">

            <span class="navbar-toggler-icon"></span>

        </button>

        <!-- Menu Navigasi -->
        <div class="collapse navbar-collapse"
             id="navbarMenu">

            <ul class="navbar-nav ms-auto
                       align-items-lg-center gap-2">

                <!-- Beranda -->
                <li class="nav-item">

                    <a class="nav-link text-white"
                       href="index.php">

                        Beranda

                    </a>

                </li>

                <!-- Katalog -->
                <li class="nav-item">

                    <a class="nav-link text-white"
                       href="index.php?page=katalog">

                        Katalog

                    </a>

                </li>

                <?php if (!$isLoggedIn): ?>

                    <!-- Tombol Masuk -->
                    <li class="nav-item">

                        <a href="index.php?page=login"
                           class="btn btn-outline-light">

                            <i class="bi bi-box-arrow-in-right me-1"></i>

                            Masuk

                        </a>

                    </li>

                    <!-- Tombol Daftar -->
                    <li class="nav-item">

                        <a href="index.php?page=register"
                           class="btn fw-semibold"
                           style="background-color: #D9A441;
                                  color: #234D35;">

                            <i class="bi bi-person-plus me-1"></i>

                            Daftar

                        </a>

                    </li>

                <?php else: ?>

                    <!-- Tombol Dashboard -->
                    <li class="nav-item">

                        <a href="index.php?page=dashboard"
                           class="btn fw-semibold"
                           style="background-color: #D9A441;
                                  color: #234D35;">

                            <i class="bi bi-speedometer2 me-1"></i>

                            Dashboard

                        </a>

                    </li>

                    <!-- Menu Pengguna -->
                    <li class="nav-item dropdown">

                        <button class="btn btn-outline-light
                                       dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">

                            <i class="bi bi-person-circle me-1"></i>

                            <?= htmlspecialchars(
                                $currentUser['nama_lengkap'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>

                        </button>

                        <ul class="dropdown-menu
                                   dropdown-menu-end">

                            <!-- Informasi Peran -->
                            <li>

                                <span class="dropdown-item-text
                                             text-secondary small">

                                    <?= htmlspecialchars(
                                        $currentUser['nama_peran'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>

                                </span>

                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <!-- Form Logout -->
                            <li>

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
                                            class="dropdown-item
                                                   text-danger">

                                        <i class="bi bi-box-arrow-right me-2"></i>

                                        Keluar

                                    </button>

                                </form>

                            </li>

                        </ul>

                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>
