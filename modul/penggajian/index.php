<?php
$active_menu = 'penggajian';
require_once '../../config/koneksi.php';

// Handle save penggajian
if (isset($_POST['save_gaji'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id_karyawan = (int)$_POST['id_karyawan'];
    $bulan = $_POST['bulan']; // e.g. "07"
    $tahun = $_POST['tahun']; // e.g. "2026"
    $bulan_tahun = $tahun . '-' . $bulan; // Standardize YYYY-MM
    
    // Check if salary already paid for this employee and period
    $check_query = "SELECT id_penggajian FROM penggajian 
                    WHERE id_karyawan = $id_karyawan AND bulan_tahun = '$bulan_tahun' LIMIT 1";
    $check_res = mysqli_query($conn, $check_query);
    
    if ($check_res && mysqli_num_rows($check_res) > 0) {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Gaji karyawan ini untuk periode tersebut sudah diinput sebelumnya!';
    } else {
        // Re-calculate serverside to prevent manipulation
        $query_karyawan = "SELECT k.*, j.gapok, j.tunjangan_makan 
                           FROM karyawan k 
                           LEFT JOIN jabatan j ON k.id_jabatan = j.id_jabatan 
                           WHERE k.id_karyawan = $id_karyawan LIMIT 1";
        $res_karyawan = mysqli_query($conn, $query_karyawan);
        
        if ($res_karyawan && mysqli_num_rows($res_karyawan) > 0) {
            $karyawan = mysqli_fetch_assoc($res_karyawan);
            $gapok = (int)$karyawan['gapok'];
            $tunjangan = (int)$karyawan['tunjangan_makan'];
            
            // Check active loan
            $query_pinjaman = "SELECT id_pinjaman, cicilan_per_bulan, tenor, jumlah_pinjaman FROM pinjaman 
                               WHERE id_karyawan = $id_karyawan AND status = 'Aktif' LIMIT 1";
            $res_pinjaman = mysqli_query($conn, $query_pinjaman);
            $potongan = 0;
            
            if ($res_pinjaman && mysqli_num_rows($res_pinjaman) > 0) {
                $pinjaman = mysqli_fetch_assoc($res_pinjaman);
                $potongan = (int)$pinjaman['cicilan_per_bulan'];
            }
            
            $gaji_bersih = $gapok + $tunjangan - $potongan;
            if ($gaji_bersih < 0) $gaji_bersih = 0;
            
            $insert_query = "INSERT INTO penggajian (id_karyawan, bulan_tahun, potongan_pinjaman, gaji_bersih) 
                             VALUES ($id_karyawan, '$bulan_tahun', $potongan, $gaji_bersih)";
            
            if (mysqli_query($conn, $insert_query)) {
                $_SESSION['alert_type'] = 'success';
                $_SESSION['alert_message'] = 'Transaksi penggajian berhasil disimpan!';
            } else {
                $_SESSION['alert_type'] = 'danger';
                $_SESSION['alert_message'] = 'Gagal menyimpan transaksi: ' . mysqli_error($conn);
            }
        } else {
            $_SESSION['alert_type'] = 'danger';
            $_SESSION['alert_message'] = 'Data karyawan tidak valid!';
        }
    }
    
    header("Location: index.php");
    exit();
}

// Handle delete penggajian
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = (int)$_GET['id'];
    $query = "DELETE FROM penggajian WHERE id_penggajian = $id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert_type'] = 'success';
        $_SESSION['alert_message'] = 'Data riwayat gaji berhasil dihapus!';
    } else {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Gagal menghapus riwayat gaji: ' . mysqli_error($conn);
    }
    
    header("Location: index.php");
    exit();
}

require_once '../../includes/header.php';
?>

<!-- Breadcrumbs/Page Info -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-weight: 700; font-size: 1.5rem; color: var(--text-main);">Transaksi Penggajian</h2>
        <p style="font-size: 0.85rem; color: var(--text-muted);">Hitung, verifikasi, dan simpan catatan penggajian bulanan karyawan.</p>
    </div>
    <?php if (!isset($_GET['action'])): ?>
        <a href="index.php?action=add" class="btn btn-primary">
            <i class="fa-solid fa-calculator"></i> Input Gaji Baru
        </a>
    <?php else: ?>
        <a href="index.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Riwayat
        </a>
    <?php endif; ?>
</div>

<!-- Alert messages -->
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['alert_type']) && isset($_SESSION['alert_message'])): 
?>
    <div class="alert alert-<?php echo $_SESSION['alert_type']; ?>">
        <i class="fa-solid <?php echo $_SESSION['alert_type'] == 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
        <div><?php echo htmlspecialchars($_SESSION['alert_message']); ?></div>
    </div>
<?php 
    unset($_SESSION['alert_type']);
    unset($_SESSION['alert_message']);
endif; 
?>

<!-- Dynamic Form or Table List -->
<?php 
if (isset($_GET['action']) && $_GET['action'] == 'add'):
?>
    <div class="card" style="max-width: 700px; margin: 0 auto;">
        <div class="card-header">
            <h3 class="card-title">Hitung & Input Gaji Karyawan</h3>
        </div>
        <div class="card-body">
            <form action="" method="POST" autocomplete="off">
                <div class="form-row">
                    <!-- Karyawan selection -->
                    <div class="form-group" style="grid-column: span 2;">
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
                </div>

                <div class="form-row">
                    <!-- Month selection -->
                    <div class="form-group">
                        <label for="bulan" class="form-label">Bulan Penggajian</label>
                        <select name="bulan" id="bulan" class="form-control" required>
                            <option value="">-- Pilih Bulan --</option>
                            <?php
                            $months = [
                                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                                '10' => 'Oktobers', '11' => 'November', '12' => 'Desember'
                            ];
                            $curr_m = date('m');
                            foreach ($months as $num => $name) {
                                $selected = ($num == $curr_m) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <!-- Year selection -->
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

                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 10px 0 25px;">
                
                <h4 style="font-size: 0.95rem; font-weight: 600; color: var(--text-muted); margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px;">Rincian Komponen Gaji</h4>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="gapok" class="form-label">Gaji Pokok</label>
                        <input type="text" id="gapok" class="form-control" value="Rp 0" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="tunjangan_makan" class="form-label">Tunjangan Makan</label>
                        <input type="text" id="tunjangan_makan" class="form-control" value="Rp 0" readonly>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="potongan_pinjaman" class="form-label">Potongan Pinjaman</label>
                        <input type="text" id="potongan_pinjaman" class="form-control" style="color: var(--danger-color); font-weight: 500;" value="Rp 0" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="gaji_bersih" class="form-label">Gaji Bersih Diterima</label>
                        <input type="text" id="gaji_bersih" class="form-control" style="background-color: var(--primary-light); color: var(--primary-hover); font-weight: 700; border-color: #c7d2fe;" value="Rp 0" readonly>
                    </div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" name="save_gaji" class="btn btn-primary">
                        <i class="fa-solid fa-calculator"></i> Simpan Transaksi Gaji
                    </button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const idKaryawanSelect = document.getElementById('id_karyawan');
        const gapokInput = document.getElementById('gapok');
        const tunjanganInput = document.getElementById('tunjangan_makan');
        const potonganInput = document.getElementById('potongan_pinjaman');
        const bersihInput = document.getElementById('gaji_bersih');
        
        function formatRupiahJs(angka) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
        }
        
        idKaryawanSelect.addEventListener('change', function() {
            const val = this.value;
            if (!val) {
                gapokInput.value = 'Rp 0';
                tunjanganInput.value = 'Rp 0';
                potonganInput.value = 'Rp 0';
                bersihInput.value = 'Rp 0';
                return;
            }
            
            // Call AJAX helper
            fetch('get_karyawan_info.php?id_karyawan=' + val)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        gapokInput.value = formatRupiahJs(data.gapok);
                        tunjanganInput.value = formatRupiahJs(data.tunjangan_makan);
                        potonganInput.value = formatRupiahJs(data.potongan_pinjaman);
                        bersihInput.value = formatRupiahJs(data.gaji_bersih);
                    } else {
                        alert(data.error || 'Terjadi kesalahan saat memuat data karyawan!');
                    }
                })
                .catch(err => {
                    console.error('AJAX Error:', err);
                    alert('Gagal menghubungi server untuk memuat rincian gaji!');
                });
        });
    });
    </script>

<?php else: ?>
    <!-- History list mode -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Riwayat Penggajian Karyawan</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: center;">No</th>
                            <th>NIK</th>
                            <th>Nama Karyawan</th>
                            <th>Bulan-Tahun</th>
                            <th>Potongan Pinjaman</th>
                            <th>Gaji Bersih Diterima</th>
                            <th style="width: 250px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $months_indonesia = [
                            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                        ];
                        
                        $query = "SELECT p.*, k.nik, k.nama_karyawan 
                                  FROM penggajian p 
                                  LEFT JOIN karyawan k ON p.id_karyawan = k.id_karyawan 
                                  ORDER BY p.id_penggajian DESC";
                        $res = mysqli_query($conn, $query);
                        $no = 1;
                        
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                                // Format YYYY-MM into readable Month Year
                                $parts = explode('-', $row['bulan_tahun']);
                                $bulan_display = isset($months_indonesia[$parts[1]]) ? $months_indonesia[$parts[1]] : $parts[1];
                                $tahun_display = $parts[0];
                                $period = $bulan_display . ' ' . $tahun_display;
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($row['nik']); ?></td>
                                <td style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($row['nama_karyawan']); ?></td>
                                <td style="font-weight: 500;"><?php echo $period; ?></td>
                                <td style="color: var(--danger-color);">Rp <?php echo number_format($row['potongan_pinjaman'], 0, ',', '.'); ?></td>
                                <td style="font-weight: 700; color: var(--success-color);">Rp <?php echo number_format($row['gaji_bersih'], 0, ',', '.'); ?></td>
                                <td style="text-align: center;">
                                    <div class="actions-group" style="justify-content: center;">
                                        <a href="../laporan/index.php?action=slip&id_karyawan=<?php echo $row['id_karyawan']; ?>&bulan_tahun=<?php echo $row['bulan_tahun']; ?>" class="btn btn-success btn-sm" title="Lihat/Cetak Slip">
                                            <i class="fa-solid fa-print"></i> Slip Gaji
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $row['id_penggajian']; ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data riwayat transaksi ini?')">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fa-solid fa-calculator" style="font-size: 2.5rem; margin-bottom: 12px; display: block; opacity: 0.5;"></i>
                                    Belum ada transaksi penggajian. Silakan hitung gaji baru.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
require_once '../../includes/footer.php';
?>
