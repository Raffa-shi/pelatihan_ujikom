<?php
$active_menu = 'laporan';
require_once '../../config/koneksi.php';

// Indonesian Month Translation Helper
$months_indonesia = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action == 'slip') {
    // -------------------------------------------------------------
    // SLIP GAJI VIEW
    // -------------------------------------------------------------
    $id_karyawan = (int)$_GET['id_karyawan'];
    $bulan_tahun = mysqli_real_escape_string($conn, $_GET['bulan_tahun']); // YYYY-MM
    
    // Fetch salary entry
    $query_gaji = "SELECT p.*, k.nik, k.nama_karyawan, j.nama_jabatan, j.gapok, j.tunjangan_makan 
                   FROM penggajian p
                   LEFT JOIN karyawan k ON p.id_karyawan = k.id_karyawan
                   LEFT JOIN jabatan j ON k.id_jabatan = j.id_jabatan
                   WHERE p.id_karyawan = $id_karyawan AND p.bulan_tahun = '$bulan_tahun' 
                   LIMIT 1";
    $res_gaji = mysqli_query($conn, $query_gaji);
    
    if (!$res_gaji || mysqli_num_rows($res_gaji) == 0) {
        die("<h3>Data gaji tidak ditemukan untuk periode tersebut! Silakan input terlebih dahulu di menu Transaksi.</h3><br><a href='index.php'>Kembali</a>");
    }
    
    $data = mysqli_fetch_assoc($res_gaji);
    
    $parts = explode('-', $data['bulan_tahun']);
    $period_name = $months_indonesia[$parts[1]] . ' ' . $parts[0];
    
    $total_penerimaan = $data['gapok'] + $data['tunjangan_makan'];
    $total_potongan = $data['potongan_pinjaman'];
    
    // HTML page for printing
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Slip Gaji - <?php echo htmlspecialchars($data['nama_karyawan']); ?> - <?php echo $period_name; ?></title>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="../../assets/css/style.css">
        <style>
            body { background-color: #f1f5f9; padding: 40px 20px; display: block; }
            .no-print-bar {
                max-width: 650px;
                margin: 0 auto 20px;
                display: flex;
                justify-content: space-between;
            }
        </style>
    </head>
    <body>
        <div class="no-print-bar no-print">
            <a href="index.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fa-solid fa-print"></i> Cetak Slip Gaji
            </button>
        </div>
        
        <div class="slip-container">
            <div class="slip-header">
                <div class="slip-brand">
                    <h2>PT SIPEKA INDONESIA</h2>
                    <p style="font-size: 0.8rem; color: var(--text-muted);">Jl. Pembangunan No. 12, Jakarta Pusat</p>
                </div>
                <div class="slip-meta">
                    <h3 style="font-weight: 700; color: var(--text-main); margin-bottom: 4px;">SLIP GAJI</h3>
                    <p>Periode: <strong><?php echo $period_name; ?></strong></p>
                </div>
            </div>
            
            <div class="slip-grid" style="margin-bottom: 30px;">
                <div>
                    <table style="width: 100%; font-size: 0.85rem; line-height: 1.8;">
                        <tr>
                            <td style="color: var(--text-muted); width: 120px;">NIK Karyawan</td>
                            <td style="font-weight: 600;">: <?php echo htmlspecialchars($data['nik']); ?></td>
                        </tr>
                        <tr>
                            <td style="color: var(--text-muted);">Nama Lengkap</td>
                            <td style="font-weight: 600;">: <?php echo htmlspecialchars($data['nama_karyawan']); ?></td>
                        </tr>
                    </table>
                </div>
                <div>
                    <table style="width: 100%; font-size: 0.85rem; line-height: 1.8;">
                        <tr>
                            <td style="color: var(--text-muted); width: 100px;">Jabatan</td>
                            <td style="font-weight: 600;">: <?php echo htmlspecialchars($data['nama_jabatan']); ?></td>
                        </tr>
                        <tr>
                            <td style="color: var(--text-muted);">ID Penggajian</td>
                            <td style="font-weight: 600;">: #<?php echo str_pad($data['id_penggajian'], 5, '0', STR_PAD_LEFT); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="slip-grid">
                <!-- Earnings Section -->
                <div>
                    <h4 class="slip-section-title">Penerimaan (Gaji)</h4>
                    <div class="slip-detail-row">
                        <span class="slip-detail-label">Gaji Pokok</span>
                        <span class="slip-detail-value">Rp <?php echo number_format($data['gapok'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="slip-detail-row">
                        <span class="slip-detail-label">Tunjangan Makan</span>
                        <span class="slip-detail-value">Rp <?php echo number_format($data['tunjangan_makan'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="slip-detail-row" style="border-top: 1px solid #f1f5f9; padding-top: 8px; margin-top: 8px; font-weight: 600;">
                        <span>Total Penerimaan</span>
                        <span>Rp <?php echo number_format($total_penerimaan, 0, ',', '.'); ?></span>
                    </div>
                </div>
                
                <!-- Deductions Section -->
                <div>
                    <h4 class="slip-section-title">Potongan (Kewajiban)</h4>
                    <div class="slip-detail-row">
                        <span class="slip-detail-label">Potongan Pinjaman</span>
                        <span class="slip-detail-value" style="color: var(--danger-color);">Rp <?php echo number_format($data['potongan_pinjaman'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="slip-detail-row" style="border-top: 1px solid #f1f5f9; padding-top: 8px; margin-top: 8px; font-weight: 600;">
                        <span>Total Potongan</span>
                        <span style="color: var(--danger-color);">Rp <?php echo number_format($total_potongan, 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="slip-total-row">
                <span>TAKE HOME PAY (GAJI BERSIH)</span>
                <span style="color: var(--primary-hover);">Rp <?php echo number_format($data['gaji_bersih'], 0, ',', '.'); ?></span>
            </div>
            
            <div class="slip-footer">
                <div class="slip-signature">
                    <p>Penerima,</p>
                    <div class="slip-signature-space"></div>
                    <p style="text-decoration: underline; font-weight: 600;"><?php echo htmlspecialchars($data['nama_karyawan']); ?></p>
                </div>
                <div class="slip-signature">
                    <p>Jakarta, <?php echo date('d F Y'); ?></p>
                    <p>System Administrator,</p>
                    <div class="slip-signature-space"></div>
                    <p style="text-decoration: underline; font-weight: 600;">PT SIPEKA INDONESIA</p>
                </div>
            </div>
        </div>
        <script>
            window.onload = function() {
                window.print();
            }
        </script>
    </body>
    </html>
    <?php
    exit();
}

if ($action == 'rekap') {
    // -------------------------------------------------------------
    // REKAP BULANAN VIEW
    // -------------------------------------------------------------
    $bulan_tahun = mysqli_real_escape_string($conn, $_GET['bulan_tahun']); // YYYY-MM
    
    $query = "SELECT p.*, k.nik, k.nama_karyawan, j.nama_jabatan, j.gapok, j.tunjangan_makan 
              FROM penggajian p
              LEFT JOIN karyawan k ON p.id_karyawan = k.id_karyawan
              LEFT JOIN jabatan j ON k.id_jabatan = j.id_jabatan
              WHERE p.bulan_tahun = '$bulan_tahun'
              ORDER BY k.nama_karyawan ASC";
    $res = mysqli_query($conn, $query);
    
    $parts = explode('-', $bulan_tahun);
    $period_name = $months_indonesia[$parts[1]] . ' ' . $parts[0];
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Rekapitulasi Gaji Bulanan - <?php echo $period_name; ?></title>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="../../assets/css/style.css">
        <style>
            body { background-color: #f1f5f9; padding: 40px; display: block; }
            .rekap-container {
                max-width: 1100px;
                margin: 0 auto;
                background-color: #ffffff;
                border-radius: var(--border-radius-md);
                padding: 40px;
                box-shadow: var(--shadow-md);
            }
            .rekap-header {
                text-align: center;
                border-bottom: 2px solid #334155;
                padding-bottom: 20px;
                margin-bottom: 30px;
            }
            .no-print-bar {
                max-width: 1100px;
                margin: 0 auto 20px;
                display: flex;
                justify-content: space-between;
            }
            @media print {
                body { background: white; padding: 0; }
                .no-print-bar { display: none !important; }
                .rekap-container { box-shadow: none; border: none; padding: 0; }
            }
        </style>
    </head>
    <body>
        <div class="no-print-bar">
            <a href="index.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fa-solid fa-print"></i> Cetak Rekapitulasi
            </button>
        </div>
        
        <div class="rekap-container">
            <div class="rekap-header">
                <h2>REKAPITULASI GAJI BULANAN KARYAWAN</h2>
                <h4 style="font-weight: 500; color: var(--text-muted); margin-top: 4px;">PT SIPEKA INDONESIA</h4>
                <p style="margin-top: 8px;">Periode Pembayaran: <strong><?php echo $period_name; ?></strong></p>
            </div>
            
            <table class="table" style="width: 100%; border: 1px solid var(--border-color); margin-bottom: 30px;">
                <thead>
                    <tr>
                        <th style="text-align: center;">No</th>
                        <th>NIK</th>
                        <th>Nama Karyawan</th>
                        <th>Jabatan</th>
                        <th>Gaji Pokok</th>
                        <th>Tunjangan Makan</th>
                        <th>Potongan Pinjaman</th>
                        <th>Gaji Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $total_gapok = 0;
                    $total_tunjangan = 0;
                    $total_potongan = 0;
                    $total_gaji_bersih = 0;
                    
                    if ($res && mysqli_num_rows($res) > 0):
                        while ($row = mysqli_fetch_assoc($res)):
                            $total_gapok += $row['gapok'];
                            $total_tunjangan += $row['tunjangan_makan'];
                            $total_potongan += $row['potongan_pinjaman'];
                            $total_gaji_bersih += $row['gaji_bersih'];
                    ?>
                        <tr>
                            <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?php echo $no++; ?></td>
                            <td style="font-weight: 500;"><?php echo htmlspecialchars($row['nik']); ?></td>
                            <td style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($row['nama_karyawan']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_jabatan']); ?></td>
                            <td>Rp <?php echo number_format($row['gapok'], 0, ',', '.'); ?></td>
                            <td>Rp <?php echo number_format($row['tunjangan_makan'], 0, ',', '.'); ?></td>
                            <td style="color: var(--danger-color);">Rp <?php echo number_format($row['potongan_pinjaman'], 0, ',', '.'); ?></td>
                            <td style="font-weight: 700; color: var(--success-color);">Rp <?php echo number_format($row['gaji_bersih'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php 
                        endwhile;
                    ?>
                        <tr style="background-color: #f8fafc; font-weight: 700; border-top: 2px solid #334155;">
                            <td colspan="4" style="text-align: right; padding: 14px 20px;">TOTAL PENGELUARAN :</td>
                            <td>Rp <?php echo number_format($total_gapok, 0, ',', '.'); ?></td>
                            <td>Rp <?php echo number_format($total_tunjangan, 0, ',', '.'); ?></td>
                            <td style="color: var(--danger-color);">Rp <?php echo number_format($total_potongan, 0, ',', '.'); ?></td>
                            <td style="color: var(--success-color); font-size: 1rem;">Rp <?php echo number_format($total_gaji_bersih, 0, ',', '.'); ?></td>
                        </tr>
                    <?php
                    else:
                    ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                Belum ada data penggajian pada periode ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <div style="display: flex; justify-content: flex-end; margin-top: 50px;">
                <div style="text-align: center; width: 250px;">
                    <p>Jakarta, <?php echo date('d F Y'); ?></p>
                    <p>System Administrator,</p>
                    <div style="height: 85px;"></div>
                    <p style="text-decoration: underline; font-weight: 600;">PT SIPEKA INDONESIA</p>
                </div>
            </div>
        </div>
        <script>
            window.onload = function() {
                window.print();
            }
        </script>
    </body>
    </html>
    <?php
    exit();
}

require_once '../../includes/header.php';
?>

<!-- Breadcrumbs/Page Info -->
<div style="margin-bottom: 24px;">
    <h2 style="font-weight: 700; font-size: 1.5rem; color: var(--text-main);">Pelaporan Gaji</h2>
    <p style="font-size: 0.85rem; color: var(--text-muted);">Cetak slip gaji individu karyawan atau ringkasan rekapitulasi pengeluaran gaji bulanan.</p>
</div>

<!-- Forms selection grid -->
<div class="dashboard-details">
    
    <!-- Slip Gaji Selector Card -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Cetak Slip Gaji Karyawan</h3>
            <i class="fa-solid fa-id-card" style="color: var(--primary-color);"></i>
        </div>
        <div class="card-body">
            <form action="" method="GET" target="_blank">
                <input type="hidden" name="action" value="slip">
                
                <div class="form-group">
                    <label for="id_karyawan" class="form-label">Pilih Karyawan</label>
                    <select name="id_karyawan" id="id_karyawan" class="form-control" required>
                        <option value="">-- Pilih Karyawan --</option>
                        <?php
                        $emp_res = mysqli_query($conn, "SELECT id_karyawan, nik, nama_karyawan FROM karyawan ORDER BY nama_karyawan ASC");
                        if ($emp_res && mysqli_num_rows($emp_res) > 0) {
                            while ($row_emp = mysqli_fetch_assoc($emp_res)) {
                                echo "<option value='{$row_emp['id_karyawan']}'>[{$row_emp['nik']}] " . htmlspecialchars($row_emp['nama_karyawan']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="bulan" class="form-label">Bulan</label>
                        <select name="bulan" id="bulan" class="form-control" required>
                            <option value="">-- Pilih Bulan --</option>
                            <?php
                            $curr_m = date('m');
                            foreach ($months_indonesia as $num => $name) {
                                $selected = ($num == $curr_m) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="tahun" class="form-label">Tahun</label>
                        <select name="tahun" id="tahun" class="form-control" required>
                            <?php
                            $curr_y = (int)date('Y');
                            for ($y = $curr_y - 2; $y <= $curr_y + 2; $y++) {
                                $selected = ($y == $curr_y) ? 'selected' : '';
                                echo "<option value='$y' $selected>$y</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <!-- Combine month & year on submit using JS -->
                <input type="hidden" name="bulan_tahun" id="bulan_tahun_slip">
                
                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;" id="btn_submit_slip">
                    <i class="fa-solid fa-file-pdf"></i> Lihat Slip Gaji (Buka Tab Baru)
                </button>
            </form>
        </div>
    </div>
    
    <!-- Rekap Gaji Selector Card -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Cetak Rekap Gaji Bulanan</h3>
            <i class="fa-solid fa-list-check" style="color: var(--success-color);"></i>
        </div>
        <div class="card-body">
            <form action="" method="GET" target="_blank">
                <input type="hidden" name="action" value="rekap">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="rekap_bulan" class="form-label">Bulan</label>
                        <select name="rekap_bulan" id="rekap_bulan" class="form-control" required>
                            <option value="">-- Pilih Bulan --</option>
                            <?php
                            $curr_m = date('m');
                            foreach ($months_indonesia as $num => $name) {
                                $selected = ($num == $curr_m) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="rekap_tahun" class="form-label">Tahun</label>
                        <select name="rekap_tahun" id="rekap_tahun" class="form-control" required>
                            <?php
                            $curr_y = (int)date('Y');
                            for ($y = $curr_y - 2; $y <= $curr_y + 2; $y++) {
                                $selected = ($y == $curr_y) ? 'selected' : '';
                                echo "<option value='$y' $selected>$y</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <input type="hidden" name="bulan_tahun" id="bulan_tahun_rekap">
                
                <button type="submit" class="btn btn-success" style="width: 100%; justify-content: center; margin-top: 50px;" id="btn_submit_rekap">
                    <i class="fa-solid fa-print"></i> Lihat Rekap Bulanan (Buka Tab Baru)
                </button>
            </form>
        </div>
    </div>
    
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Compile month & year for Slip form
    const slipForm = document.getElementById('btn_submit_slip');
    const slipBulan = document.getElementById('bulan');
    const slipTahun = document.getElementById('tahun');
    const slipBulanTahun = document.getElementById('bulan_tahun_slip');
    
    slipForm.addEventListener('click', function() {
        if (slipBulan.value && slipTahun.value) {
            slipBulanTahun.value = slipTahun.value + '-' + slipBulan.value;
        }
    });
    
    // Compile month & year for Rekap form
    const rekapForm = document.getElementById('btn_submit_rekap');
    const rekapBulan = document.getElementById('rekap_bulan');
    const rekapTahun = document.getElementById('rekap_tahun');
    const rekapBulanTahun = document.getElementById('bulan_tahun_rekap');
    
    rekapForm.addEventListener('click', function() {
        if (rekapBulan.value && rekapTahun.value) {
            rekapBulanTahun.value = rekapTahun.value + '-' + rekapBulan.value;
        }
    });
});
</script>

<?php
require_once '../../includes/footer.php';
?>
