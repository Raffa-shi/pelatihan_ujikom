<?php
header('Content-Type: application/json');
require_once '../../config/koneksi.php';

if (!isset($_GET['id_karyawan'])) {
    echo json_encode(['error' => 'ID Karyawan wajib ditentukan!']);
    exit();
}

$id_karyawan = (int)$_GET['id_karyawan'];

// Fetch employee details along with job level details (gapok & tunjangan)
$query_karyawan = "SELECT k.*, j.gapok, j.tunjangan_makan 
                   FROM karyawan k 
                   LEFT JOIN jabatan j ON k.id_jabatan = j.id_jabatan 
                   WHERE k.id_karyawan = $id_karyawan LIMIT 1";
$res_karyawan = mysqli_query($conn, $query_karyawan);

if ($res_karyawan && mysqli_num_rows($res_karyawan) > 0) {
    $karyawan = mysqli_fetch_assoc($res_karyawan);
    
    $gapok = (int)$karyawan['gapok'];
    $tunjangan = (int)$karyawan['tunjangan_makan'];
    
    // Fetch active loan details for deductions
    $query_pinjaman = "SELECT cicilan_per_bulan FROM pinjaman 
                       WHERE id_karyawan = $id_karyawan AND status = 'Aktif' LIMIT 1";
    $res_pinjaman = mysqli_query($conn, $query_pinjaman);
    $potongan = 0;
    
    if ($res_pinjaman && mysqli_num_rows($res_pinjaman) > 0) {
        $pinjaman = mysqli_fetch_assoc($res_pinjaman);
        $potongan = (int)$pinjaman['cicilan_per_bulan'];
    }
    
    $gaji_bersih = $gapok + $tunjangan - $potongan;
    if ($gaji_bersih < 0) {
        $gaji_bersih = 0; // prevent negative net salary
    }
    
    echo json_encode([
        'success' => true,
        'gapok' => $gapok,
        'tunjangan_makan' => $tunjangan,
        'potongan_pinjaman' => $potongan,
        'gaji_bersih' => $gaji_bersih
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Data karyawan tidak ditemukan!']);
}
?>
