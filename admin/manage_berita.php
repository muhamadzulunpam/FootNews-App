<?php
session_start();
require_once '../config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Ambil data berita dengan join kategori
$query = "SELECT b.*, k.nama_kategori 
          FROM berita b 
          JOIN kategori k ON b.id_kategori = k.id_kategori 
          ORDER BY b.tanggal_publish DESC";
$result = mysqli_query($conn, $query);

// Proses pencarian
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "SELECT b.*, k.nama_kategori 
              FROM berita b 
              JOIN kategori k ON b.id_kategori = k.id_kategori 
              WHERE b.judul LIKE '%$search%' OR b.isi_berita LIKE '%$search%' OR k.nama_kategori LIKE '%$search%'
              ORDER BY b.tanggal_publish DESC";
    $result = mysqli_query($conn, $query);
}

// Proses filter berdasarkan status
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    $query = "SELECT b.*, k.nama_kategori 
              FROM berita b 
              JOIN kategori k ON b.id_kategori = k.id_kategori 
              WHERE b.status = '$status'
              ORDER BY b.tanggal_publish DESC";
    $result = mysqli_query($conn, $query);
}

// Proses filter berdasarkan kategori
if (isset($_GET['kategori']) && !empty($_GET['kategori'])) {
    $kategori_id = mysqli_real_escape_string($conn, $_GET['kategori']);
    $query = "SELECT b.*, k.nama_kategori 
              FROM berita b 
              JOIN kategori k ON b.id_kategori = k.id_kategori 
              WHERE b.id_kategori = '$kategori_id'
              ORDER BY b.tanggal_publish DESC";
    $result = mysqli_query($conn, $query);
}

// Ambil data kategori untuk filter
$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori";
$result_kategori = mysqli_query($conn, $query_kategori);

// Proses hapus berita
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Ambil nama gambar untuk dihapus dari server
    $query_gambar = "SELECT gambar FROM berita WHERE id_berita = '$id'";
    $result_gambar = mysqli_query($conn, $query_gambar);
    $gambar = mysqli_fetch_assoc($result_gambar);
    
    // Hapus berita dari database
    $delete_query = "DELETE FROM berita WHERE id_berita = '$id'";
    
    if (mysqli_query($conn, $delete_query)) {
        // Hapus file gambar jika ada
        if ($gambar && file_exists('../uploads/' . $gambar['gambar'])) {
            unlink('../uploads/' . $gambar['gambar']);
        }
        
        // Hapus komentar terkait
        $delete_komentar = "DELETE FROM komentar WHERE id_berita = '$id'";
        mysqli_query($conn, $delete_komentar);
        
        $success = "Berita berhasil dihapus!";
        header("Location: manage_berita.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Gagal menghapus berita: " . mysqli_error($conn);
        header("Location: manage_berita.php?error=" . urlencode($error));
        exit();
    }
}

// Proses ubah status
if (isset($_GET['action']) && isset($_GET['id']) && ($_GET['action'] == 'publish' || $_GET['action'] == 'draft')) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $status = $_GET['action'];
    
    $update_query = "UPDATE berita SET status = '$status' WHERE id_berita = '$id'";
    
    if (mysqli_query($conn, $update_query)) {
        $success = "Status berita berhasil diubah!";
        header("Location: manage_berita.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Gagal mengubah status berita: " . mysqli_error($conn);
        header("Location: manage_berita.php?error=" . urlencode($error));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Berita - Admin Portal</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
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
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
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
        
        .page-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 0;
        }
        
        .btn-primary-custom {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary-custom:hover {
            background-color: #0d47a1;
            border-color: #0d47a1;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(13, 71, 161, 0.2);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid #eee;
            padding: 20px 25px;
            border-radius: 10px 10px 0 0;
        }
        
        .card-title {
            margin: 0;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .card-body {
            padding: 25px;
        }
        
        /* Filter Section */
        .filter-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .filter-title {
            font-weight: 600;
            margin-bottom: 15px;
            color: #555;
        }
        
        /* Table Styling */
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            padding: 15px;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #dee2e6;
            text-align: left;
        }
        
        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        .data-table tr:hover td {
            background-color: #f8f9fa;
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        /* Status Badge */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-publish {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .status-draft {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-view {
            background-color: rgba(26, 115, 232, 0.1);
            color: var(--primary-color);
        }
        
        .btn-view:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-edit {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .btn-edit:hover {
            background-color: var(--warning-color);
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
        
        .btn-status {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .btn-status:hover {
            background-color: var(--success-color);
            color: white;
        }
        
        /* Thumbnail */
        .news-thumbnail {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #eee;
        }
        
        /* Search Box */
        .search-box {
            position: relative;
            max-width: 400px;
        }
        
        .search-box input {
            padding-right: 40px;
            border-radius: 8px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .search-box input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
        }
        
        .search-box button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
        }
        
        /* No Data */
        .no-data {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #ddd;
        }
        
        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 32px;
                height: 32px;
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
            <a href="index.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="manage_berita.php" class="active">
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
            <h4 class="page-title">Kelola Berita</h4>
            <a href="tambah_berita.php" class="btn btn-primary-custom">
                <i class="fas fa-plus me-2"></i>Tambah Berita Baru
            </a>
        </div>
        
        <!-- Alert Messages -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Filter & Pencarian</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <form method="GET" action="" class="search-box">
                            <input type="text" class="form-control" name="search" placeholder="Cari berita..." 
                                   value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    <div class="col-md-3 mb-3">
                        <form method="GET" action="">
                            <select class="form-select" name="status" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="publish" <?php echo (isset($_GET['status']) && $_GET['status'] == 'publish') ? 'selected' : ''; ?>>Publish</option>
                                <option value="draft" <?php echo (isset($_GET['status']) && $_GET['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                            </select>
                        </form>
                    </div>
                    <div class="col-md-3 mb-3">
                        <form method="GET" action="">
                            <select class="form-select" name="kategori" onchange="this.form.submit()">
                                <option value="">Semua Kategori</option>
                                <?php while($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                                <option value="<?php echo $kategori['id_kategori']; ?>" 
                                    <?php echo (isset($_GET['kategori']) && $_GET['kategori'] == $kategori['id_kategori']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </form>
                    </div>
                </div>
                
                <?php if(isset($_GET['search']) || isset($_GET['status']) || isset($_GET['kategori'])): ?>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">
                            Hasil filter: 
                            <?php 
                            $filter_info = [];
                            if(isset($_GET['search']) && !empty($_GET['search'])) $filter_info[] = "Pencarian: " . htmlspecialchars($_GET['search']);
                            if(isset($_GET['status']) && !empty($_GET['status'])) $filter_info[] = "Status: " . htmlspecialchars($_GET['status']);
                            if(isset($_GET['kategori']) && !empty($_GET['kategori'])) {
                                $kategori_id = $_GET['kategori'];
                                mysqli_data_seek($result_kategori, 0);
                                while($k = mysqli_fetch_assoc($result_kategori)) {
                                    if($k['id_kategori'] == $kategori_id) {
                                        $filter_info[] = "Kategori: " . htmlspecialchars($k['nama_kategori']);
                                        break;
                                    }
                                }
                            }
                            echo implode(", ", $filter_info);
                            ?>
                        </small>
                    </div>
                    <a href="manage_berita.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-times me-1"></i>Hapus Filter
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Berita Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Daftar Berita</h5>
                <small class="text-muted">Total: <?php echo mysqli_num_rows($result); ?> berita</small>
            </div>
            <div class="card-body">
                <?php if(mysqli_num_rows($result) > 0): ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Gambar</th>
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th>Tanggal</th>
                                <th>Views</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            while($berita = mysqli_fetch_assoc($result)): 
                                $tanggal = date("d M Y, H:i", strtotime($berita['tanggal_publish']));
                                $judul_pendek = strlen($berita['judul']) > 50 ? substr($berita['judul'], 0, 50) . "..." : $berita['judul'];
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <img src="../assets/<?php echo $berita['gambar']; ?>" alt="<?php echo htmlspecialchars($berita['judul']); ?>" 
                                         class="news-thumbnail" onerror="this.src='../assets/default-news.jpg'">
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($judul_pendek); ?></div>
                                    <small class="text-muted">Slug: <?php echo htmlspecialchars($berita['slug']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($berita['nama_kategori']); ?></td>
                                <td>
                                    <?php echo $tanggal; ?>
                                    <?php if($berita['status'] == 'draft'): ?>
                                    <br><small class="text-warning"><i class="fas fa-clock me-1"></i>Draft</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $berita['views']; ?></span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $berita['status']; ?>">
                                        <?php echo ucfirst($berita['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="../berita.php?slug=<?php echo $berita['slug']; ?>" 
                                           target="_blank" class="btn-action btn-view" title="Lihat">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_berita.php?id=<?php echo $berita['id_berita']; ?>" 
                                           class="btn-action btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if($berita['status'] == 'draft'): ?>
                                        <a href="manage_berita.php?action=publish&id=<?php echo $berita['id_berita']; ?>" 
                                           class="btn-action btn-status" title="Publikasikan">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <?php else: ?>
                                        <a href="manage_berita.php?action=draft&id=<?php echo $berita['id_berita']; ?>" 
                                           class="btn-action btn-status" title="Jadikan Draft">
                                            <i class="fas fa-clock"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="manage_berita.php?action=delete&id=<?php echo $berita['id_berita']; ?>" 
                                           class="btn-action btn-delete" 
                                           title="Hapus"
                                           onclick="return confirm('Yakin ingin menghapus berita ini?\nSemua komentar terkait juga akan dihapus.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Export Options -->
                <div class="pagination-container">
                    <div class="text-muted">
                        Menampilkan <?php echo mysqli_num_rows($result); ?> berita
                    </div>
                    <div>
                        <button class="btn btn-outline-primary btn-sm" onclick="exportToCSV()">
                            <i class="fas fa-file-export me-1"></i>Export CSV
                        </button>
                    </div>
                </div>
                
                <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-newspaper"></i>
                    <h5>Tidak ada berita ditemukan</h5>
                    <p class="text-muted">
                        <?php if(isset($_GET['search']) || isset($_GET['status']) || isset($_GET['kategori'])): ?>
                        Coba gunakan filter atau kata kunci pencarian yang berbeda.
                        <?php else: ?>
                        Belum ada berita yang ditambahkan. <a href="tambah_berita.php">Tambah berita pertama</a>
                        <?php endif; ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Tips Section -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-lightbulb me-2"></i>Tips Pengelolaan Berita</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="d-flex">
                            <div class="me-3">
                                <i class="fas fa-check-circle text-success fa-lg"></i>
                            </div>
                            <div>
                                <h6>Status Berita</h6>
                                <p class="text-muted mb-0">Gunakan status 'Draft' untuk menyimpan berita yang belum siap dipublikasikan.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="d-flex">
                            <div class="me-3">
                                <i class="fas fa-search fa-lg text-primary"></i>
                            </div>
                            <div>
                                <h6>Optimasi Pencarian</h6>
                                <p class="text-muted mb-0">Gunakan kata kunci yang relevan dalam judul dan isi berita untuk memudahkan pencarian.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="d-flex">
                            <div class="me-3">
                                <i class="fas fa-image fa-lg text-warning"></i>
                            </div>
                            <div>
                                <h6>Gambar Berita</h6>
                                <p class="text-muted mb-0">Gunakan gambar dengan rasio 16:9 untuk tampilan yang optimal di semua perangkat.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Inisialisasi DataTable
        document.addEventListener('DOMContentLoaded', function() {
            $('.data-table').DataTable({
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ berita per halaman",
                    "zeroRecords": "Tidak ada berita ditemukan",
                    "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
                    "infoEmpty": "Tidak ada data tersedia",
                    "infoFiltered": "(disaring dari _MAX_ total berita)",
                    "search": "Cari:",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Selanjutnya",
                        "previous": "Sebelumnya"
                    }
                },
                "pageLength": 10,
                "order": [[0, 'asc']]
            });
        });
        
        // Fungsi export ke CSV
        function exportToCSV() {
            let csv = [];
            let rows = document.querySelectorAll(".data-table tr");
            
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td, th");
                
                for (let j = 0; j < cols.length; j++) {
                    // Skip kolom gambar dan aksi
                    if (j === 1 || j === 7) continue;
                    
                    // Bersihkan teks dari tag HTML
                    let text = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, "").replace(/(\s\s)/gm, " ");
                    row.push('"' + text + '"');
                }
                
                csv.push(row.join(","));        
            }
            
            // Download file CSV
            let csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
            let encodedUri = encodeURI(csvContent);
            let link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "data_berita_" + new Date().toISOString().slice(0,10) + ".csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Auto-hide alert setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            });
        }, 100);
        
        // Confirm sebelum menghapus
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('Yakin ingin menghapus berita ini?\nSemua komentar terkait juga akan dihapus.')) {
                    e.preventDefault();
                }
            });
        });
        
        // Highlight search terms
        <?php if(isset($_GET['search']) && !empty($_GET['search'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const searchTerm = "<?php echo addslashes($_GET['search']); ?>";
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            const cells = document.querySelectorAll('.data-table td');
            
            cells.forEach(cell => {
                cell.innerHTML = cell.innerHTML.replace(regex, '<span class="bg-warning">$1</span>');
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>