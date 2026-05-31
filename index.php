<?php
$host     = getenv('MYSQLHOST')     ?: 'localhost';
$user     = getenv('MYSQLUSER')     ?: 'root';
$password = getenv('MYSQLPASSWORD') ?: '';
$database = getenv('MYSQLDATABASE') ?: 'parkir_db';
$port     = getenv('MYSQLPORT')     ?: 3306;

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$result = $conn->query("SELECT * FROM slot_parkir ORDER BY id ASC");
$slots  = [];
while ($row = $result->fetch_assoc()) {
    $slots[] = $row;
}

$totalSlot   = count($slots);
$totalTerisi = count(array_filter($slots, fn($s) => $s['status'] === 'TERISI'));
$totalKosong = $totalSlot - $totalTerisi;
$conn->close();

// Ganti dengan IP ESP32-CAM Anda
$esp32_url = 'http://10.107.178.83/cam-hi.jpg';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Parkir</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #0f172a;
            color: white;
            min-height: 100vh;
            padding: 30px;
        }

        h1 {
            text-align: center;
            font-size: 28px;
            margin-bottom: 5px;
            color: #38bdf8;
        }

        .subtitle {
            text-align: center;
            color: #94a3b8;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .summary {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 40px;
            flex-wrap: wrap;
        }

        .summary-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px 40px;
            text-align: center;
            min-width: 150px;
        }

        .summary-card .angka     { font-size: 48px; font-weight: bold; }
        .summary-card .keterangan { font-size: 14px; color: #94a3b8; margin-top: 5px; }
        .card-total  .angka { color: #38bdf8; }
        .card-kosong .angka { color: #22c55e; }
        .card-terisi .angka { color: #ef4444; }

        /* Layout dua kolom */
        .main-content {
            display: flex;
            gap: 30px;
            max-width: 1100px;
            margin: 0 auto;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* Panel kiri: slot */
        .panel-slot { flex: 1; min-width: 300px; }

        .grid-title {
            text-align: center;
            font-size: 18px;
            margin-bottom: 20px;
            color: #cbd5e1;
        }

        .slot-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
        }

        .slot-card {
            width: 140px;
            height: 140px;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            border: 3px solid transparent;
            transition: transform 0.2s;
        }

        .slot-card:hover { transform: scale(1.05); }
        .slot-card.kosong { background: #14532d; border-color: #22c55e; color: #22c55e; }
        .slot-card.terisi { background: #7f1d1d; border-color: #ef4444; color: #ef4444; }
        .slot-card .icon   { font-size: 36px; margin-bottom: 8px; }
        .slot-card .nama   { font-size: 16px; }
        .slot-card .status { font-size: 12px; margin-top: 4px; opacity: 0.8; }

        /* Panel kanan: live feed */
        .panel-camera { flex: 1; min-width: 300px; }

        .camera-box {
            background: #1e293b;
            border-radius: 16px;
            padding: 15px;
            text-align: center;
        }

        .camera-box h3 {
            color: #38bdf8;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .camera-box img {
            width: 100%;
            border-radius: 10px;
            border: 2px solid #334155;
        }

        .camera-status {
            margin-top: 10px;
            font-size: 12px;
            color: #64748b;
        }

        .update-info {
            text-align: center;
            color: #64748b;
            font-size: 13px;
            margin-top: 30px;
        }

        .refresh-bar {
            text-align: center;
            color: #38bdf8;
            font-size: 13px;
            margin-top: 5px;
        }
    </style>
</head>
<body>

    <h1>🅿️ Sistem Monitoring Parkir</h1>
    <p class="subtitle">Real-time menggunakan ESP32-CAM + YOLOv3</p>

    <!-- Ringkasan -->
    <div class="summary">
        <div class="summary-card card-total">
            <div class="angka"><?= $totalSlot ?></div>
            <div class="keterangan">Total Slot</div>
        </div>
        <div class="summary-card card-kosong">
            <div class="angka"><?= $totalKosong ?></div>
            <div class="keterangan">Slot Kosong</div>
        </div>
        <div class="summary-card card-terisi">
            <div class="angka"><?= $totalTerisi ?></div>
            <div class="keterangan">Slot Terisi</div>
        </div>
    </div>

    <!-- Konten utama -->
    <div class="main-content">

        <!-- Panel Slot -->
        <div class="panel-slot">
            <p class="grid-title">Status Slot Parkir</p>
            <div class="slot-grid">
                <?php foreach ($slots as $slot): ?>
                    <?php $isKosong = $slot['status'] === 'KOSONG'; ?>
                    <div class="slot-card <?= $isKosong ? 'kosong' : 'terisi' ?>">
                        <div class="icon"><?= $isKosong ? '✅' : '🚗' ?></div>
                        <div class="nama"><?= $slot['nama_slot'] ?></div>
                        <div class="status"><?= $slot['status'] ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Panel Kamera -->
        <div class="panel-camera">
            <div class="camera-box">
                <h3>📷 Live Feed ESP32-CAM</h3>
                <img id="camFeed" src="<?= $esp32_url ?>" alt="Live Feed">
                <div class="camera-status">
                    Auto refresh gambar setiap 3 detik
                </div>
            </div>
        </div>

    </div>

    <div class="update-info">
        Terakhir diperbarui: <?= date('d/m/Y H:i:s') ?>
    </div>
    <div class="refresh-bar">
        Auto refresh dalam <span id="countdown">5</span> detik...
    </div>

    <script>
        // Auto refresh halaman setiap 5 detik
        let count = 5;
        setInterval(() => {
            count--;
            document.getElementById('countdown').textContent = count;
            if (count <= 0) location.reload();
        }, 1000);

        // ✅ Refresh gambar kamera setiap 3 detik tanpa reload halaman
        function refreshCamera() {
            const img = document.getElementById('camFeed');
            img.src = '<?= $esp32_url ?>?t=' + new Date().getTime();
        }
        setInterval(refreshCamera, 3000);
    </script>

</body>
</html>