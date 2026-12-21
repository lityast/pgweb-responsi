<?php
// Koneksi database
require_once "koneksi.php";

// Query total fasilitas kesehatan yang memiliki koordinat lengkap
$totalQuery = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM fasilitas_kesehatan
    WHERE longitude IS NOT NULL AND latitude IS NOT NULL
");
$total = mysqli_fetch_assoc($totalQuery)['total'];

// Query jumlah fasilitas per kategori (urut terbanyak)
$kategoriQuery = mysqli_query($conn, "
    SELECT kategori, COUNT(*) AS jumlah
    FROM fasilitas_kesehatan
    WHERE longitude IS NOT NULL AND latitude IS NOT NULL
    GROUP BY kategori
    ORDER BY jumlah DESC
");

// Menghitung total jenis kategori
$totalKategori = mysqli_num_rows($kategoriQuery);

// Fungsi untuk menambahkan kepanjangan pada singkatan tertentu
function formatKategori($nama) {
    $lower = strtolower(trim($nama));

    if ($lower === 'pustu') {
        return $nama . ' (Puskesmas Pembantu)';
    } elseif ($lower === 'utd') {
        return $nama . ' (Unit Transfusi Darah)';
    } elseif ($lower === 'upt' || $lower === 'utp') {
        return $nama . ' (Unit Pelaksana Teknis)';
    }

    return $nama;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Meta & judul halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedPoint YK</title>

    <!-- Stylesheet eksternal (Bootstrap, CSS kustom, & ikon) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Styling internal khusus halaman beranda -->
    <style>
        /* Tampilan utama beranda */
        .hero-home {
            min-height: 620px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            text-align: center;
            padding: 110px 20px 190px;
            background: linear-gradient(
                to bottom,
                #0b6659 0%,
                #0b6659 78%,
                #e6f2ed 91%,
                #ffffff 100%
            );
        }
        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 850px;
            margin: 0 auto;
        }
        /* Ikon utama */
        .hero-icon {
            font-size: 72px;
            color: #ffffff;
            margin-bottom: 18px;
            text-shadow: 0 0 18px rgba(255,255,255,0.25);
        }
        /* Judul utama */
        .hero-home h1 {
            color: #ffffff;
            font-size: clamp(34px, 5vw, 52px);
            font-weight: 800;
            letter-spacing: 1.5px;
            line-height: 1.2;
            margin-bottom: 18px;
        }

        /* Deskripsi */
        .hero-home p {
            color: rgba(255,255,255,0.88);
            font-size: 16px;
            line-height: 1.8;
            max-width: 680px;
            margin: 0 auto;
        }
        .hero-home h4 {
            color: rgba(255,255,255,0.95);
            font-size: 20px;
            font-weight: 400;
            line-height: 1.5;
        }
        /* Tombol aksi */
        .hero-buttons {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .hero-buttons .btn {
            min-width: 165px;
            font-weight: 600;
            border-radius: 8px;
            padding: 12px 22px;
            transition: 0.2s ease;
        }
        .btn-hero-primary {
            background-color: #ffffff;
            color: #167c68;
            border: 1px solid #ffffff;
        }
        .btn-hero-primary:hover {
            background-color: #e7f3ef;
            color: #0b6659;
            transform: translateY(-2px);
        }
        .btn-hero-secondary {
            background-color: transparent;
            color: #ffffff;
            border: 1px solid rgba(255,255,255,0.8);
        }
        .btn-hero-secondary:hover {
            background-color: rgba(255,255,255,0.14);
            color: #ffffff;
            transform: translateY(-2px);
        }
        /* Tampilan ponsel */
        @media (max-width: 768px) {
            .hero-home {
                min-height: 580px;
                padding: 95px 20px 155px;
            }
            .hero-icon {
                font-size: 60px;
            }
            .hero-home h4 {
                font-size: 17px;
            }
            .hero-home p {
                font-size: 14px;
            }
            .hero-buttons {
                gap: 10px;
            }
            .hero-buttons .btn {
                min-width: 145px;
            }
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <!-- Logo / brand -->
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-house-heart"></i>
                MedPoint YK
            </a>

            <!-- Tombol menu tampilan ponsel -->
            <button class="navbar-toggler bg-light" type="button"
                    data-bs-toggle="collapse" data-bs-target="#navbarMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Daftar tautan menu -->
            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="peta.php">Peta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tabel.php">Data Fasilitas</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero section -->
    <section class="hero hero-home">
        <div class="container">
            <div class="hero-content">
                <!-- Ikon hero -->
                <div class="hero-icon">
                    <i class="bi bi-house-heart"></i>
                </div>

                <!-- Judul & subjudul -->
                <h1>MedPoint YK</h1>
                <h4 class="mt-3">
                    WebGIS Persebaran Fasilitas Pelayanan Kesehatan
                    di Kota Yogyakarta
                </h4>

                <!-- Deskripsi singkat -->
                <p class="mt-3">
                    Jelajahi informasi persebaran fasilitas pelayanan
                    kesehatan di Kota Yogyakarta melalui peta interaktif.
                    Temukan lokasi fasilitas kesehatan berdasarkan
                    kategori dan informasi yang tersedia.
                </p>

                <!-- Tombol aksi -->
                <div class="hero-buttons mt-4">
                    <a href="peta.php" class="btn btn-hero-primary">
                        <i class="bi bi-compass me-2"></i>
                        Jelajahi Peta
                    </a>
                    <a href="tabel.php" class="btn btn-hero-secondary">
                        <i class="bi bi-database me-2"></i>
                        Lihat Data
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistik fasilitas kesehatan -->
    <section class="container mb-5">
        <div class="px-4">
            <h4 class="section-title mb-3">Data Fasilitas Kesehatan</h4>

            <div class="row g-3">
                <!-- Kartu total fasilitas -->
                <div class="col-md-6">
                    <div class="card stat-card shadow-sm p-4 h-100">
                        <p class="text-muted mb-1">Total Fasilitas Kesehatan</p>
                        <div class="stat-number">
                            <?= number_format($total, 0, ',', '.') ?>
                        </div>
                        <small class="text-muted">
                            Data dengan koordinat tersedia
                        </small>
                    </div>
                </div>

                <!-- Kartu total kategori -->
                <div class="col-md-6">
                    <div class="card stat-card shadow-sm p-4 h-100">
                        <p class="text-muted mb-1">Kategori Fasilitas</p>
                        <div class="stat-number">
                            <?= number_format($totalKategori, 0, ',', '.') ?>
                        </div>
                        <small class="text-muted">
                            Jenis fasilitas kesehatan
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Kategori fasilitas kesehatan -->
    <section class="container mb-5">
        <div class="card shadow-sm p-4">
            <h4 class="section-title mb-3">
                Kategori Fasilitas Kesehatan
            </h4>

            <div class="row g-3">
                <?php
                // Mengembalikan pointer hasil query ke baris awal
                mysqli_data_seek($kategoriQuery, 0);

                // Menampilkan setiap kategori beserta jumlah fasilitasnya
                while ($kategori = mysqli_fetch_assoc($kategoriQuery)):
                ?>
                    <div class="col-md-4 col-sm-6">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-semibold">
                                <?= htmlspecialchars(formatKategori($kategori['kategori'])) ?>
                            </div>
                            <div class="text-muted">
                                <?= number_format($kategori['jumlah'], 0, ',', '.') ?>
                                fasilitas
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer text-center">
        <div class="container">
            <small>
                MedPoint YK |
                WebGIS Persebaran Fasilitas Kesehatan Kota Yogyakarta
            </small>
        </div>
    </footer>

    <!-- JavaScript eksternal (Bootstrap bundle) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>