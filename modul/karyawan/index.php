<?php
$active_menu = 'karyawan';
require_once '../../config/koneksi.php';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = (int)$_GET['id'];
    
    // Check if employee has references in penggajian or pinjaman tables
    $check_gaji = mysqli_query($conn, "SELECT COUNT(*) as count FROM penggajian WHERE id_karyawan = $id");
    $check_pinjaman = mysqli_query($conn, "SELECT COUNT(*) as count FROM pinjaman WHERE id_karyawan = $id");
    
    $gaji_count = mysqli_fetch_assoc($check_gaji)['count'];
    $pinjaman_count = mysqli_fetch_assoc($check_pinjaman)['count'];
    
    if ($gaji_count > 0 || $pinjaman_count > 0) {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Karyawan tidak dapat dihapus karena sudah memiliki riwayat transaksi (penggajian/pinjaman)!';
    } else {
        $query = "DELETE FROM karyawan WHERE id_karyawan = $id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['alert_type'] = 'success';
            $_SESSION['alert_message'] = 'Data karyawan berhasil dihapus!';
        } else {
            $_SESSION['alert_type'] = 'danger';
            $_SESSION['alert_message'] = 'Gagal menghapus karyawan: ' . mysqli_error($conn);
        }
    }
    header("Location: index.php");
    exit();
}

// Handle save (insert/update) action
if (isset($_POST['save_karyawan'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $id = isset($_POST['id_karyawan']) ? (int)$_POST['id_karyawan'] : 0;
    $nik = mysqli_real_escape_string($conn, trim($_POST['nik']));
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama_karyawan']));
    $id_jabatan = (int)$_POST['id_jabatan'];
    $tgl_masuk = mysqli_real_escape_string($conn, $_POST['tgl_masuk']);
    
    // Check NIK uniqueness
    $nik_check_query = "SELECT id_karyawan FROM karyawan WHERE nik = '$nik' AND id_karyawan != $id LIMIT 1";
    $nik_check_res = mysqli_query($conn, $nik_check_query);
    
    if ($nik_check_res && mysqli_num_rows($nik_check_res) > 0) {
        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'NIK sudah digunakan oleh karyawan lain!';
        if ($id > 0) {
            header("Location: index.php?action=edit&id=" . $id);
        } else {
            header("Location: index.php?action=add");
        }
        exit();
    }
    
    if ($id > 0) {
        // Update query
        $query = "UPDATE karyawan SET 
                    nik = '$nik', 
                    nama_karyawan = '$nama', 
                    id_jabatan = $id_jabatan, 
                    tgl_masuk = '$tgl_masuk' 
                  WHERE id_karyawan = $id";
        $msg_success = 'Data karyawan berhasil diperbarui!';
    } else {
        // Insert query
        $query = "INSERT INTO karyawan (nik, nama_karyawan, id_jabatan, tgl_masuk) 
                  VALUES ('$nik', '$nama', $id_jabatan, '$tgl_masuk')";
        $msg_success = 'Data karyawan baru berhasil ditambahkan!';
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
        <h2 style="font-weight: 700; font-size: 1.5rem; color: var(--text-main);">Master Data Karyawan</h2>
        <p style="font-size: 0.85rem; color: var(--text-muted);">Kelola data identitas karyawan beserta penempatan jabatan mereka.</p>
    </div>
    <?php if (!isset($_GET['action'])): ?>
        <a href="index.php?action=add" class="btn btn-primary">
            <i class="fa-solid fa-user-plus"></i> Tambah Karyawan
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
    $nik = '';
    $nama = '';
    $id_jabatan = 0;
    $tgl_masuk = date('Y-m-d');
    $form_title = 'Tambah Karyawan Baru';
    
    if ($_GET['action'] == 'edit' && $id > 0) {
        $res = mysqli_query($conn, "SELECT * FROM karyawan WHERE id_karyawan = $id");
        if ($res && mysqli_num_rows($res) > 0) {
            $data = mysqli_fetch_assoc($res);
            $nik = $data['nik'];
            $nama = $data['nama_karyawan'];
            $id_jabatan = $data['id_jabatan'];
            $tgl_masuk = $data['tgl_masuk'];
            $form_title = 'Edit Data Karyawan';
        }
    }
?>
    <div class="card" style="max-width: 650px; margin: 0 auto;">
        <div class="card-header">
            <h3 class="card-title"><?php echo $form_title; ?></h3>
        </div>
        <div class="card-body">
            <form action="" method="POST" autocomplete="off">
                <input type="hidden" name="id_karyawan" value="<?php echo $id; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nik" class="form-label">Nomor Induk Karyawan (NIK)</label>
                        <input type="text" name="nik" id="nik" class="form-control" placeholder="Contoh: KRY001" value="<?php echo htmlspecialchars($nik); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="tgl_masuk" class="form-label">Tanggal Masuk</label>
                        <input type="date" name="tgl_masuk" id="tgl_masuk" class="form-control" value="<?php echo $tgl_masuk; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="nama_karyawan" class="form-label">Nama Lengkap Karyawan</label>
                    <input type="text" name="nama_karyawan" id="nama_karyawan" class="form-control" placeholder="Masukkan nama lengkap karyawan" value="<?php echo htmlspecialchars($nama); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="id_jabatan" class="form-label">Jabatan / Posisi</label>
                    <select name="id_jabatan" id="id_jabatan" class="form-control" required>
                        <option value="">-- Pilih Jabatan --</option>
                        <?php
                        $jab_res = mysqli_query($conn, "SELECT id_jabatan, nama_jabatan FROM jabatan ORDER BY nama_jabatan ASC");
                        if ($jab_res && mysqli_num_rows($jab_res) > 0) {
                            while ($row_jab = mysqli_fetch_assoc($jab_res)) {
                                $selected = ($row_jab['id_jabatan'] == $id_jabatan) ? 'selected' : '';
                                echo "<option value='{$row_jab['id_jabatan']}' {$selected}>" . htmlspecialchars($row_jab['nama_jabatan']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" name="save_karyawan" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Data
                    </button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- Table list mode -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Karyawan</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: center;">No</th>
                            <th>NIK</th>
                            <th>Nama Karyawan</th>
                            <th>Jabatan</th>
                            <th>Tanggal Masuk</th>
                            <th style="width: 200px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT k.*, j.nama_jabatan 
                                  FROM karyawan k 
                                  LEFT JOIN jabatan j ON k.id_jabatan = j.id_jabatan 
                                  ORDER BY k.id_karyawan DESC";
                        $res = mysqli_query($conn, $query);
                        $no = 1;
                        
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($row['nik']); ?></td>
                                <td style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($row['nama_karyawan']); ?></td>
                                <td>
                                    <span class="badge badge-success" style="font-size: 0.75rem; border-radius: 6px; padding: 4px 8px;">
                                        <?php echo htmlspecialchars($row['nama_jabatan'] ?? 'Belum Ditentukan'); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d-m-Y', strtotime($row['tgl_masuk'])); ?></td>
                                <td style="text-align: center;">
                                    <div class="actions-group" style="justify-content: center;">
                                        <a href="index.php?action=edit&id=<?php echo $row['id_karyawan']; ?>" class="btn btn-secondary btn-sm" title="Edit">
                                            <i class="fa-solid fa-user-gear"></i> Edit
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $row['id_karyawan']; ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data karyawan ini?')">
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
                                <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fa-solid fa-users-slash" style="font-size: 2.5rem; margin-bottom: 12px; display: block; opacity: 0.5;"></i>
                                    Belum ada data karyawan. Silakan tambahkan data baru.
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
