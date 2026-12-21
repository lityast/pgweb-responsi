# MedPoint YK

**WebGIS Tematik Persebaran Fasilitas Pelayanan Kesehatan di Kota Yogyakarta**  
Responsi Praktikum Pemrograman Geospasial: Web (PGWEB) TA 2026/2027 — Sarjana Terapan Sistem Informasi Geografis, Departemen Teknologi Kebumian, Sekolah Vokasi, Universitas Gadjah Mada.

- **Nama:** (Lityastami Listyarni)
- **NIM:** (25/569002/SV/27581)
- **Tema:** Kesehatan

## 1. Nama dan Deskripsi Produk
**MedPoint YK** adalah aplikasi WebGIS tematik mandiri untuk memetakan dan menampilkan informasi persebaran fasilitas pelayanan kesehatan di Kota Yogyakarta.

- **Landing Page (`index.php`):** Ringkasan statistik fasilitas berkoordinat, jumlah kategori, dan sebaran per kategori dari basis data.
- **Peta Interaktif / WebGIS (`peta.php`):** Marker berwarna per kategori dengan *clustering*, kontrol layer, legenda gabungan, skala peta, popup atribut, serta *overlay* batas administrasi kecamatan dari GeoServer WMS.
- **Tabel Data (`tabel.php`):** Daftar fasilitas dari MySQL dengan fitur pencarian kata kunci dan filter kategori.

*(Singkatan: **Pustu** = Puskesmas Pembantu, **UTD** = Unit Transfusi Darah, **UPT** = Unit Pelaksana Teknis.)*

## 2. Teknologi Pembangun
- **HTML & CSS:** Struktur halaman dan gaya kustom (`assets/css/style.css`).
- **Bootstrap:** Bootstrap 5.3.3 dan Bootstrap Icons 1.11.3.
- **Leaflet JS & Plugin:** Leaflet JS 1.9.4, `leaflet.markercluster` 1.5.3, dan `leaflet.markercluster.layersupport` 2.0.1.
- **Backend & MySQL Database:** PHP (`mysqli`) dan MySQL/MariaDB (`db_faskes_jogja`, tabel `fasilitas_kesehatan`).
- **GeoServer (WMS):** Layer `pgweb:batas admin kecamatan yk` dengan gaya `data/batasadmin_kec_yk.sld`.

## 3. Sumber Data
- **Fasilitas Kesehatan (537 titik, 10 kategori):** Geoportal Kota Yogyakarta (data tanpa koordinat dibersihkan sebelum diimpor ke MySQL).
- **Batas Administrasi Kecamatan:** SHP Kota Yogyakarta (InaGeoportal / BIG), diolah di QGIS dan disimpan di `data/`.
- **Basemap:** OpenStreetMap contributors (via Leaflet JS).

## 4. Tangkapan Layar Komponen Penting
- **Landing Page:** `![Landing Page MedPoint YK](assets/img/beranda.png)`
- **Peta Interaktif / WebGIS:** `![Peta Interaktif MedPoint YK](assets/img/peta.png)`
- **Tabel Data Fasilitas:** `![Tabel Data Fasilitas MedPoint YK](assets/img/tabel.png)`

## 5. Cara Menjalankan Secara Lokal
1. Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.
2. Buka `http://localhost/phpmyadmin`, buat database `db_faskes_jogja`, lalu impor `database/db_faskes_jogja.sql`. Cek `koneksi.php` bila kredensial berbeda dari bawaan.
3. Salin folder proyek ke `C:/xampp/htdocs/pgweb-responsi` (atau nama folder pilihanmu).
4. **Konfigurasi GeoServer (port `8080`):**
   - Jalankan layanan GeoServer lalu buka antarmuka webnya (`http://localhost:8080/geoserver/web/`).
   - Buat *workspace* bernama `pgweb`.
   - Buat *style* baru dengan mengunggah/menempelkan `data/batasadmin_kec_yk.sld`.
   - Buat *store* vektor/Shapefile yang mengarah ke `data/batas admin kecamatan yk.shp`, lalu **Publish** layer `batas admin kecamatan yk`.
   - Pada tab **Publishing** layer tersebut, atur *default style* ke `batasadmin_kec_yk` (sesuai SLD), simpan, dan pastikan WMS aktif di `http://localhost:8080/geoserver/pgweb/wms`.
5. Buka `http://localhost/pgweb-responsi/` di browser[cite: 2, 4, 6].