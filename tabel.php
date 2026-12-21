<?php
// Koneksi database
require_once "koneksi.php";

// Query seluruh data fasilitas kesehatan diurutkan berdasarkan nama
$query = mysqli_query($conn, "
    SELECT id, nama_faskes, kategori, alamat, longitude, latitude
    FROM fasilitas_kesehatan
    ORDER BY nama_faskes ASC
");

// Menyimpan seluruh hasil query ke dalam array
$dataFaskes = [];
while ($row = mysqli_fetch_assoc($query)) {
    $dataFaskes[] = $row;
}

// Query daftar kategori unik untuk pilihan dropdown filter
$kategoriQuery = mysqli_query($conn, "
    SELECT DISTINCT kategori
    FROM fasilitas_kesehatan
    ORDER BY kategori ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Meta & judul halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Fasilitas | MedPoint YK</title>

    <!-- Stylesheet eksternal (Bootstrap, CSS kustom, & ikon) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <!-- Icon -->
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
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="peta.php">Peta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="tabel.php">Data Fasilitas</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Konten utama halaman data fasilitas -->
    <div class="container py-4">

        <!-- Judul dan deskripsi halaman -->
        <h3 class="section-title">Data Fasilitas Kesehatan</h3>
        <p class="text-muted">
            Daftar fasilitas pelayanan kesehatan di Kota Yogyakarta
            yang tersimpan dalam database.
        </p>

        <!-- Kotak pencarian & filter kategori -->
        <div class="card shadow-sm p-3 mb-3">
            <div class="row g-3">
                <!-- Input pencarian nama atau alamat -->
                <div class="col-md-7">
                    <label class="form-label fw-semibold">Pencarian</label>
                    <input type="text" id="searchTable" class="form-control"
                           placeholder="Cari nama atau alamat fasilitas...">
                </div>

                <!-- Pilihan filter kategori -->
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Kategori</label>
                    <select id="filterTable" class="form-select">
                        <option value="">Semua Kategori</option>

                        <?php while ($kategori = mysqli_fetch_assoc($kategoriQuery)): ?>
                            <option value="<?= htmlspecialchars($kategori['kategori']) ?>">
                                <?= htmlspecialchars($kategori['kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <!-- Keterangan jumlah data yang tampil -->
            <div class="mt-3 text-muted">
                Jumlah data:
                <strong id="jumlahData"><?= count($dataFaskes) ?></strong>
                fasilitas
            </div>
        </div>

        <!-- Tabel data fasilitas kesehatan -->
        <div class="card shadow-sm p-3">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle" id="tabelFaskes">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Fasilitas</th>
                            <th>Kategori</th>
                            <th>Alamat</th>
                            <th>Longitude</th>
                            <th>Latitude</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($dataFaskes as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($row['nama_faskes']) ?></td>
                                <td><?= htmlspecialchars($row['kategori']) ?></td>
                                <td><?= htmlspecialchars($row['alamat']) ?></td>
                                <td><?= htmlspecialchars($row['longitude'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['latitude'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pesan jika hasil pencarian kosong -->
                <div id="dataKosong" class="text-center text-muted py-3 d-none">
                    Data tidak ditemukan.
                </div>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <footer class="footer text-center">
        <div class="container">
            <small>MedPoint YK | WebGIS Fasilitas Kesehatan Kota Yogyakarta</small>
        </div>
    </footer>

    <!-- JavaScript eksternal (Bootstrap bundle) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Script pencarian dan filter tabel secara langsung -->
    <script>
        // Mengambil elemen input pencarian, dropdown kategori, dan seluruh baris tabel
        const searchTable = document.getElementById('searchTable');
        const filterTable = document.getElementById('filterTable');
        const rows = document.querySelectorAll('#tabelFaskes tbody tr');

        // Fungsi untuk menyaring baris tabel sesuai kata kunci dan kategori
        function filterData() {
            const keyword = searchTable.value.toLowerCase().trim();
            const kategori = filterTable.value;
            let jumlah = 0;

            rows.forEach(function(row) {
                const nama = row.cells[1].textContent.toLowerCase();
                const kategoriData = row.cells[2].textContent;
                const alamat = row.cells[3].textContent.toLowerCase();

                const cocokKata = nama.includes(keyword) || alamat.includes(keyword);
                const cocokKategori = !kategori || kategoriData === kategori;

                if (cocokKata && cocokKategori) {
                    row.style.display = '';
                    jumlah++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Memperbarui angka jumlah data dan status pesan data kosong
            document.getElementById('jumlahData').textContent = jumlah;
            document.getElementById('dataKosong').classList.toggle('d-none', jumlah !== 0);
        }

        // Menjalankan filter saat pengguna mengetik atau mengganti kategori
        searchTable.addEventListener('input', filterData);
        filterTable.addEventListener('change', filterData);
    </script>

</body>
</html>