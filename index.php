<?php
// Konfigurasi Database
$host = 'localhost';
$db   = 'db_bondowoso';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    
    // 1. Ambil data Kelurahan (Format Array of Objects untuk handle duplikat)
    $stmtKel = $pdo->query("SELECT k.nama_kelurahan, kec.nama_kecamatan 
                            FROM kelurahan k 
                            JOIN kecamatan kec ON k.kecamatan_id = kec.id");
    
    $dataKelurahan = [];
    while ($row = $stmtKel->fetch(PDO::FETCH_ASSOC)) {
        // Disimpan sebagai list object agar .filter() di JS jalan
        $dataKelurahan[] = [
            'nama' => strtolower($row['nama_kelurahan']), 
            'kec'  => strtoupper($row['nama_kecamatan'])
        ];
    }

    // 2. Ambil data Kecamatan (Tetap Key-Value karena nama kecamatan pasti unik)
    $stmtKec = $pdo->query("SELECT nama_kecamatan FROM kecamatan");
    
    $dataKecamatan = [];
    while ($row = $stmtKec->fetch(PDO::FETCH_ASSOC)) {
        $dataKecamatan[strtolower($row['nama_kecamatan'])] = true;
    }

} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Wilayah Bondowoso</title>
    <style>
        body { font-family: -apple-system, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f5f5f7; }
        .card { background: white; padding: 2rem; border-radius: 18px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); width: 100%; max-width: 400px; }
        .input-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #86868b; font-size: 14px; }
        input { width: 100%; padding: 12px; border: 1.5px solid #d2d2d7; border-radius: 10px; font-size: 16px; outline: none; box-sizing: border-box; transition: 0.2s; }
        input:focus { border-color: #0071e3; }
        .status { margin-top: 8px; font-weight: 600; min-height: 20px; font-size: 14px; line-height: 1.4; }
        .found { color: #2ea44f; }
        .not-found { color: #ff3b30; }
        h2 { margin-top: 0; text-align: center; font-size: 22px; margin-bottom: 24px; }
    </style>
</head>
<body>

<div class="card">
    <h2>Data Wilayah</h2>
    
    <div class="input-group">
        <label>Cek Kelurahan</label>
        <input type="text" id="inKelurahan" placeholder="Masukkan nama desa/kelurahan..." autocomplete="off">
        <div id="resKelurahan" class="status"></div>
    </div>

    <div class="input-group">
        <label>Cek Kecamatan</label>
        <input type="text" id="inKecamatan" placeholder="Masukkan nama kecamatan..." autocomplete="off">
        <div id="resKecamatan" class="status"></div>
    </div>
</div>

<script>
    // Inject data dari PHP
    const dataKelurahan = <?php echo json_encode($dataKelurahan); ?>;
    const dataKecamatan = <?php echo json_encode($dataKecamatan); ?>;

    // Logic Cek Kelurahan (Mendukung Duplikat Nama)
    document.getElementById('inKelurahan').addEventListener('input', function(e) {
        const val = e.target.value.toLowerCase().trim();
        const res = document.getElementById('resKelurahan');
        
        if (!val) { res.innerHTML = ""; return; }

        // Cari semua yang namanya sama
        const matches = dataKelurahan.filter(item => item.nama === val);

        if (matches.length > 0) {
            // Gabungkan semua nama kecamatan yang ditemukan
            const daftarKec = matches.map(m => m.kec).join(", ");
            res.innerHTML = `<span class="found">ADA, KECAMATAN: ${daftarKec}</span>`;
        } else {
            res.innerHTML = `<span class="not-found">TIDAK DITEMUKAN</span>`;
        }
    });

    // Logic Cek Kecamatan (Instant Lookup O(1))
    document.getElementById('inKecamatan').addEventListener('input', function(e) {
        const val = e.target.value.toLowerCase().trim();
        const res = document.getElementById('resKecamatan');
        
        if (!val) { res.innerHTML = ""; return; }

        if (dataKecamatan[val]) {
            res.innerHTML = `<span class="found">ADA</span>`;
        } else {
            res.innerHTML = `<span class="not-found">TIDAK DITEMUKAN</span>`;
        }
    });
</script>

</body>
</html>