<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check session authorization
if (!isset($_SESSION['username'])) {
    header("Location: /pelatihan_ujikom/login.php");
    exit();
}

$base_url = "/pelatihan_ujikom/";

// Determine active page if not defined
if (!isset($active_menu)) {
    $active_menu = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPEKA - Sistem Informasi Penggajian Karyawan</title>
    <!-- Google Font (Poppins) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom style -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <i class="fa-solid fa-wallet"></i>
                <h3>SIPEKA</h3>
            </div>
            
            <ul class="sidebar-menu">
                <li class="menu-label">Menu Utama</li>
                <li class="<?php echo $active_menu == 'dashboard' ? 'active' : ''; ?>">
                    <a href="<?php echo $base_url; ?>index.php">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="menu-label">Administrasi</li>
                <!-- Dropdown Master Data -->
                <li class="menu-dropdown <?php echo in_array($active_menu, ['jabatan', 'karyawan']) ? 'open' : ''; ?>">
                    <a class="menu-dropdown-toggle">
                        <i class="fa-solid fa-folder-open"></i>
                        <span>Master Data</span>
                    </a>
                    <ul class="submenu">
                        <li class="<?php echo $active_menu == 'jabatan' ? 'active' : ''; ?>">
                            <a href="<?php echo $base_url; ?>modul/jabatan/index.php">
                                <i class="fa-solid fa-briefcase"></i> Data Jabatan
                            </a>
                        </li>
                        <li class="<?php echo $active_menu == 'karyawan' ? 'active' : ''; ?>">
                            <a href="<?php echo $base_url; ?>modul/karyawan/index.php">
                                <i class="fa-solid fa-users"></i> Data Karyawan
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Dropdown Transaksi -->
                <li class="menu-dropdown <?php echo in_array($active_menu, ['penggajian', 'pinjaman']) ? 'open' : ''; ?>">
                    <a class="menu-dropdown-toggle">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Transaksi</span>
                    </a>
                    <ul class="submenu">
                        <li class="<?php echo $active_menu == 'penggajian' ? 'active' : ''; ?>">
                            <a href="<?php echo $base_url; ?>modul/penggajian/index.php">
                                <i class="fa-solid fa-money-bill-wave"></i> Input Gaji
                            </a>
                        </li>
                        <li class="<?php echo $active_menu == 'pinjaman' ? 'active' : ''; ?>">
                            <a href="<?php echo $base_url; ?>modul/pinjaman/index.php">
                                <i class="fa-solid fa-hand-holding-dollar"></i> Pinjaman
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="menu-label">Pelaporan</li>
                <li class="<?php echo $active_menu == 'laporan' ? 'active' : ''; ?>">
                    <a href="<?php echo $base_url; ?>modul/laporan/index.php">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                        <span>Laporan Gaji</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="<?php echo $base_url; ?>logout.php" class="btn-logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Log Out</span>
                </a>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="main-wrapper">
            <!-- Topbar Header -->
            <header class="topbar no-print">
                <div class="topbar-title">
                    <h1>Sistem Informasi Penggajian Karyawan</h1>
                </div>
                <div class="topbar-user">
                    <div class="topbar-user-info">
                        <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                        <div class="topbar-user-role">Administrator System</div>
                    </div>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['username']); ?>&background=6366f1&color=fff&bold=true" alt="User Avatar">
                </div>
            </header>
            
            <!-- Dynamic Content Area -->
            <main class="content-container">
