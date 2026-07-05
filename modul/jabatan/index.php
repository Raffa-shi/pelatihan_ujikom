<?php
$active_menu = 'jabatan';
require_once '../../config/koneksi.php';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = (int)$_GET['id'];
    
    // Check if any employee is referencing this job level
    $check_query = "SELECT COUNT(*) as count FROM karyawan WHERE id_jabatan = $id";
    $check_res = mysqli_query($conn, $check_query);
    $row = mysqli_fetch_assoc($check_res);
    
    if ($row['count'] > 0) {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Jabatan tidak dapat dihapus karena sedang digunakan oleh karyawan!';
    } else {
        $query = "DELETE FROM jabatan WHERE id_jabatan = $id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['alert_type'] = 'success';
            $_SESSION['alert_message'] = 'Data jabatan berhasil dihapus!';
        } else {
            $_SESSION['alert_type'] = 'danger';
            $_SESSION['alert_message'] = 'Gagal menghapus jabatan: ' . mysqli_error($conn);
        }
    }
    header("Location: index.php");
    exit();
}

// Handle save (insert/update) action
if (isset($_POST['save_jabatan'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = isset($_POST['id_jabatan']) ? (int)$_POST['id_jabatan'] : 0;
    $nama_jabatan = mysqli_real_escape_string($conn, trim($_POST['nama_jabatan']));
    $gapok = (int)$_POST['gapok'];
    $tunjangan = (int)$_POST['tunjangan_makan'];
    
    // Validation: cannot be negative
    if ($gapok < 0 || $tunjangan < 0) {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Gaji Pokok atau Tunjangan tidak boleh bernilai negatif!';
        
        // Redirect back with input state
        if ($id > 0) {
            header("Location: index.php?action=edit&id=" . $id);
        } else {
            header("Location: index.php?action=add");
        }
        exit();
    }
    
    if ($id > 0) {
        // Update query
        $query = "UPDATE jabatan SET 
                    nama_jabatan = '$nama_jabatan', 
                    gapok = $gapok, 
                    tunjangan_makan = $tunjangan 
                  WHERE id_jabatan = $id";
        $msg_success = 'Data jabatan berhasil diperbarui!';
    } else {
        // Insert query
        $query = "INSERT INTO jabatan (nama_jabatan, gapok, tunjangan_makan) 
                  VALUES ('$nama_jabatan', $gapok, $tunjangan)";
        $msg_success = 'Data jabatan baru berhasil ditambahkan!';
    }
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert_type'] = 'success';
        $_SESSION['alert_message'] = $msg_success;
        header("Location: index.php");
    } else {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Gagal menyimpan data: ' . mysqli_error($conn);
        if ($id > 0) {
            header("Location: index.php?action=edit&id=" . $id);
        } else {
            header("Location: index.php?action=add");
        }
    }
    exit();
}

require_once '../../includes/header.php';
?>

<!-- Breadcrumbs/Page Info -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-weight: 700; font-size: 1.5rem; color: var(--text-main);">Master Data Jabatan</h2>
        <p style="font-size: 0.85rem; color: var(--text-muted);">Kelola data parameter gaji pokok dan tunjangan berdasarkan tingkat jabatan.</p>
    </div>
    <?php if (!isset($_GET['action'])): ?>
        <a href="index.php?action=add" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Tambah Jabatan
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
if (isset($_GET['action']) && ($_GET['action'] == 'add' || $_GET['action'] == 'edit')):
    // Form Edit/Add mode
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $nama_jabatan = '';
    $gapok = 0;
    $tunjangan = 0;
    $form_title = 'Tambah Jabatan Baru';
    
    if ($_GET['action'] == 'edit' && $id > 0) {
        $res = mysqli_query($conn, "SELECT * FROM jabatan WHERE id_jabatan = $id");
        if ($res && mysqli_num_rows($res) > 0) {
            $data = mysqli_fetch_assoc($res);
            $nama_jabatan = $data['nama_jabatan'];
            $gapok = $data['gapok'];
            $tunjangan = $data['tunjangan_makan'];
            $form_title = 'Edit Data Jabatan';
        }
    }
?>
    <div class="card" style="max-width: 750px; margin: 0 auto; box-shadow: var(--shadow-lg);">
        <div class="card-header">
            <h3 class="card-title"><?php echo $form_title; ?></h3>
        </div>
        <div class="card-body">
            <form action="" method="POST" autocomplete="off">
                <input type="hidden" name="id_jabatan" value="<?php echo $id; ?>">
                
                <div class="form-group">
                    <label for="nama_jabatan" class="form-label">Nama Jabatan</label>
                    <input type="text" name="nama_jabatan" id="nama_jabatan" class="form-control" placeholder="Contoh: Manager, Staff IT" value="<?php echo htmlspecialchars($nama_jabatan); ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="gapok" class="form-label">Gaji Pokok (Rp)</label>
                        <input type="number" name="gapok" id="gapok" class="form-control" min="0" placeholder="Masukkan gaji pokok" value="<?php echo $gapok; ?>" required>
                        <small id="gapok_help" style="color: var(--primary-color); font-weight: 500; margin-top: 4px; display: block;"></small>
                    </div>
                    <div class="form-group">
                        <label for="tunjangan_makan" class="form-label">Tunjangan Makan (Rp)</label>
                        <input type="number" name="tunjangan_makan" id="tunjangan_makan" class="form-control" min="0" placeholder="Masukkan tunjangan makan" value="<?php echo $tunjangan; ?>" required>
                        <small id="tunjangan_help" style="color: var(--primary-color); font-weight: 500; margin-top: 4px; display: block;"></small>
                    </div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" name="save_jabatan" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Data
                    </button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const gapok = document.getElementById('gapok');
        const tunjangan = document.getElementById('tunjangan_makan');
        const gapokHelp = document.getElementById('gapok_help');
        const tunjanganHelp = document.getElementById('tunjangan_help');
        
        function formatRupiahJs(val) {
            if (!val || val === '0') return '';
            return 'Format: Rp ' + new Intl.NumberFormat('id-ID').format(val);
        }
        
        gapok.addEventListener('input', function() {
            gapokHelp.innerText = formatRupiahJs(this.value);
        });
        
        tunjangan.addEventListener('input', function() {
            tunjanganHelp.innerText = formatRupiahJs(this.value);
        });
        
        // Trigger initial formatting
        gapokHelp.innerText = formatRupiahJs(gapok.value);
        tunjanganHelp.innerText = formatRupiahJs(tunjangan.value);
    });
    </script>

<?php else: ?>
    <!-- Table list mode -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Jabatan</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: center;">No</th>
                            <th>Nama Jabatan</th>
                            <th>Gaji Pokok</th>
                            <th>Tunjangan Makan</th>
                            <th style="width: 200px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT * FROM jabatan ORDER BY id_jabatan DESC";
                        $res = mysqli_query($conn, $query);
                        $no = 1;
                        
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($row['nama_jabatan']); ?></td>
                                <td>Rp <?php echo number_format($row['gapok'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($row['tunjangan_makan'], 0, ',', '.'); ?></td>
                                <td style="text-align: center;">
                                    <div class="actions-group" style="justify-content: center;">
                                        <a href="index.php?action=edit&id=<?php echo $row['id_jabatan']; ?>" class="btn btn-secondary btn-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $row['id_jabatan']; ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data jabatan ini?')">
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
                                <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; margin-bottom: 12px; display: block; opacity: 0.5;"></i>
                                    Belum ada data jabatan. Silakan tambahkan data baru.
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
