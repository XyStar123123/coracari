<?php
// Konfigurasi Database
$host = 'localhost';
$db   = 'indonesia'; 
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_GET['action']) && $_GET['action'] === 'check_existence') {
        header('Content-Type: application/json');
        $q = strtoupper(trim($_GET['q']));
        $type = $_GET['type'];
        
        if ($type === 'kelurahan') {
            $stmt = $pdo->prepare("SELECT v.name as target, d.name as p1, r.name as p2, p.name as p3 FROM villages v JOIN districts d ON v.district_id = d.id JOIN regencies r ON d.regency_id = r.id JOIN provinces p ON r.province_id = p.id WHERE v.name = ?");
        } elseif ($type === 'kecamatan') {
            $stmt = $pdo->prepare("SELECT d.name as target, r.name as p1, p.name as p2, '' as p3 FROM districts d JOIN regencies r ON d.regency_id = r.id JOIN provinces p ON r.province_id = p.id WHERE d.name = ?");
        } else {
            $stmt = $pdo->prepare("SELECT r.name as target, p.name as p1, '' as p2, '' as p3 FROM regencies r JOIN provinces p ON r.province_id = p.id WHERE r.name = ?");
        }
        
        $stmt->execute([$q]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(count($results) > 0 ? $results : ['error' => 'TIDAK DITEMUKAN']);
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
    <title>Bulk Presence Checker - Auto Sync Row</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; background: #f5f5f7; margin: 0; padding: 20px; color: #1d1d1f; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 25px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        
        /* Layout Grid */
        .master-wrapper { display: flex; flex-direction: column; border: 1px solid #d2d2d7; border-radius: 14px; overflow: hidden; background: #fff; }
        .table-header { display: grid; grid-template-columns: 350px 1fr; background: #fbfbfd; border-bottom: 1px solid #d2d2d7; font-size: 12px; font-weight: 600; color: #86868b; text-transform: uppercase; }
        .table-header div { padding: 12px 15px; }

        /* Row Container */
        #rows-container { display: flex; flex-direction: column; }
        
        /* Baris Data */
        .data-row { display: grid; grid-template-columns: 350px 1fr; border-bottom: 1px solid #f0f0f2; min-height: 50px; }
        .data-row:last-child { border-bottom: none; }

        /* Kolom Input (Bukan lagi satu kotak besar, tapi baris demi baris) */
        .col-input { border-right: 1px solid #f0f0f2; padding: 12px 15px; font-size: 13px; background: #fbfbfd; outline: none; word-break: break-all; }
        .col-output { padding: 10px 15px; font-size: 13px; display: flex; align-items: flex-start; flex-wrap: wrap; gap: 6px; background: #fff; }

        /* Elements */
        .badge-count { background: #2ea44f; color: white; padding: 2px 6px; border-radius: 4px; font-weight: 700; font-size: 9px; }
        .loc-tag { background: #f5f5f7; border: 1px solid #d2d2d7; padding: 4px 10px; border-radius: 6px; font-size: 11px; color: #515154; line-height: 1.4; }
        .not-found { color: #ff3b30; font-size: 11px; font-weight: 500; }
        .loader { color: #0071e3; font-size: 11px; font-style: italic; }

        select { padding: 8px 12px; border-radius: 8px; border: 1px solid #d2d2d7; font-size: 14px; outline: none; }
        #bulk-paste-area { width: 100%; height: 100px; margin-bottom: 20px; border-radius: 12px; border: 2px dashed #d2d2d7; padding: 15px; box-sizing: border-box; outline: none; font-size: 13px; resize: none; }
        #bulk-paste-area:focus { border-color: #0071e3; background: #fbfbfd; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-flex">
        <h2>Bulk Checker Indonesia</h2>
        <select id="searchType">
            <option value="kelurahan">Kelurahan / Desa</option>
            <option value="kecamatan">Kecamatan</option>
            <option value="kabupaten">Kabupaten / Kota</option>
        </select>
    </div>

    <textarea id="bulk-paste-area" placeholder="PASTE DATA EXCEL DI SINI... (Data akan otomatis diproses ke bawah)"></textarea>
    
    <div class="master-wrapper">
        <div class="table-header">
            <div>Nama Wilayah</div>
            <div>Hasil Database</div>
        </div>
        <div id="rows-container">
            </div>
    </div>
</div>

<script>
    const pasteArea = document.getElementById('bulk-paste-area');
    const rowsContainer = document.getElementById('rows-container');
    const searchType = document.getElementById('searchType');
    const cache = new Map();

    pasteArea.addEventListener('input', debounce(() => processData(), 500));

    async function processData() {
        const text = pasteArea.value;
        const lines = text.split('\n').map(l => l.trim()).filter(l => l !== "");
        
        rowsContainer.innerHTML = ''; // Reset tampilan bawah

        for (let name of lines) {
            // 1. Buat Baris Baru
            const row = document.createElement('div');
            row.className = 'data-row';
            
            const colIn = document.createElement('div');
            colIn.className = 'col-input';
            colIn.innerText = name;
            
            const colOut = document.createElement('div');
            colOut.className = 'col-output';
            colOut.innerHTML = `<span class="loader">Checking...</span>`;
            
            row.appendChild(colIn);
            row.appendChild(colOut);
            rowsContainer.appendChild(row);

            // 2. Cek Cache atau Fetch
            const type = searchType.value;
            const cacheKey = `${type}_${name}`;

            if (cache.has(cacheKey)) {
                renderResult(colOut, cache.get(cacheKey));
            } else {
                try {
                    const response = await fetch(`?action=check_existence&q=${encodeURIComponent(name)}&type=${type}`);
                    const data = await response.json();
                    cache.set(cacheKey, data);
                    renderResult(colOut, data);
                } catch (e) {
                    colOut.innerHTML = `<span class="not-found">Error</span>`;
                }
            }
        }
    }

    function renderResult(container, data) {
        container.innerHTML = '';
        if (data.error) {
            container.innerHTML = `<span class="not-found">TIDAK DITEMUKAN</span>`;
        } else {
            if (data.length > 1) {
                const badge = document.createElement('span');
                badge.className = 'badge-count';
                badge.innerText = `${data.length} MATCH`;
                container.appendChild(badge);
            }
            
            data.forEach(item => {
                const tag = document.createElement('div');
                tag.className = 'loc-tag';
                const parents = [item.p1, item.p2, item.p3].filter(p => p && p !== '').join(', ');
                tag.innerText = parents;
                container.appendChild(tag);
            });
        }
    }

    function debounce(func, timeout = 300){
        let timer;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => { func.apply(this, args); }, timeout);
        };
    }
</script>

</body>
</html>