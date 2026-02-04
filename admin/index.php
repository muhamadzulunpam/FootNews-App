<?php
session_start();
require_once '../config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Ambil statistik
$total_berita = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM berita WHERE status = 'publish'"));
$total_kategori = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kategori"));
$total_komentar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM komentar"));
$komentar_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM komentar WHERE status = 'pending'"));

// Ambil berita terbaru
$query_berita_terbaru = "SELECT b.*, k.nama_kategori 
                         FROM berita b 
                         JOIN kategori k ON b.id_kategori = k.id_kategori 
                         ORDER BY b.tanggal_publish DESC 
                         LIMIT 5";
$result_berita_terbaru = mysqli_query($conn, $query_berita_terbaru);

// Ambil komentar terbaru
$query_komentar_terbaru = "SELECT k.*, b.judul 
                           FROM komentar k 
                           JOIN berita b ON k.id_berita = b.id_berita 
                           ORDER BY k.tanggal DESC 
                           LIMIT 5";
$result_komentar_terbaru = mysqli_query($conn, $query_komentar_terbaru);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Portal Berita Sepakbola</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #f8f9fa;
            --accent-color: #ff6b00;
            --dark-color: #202124;
            --light-color: #f8f9fa;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary-color), #0d47a1);
            color: white;
            position: fixed;
            width: 250px;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-brand h3 {
            margin: 0;
            font-weight: 700;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            border-left: 3px solid var(--accent-color);
        }
        
        .sidebar-menu i {
            width: 25px;
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        /* Navbar Top */
        .navbar-top {
            background-color: white;
            border-radius: 10px;
            padding: 15px 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background-color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 10px;
        }
        
        /* Statistic Cards */
        .stat-card {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid transparent;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .stat-card.berita {
            border-top-color: var(--primary-color);
        }
        
        .stat-card.kategori {
            border-top-color: var(--success-color);
        }
        
        .stat-card.komentar {
            border-top-color: var(--warning-color);
        }
        
        .stat-card.pending {
            border-top-color: var(--danger-color);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-icon.berita {
            background-color: rgba(26, 115, 232, 0.1);
            color: var(--primary-color);
        }
        
        .stat-icon.kategori {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .stat-icon.komentar {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .stat-icon.pending {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0;
        }
        
        /* Section Cards */
        .section-card {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title h5 {
            margin: 0;
        }
        
        .section-title a {
            font-size: 0.9rem;
            color: var(--primary-color);
            text-decoration: none;
        }
        
        /* Table Styling */
        .admin-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .admin-table th {
            background-color: #f8f9fa;
            padding: 12px 15px;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #dee2e6;
        }
        
        .admin-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        .admin-table tr:hover td {
            background-color: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-publish {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .status-draft {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }
        
        .status-pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .status-approved {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .btn-action {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            margin-right: 5px;
        }
        
        .btn-edit {
            background-color: rgba(26, 115, 232, 0.1);
            color: var(--primary-color);
        }
        
        .btn-edit:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-delete {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }
        
        .btn-delete:hover {
            background-color: var(--danger-color);
            color: white;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .quick-action-btn {
            flex: 1;
            min-width: 200px;
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            color: var(--primary-color);
        }
        
        .quick-action-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 15px;
            background-color: rgba(26, 115, 232, 0.1);
            color: var(--primary-color);
        }
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-color), #0d47a1);
            color: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .welcome-banner h3 {
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .welcome-banner p {
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-brand h3, .sidebar-menu span {
                display: none;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.3rem;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h3><i class="fas fa-futbol me-2"></i>FootNews</h3>
            <small class="text-white-50">Admin Panel</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="index.php" class="active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="manage_berita.php">
                <i class="fas fa-newspaper"></i>
                <span>Berita</span>
            </a>
            <a href="tambah_berita.php">
                <i class="fas fa-plus-circle"></i>
                <span>Tambah Berita</span>
            </a>
            <a href="manage_kategori.php">
                <i class="fas fa-list"></i>
                <span>Kategori</span>
            </a>
            <a href="manage_komentar.php">
                <i class="fas fa-comments"></i>
                <span>Komentar</span>
                <?php if($komentar_pending['total'] > 0): ?>
                <span class="badge bg-danger ms-auto"><?php echo $komentar_pending['total']; ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar Top -->
        <div class="navbar-top">
            <h4 class="mb-0">Dashboard Admin</h4>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                </div>
                <div>
                    <div class="fw-bold"><?php echo $_SESSION['nama']; ?></div>
                    <small class="text-muted">Administrator</small>
                </div>
            </div>
        </div>
        
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h3>Selamat Datang, <?php echo $_SESSION['nama']; ?>!</h3>
            <p>Kelola portal berita sepakbola Anda dengan mudah melalui panel admin ini.</p>
        </div>
        
        <!-- Statistic Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card berita">
                    <div class="stat-icon berita">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_berita['total']; ?></div>
                    <p class="stat-label">Berita Publikasi</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card kategori">
                    <div class="stat-icon kategori">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_kategori['total']; ?></div>
                    <p class="stat-label">Kategori</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card komentar">
                    <div class="stat-icon komentar">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_komentar['total']; ?></div>
                    <p class="stat-label">Total Komentar</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card pending">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $komentar_pending['total']; ?></div>
                    <p class="stat-label">Komentar Pending</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="tambah_berita.php" class="quick-action-btn">
                <div class="quick-action-icon">
                    <i class="fas fa-plus"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Tambah Berita Baru</h6>
                    <p class="text-muted mb-0">Buat artikel berita baru</p>
                </div>
            </a>
            
            <a href="manage_komentar.php" class="quick-action-btn">
                <div class="quick-action-icon" style="background-color: rgba(255, 193, 7, 0.1); color: var(--warning-color);">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Kelola Komentar</h6>
                    <p class="text-muted mb-0"><?php echo $komentar_pending['total']; ?> komentar menunggu</p>
                </div>
            </a>
            
            <a href="manage_berita.php" class="quick-action-btn">
                <div class="quick-action-icon" style="background-color: rgba(40, 167, 69, 0.1); color: var(--success-color);">
                    <i class="fas fa-edit"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Edit Berita</h6>
                    <p class="text-muted mb-0">Kelola semua berita</p>
                </div>
            </a>
        </div>
        
        <!-- Recent Content -->
        <div class="row">
            <!-- Berita Terbaru -->
            <div class="col-lg-6">
                <div class="section-card">
                    <div class="section-title">
                        <h5>Berita Terbaru</h5>
                        <a href="manage_berita.php">Lihat Semua <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($berita = mysqli_fetch_assoc($result_berita_terbaru)): 
                                    $tanggal = date("d M Y", strtotime($berita['tanggal_publish']));
                                    $judul_pendek = strlen($berita['judul']) > 30 ? substr($berita['judul'], 0, 30) . "..." : $berita['judul'];
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($judul_pendek); ?></td>
                                    <td><?php echo htmlspecialchars($berita['nama_kategori']); ?></td>
                                    <td><?php echo $tanggal; ?></td>
                                    <td>
                                        <a href="edit_berita.php?id=<?php echo $berita['id_berita']; ?>" class="btn-action btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="hapus_berita.php?id=<?php echo $berita['id_berita']; ?>" 
                                           class="btn-action btn-delete" 
                                           title="Hapus"
                                           onclick="return confirm('Yakin ingin menghapus berita ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Komentar Terbaru -->
            <div class="col-lg-6">
                <div class="section-card">
                    <div class="section-title">
                        <h5>Komentar Terbaru</h5>
                        <a href="manage_komentar.php">Lihat Semua <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Komentar</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($komentar = mysqli_fetch_assoc($result_komentar_terbaru)): 
                                    $komentar_pendek = strlen($komentar['isi_komentar']) > 30 ? 
                                        substr($komentar['isi_komentar'], 0, 30) . "..." : 
                                        $komentar['isi_komentar'];
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($komentar['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($komentar_pendek); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $komentar['status']; ?>">
                                            <?php echo ucfirst($komentar['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="manage_komentar.php?action=approve&id=<?php echo $komentar['id_komentar']; ?>" 
                                           class="btn-action btn-edit" title="Approve">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <a href="manage_komentar.php?action=delete&id=<?php echo $komentar['id_komentar']; ?>" 
                                           class="btn-action btn-delete" 
                                           title="Hapus"
                                           onclick="return confirm('Yakin ingin menghapus komentar ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Chart Section -->
        <div class="row">
            <div class="col-lg-12">
                <div class="section-card">
                    <div class="section-title">
                        <h5>Statistik Website</h5>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <canvas id="viewsChart" height="250"></canvas>
                        </div>
                        <div class="col-md-4">
                            <h6 class="mb-3">Ringkasan</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Berita:</span>
                                <strong><?php echo $total_berita['total']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Komentar:</span>
                                <strong><?php echo $total_komentar['total']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Komentar Pending:</span>
                                <strong class="text-warning"><?php echo $komentar_pending['total']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Komentar Approved:</span>
                                <strong class="text-success"><?php echo $total_komentar['total'] - $komentar_pending['total']; ?></strong>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="text-center">
                                <a href="../index.php" class="btn btn-outline-primary" target="_blank">
                                    <i class="fas fa-external-link-alt me-2"></i>Kunjungi Website
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-4 text-center text-muted">
            <p>&copy; <?php echo date('Y'); ?> FootNews - Portal Berita Sepakbola Online</p>
            <small>Admin Panel v1.0</small>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Chart untuk statistik views
        const ctx = document.getElementById('viewsChart').getContext('2d');
        
        // Data dummy untuk contoh (dalam implementasi nyata, ambil dari database)
        const viewsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Views Berita',
                    data: [120, 190, 300, 500, 700, 800, 900, 850, 750, 600, 400, 200],
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    borderColor: 'rgba(26, 115, 232, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }, {
                    label: 'Komentar',
                    data: [10, 15, 25, 40, 55, 60, 65, 60, 50, 40, 30, 20],
                    backgroundColor: 'rgba(255, 107, 0, 0.1)',
                    borderColor: 'rgba(255, 107, 0, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Statistik Website (Contoh Data)'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Auto refresh halaman setiap 5 menit untuk update data
        setTimeout(function() {
            window.location.reload();
        }, 300000); // 5 menit = 300000 ms
        
        // Notifikasi untuk komentar pending
        <?php if($komentar_pending['total'] > 0): ?>
        if (Notification.permission === "granted") {
            new Notification("FootNews Admin", {
                body: "Ada <?php echo $komentar_pending['total']; ?> komentar yang menunggu persetujuan",
                icon: "../assets/logo.png"
            });
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(permission => {
                if (permission === "granted") {
                    new Notification("FootNews Admin", {
                        body: "Ada <?php echo $komentar_pending['total']; ?> komentar yang menunggu persetujuan",
                        icon: "../assets/logo.png"
                    });
                }
            });
        }
        <?php endif; ?>
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>