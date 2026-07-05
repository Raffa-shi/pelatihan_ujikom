<?php
$active_menu = 'dashboard';
require_once 'includes/header.php';
require_once 'config/koneksi.php';

// 1. Fetch Total Karyawan
$res_karyawan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM karyawan");
$total_karyawan = ($res_karyawan) ? mysqli_fetch_assoc($res_karyawan)['total'] : 0;

// 2. Fetch Total Pengeluaran Gaji Bulan Ini (Format YYYY-MM)
$current_month = date('Y-m');
$res_gaji = mysqli_query($conn, "SELECT SUM(gaji_bersih) AS total FROM penggajian WHERE bulan_tahun = '$current_month'");
$total_gaji = 0;
if ($res_gaji) {
    $row_gaji = mysqli_fetch_assoc($res_gaji);
    if ($row_gaji['total'] !== null) {
        $total_gaji = $row_gaji['total'];
    }
}

// 3. Fetch Active Loans Count & Total Amount
$res_pinjaman = mysqli_query($conn, "SELECT COUNT(*) AS count, SUM(jumlah_pinjaman) AS total_amount FROM pinjaman WHERE status = 'Aktif'");
$total_pinjaman_count = 0;
$total_pinjaman_amount = 0;
if ($res_pinjaman) {
    $row_pinjaman = mysqli_fetch_assoc($res_pinjaman);
    $total_pinjaman_count = $row_pinjaman['count'] ?? 0;
    $total_pinjaman_amount = $row_pinjaman['total_amount'] ?? 0;
}

// Helper to format currency
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// 4. Fetch Loan Trend for the last 6 months
$months_list = [];
$loans_data = [];

// Pre-fill last 6 months with 0
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $months_list[$m] = date('F Y', strtotime("-$i months"));
    $loans_data[$m] = 0;
}

// Query DB for loan data in past 6 months
$trend_query = "SELECT DATE_FORMAT(tgl_pinjaman, '%Y-%m') AS bulan, SUM(jumlah_pinjaman) AS total_amount 
                FROM pinjaman 
                WHERE tgl_pinjaman >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(tgl_pinjaman, '%Y-%m')";
$res_trend = mysqli_query($conn, $trend_query);

if ($res_trend) {
    while ($row = mysqli_fetch_assoc($res_trend)) {
        $b = $row['bulan'];
        if (isset($loans_data[$b])) {
            $loans_data[$b] = (int)$row['total_amount'];
        }
    }
}

$chart_labels = array_values($months_list);
$chart_values = array_values($loans_data);
?>

<!-- Welcome Widget -->
<div class="welcome-widget animate-fade-in">
    <h2>Selamat Datang Kembali, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
    <p>Di sini Anda dapat mengelola data master, menginput slip gaji bulanan, melihat pengajuan pinjaman karyawan, dan mencetak laporan secara real-time.</p>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Karyawan</h4>
            <p><?php echo $total_karyawan; ?></p>
        </div>
        <div class="stat-icon primary">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h4>Gaji Dibayarkan (Bulan Ini)</h4>
            <p><?php echo formatRupiah($total_gaji); ?></p>
        </div>
        <div class="stat-icon success">
            <i class="fa-solid fa-file-invoice-dollar"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h4>Pinjaman Aktif</h4>
            <p><?php echo $total_pinjaman_count; ?> Karyawan</p>
            <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500;">
                Total: <?php echo formatRupiah($total_pinjaman_amount); ?>
            </span>
        </div>
        <div class="stat-icon warning">
            <i class="fa-solid fa-hand-holding-dollar"></i>
        </div>
    </div>
</div>

<!-- Dashboard Details (Charts and Tables) -->
<div class="dashboard-details">
    <!-- Chart Widget -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Tren Pengajuan Pinjaman Karyawan 6 Bulan Terakhir </h3>
            <i class="fa-solid fa-chart-line" style="color: var(--primary-color);"></i>
        </div>
        <div class="card-body">
            <div style="height: 300px; position: relative;">
                <canvas id="loanTrendChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats/Actions Widget -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Aktivitas Cepat</h3>
            <i class="fa-solid fa-bolt" style="color: var(--warning-color);"></i>
        </div>
        <div class="card-body" style="display: flex; flex-direction: column; gap: 12px;">
            <a href="<?php echo $base_url; ?>modul/karyawan/index.php" class="btn btn-secondary" style="justify-content: flex-start; width: 100%;">
                <i class="fa-solid fa-user-plus"></i> Tambah Karyawan Baru
            </a>
            <a href="<?php echo $base_url; ?>modul/penggajian/index.php" class="btn btn-primary" style="justify-content: flex-start; width: 100%;">
                <i class="fa-solid fa-calculator"></i> Hitung & Input Gaji
            </a>
            <a href="<?php echo $base_url; ?>modul/laporan/index.php" class="btn btn-success" style="justify-content: flex-start; width: 100%;">
                <i class="fa-solid fa-print"></i> Cetak Laporan & Slip Gaji
            </a>
        </div>
    </div>
</div>

<!-- Chart initialization script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('loanTrendChart').getContext('2d');
    
    // Gradient Background
    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(99, 102, 241, 0.4)');
    gradient.addColorStop(1, 'rgba(99, 102, 241, 0.05)');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Total Pinjaman (Rp)',
                data: <?php echo json_encode($chart_values); ?>,
                borderColor: '#6366f1',
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#6366f1',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let value = context.raw;
                            return 'Total: Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) {
                                return 'Rp ' + (value / 1000000) + ' Jt';
                            }
                            return 'Rp ' + value;
                        },
                        font: {
                            family: 'Poppins'
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            family: 'Poppins'
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once 'includes/footer.php';
?>
