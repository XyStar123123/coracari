<?php
// Konfigurasi Database
$host = 'localhost';
$db   = 'indonesia'; 
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_GET['action'])) {
        header('Content-Type: application/json');
        $q = strtolower(trim($_GET['q']));
        if (strlen($q) < 3) { echo json_encode([]); exit; }

        if ($_GET['action'] === 'search_kelurahan') {
            // Query JOIN ke Districts, Regencies, dan Provinces
            $stmt = $pdo->prepare("SELECT v.name as desa, d.name as kec, r.name as kab, p.name as prov
                                   FROM villages v 
                                   JOIN districts d ON v.district_id = d.id 
                                   JOIN regencies r ON d.regency_id = r.id
                                   JOIN provinces p ON r.province_id = p.id
                                   WHERE v.name LIKE ? LIMIT 10");
            $stmt->execute(["$q%"]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        } 
        
        elseif ($_GET['action'] === 'search_kecamatan') {
            // Query JOIN ke Regencies dan Provinces
            $stmt = $pdo->prepare("SELECT d.name as kec, r.name as kab, p.name as prov 
                                   FROM districts d
                                   JOIN regencies r ON d.regency_id = r.id
                                   JOIN provinces p ON r.province_id = p.id
                                   WHERE d.name LIKE ? LIMIT 5");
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
    <title>Sistem Wilayah Indonesia</title>
    <style>
        body { font-family: -apple-system, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f5f5f7; color: #1d1d1f; }
        .card { background: white; padding: 2rem; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.04); width: 100%; max-width: 420px; }
        .input-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #86868b; font-size: 12px; text-transform: uppercase; }
        input { width: 100%; padding: 12px; border: 1px solid #d2d2d7; border-radius: 10px; font-size: 15px; outline: none; box-sizing: border-box; background: #fbfbfd; }
        input:focus { border-color: #0071e3; background: #fff; }
        .status { margin-top: 10px; min-height: 20px; }
        /* Style untuk Gap antar hasil */
        .result-box { background: #f2f2f7; padding: 10px 12px; border-radius: 8px; margin-bottom: 8px; display: block; line-height: 1.4; }
        .loc-detail { color: #86868b; font-size: 12px; display: block; margin-top: 2px; }
        .loader { font-size: 11px; color: #0071e3; display: none; margin-bottom: 5px; }
        .not-found { color: #ff3b30; font-size: 12px; }
        h2 { text-align: center; margin-top: 0; font-size: 20px; margin-bottom: 25px; }
    </style>
</head>
<body>

<div class="card">
    <h2>Cek Wilayah</h2>
    
    <div class="input-group">
        <label>Kelurahan / Desa</label>
        <div id="loadKel" class="loader">Loading...</div>
        <input type="text" id="inKelurahan" placeholder="Cari desa..." autocomplete="off">
        <div id="resKelurahan" class="status"></div>
    </div>

    <div class="input-group">
        <label>Kecamatan</label>
        <div id="loadKec" class="loader">Loading...</div>
        <input type="text" id="inKecamatan" placeholder="Cari kecamatan..." autocomplete="off">
        <div id="resKecamatan" class="status"></div>
    </div>
</div>

<script>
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
                resDiv.innerHTML = data.map(item => `
                    <div class="result-box">
                        <b>${item.desa}</b>
                        <span class="loc-detail">Kec. ${item.kec}, ${item.kab}, ${item.prov}</span>
                    </div>`).join('');
            } else { resDiv.innerHTML = `<span class="not-found">Desa tidak ditemukan</span>`; }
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
                resDiv.innerHTML = data.map(item => `
                    <div class="result-box">
                        <b>${item.kec}</b>
                        <span class="loc-detail">${item.kab}, ${item.prov}</span>
                    </div>`).join('');
            } else { resDiv.innerHTML = `<span class="not-found">Kecamatan tidak ditemukan</span>`; }
        } catch (e) { console.error(e); }
        loader.style.display = 'none';
    });

    document.getElementById('inKelurahan').addEventListener('input', e => searchKelurahan(e.target.value));
    document.getElementById('inKecamatan').addEventListener('input', e => searchKecamatan(e.target.value));
</script>

</body>
</html>