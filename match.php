<?php
// match.php
$host = 'localhost';
$db   = 'indonesia'; 
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_GET['action']) && $_GET['action'] === 'check_match') {
        header('Content-Type: application/json');
        $v = strtoupper(trim($_GET['v'] ?? ''));
        $d = strtoupper(trim($_GET['d'] ?? ''));
        
        if (empty($v) || empty($d)) {
            echo json_encode(['error' => 'EMPTY_INPUT']);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT v.name as village, d.name as district, r.name as regency, p.name as province 
            FROM villages v
            JOIN districts d ON v.district_id = d.id
            JOIN regencies r ON d.regency_id = r.id
            JOIN provinces p ON r.province_id = p.id
            WHERE v.name = ? AND d.name = ?
        ");
        $stmt->execute([$v, $d]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(count($results) > 0 ? $results : ['error' => 'NOT_FOUND']);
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
    <title>Village Matcher Pro - Row Tracker</title>
    <style>
        :root { --border-color: #d2d2d7; --bg-input: #fbfbfd; --accent: #0071e3; }
        body { font-family: -apple-system, sans-serif; background: #f5f5f7; margin: 0; padding: 20px; color: #1d1d1f; }
        .container { max-width: 1300px; margin: 0 auto; background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; }
        .header h2 { margin: 0; font-weight: 600; font-size: 20px; }

        .grid-wrapper { border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden; background: white; }
        
        /* Tambah kolom 50px untuk No */
        .grid-header { 
            display: grid; grid-template-columns: 50px 280px 280px 1fr; 
            background: #f5f5f7; font-size: 10px; font-weight: 700; color: #86868b; 
            text-transform: uppercase; border-bottom: 1px solid var(--border-color);
        }
        .grid-header div { padding: 12px 15px; border-right: 1px solid var(--border-color); text-align: center; }

        /* Row Numbering Logic */
        #rows-container { display: flex; flex-direction: column; counter-reset: rowNumber; }
        .data-row { 
            display: grid; grid-template-columns: 50px 280px 280px 1fr; 
            border-bottom: 1px solid #f0f0f2; min-height: 48px; align-items: stretch;
        }
        
        /* Kolom Nomor */
        .cell-no { 
            display: flex; align-items: center; justify-content: center; 
            background: #fbfbfd; border-right: 1px solid var(--border-color);
            font-size: 11px; color: #86868b; font-weight: 600;
        }
        .cell-no::before { counter-increment: rowNumber; content: counter(rowNumber); }

        .cell { padding: 12px 15px; font-size: 13px; line-height: 1.5; outline: none; }
        .cell-input { background: var(--bg-input); border-right: 1px solid #f0f0f2; transition: 0.2s; }
        .cell-input:focus { background: #fff; box-shadow: inset 0 0 0 2px var(--accent); position: relative; z-index: 10; }
        
        .cell-result { display: flex; flex-direction: column; justify-content: center; gap: 2px; }

        /* UI Badges */
        .badge-match { background: #2ea44f; color: white; padding: 2px 6px; border-radius: 4px; font-weight: 700; font-size: 9px; text-transform: uppercase; }
        .badge-fail { color: #ff3b30; font-size: 11px; font-weight: 500; }
        .location-info { color: #86868b; font-size: 11px; }
        .loader { font-size: 11px; color: var(--accent); font-style: italic; }

        [contenteditable]:empty:before { content: attr(placeholder); color: #d2d2d7; font-style: italic; }
        .btn-add { padding: 8px 16px; border-radius: 8px; border: 1px solid var(--accent); color: var(--accent); background: transparent; cursor: pointer; font-size: 13px; font-weight: 500; }
        .btn-add:hover { background: #f0f7ff; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Village Synchronizer <small style="font-weight: 400; color: #86868b;">(Row Tracker)</small></h2>
        <button class="btn-add" onclick="addRow()">+ Tambah Baris</button>
    </div>

    <div class="grid-wrapper">
        <div class="grid-header">
            <div>No</div>
            <div>Kelurahan / Desa</div>
            <div>Kecamatan</div>
            <div>Status Match</div>
        </div>
        <div id="rows-container"></div>
    </div>
</div>

<script>
    const container = document.getElementById('rows-container');
    const cache = new Map();

    window.onload = () => { if(container.children.length === 0) addRow(); };

    function addRow(v = '', d = '') {
        const row = document.createElement('div');
        row.className = 'data-row';
        row.innerHTML = `
            <div class="cell-no"></div>
            <div class="cell cell-input v-input" contenteditable="true" placeholder="Nama Desa..."></div>
            <div class="cell cell-input d-input" contenteditable="true" placeholder="Nama Kec..."></div>
            <div class="cell cell-result"></div>
        `;

        const vCol = row.querySelector('.v-input');
        const dCol = row.querySelector('.d-input');

        vCol.innerText = v;
        dCol.innerText = d;

        [vCol, dCol].forEach(el => {
            el.addEventListener('paste', handlePaste);
            el.addEventListener('input', () => debounceCheck(row));
        });

        container.appendChild(row);
        if(v && d) triggerCheck(row);
        return row;
    }

    async function handlePaste(e) {
        e.preventDefault();
        const target = e.target;
        const isKecamatan = target.classList.contains('d-input');
        const text = (e.clipboardData || window.clipboardData).getData('text/plain');
        const lines = text.split(/\r?\n/).map(l => l.trim()).filter(l => l !== "");

        let currentRows = Array.from(container.querySelectorAll('.data-row'));
        let startIndex = currentRows.indexOf(target.closest('.data-row'));

        for (let i = 0; i < lines.length; i++) {
            let row;
            if (startIndex + i < currentRows.length) {
                row = currentRows[startIndex + i];
            } else {
                row = addRow();
            }

            const parts = lines[i].split('\t');
            const vInput = row.querySelector('.v-input');
            const dInput = row.querySelector('.d-input');

            if (parts.length > 1) {
                vInput.innerText = parts[0];
                dInput.innerText = parts[1];
            } else {
                if (isKecamatan) dInput.innerText = lines[i];
                else vInput.innerText = lines[i];
            }
            triggerCheck(row);
        }
    }

    let timer;
    function debounceCheck(row) {
        clearTimeout(timer);
        timer = setTimeout(() => triggerCheck(row), 600);
    }

    async function triggerCheck(row) {
        const v = row.querySelector('.v-input').innerText.trim();
        const d = row.querySelector('.d-input').innerText.trim();
        const resCol = row.querySelector('.cell-result');

        if (!v || !d) {
            resCol.innerHTML = v || d ? '<span class="badge-fail">Menunggu input...</span>' : '';
            return;
        }

        resCol.innerHTML = '<span class="loader">Checking...</span>';
        const key = `${v.toUpperCase()}_${d.toUpperCase()}`;
        
        if (cache.has(key)) {
            renderResult(resCol, cache.get(key));
            return;
        }

        try {
            const res = await fetch(`?action=check_match&v=${encodeURIComponent(v)}&d=${encodeURIComponent(d)}`);
            const data = await res.json();
            cache.set(key, data);
            renderResult(resCol, data);
        } catch (err) {
            resCol.innerHTML = '<span class="badge-fail">Error Connection</span>';
        }
    }

    function renderResult(el, data) {
        if (data.error) {
            el.innerHTML = '<span class="badge-fail">TIDAK COCOK</span>';
        } else {
            el.innerHTML = '';
            data.forEach(item => {
                const itemDiv = document.createElement('div');
                itemDiv.innerHTML = `<span class="badge-match">MATCH</span> <span class="location-info">${item.regency}, ${item.province}</span>`;
                el.appendChild(itemDiv);
            });
        }
    }
</script>

</body>
</html>