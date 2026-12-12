<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Kategori.php';
require_once __DIR__ . '/../Models/Peralatan.php';

class HomeController
{
    private Kategori $kategoriModel;
    private Peralatan $peralatanModel;

    public function __construct(PDO $connection)
    {
        $this->kategoriModel = new Kategori(
            $connection
        );

        $this->peralatanModel = new Peralatan(
            $connection
        );
    }

    public function index(): void
    {
        $pageTitle = 'Beranda - Hiking Rental';

        $kategori = $this->kategoriModel
            ->getAllAktif();

        $peralatan = $this->peralatanModel
            ->getAllAktif();

        require __DIR__ . '/../Views/home.php';
    }
}
