"""
proses_siswa.py
===============
Memproses file Excel data siswa dari folder Before -> After / Error

Aturan transformasi:
  - Tempat Lahir      : UPPERCASE
  - Dusun             : UPPERCASE
  - Kelurahan         : hapus "Desa ", hapus "/Kel", hapus "Kel. ", hapus ". " -> UPPERCASE
  - Kecamatan         : hapus "Kec. " -> UPPERCASE
  - Nama Ayah kosong  : kosongkan Tahun Lahir Ayah (tulis 0), Jenjang Pendidikan Ayah,
                        Pekerjaan Ayah, Penghasilan Ayah, NIK Ayah
  - Sekolah Asal      : selalu dikosongkan
  - Validasi wilayah  : Kelurahan harus terdaftar di bawah Kecamatan yang benar (dari SQL)

Output:
  - After/   : 1 file per file Before, hanya baris valid
  - Error/   : 1 file gabungan -> Rekap_Error_Bondowoso.xlsx
               Setiap sheet = nama file sumber (tanpa .xlsx)
               Format sama persis dengan Before, + 2 kolom tambahan di kanan:
                 Kolom 67: "NIK Kosong"                        -> diisi teks itu kalau NIK kosong, kosong jika tidak
                 Kolom 68: "Kecamatan dan Kelurahan Tidak Cocok" -> diisi teks itu kalau tidak cocok, kosong jika tidak
"""

import re
import pandas as pd
import openpyxl
import mysql.connector
from dotenv import dotenv_values
from openpyxl import load_workbook
from openpyxl.styles import Font, Alignment, PatternFill, Border
from copy import copy
from pathlib import Path
from collections import Counter

# ── PATH KONFIGURASI ────────────────────────────────────────────────────────
BASE_DIR        = Path(__file__).parent
BEFORE_DIR      = BASE_DIR / "Before"
AFTER_DIR       = BASE_DIR / "After"
ERROR_DIR       = BASE_DIR / "Error"
ENV_PATH        = BASE_DIR / ".env"          # file .env berisi kredensial DB
ERROR_FILENAME  = "Rekap_Error_Bondowoso.xlsx"
# ────────────────────────────────────────────────────────────────────────────

AFTER_DIR.mkdir(exist_ok=True)
ERROR_DIR.mkdir(exist_ok=True)

# Label kolom error tunggal
COL_ERROR = "Error"


# ── LOAD REFERENSI DARI MYSQL ────────────────────────────────────────────────

def load_db_reference() -> dict:
    """
    Koneksi ke MySQL via .env, query tabel kecamatan + desa,
    bangun lookup: { 'NAMA KECAMATAN': {'NAMA DESA 1', ...}, ... }
    Semua nama di-UPPERCASE agar konsisten dengan data yang sudah difilter.
    """
    if not ENV_PATH.exists():
        raise FileNotFoundError(f".env tidak ditemukan di: {ENV_PATH}")

    env = dotenv_values(ENV_PATH)
    host = env.get("DB_HOST", "localhost")
    user = env.get("DB_USER", "")
    passwd = env.get("DB_PASS", "")
    db   = env.get("DB_NAME", "")

    print(f"  Koneksi MySQL {user}@{host}/{db} ...", end=" ", flush=True)

    conn = mysql.connector.connect(
        host=host, user=user, password=passwd, database=db,
        connection_timeout=10
    )
    cur = conn.cursor()

    # Query kecamatan
    cur.execute("SELECT id, UPPER(nama) FROM kecamatan")
    kec_map = {row[0]: row[1] for row in cur.fetchall()}

    # Query desa
    cur.execute("SELECT UPPER(nama), kecamatan_id FROM desa")
    desa_rows = cur.fetchall()

    cur.close()
    conn.close()

    # Bangun lookup
    lookup: dict[str, set] = {}
    for desa_nama, kec_id in desa_rows:
        kec_nama = kec_map.get(kec_id)
        if kec_nama:
            lookup.setdefault(kec_nama, set()).add(desa_nama)

    print(f"OK ({len(kec_map):,} kecamatan | {len(desa_rows):,} desa/kelurahan)")
    return lookup


# ── HELPERS ───────────────────────────────────────────────────────────────────

def clean_kelurahan(val: str) -> str:
    val = re.sub(r'^DESA\s*', '', val, flags=re.IGNORECASE)   # hapus 'Desa'/'DESA' dengan/tanpa spasi
    val = re.sub(r'/KEL\b', '', val, flags=re.IGNORECASE)     # hapus '/Kel'
    val = re.sub(r'^KEL\.\s*', '', val, flags=re.IGNORECASE) # hapus 'Kel. ' di awal
    val = val.replace('. ', '')                                 # hapus '. '
    return val.strip().upper()


def clean_kecamatan(val: str) -> str:
    val = re.sub(r'^Kec\.\s*', '', val)
    return val.strip().upper()


def safe_upper(val) -> str:
    return val.strip().upper() if isinstance(val, str) else val


def is_str_valid(val) -> bool:
    return isinstance(val, str) and val.strip() not in ('', 'nan', 'NaT', 'None', 'none')


def normalize_wilayah(kec: str, kel: str, lookup: dict) -> tuple[str, str]:
    """
    Cocokkan kec+kel ke nama di DB dengan cek semua kemungkinan.
    Untuk tiap kecamatan di DB yang cocok (exact atau nospace),
    cek semua desa di dalamnya (exact atau nospace).
    Nospace = hapus semua spasi lalu bandingkan.
    Kalau semua gagal, kembalikan nilai asli (tetap error di validasi).
    """
    kec_ns = kec.replace(' ', '')
    kel_ns = kel.replace(' ', '')

    for db_kec, desa_set in lookup.items():
        kec_ok = (db_kec == kec) or (db_kec.replace(' ', '') == kec_ns)
        if not kec_ok:
            continue
        for db_kel in desa_set:
            if db_kel == kel or db_kel.replace(' ', '') == kel_ns:
                return db_kec, db_kel

    return kec, kel


# ── MAPPING KOLOM ─────────────────────────────────────────────────────────────

COL_NAMES_ROW1 = [
    'No', 'Nama', 'NIPD', 'JK', 'NISN', 'Tempat Lahir', 'Tanggal Lahir',
    'NIK', 'Agama', 'Alamat', 'RT', 'RW', 'Dusun', 'Kelurahan', 'Kecamatan',
    'Kode Pos', 'Jenis Tinggal', 'Alat Transportasi', 'Telepon', 'HP',
    'E-Mail', 'SKHUN', 'Penerima KPS', 'No. KPS',
    'Nama Ayah', 'Tahun Lahir Ayah', 'Jenjang Pendidikan Ayah',
    'Pekerjaan Ayah', 'Penghasilan Ayah', 'NIK Ayah',
    'Nama Ibu', 'Tahun Lahir Ibu', 'Jenjang Pendidikan Ibu',
    'Pekerjaan Ibu', 'Penghasilan Ibu', 'NIK Ibu',
    'Nama Wali', 'Tahun Lahir Wali', 'Jenjang Pendidikan Wali',
    'Pekerjaan Wali', 'Penghasilan Wali', 'NIK Wali',
    'Rombel Saat Ini', 'No Peserta Ujian Nasional', 'No Seri Ijazah',
    'Penerima KIP', 'Nomor KIP', 'Nama di KIP', 'Nomor KKS',
    'No Registrasi Akta Lahir', 'Bank', 'Nomor Rekening Bank',
    'Rekening Atas Nama', 'Layak PIP (usulan dari sekolah)',
    'Alasan Layak PIP', 'Kebutuhan Khusus', 'Sekolah Asal',
    'Anak ke-berapa', 'Lintang', 'Bujur', 'No KK', 'Berat Badan',
    'Tinggi Badan', 'Lingkar Kepala', 'Jml. Saudara\nKandung',
    'Jarak Rumah\nke Sekolah (KM)'
]

# Kolom data + 1 kolom error
COL_NAMES_ERROR = COL_NAMES_ROW1 + [COL_ERROR]


# ── BACA DATA ─────────────────────────────────────────────────────────────────

def read_file(path: Path) -> pd.DataFrame:
    df = pd.read_excel(path, header=None, skiprows=6, dtype=str)
    n = len(COL_NAMES_ROW1)
    if df.shape[1] < n:
        for i in range(df.shape[1], n):
            df[i] = ''
    elif df.shape[1] > n:
        df = df.iloc[:, :n]
    df.columns = COL_NAMES_ROW1
    return df


# ── PROSES SATU ROW ───────────────────────────────────────────────────────────

def process_row(row: pd.Series) -> pd.Series:
    row = row.copy()

    row['Tempat Lahir'] = safe_upper(row['Tempat Lahir'])
    row['Dusun']        = safe_upper(row['Dusun'])

    if isinstance(row['Kelurahan'], str) and row['Kelurahan'].strip():
        row['Kelurahan'] = clean_kelurahan(row['Kelurahan'])

    if isinstance(row['Kecamatan'], str) and row['Kecamatan'].strip():
        row['Kecamatan'] = clean_kecamatan(row['Kecamatan'])

    row['Sekolah Asal'] = ''

    # Rombel Saat Ini selalu 2
    row['Rombel Saat Ini'] = '2'

    return row


# ── VALIDASI & KUMPULKAN ERROR ───────────────────────────────────────────────

# 6 field yang dicek untuk Ayah dan Ibu
ORTU_FIELDS = [
    ('Nama',               'Nama Kosong'),
    ('Tahun Lahir',        'Tahun Lahir Kosong'),
    ('Jenjang Pendidikan', 'Jenjang Pendidikan Kosong'),
    ('Pekerjaan',          'Pekerjaan Kosong'),
    ('Penghasilan',        'Penghasilan Kosong'),
    ('NIK',                'NIK Kosong'),
]


def _check_ortu(row: pd.Series, label: str, suffix: str) -> list[str]:
    """Cek semua 6 field untuk satu pihak (Ayah/Ibu). Return list error string."""
    errors = []
    for field, err_label in ORTU_FIELDS:
        col = f'{field} {suffix}'
        val = row.get(col, '')
        if not is_str_valid(val) or val.strip().lower() in ('nan', 'none'):
            errors.append(f'Data {label} -> {err_label}')
    return errors


def collect_errors(row: pd.Series, lookup: dict) -> list[str]:
    """
    Kumpulkan semua error dari satu baris, return list string.
    Contoh output: ['NIK Kosong', 'Data Ayah -> Nama Kosong', 'Kecamatan dan Kelurahan Tidak Cocok']
    """
    errors = []

    # 1. NIK murid
    nik = row.get('NIK', '')
    if not is_str_valid(nik) or nik.strip().lower() in ('nan', 'none'):
        errors.append('NIK Kosong')

    # 2. Data Ayah — semua 6 field wajib (termasuk Nama)
    errors.extend(_check_ortu(row, 'Ayah', 'Ayah'))

    # 3. Data Ibu — semua 6 field wajib (termasuk Nama)
    errors.extend(_check_ortu(row, 'Ibu', 'Ibu'))

    # 4. Data Wali — error hanya jika Pekerjaan/Penghasilan ada isi tapi Nama kosong
    wali_punya_kerja = (
        is_str_valid(row.get('Pekerjaan Wali', '')) or
        is_str_valid(row.get('Penghasilan Wali', ''))
    )
    nama_wali = row.get('Nama Wali', '')
    if wali_punya_kerja and not is_str_valid(nama_wali):
        errors.append('Data Wali -> Nama Kosong')

    # 5. Kecamatan & Kelurahan cocok di DB
    kec = row.get('Kecamatan', '')
    kel = row.get('Kelurahan', '')
    if not is_str_valid(kec) or not is_str_valid(kel):
        errors.append('Kecamatan dan Kelurahan Tidak Cocok')
    else:
        desa_set = lookup.get(kec.strip().upper())
        if desa_set is None or kel.strip().upper() not in desa_set:
            errors.append('Kecamatan dan Kelurahan Tidak Cocok')

    return errors


# ── STYLE HELPER ──────────────────────────────────────────────────────────────

def copy_cell_style(src_cell, dst_cell):
    if src_cell.has_style:
        dst_cell.font          = copy(src_cell.font)
        dst_cell.border        = copy(src_cell.border)
        dst_cell.fill          = copy(src_cell.fill)
        dst_cell.number_format = src_cell.number_format
        dst_cell.protection    = copy(src_cell.protection)
        dst_cell.alignment     = copy(src_cell.alignment)


def write_cell(cell, value):
    """Tulis nilai ke cell, hindari NaN/nan string."""
    if value is None:
        cell.value = None
    elif isinstance(value, float) and pd.isna(value):
        cell.value = None
    elif isinstance(value, str) and value.strip() in ('nan', 'NaT', ''):
        cell.value = None
    else:
        cell.value = value.strip() if isinstance(value, str) else value


# ── TULIS FILE AFTER ──────────────────────────────────────────────────────────

def write_after(src_path: Path, df_valid: pd.DataFrame, dest_path: Path):
    """Tulis file After: format sama persis dengan Before, tanpa kolom tambahan."""
    wb_src = load_workbook(src_path)
    ws_src = wb_src.active

    wb_out       = openpyxl.Workbook()
    ws_out       = wb_out.active
    ws_out.title = ws_src.title

    for col_letter, dim in ws_src.column_dimensions.items():
        ws_out.column_dimensions[col_letter].width = dim.width

    # Header kolom ada di baris 5 & 6 source (baris 1-4 adalah metadata SD)
    HEADER_SRC_START = 5
    for dst_row_idx, src_row_idx in enumerate(range(HEADER_SRC_START, HEADER_SRC_START + 2), start=1):
        for col_idx in range(1, ws_src.max_column + 1):
            src_cell = ws_src.cell(row=src_row_idx, column=col_idx)
            dst_cell = ws_out.cell(row=dst_row_idx, column=col_idx, value=src_cell.value)
            copy_cell_style(src_cell, dst_cell)

    for merge in ws_src.merged_cells.ranges:
        if merge.min_row >= HEADER_SRC_START and merge.max_row <= HEADER_SRC_START + 1:
            ws_out.merge_cells(
                start_row=merge.min_row - HEADER_SRC_START + 1,
                start_column=merge.min_col,
                end_row=merge.max_row - HEADER_SRC_START + 1,
                end_column=merge.max_col
            )

    for row_num, (_, row_data) in enumerate(df_valid.iterrows(), start=3):
        for col_num, col_name in enumerate(COL_NAMES_ROW1, start=1):
            write_cell(ws_out.cell(row=row_num, column=col_num), row_data.get(col_name))

    wb_out.save(dest_path)


# ── TULIS SHEET ERROR ─────────────────────────────────────────────────────────

def write_error_sheet(wb_error: openpyxl.Workbook, src_path: Path,
                      df_err: pd.DataFrame, sheet_name: str):
    """
    Tambahkan sheet baru ke workbook error.
    Format: 2 baris header dari file sumber + 2 kolom tambahan di kanan.
    """
    wb_src = load_workbook(src_path)
    ws_src = wb_src.active
    src_max_col = ws_src.max_column  # 66

    # Buat sheet baru (truncate nama sheet maks 31 karakter, aturan Excel)
    sheet_name = sheet_name[:31]
    ws = wb_error.create_sheet(title=sheet_name)

    # Salin lebar kolom dari sumber
    for col_letter, dim in ws_src.column_dimensions.items():
        ws.column_dimensions[col_letter].width = dim.width

    # Salin 2 baris header dari baris 5 & 6 source (skip 4 baris metadata SD)
    HEADER_SRC_START = 5
    for dst_row_idx, src_row_idx in enumerate(range(HEADER_SRC_START, HEADER_SRC_START + 2), start=1):
        for col_idx in range(1, src_max_col + 1):
            src_cell = ws_src.cell(row=src_row_idx, column=col_idx)
            dst_cell = ws.cell(row=dst_row_idx, column=col_idx, value=src_cell.value)
            copy_cell_style(src_cell, dst_cell)

    # Tambah 1 kolom Error di baris 1
    col_err = src_max_col + 1  # 67
    ws.cell(row=1, column=col_err, value=COL_ERROR)

    # Salin merged cells header (hanya yang ada di baris 5-6 source)
    for merge in ws_src.merged_cells.ranges:
        if merge.min_row >= HEADER_SRC_START and merge.max_row <= HEADER_SRC_START + 1:
            ws.merge_cells(
                start_row=merge.min_row - HEADER_SRC_START + 1,
                start_column=merge.min_col,
                end_row=merge.max_row - HEADER_SRC_START + 1,
                end_column=merge.max_col
            )

    # Tulis data
    for row_num, (_, row_data) in enumerate(df_err.iterrows(), start=3):
        # 66 kolom data biasa
        for col_num, col_name in enumerate(COL_NAMES_ROW1, start=1):
            write_cell(ws.cell(row=row_num, column=col_num), row_data.get(col_name))
        # Kolom 67: Error (1 kolom gabungan)
        err_val = row_data.get(COL_ERROR, '')
        err_val = err_val if (isinstance(err_val, str) and err_val.strip() and err_val.strip().lower() != 'none') else None
        write_cell(ws.cell(row=row_num, column=col_err), err_val)


# ── PROSES SEMUA FILE ─────────────────────────────────────────────────────────

def process_all(files: list, lookup: dict):
    # Workbook error gabungan (1 file, banyak sheet)
    wb_error        = openpyxl.Workbook()
    wb_error_used   = False
    # Hapus sheet default
    wb_error.remove(wb_error.active)

    total_valid = 0
    total_error = 0

    for file_path in files:
        print(f"\n{'─'*60}")
        print(f"  Memproses : {file_path.name}")

        try:
            df = read_file(file_path)
        except Exception as e:
            print(f"  ✗ Gagal membaca file: {e}")
            continue

        if df.empty:
            print("  ✗ File kosong, dilewati.")
            continue

        rows_valid = []
        rows_error = []

        for _, row in df.iterrows():
            if row.isna().all() or all(str(v).strip() in ('', 'nan', 'NaT') for v in row):
                continue

            processed = process_row(row)

            # ── Normalisasi spasi kecamatan & kelurahan ──────────────────────
            # Setelah clean+upper, kalau nama tidak cocok exact dengan DB,
            # coba strip-spasi (CURAH DAMI ↔ CURAHDAMI) dan ganti ke nama DB.
            kec_val = processed.get('Kecamatan', '')
            kel_val = processed.get('Kelurahan', '')
            if is_str_valid(kec_val) and is_str_valid(kel_val):
                kec_norm, kel_norm = normalize_wilayah(
                    kec_val.strip().upper(), kel_val.strip().upper(), lookup
                )
                processed['Kecamatan'] = kec_norm
                processed['Kelurahan'] = kel_norm
            # ─────────────────────────────────────────────────────────────────

            errors    = collect_errors(processed, lookup)

            if errors:
                processed[COL_ERROR] = ', '.join(errors)
                rows_error.append(processed)
            else:
                rows_valid.append(processed)

        n_valid = len(rows_valid)
        n_error = len(rows_error)
        total_valid += n_valid
        total_error += n_error
        print(f"  → {n_valid} baris valid  |  {n_error} baris error")

        # Tulis file After
        if rows_valid:
            df_valid  = pd.DataFrame(rows_valid, columns=COL_NAMES_ROW1)
            rel_path  = file_path.relative_to(BEFORE_DIR)
            out_after = AFTER_DIR / rel_path
            out_after.parent.mkdir(parents=True, exist_ok=True)
            write_after(file_path, df_valid, out_after)
            print(f"  ✔ After    : {rel_path}")

        # Tambah sheet ke workbook error
        if rows_error:
            df_err     = pd.DataFrame(rows_error, columns=COL_NAMES_ERROR)
            # Nama sheet = nama folder SD langsung (folder paling dalam sebelum file)
            rel_parts  = file_path.relative_to(BEFORE_DIR).parts[:-1]  # buang nama file
            sheet_name = rel_parts[-1] if rel_parts else file_path.stem
            write_error_sheet(wb_error, file_path, df_err, sheet_name)
            wb_error_used = True

            # Ringkasan error: hitung kemunculan tiap jenis
            from collections import Counter
            all_err_parts = []
            for r in rows_error:
                all_err_parts.extend(r.get(COL_ERROR, '').split(', '))
            for label, cnt in Counter(all_err_parts).most_common():
                if label:
                    print(f"             [{cnt}x] {label}")

    # Simpan file error gabungan
    if wb_error_used:
        out_error = ERROR_DIR / ERROR_FILENAME
        wb_error.save(out_error)
        print(f"\n  ⚠ File Error : {out_error}")
    else:
        print("\n  ✔ Tidak ada baris error.")

    print(f"\n  Total valid : {total_valid} baris")
    print(f"  Total error : {total_error} baris")


# ── MAIN ──────────────────────────────────────────────────────────────────────

def main():
    print("=" * 60)
    print("  PROSES DATA SISWA")
    print(f"  Input  : {BEFORE_DIR}")
    print(f"  Output : {AFTER_DIR}")
    print(f"  Error  : {ERROR_DIR / ERROR_FILENAME}")
    print("=" * 60)

    if not ENV_PATH.exists():
        print(f"\n✗ File .env tidak ditemukan: {ENV_PATH}")
        print("  Buat file .env berisi DB_HOST, DB_USER, DB_PASS, DB_NAME.")
        return

    print()
    try:
        lookup = load_db_reference()
    except Exception as e:
        print(f"\n✗ Gagal koneksi ke database: {e}")
        return

    if not BEFORE_DIR.exists():
        print(f"\n✗ Folder '{BEFORE_DIR}' tidak ditemukan!")
        return

    files = sorted(BEFORE_DIR.rglob("*.xlsx"))
    if not files:
        print(f"\n✗ Tidak ada file .xlsx di folder '{BEFORE_DIR}' (termasuk subfolder)")
        return

    print(f"\n  Ditemukan {len(files)} file:")
    for f in files:
        rel = f.relative_to(BEFORE_DIR)
        print(f"    - {rel}")

    process_all(files, lookup)

    print("\n" + "=" * 60)
    print("  SELESAI")
    print("=" * 60)


if __name__ == "__main__":
    main()