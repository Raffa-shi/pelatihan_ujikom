<?php
$active_menu = 'pinjaman';
require_once '../../config/koneksi.php';

// Handle change loan status to Lunas
if (isset($_GET['action']) && $_GET['action'] == 'lunasi') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = (int)$_GET['id'];
    $query = "UPDATE pinjaman SET status = 'Lunas' WHERE id_pinjaman = $id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert_type'] = 'success';
        $_SESSION['alert_message'] = 'Pinjaman berhasil dilunasi!';
    } else {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Gagal memproses pelunasan: ' . mysqli_error($conn);
    }
    header("Location: index.php");
    exit();
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = (int)$_GET['id'];
    $query = "DELETE FROM pinjaman WHERE id_pinjaman = $id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert_type'] = 'success';
        $_SESSION['alert_message'] = 'Transaksi pinjaman berhasil dihapus!';
    } else {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Gagal menghapus data pinjaman: ' . mysqli_error($conn);
    }
    header("Location: index.php");
    exit();
}

// Handle save pinjaman
if (isset($_POST['save_pinjaman'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id_karyawan = (int)$_POST['id_karyawan'];
    $jumlah_pinjaman = (int)$_POST['jumlah_pinjaman'];
    $tenor = (int)$_POST['tenor'];
    $tgl_pinjaman = mysqli_real_escape_string($conn, $_POST['tgl_pinjaman']);
    
    // Check if the employee already has an active loan
    $check_query = "SELECT id_pinjaman FROM pinjaman WHERE id_karyawan = $id_karyawan AND status = 'Aktif' LIMIT 1";
    $check_res = mysqli_query($conn, $check_query);
    
    if ($check_res && mysqli_num_rows($check_res) > 0) {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Karyawan ini masih memiliki pinjaman aktif! Harap lunasi terlebih dahulu.';
        header("Location: index.php?action=add");
        exit();
    }
    
    // Server-side calculation of installments
    if ($tenor > 0 && $jumlah_pinjaman > 0) {
        $cicilan = ceil($jumlah_pinjaman / $tenor);
        
        $insert_query = "INSERT INTO pinjaman (id_karyawan, jumlah_pinjaman, tenor, cicilan_per_bulan, status, tgl_pinjaman) 
                         VALUES ($id_karyawan, $jumlah_pinjaman, $tenor, $cicilan, 'Aktif', '$tgl_pinjaman')";
        
        if (mysqli_query($conn, $insert_query)) {
            $_SESSION['alert_type'] = 'success';
            $_SESSION['alert_message'] = 'Pengajuan pinjaman berhasil disimpan!';
            header("Location: index.php");
        } else {
            $_SESSION['alert_type'] = 'danger';
            $_SESSION['alert_message'] = 'Gagal memproses pinjaman: ' . mysqli_error($conn);
            header("Location: index.php?action=add");
        }
    } else {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Data pinjaman tidak valid!';
        header("Location: index.php?action=add");
    }
    exit();
}

require_once '../../includes/header.php';
?>

<!-- Breadcrumbs/Page Info -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-weight: 700; font-size: 1.5rem; color: var(--text-main);">Pinjaman Karyawan</h2>
        <p style="font-size: 0.85rem; color: var(--text-muted);">Kelola pengajuan pinjaman karyawan dan cicilan pemotongan bulanan.</p>
    </div>
    <?php if (!isset($_GET['action'])): ?>
        <a href="index.php?action=add" class="btn btn-primary">
            <i class="fa-solid fa-hand-holding-dollar"></i> Ajukan Pinjaman
        </a>
    <?php else: ?>
        <a href="index.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar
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
    <div class="card" style="max-width: 750px; margin: 0 auto; box-shadow: var(--shadow-lg);">
        <div class="card-header">
            <h3 class="card-title">Formulir Pengajuan Pinjaman Baru</h3>
        </div>
        <div class="card-body">
            <form action="" method="POST" autocomplete="off">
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
                        <label for="jumlah_pinjaman" class="form-label">Jumlah Pinjaman (Rp)</label>
                        <input type="number" name="jumlah_pinjaman" id="jumlah_pinjaman" class="form-control" min="50000" placeholder="Contoh: 3000000" required>
                        <small id="jumlah_help" style="color: var(--primary-color); font-weight: 500; margin-top: 4px; display: block;"></small>
                    </div>
                    <div class="form-group">
                        <label for="tgl_pinjaman" class="form-label">Tanggal Pinjaman</label>
                        <input type="date" name="tgl_pinjaman" id="tgl_pinjaman" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tenor" class="form-label">Tenor (Bulan)</label>
                        <select name="tenor" id="tenor" class="form-control" required>
                            <option value="">-- Pilih Tenor --</option>
                            <option value="3">3 Bulan</option>
                            <option value="6">6 Bulan</option>
                            <option value="12">12 Bulan</option>
                            <option value="18">18 Bulan</option>
                            <option value="24">24 Bulan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cicilan_per_bulan" class="form-label">Estimasi Cicilan Bulanan</label>
                        <input type="text" id="cicilan_per_bulan" class="form-control" style="background-color: #f8fafc; font-weight: 600; color: var(--primary-hover);" value="Rp 0" readonly>
                    </div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" name="save_pinjaman" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Ajukan Pinjaman
                    </button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const jumlahInput = document.getElementById('jumlah_pinjaman');
        const tenorSelect = document.getElementById('tenor');
        const cicilanInput = document.getElementById('cicilan_per_bulan');
        const jumlahHelp = document.getElementById('jumlah_help');
        
        function formatRupiahJs(val) {
            if (!val || val === '0') return '';
            return 'Format: Rp ' + new Intl.NumberFormat('id-ID').format(val);
        }
        
        function calculateInstallment() {
            const jumlah = parseInt(jumlahInput.value) || 0;
            const tenor = parseInt(tenorSelect.value) || 0;
            
            jumlahHelp.innerText = formatRupiahJs(jumlahInput.value);
            
            if (jumlah > 0 && tenor > 0) {
                const cicilan = Math.ceil(jumlah / tenor);
                cicilanInput.value = 'Rp ' + new Intl.NumberFormat('id-ID').format(cicilan);
            } else {
                cicilanInput.value = 'Rp 0';
            }
        }
        
        jumlahInput.addEventListener('input', calculateInstallment);
        tenorSelect.addEventListener('change', calculateInstallment);
    });
    </script>

<?php else: ?>
    <!-- Table list mode -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Pinjaman Karyawan</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: center;">No</th>
                            <th>NIK</th>
                            <th>Nama Karyawan</th>
                            <th>Tanggal Pinjaman</th>
                            <th>Total Pinjaman</th>
                            <th>Tenor</th>
                            <th>Cicilan / Bulan</th>
                            <th>Status</th>
                            <th style="width: 250px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT p.*, k.nik, k.nama_karyawan 
                                  FROM pinjaman p 
                                  LEFT JOIN karyawan k ON p.id_karyawan = k.id_karyawan 
                                  ORDER BY p.id_pinjaman DESC";
                        $res = mysqli_query($conn, $query);
                        $no = 1;
                        
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($row['nik']); ?></td>
                                <td style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($row['nama_karyawan']); ?></td>
                                <td><?php echo $row['tgl_pinjaman'] ? date('d-m-Y', strtotime($row['tgl_pinjaman'])) : '-'; ?></td>
                                <td style="font-weight: 500;">Rp <?php echo number_format($row['jumlah_pinjaman'], 0, ',', '.'); ?></td>
                                <td><?php echo $row['tenor']; ?> Bln</td>
                                <td style="color: var(--danger-color); font-weight: 500;">Rp <?php echo number_format($row['cicilan_per_bulan'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($row['status'] == 'Aktif'): ?>
                                        <span class="badge badge-warning" style="border-radius: 6px; padding: 4px 8px;"><?php echo $row['status']; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-success" style="border-radius: 6px; padding: 4px 8px;"><?php echo $row['status']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div class="actions-group" style="justify-content: center;">
                                        <?php if ($row['status'] == 'Aktif'): ?>
                                            <a href="index.php?action=lunasi&id=<?php echo $row['id_pinjaman']; ?>" class="btn btn-success btn-sm" title="Lunasi Pinjaman" onclick="return confirm('Apakah Anda yakin ingin melunasi seluruh sisa pinjaman karyawan ini?')">
                                                <i class="fa-solid fa-circle-check"></i> Lunasi
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled style="opacity: 0.5; cursor: not-allowed;">
                                                <i class="fa-solid fa-check-double"></i> Lunas
                                            </button>
                                        <?php endif; ?>
                                        <a href="index.php?action=delete&id=<?php echo $row['id_pinjaman']; ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus riwayat pinjaman ini?')">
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
                                <td colspan="9" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fa-solid fa-hand-holding-dollar" style="font-size: 2.5rem; margin-bottom: 12px; display: block; opacity: 0.5;"></i>
                                    Belum ada data pinjaman karyawan.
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
