<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars(
            $pageTitle ?? 'Hiking Rental',
            ENT_QUOTES,
            'UTF-8'
        ); ?>
    </title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>
<nav class="navbar navbar-expand-lg navbar-dark"
     style="background-color: #234D35;">

    <div class="container">

        <!-- Logo Website -->
        <a class="navbar-brand fw-bold"
           href="index.php">

            <i class="bi bi-tree-fill me-2"></i>
            Hiking Rental

        </a>

        <!-- Tombol Navigasi Mobile -->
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

                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php">
                        Beranda
                    </a>

                </li>

                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php#katalog">
                        Katalog
                    </a>

                </li>

                <li class="nav-item">

                    <button type="button"
                            class="btn btn-outline-light"
                            disabled>
                        <i class="bi bi-box-arrow-in-right me-1"></i>
                        Masuk
                    </button>

                </li>

                <li class="nav-item">

                    <button type="button"
                            class="btn fw-semibold"
                            style="background-color: #D9A441;"
                            disabled>
                        Daftar
                    </button>

                </li>

            </ul>

        </div>

    </div>

</nav>