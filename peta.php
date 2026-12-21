<?php
// Koneksi database
require_once "koneksi.php";

// Query seluruh data fasilitas kesehatan yang memiliki koordinat lengkap
$query = mysqli_query($conn, "
    SELECT *
    FROM fasilitas_kesehatan
    WHERE longitude IS NOT NULL AND latitude IS NOT NULL
");

// Penanganan jika query gagal dijalankan
if (!$query) {
    error_log('peta.php: ' . mysqli_error($conn));
    http_response_code(500);
    die('Data peta tidak dapat dimuat. Periksa tabel fasilitas_kesehatan di database.');
}

// Menyiapkan array data faskes dan hitung jumlah per kategori
$faskesRows = [];
$kategoriCounts = [];
while ($row = mysqli_fetch_assoc($query)) {
    $kat = trim((string) ($row['kategori'] ?? 'Lainnya'));
    if ($kat === '') {
        $kat = 'Lainnya';
    }
    if (strtolower($kat) === 'utp') {
        $kat = 'UPT';
    }
    $row['kategori'] = $kat;
    $faskesRows[] = $row;
    $kategoriCounts[$kat] = ($kategoriCounts[$kat] ?? 0) + 1;
}

// Mengurutkan kategori dari jumlah terbanyak ke paling sedikit
arsort($kategoriCounts);

// Fungsi untuk menambahkan kepanjangan pada singkatan kategori tertentu
function formatKategoriPeta($nama) {
    $cleaned = trim((string) $nama);
    $lower = strtolower($cleaned);
    if ($lower === 'pustu') {
        return $cleaned . ' (Puskesmas Pembantu)';
    } elseif ($lower === 'utd') {
        return $cleaned . ' (Unit Transfusi Darah)';
    } elseif ($lower === 'upt' || $lower === 'utp') {
        return $cleaned . ' (Unit Pelaksana Teknis)';
    }
    return $cleaned;
}

// Opsi keamanan untuk encode data PHP ke JSON di dalam script JavaScript
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;

// Menyiapkan label kategori yang sudah diformat
$kategoriLabels = [];
foreach (array_keys($kategoriCounts) as $kat) {
    $kategoriLabels[$kat] = formatKategoriPeta($kat);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Meta & judul halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta - MedPoint YK</title>

    <!-- Stylesheet eksternal (Bootstrap, CSS kustom, & ikon) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Leaflet CSS, lalu CSS plugin MarkerCluster (urutan wajib) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">

    <!-- Styling internal khusus halaman peta -->
    <style>
        /* Layout dasar halaman peta */
        html,
        body {
            height: 100%;
            margin: 0;
        }
        body.peta-page {
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }
        .peta-page .navbar {
            position: relative !important;
            flex-shrink: 0;
        }

        /* Wadah utama untuk judul dan peta */
        .map-wrapper {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            padding-top: 14px;
            padding-bottom: 18px;
        }
        .map-header {
            flex-shrink: 0;
            margin-bottom: 10px;
        }
        .map-note {
            font-size: 12px;
            color: #546e7a;
            margin-top: 2px;
        }

        /* Kotak tampilan peta interaktif */
        #map {
            flex: 1 1 auto;
            min-height: 0;
            width: 100%;
            height: 100%;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            z-index: 1;
        }

        /* Marker titik faskes & cluster */
        .faskes-dot-wrap {
            background: transparent;
            border: none;
        }

        .faskes-dot {
            display: block;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.4), 0 1px 4px rgba(0, 0, 0, 0.3);
        }
        .custom-cluster-icon {
            background: transparent;
            border: none;
        }
        .cluster-bubble {
            width: 40px;
            height: 40px;
            line-height: 40px;
            text-align: center;
            border-radius: 50%;
            background: rgba(11, 102, 89, 0.92);
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            border: 3px solid #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.28);
        }

        /* Kontrol layer */
        .leaflet-top.leaflet-right .leaflet-control-layers {
            max-height: 70vh;
            overflow-y: auto;
            border-radius: 8px !important;
            border: 1px solid rgba(0, 0, 0, 0.16) !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.16) !important;
        }
        .layer-master-label {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 4px 0;
            padding: 6px 0;
            font-weight: 600;
            color: #0b6659;
            border-top: 1px solid #dfe6e4;
            border-bottom: 1px solid #dfe6e4;
            cursor: pointer;
        }
        .layer-master-label input {
            margin: 0;
        }
        .leaflet-control-layers-overlays label:has(.wms-layer-name) {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #90a4ae;
        }
        .wms-layer-name {
            font-weight: 600;
        }
        .wms-layer-note {
            display: block;
            max-width: 210px;
            margin-top: 2px;
            font-size: 11px;
            line-height: 1.35;
            color: #78909c;
            white-space: normal;
        }

        /* Legenda & skala */
        .leaflet-bottom.leaflet-left {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0;
            margin-left: 12px;
            margin-bottom: 12px;
        }
        .leaflet-bottom.leaflet-left .leaflet-control {
            margin: 0;
        }
        .leaflet-bottom.leaflet-left .legend-box {
            order: 1;
        }
        .leaflet-bottom.leaflet-left .leaflet-control-scale {
            order: 2;
            margin-top: -1px !important;
        }
        .legend-box {
            background: rgba(255, 255, 255, 0.98);
            width: max-content;
            max-width: 90vw;
            padding: 10px 13px;
            border-radius: 8px 8px 8px 0;
            border: 1px solid rgba(0, 0, 0, 0.25);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.16);
            font-size: 12px;
            color: #263238;
        }
        .legend-title {
            font-weight: 700;
            font-size: 13.5px;
            color: #0b6659;
            line-height: 1.25;
            margin-bottom: 4px;
        }
        .legend-subtitle {
            font-size: 11.5px;
            font-weight: 600;
            color: #546e7a;
            margin-top: 2px;
            margin-bottom: 7px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e0e6e4;
        }
        .legend-list {
            max-height: 260px;
            overflow-y: auto;
            padding-right: 8px;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
            white-space: nowrap;
        }
        .legend-item:last-child {
            margin-bottom: 0;
        }
        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.35);
            flex-shrink: 0;
        }
        .legend-divider {
            margin: 6px 0;
            border-top: 1px dashed #cfd8dc;
        }
        .legend-polygon {
            width: 14px;
            height: 10px;
            border-radius: 2px;
            border: 1.5px solid #0b6659;
            background: rgba(11, 102, 89, 0.18);
            flex-shrink: 0;
        }
        .legend-wms-subtitle {
            margin-top: 0;
            margin-bottom: 6px;
            padding-bottom: 0;
            border-bottom: none;
        }
        .legend-wms-img {
            display: block;
            max-width: 100%;
            height: auto;
        }
        .legend-wms-fallback {
            display: none;
            font-size: 11px;
            color: #78909c;
        }
        .leaflet-control-scale-line {
            background: rgba(255, 255, 255, 0.98);
            border: 1px solid rgba(0, 0, 0, 0.25);
            border-top: 1px solid rgba(0, 0, 0, 0.25);
            color: #263238;
            font-weight: 600;
            font-size: 11.5px;
            padding: 3px 8px;
            border-radius: 0 0 4px 4px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.14);
            text-align: center;
        }

        /* Tampilan ponsel */
        @media (max-width: 768px) {
            body.peta-page {
                height: auto;
                min-height: 100vh;
                overflow: auto;
            }
            #map {
                height: 540px;
                min-height: 540px;
            }
            .legend-list {
                max-height: 190px;
            }
        }
    </style>
</head>

<body class="peta-page">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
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
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="peta.php">Peta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tabel.php">Data Fasilitas</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Konten utama halaman peta -->
    <main class="container map-wrapper">
        <!-- Judul peta -->
        <div class="map-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h4 class="section-title mb-0">
                    Peta Persebaran Fasilitas Kesehatan
                </h4>
                <small class="text-muted">Kota Yogyakarta</small>
            </div>
        </div>

        <!-- Elemen kanvas peta Leaflet -->
        <div id="map"></div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Leaflet JS, lalu plugin MarkerCluster dan LayerSupport (urutan wajib) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/leaflet.markercluster.layersupport@2.0.1/dist/leaflet.markercluster.layersupport.js"></script>

    <!-- Script utama inisialisasi peta -->
    <script>
        // Fungsi keamanan untuk mencegah XSS saat menampilkan teks ke HTML
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                }[ch];
            });
        }

        // Data dari PHP ke JavaScript
        const faskesData = <?= json_encode($faskesRows, $jsonFlags) ?>;
        const kategoriOrder = <?= json_encode(array_keys($kategoriCounts), $jsonFlags) ?>;
        const kategoriLabels = <?= json_encode($kategoriLabels, $jsonFlags) ?>;

        // Palet warna untuk tiap kategori fasilitas
        const palette = [
            '#e53935', '#167c68', '#1e88e5', '#fb8c00',
            '#8e24aa', '#00acc1', '#6d4c41', '#d81b60',
            '#3949ab', '#43a047', '#546e7a', '#c0ca33'
        ];

        // Memetakan warna ke masing-masing kategori
        const colorMap = {};
        kategoriOrder.forEach((kat, idx) => {
            colorMap[kat] = palette[idx % palette.length];
        });

        // Basemap OpenStreetMap
        const osmLayer = L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }
        );

        // Inisialisasi peta dengan pusat koordinat Kota Yogyakarta
        const map = L.map('map', {
            center: [-7.7956, 110.3695],
            zoom: 13,
            layers: [osmLayer]
        });

        // Plugin Leaflet.markercluster + LayerSupport
        const clusterSupported =
            typeof L.markerClusterGroup === 'function' &&
            typeof L.markerClusterGroup.layerSupport === 'function';
        let clusterGroup = null;
        if (clusterSupported) {
            clusterGroup = L.markerClusterGroup.layerSupport({
                maxClusterRadius: 65,
                spiderfyOnMaxZoom: true,
                spiderfyDistanceMultiplier: 1.5,
                showCoverageOnHover: false,
                zoomToBoundsOnClick: true,
                iconCreateFunction: function (cluster) {
                    return L.divIcon({
                        html: '<div class="cluster-bubble">' + cluster.getChildCount() + '</div>',
                        className: 'custom-cluster-icon',
                        iconSize: L.point(44, 44),
                        iconAnchor: [22, 22]
                    });
                }
            }).addTo(map);
        }

        // Menyiapkan LayerGroup untuk masing-masing kategori
        const categoryLayers = {};
        kategoriOrder.forEach((kat) => {
            categoryLayers[kat] = L.layerGroup();
        });

        // Cache ikon marker berdasarkan warna agar lebih ringan
        const iconCache = {};
        function getFaskesIcon(color) {
            if (!iconCache[color]) {
                iconCache[color] = L.divIcon({
                    className: 'faskes-dot-wrap',
                    html: '<span class="faskes-dot" style="background:' + color + ';"></span>',
                    iconSize: [18, 18],
                    iconAnchor: [9, 9],
                    popupAnchor: [0, -9]
                });
            }
            return iconCache[color];
        }

        // Membuat marker untuk setiap titik faskes dan simpan batas koordinat
        const bounds = [];

        faskesData.forEach((row) => {
            const lat = parseFloat(row.latitude);
            const lng = parseFloat(row.longitude);
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const kat = (row.kategori || 'Lainnya').trim() || 'Lainnya';
            if (!categoryLayers[kat]) return;

            const nama = row.nama || row.nama_faskes || row.nama_fasilitas || 'Fasilitas Kesehatan';
            const alamat = row.alamat || '-';
            const labelKat = kategoriLabels[kat] || kat;
            const color = colorMap[kat] || '#167c68';

            const popupHtml = `
                <strong>${escapeHtml(nama)}</strong><br>
                <span>${escapeHtml(labelKat)}</span><br>
                <small>${escapeHtml(alamat)}</small>
            `;

            L.marker([lat, lng], { icon: getFaskesIcon(color) })
                .bindPopup(popupHtml)
                .addTo(categoryLayers[kat]);

            bounds.push([lat, lng]);
        });

        // Daftarkan layer kategori ke grup cluster jika plugin aktif
        if (clusterGroup) {
            clusterGroup.checkIn(Object.values(categoryLayers));
        }

        // Tampilkan seluruh layer kategori ke peta
        Object.values(categoryLayers).forEach((group) => group.addTo(map));

        // Sesuaikan zoom peta agar semua titik terlihat
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [30, 30] });
        }

        // Layer WMS GeoServer: Batas Admin Kecamatan Kota Yogyakarta
        map.createPane('wmsAdminPane');
        const wmsAdminPane = map.getPane('wmsAdminPane');
        wmsAdminPane.style.zIndex = 240;
        wmsAdminPane.style.pointerEvents = 'none';

        const wmsBatasAdmin = L.tileLayer.wms('http://localhost:8080/geoserver/pgweb/wms', {
            layers: 'pgweb:batas admin kecamatan yk',
            format: 'image/png',
            transparent: true,
            version: '1.1.0',
            attribution: 'GeoServer',
            pane: 'wmsAdminPane',
            opacity: 0.7
        }).addTo(map);

        // URL gambar legenda WMS dari GeoServer
        const wmsLegendUrl =
            'http://localhost:8080/geoserver/pgweb/wms' +
            '?service=WMS' +
            '&request=GetLegendGraphic' +
            '&version=1.0.0' +
            '&format=image/png' +
            '&transparent=true' +
            '&width=18' +
            '&height=14' +
            '&legend_options=' + encodeURIComponent('forceLabels:on;fontAntiAliasing:true;fontSize:12') +
            '&layer=' + encodeURIComponent('pgweb:batas admin kecamatan yk');

        // Peringatan di konsol jika layer WMS gagal dimuat
        wmsBatasAdmin.once('tileerror', function () {
            console.warn('Layer WMS batas administrasi tidak dapat dimuat. Pastikan GeoServer berjalan di http://localhost:8080/geoserver/');
        });

        // Menyiapkan daftar overlay untuk kontrol layer
        const overlays = {};
        kategoriOrder.forEach((kat) => {
            overlays[escapeHtml(kategoriLabels[kat] || kat)] = categoryLayers[kat];
        });
        overlays[
            '<span class="wms-layer-name">Batas Admin Kecamatan Kota Yogyakarta</span>'
        ] = wmsBatasAdmin;

        // Kontrol layer di pojok kanan atas
        const layerControl = L.control.layers(
            { 'OpenStreetMap': osmLayer },
            overlays,
            { position: 'topright', collapsed: false }
        ).addTo(map);

        const controlContainer = layerControl.getContainer();
        const overlayContainer = controlContainer.querySelector('.leaflet-control-layers-overlays');
        const layerList = controlContainer.querySelector('.leaflet-control-layers-list');

        // Checkbox utama Titik Faskes di luar overlayContainer
        const parentLabel = document.createElement('label');
        parentLabel.className = 'layer-master-label';

        const parentCheckbox = document.createElement('input');
        parentCheckbox.type = 'checkbox';
        parentCheckbox.className = 'leaflet-control-layers-selector';
        parentCheckbox.checked = true;

        const parentText = document.createElement('span');
        parentText.textContent = ' Titik Faskes';

        parentLabel.appendChild(parentCheckbox);
        parentLabel.appendChild(parentText);
        layerList.insertBefore(parentLabel, overlayContainer);

        L.DomEvent.on(parentLabel, 'click', L.DomEvent.stopPropagation);

        // Menyimpan referensi checkbox tiap kategori
        const categoryCheckboxes = {};
        const overlayLabels = Array.from(overlayContainer.querySelectorAll('label'));

        kategoriOrder.forEach((kat) => {
            const namaKategori = kategoriLabels[kat] || kat;
            const label = overlayLabels.find((item) => item.textContent.trim() === namaKategori);
            if (label) {
                categoryCheckboxes[kat] = label.querySelector('input');
            }
        });

        let syncingCategories = false;

        // Sinkronisasi status checkbox utama berdasarkan checkbox kategori
        function updateParentCheckbox() {
            const totalCount = kategoriOrder.length;
            const checkedCount = kategoriOrder.filter((kat) => map.hasLayer(categoryLayers[kat])).length;

            parentCheckbox.checked = totalCount > 0 && checkedCount === totalCount;
            parentCheckbox.indeterminate = checkedCount > 0 && checkedCount < totalCount;
        }

        // Event ketika checkbox utama Titik Faskes diklik
        parentCheckbox.addEventListener('change', function () {
            const isChecked = this.checked;
            syncingCategories = true;

            kategoriOrder.forEach((kat) => {
                const checkbox = categoryCheckboxes[kat];
                const group = categoryLayers[kat];

                if (checkbox) {
                    checkbox.checked = isChecked;
                }

                if (isChecked) {
                    if (!map.hasLayer(group)) map.addLayer(group);
                } else {
                    if (map.hasLayer(group)) map.removeLayer(group);
                }
            });

            syncingCategories = false;
            parentCheckbox.checked = isChecked;
            parentCheckbox.indeterminate = false;
        });

        // Pantau perubahan saat user mencentang/menghapus overlay satuan
        map.on('overlayadd', function (event) {
            if (syncingCategories) return;
            if (Object.values(categoryLayers).includes(event.layer)) {
                updateParentCheckbox();
            }
        });

        map.on('overlayremove', function (event) {
            if (syncingCategories) return;
            if (Object.values(categoryLayers).includes(event.layer)) {
                updateParentCheckbox();
            }
        });

        updateParentCheckbox();

        // Legenda (satu area scroll gabungan untuk faskes & kecamatan)
        const legendControl = L.control({ position: 'bottomleft' });
        legendControl.onAdd = function () {
            const div = L.DomUtil.create('div', 'legend-box');
            L.DomEvent.disableScrollPropagation(div);

            let listHtml = '';
            kategoriOrder.forEach((kat) => {
                const color = colorMap[kat] || '#167c68';
                const label = kategoriLabels[kat] || kat;
                listHtml += `
                    <div class="legend-item">
                        <span class="legend-dot" style="background:${color};"></span>
                        <span>${escapeHtml(label)}</span>
                    </div>
                `;
            });

            div.innerHTML = `
                <div class="legend-title">Legenda</div>
                <div class="legend-list">
                    <div class="legend-subtitle">Keterangan Faskes</div>
                    ${listHtml}
                    <div class="legend-divider"></div>
                    <div class="legend-subtitle legend-wms-subtitle">Batas Admin Kecamatan Kota Yogyakarta</div>
                    <img
                        src="${escapeHtml(wmsLegendUrl)}"
                        alt="Legenda Batas Admin Kecamatan Kota Yogyakarta"
                        class="legend-wms-img"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                    >
                    <div class="legend-wms-fallback">Legenda kecamatan tidak dapat dimuat. Pastikan GeoServer aktif.</div>
                </div>
            `;

            return div;
        };
        legendControl.addTo(map);

        // Skala peta
        L.control.scale({
            position: 'bottomleft',
            metric: true,
            imperial: false
        }).addTo(map);
    </script>

</body>
</html>