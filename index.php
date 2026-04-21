<?php
// Konfigurasi Database
$host = 'localhost';
$db   = 'indonesia'; // Nama database dari file SQL-mu
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Endpoint untuk AJAX
    if (isset($_GET['action'])) {
        header('Content-Type: application/json');
        $q = strtolower(trim($_GET['q']));
        
        if (strlen($q) < 3) { echo json_encode([]); exit; }

        if ($_GET['action'] === 'search_kelurahan') {
            // Optimasi: Gunakan JOIN dan LIMIT agar query tetap kencang
            $stmt = $pdo->prepare("SELECT v.name as desa, d.name as kec 
                                   FROM villages v 
                                   JOIN districts d ON v.district_id = d.id 
                                   WHERE v.name LIKE ? LIMIT 10");
            $stmt->execute(["$q%"]); // Cari yang depannya sama (lebih cepat dari %q%)
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        } 
        
        elseif ($_GET['action'] === 'search_kecamatan') {
            $stmt = $pdo->prepare("SELECT name FROM districts WHERE name LIKE ? LIMIT 5");
            $stmt->execute(["$q%"]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        exit;
    }
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sistem Informasi Wilayah Indonesia</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f5f5f7; color: #1d1d1f; }
        .card { background: white; padding: 2.5rem; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.04); width: 100%; max-width: 420px; }
        h2 { margin-top: 0; text-align: center; font-size: 24px; font-weight: 600; letter-spacing: -0.5px; margin-bottom: 30px; }
        .input-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #86868b; font-size: 13px; text-transform: uppercase; }
        input { width: 100%; padding: 14px; border: 1px solid #d2d2d7; border-radius: 12px; font-size: 16px; outline: none; box-sizing: border-box; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); background: #fbfbfd; }
        input:focus { border-color: #0071e3; background: #fff; box-shadow: 0 0 0 4px rgba(0,113,227,0.1); }
        .status { margin-top: 10px; font-weight: 500; min-height: 20px; font-size: 14px; line-height: 1.5; }
        .found { color: #1d1d1f; padding: 8px 12px; background: #f2f2f7; border-radius: 8px; display: block; }
        .not-found { color: #ff3b30; font-size: 12px; margin-left: 5px; }
        .loader { font-size: 12px; color: #0071e3; margin-top: 5px; display: none; }
    </style>
</head>
<body>

<div class="card">
    <h2>Data Wilayah</h2>
    
    <div class="input-group">
        <label>Cek Kelurahan / Desa</label>
        <input type="text" id="inKelurahan" placeholder="Minimal 3 karakter..." autocomplete="off">
        <div id="loadKel" class="loader">Mencari...</div>
        <div id="resKelurahan" class="status"></div>
    </div>

    <div class="input-group">
        <label>Cek Kecamatan</label>
        <input type="text" id="inKecamatan" placeholder="Cari nama kecamatan..." autocomplete="off">
        <div id="loadKec" class="loader">Mencari...</div>
        <div id="resKecamatan" class="status"></div>
    </div>
</div>

<script>
    // Fungsi debounce agar tidak spam query ke database setiap ketikan
    function debounce(func, timeout = 300){
        let timer;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => { func.apply(this, args); }, timeout);
        };
    }

    const searchKelurahan = debounce(async (val) => {
        const resDiv = document.getElementById('resKelurahan');
        const loader = document.getElementById('loadKel');
        
        if (val.length < 3) { resDiv.innerHTML = ""; return; }
        
        loader.style.display = 'block';
        try {
            const response = await fetch(`?action=search_kelurahan&q=${val}`);
            const data = await response.json();
            
            if (data.length > 0) {
                resDiv.innerHTML = data.map(item => 
                    `<span class="found"><b>${item.desa}</b><br><small style="color:#86868b">KEC. ${item.kec}</small></span>`
                ).join('<div style="margin-top:5px"></div>');
            } else {
                resDiv.innerHTML = `<span class="not-found">Data desa tidak ditemukan</span>`;
            }
        } catch (e) { console.error(e); }
        loader.style.display = 'none';
    });

    const searchKecamatan = debounce(async (val) => {
        const resDiv = document.getElementById('resKecamatan');
        const loader = document.getElementById('loadKec');
        
        if (val.length < 3) { resDiv.innerHTML = ""; return; }
        
        loader.style.display = 'block';
        try {
            const response = await fetch(`?action=search_kecamatan&q=${val}`);
            const data = await response.json();
            
            if (data.length > 0) {
                resDiv.innerHTML = data.map(item => `<span class="found">KEC. ${item.name} (ADA)</span>`).join('');
            } else {
                resDiv.innerHTML = `<span class="not-found">Kecamatan tidak ditemukan</span>`;
            }
        } catch (e) { console.error(e); }
        loader.style.display = 'none';
    });

    document.getElementById('inKelurahan').addEventListener('input', e => searchKelurahan(e.target.value));
    document.getElementById('inKecamatan').addEventListener('input', e => searchKecamatan(e.target.value));
</script>

</body>
</html>