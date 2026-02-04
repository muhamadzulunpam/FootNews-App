<?php
session_start();
require_once '../config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Ambil data kategori
$query = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$result = mysqli_query($conn, $query);

// Hitung jumlah berita per kategori
$query_count = "SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_berita) as jumlah_berita 
                FROM kategori k 
                LEFT JOIN berita b ON k.id_kategori = b.id_kategori AND b.status = 'publish'
                GROUP BY k.id_kategori 
                ORDER BY k.nama_kategori";
$result_count = mysqli_query($conn, $query_count);

// Proses tambah kategori
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah'])) {
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    
    // Generate slug dari nama kategori
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nama_kategori)));
    
    // Cek apakah kategori sudah ada
    $check_query = "SELECT * FROM kategori WHERE nama_kategori = '$nama_kategori' OR slug = '$slug'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Kategori dengan nama atau slug tersebut sudah ada!";
    } else {
        $insert_query = "INSERT INTO kategori (nama_kategori, slug) VALUES ('$nama_kategori', '$slug')";
        
        if (mysqli_query($conn, $insert_query)) {
            $success = "Kategori berhasil ditambahkan!";
            header("Location: manage_kategori.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Gagal menambahkan kategori: " . mysqli_error($conn);
        }
    }
}

// Proses edit kategori
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit'])) {
    $id_kategori = mysqli_real_escape_string($conn, $_POST['id_kategori']);
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    
    // Generate slug baru
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nama_kategori)));
    
    // Cek apakah nama kategori sudah ada (kecuali untuk kategori ini)
    $check_query = "SELECT * FROM kategori WHERE (nama_kategori = '$nama_kategori' OR slug = '$slug') AND id_kategori != '$id_kategori'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Kategori dengan nama atau slug tersebut sudah ada!";
    } else {
        $update_query = "UPDATE kategori SET nama_kategori = '$nama_kategori', slug = '$slug' WHERE id_kategori = '$id_kategori'";
        
        if (mysqli_query($conn, $update_query)) {
            $success = "Kategori berhasil diperbarui!";
            header("Location: manage_kategori.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Gagal memperbarui kategori: " . mysqli_error($conn);
        }
    }
}

// Proses hapus kategori
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_kategori = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Cek apakah kategori memiliki berita
    $check_berita = "SELECT COUNT(*) as total FROM berita WHERE id_kategori = '$id_kategori'";
    $result_check = mysqli_query($conn, $check_berita);
    $check_data = mysqli_fetch_assoc($result_check);
    
    if ($check_data['total'] > 0) {
        $error = "Tidak dapat menghapus kategori karena memiliki " . $check_data['total'] . " berita!";
        header("Location: manage_kategori.php?error=" . urlencode($error));
        exit();
    }
    
    // Hapus kategori
    $delete_query = "DELETE FROM kategori WHERE id_kategori = '$id_kategori'";
    
    if (mysqli_query($conn, $delete_query)) {
        $success = "Kategori berhasil dihapus!";
        header("Location: manage_kategori.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Gagal menghapus kategori: " . mysqli_error($conn);
        header("Location: manage_kategori.php?error=" . urlencode($error));
        exit();
    }
}

// Ambil data untuk form edit
$edit_data = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id_kategori = mysqli_real_escape_string($conn, $_GET['id']);
    $query_edit = "SELECT * FROM kategori WHERE id_kategori = '$id_kategori'";
    $result_edit = mysqli_query($conn, $query_edit);
    
    if (mysqli_num_rows($result_edit) > 0) {
        $edit_data = mysqli_fetch_assoc($result_edit);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Admin Portal</title>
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
        
        /* Form Styles */
        .form-container {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }
        
        .required::after {
            content: " *";
            color: var(--danger-color);
        }
        
        /* Table Styles */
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
        
        /* Category Badge */
        .category-badge {
            display: inline-block;
            padding: 6px 12px;
            background-color: rgba(26, 115, 232, 0.1);
            color: var(--primary-color);
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        /* Count Badge */
        .count-badge {
            display: inline-block;
            padding: 4px 8px;
            background-color: #6c757d;
            color: white;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 500;
            margin-left: 8px;
        }
        
        .count-badge.success {
            background-color: var(--success-color);
        }
        
        .count-badge.warning {
            background-color: var(--warning-color);
            color: #000;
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
        
        /* Slug Display */
        .slug-display {
            font-family: monospace;
            background-color: #f8f9fa;
            padding: 3px 6px;
            border-radius: 4px;
            color: #666;
            font-size: 0.85rem;
        }
        
        /* Alert Styles */
        .alert {
            border: none;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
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
            
            .form-container {
                padding: 20px;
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
            <a href="manage_berita.php">
                <i class="fas fa-newspaper"></i>
                <span>Berita</span>
            </a>
            <a href="tambah_berita.php">
                <i class="fas fa-plus-circle"></i>
                <span>Tambah Berita</span>
            </a>
            <a href="manage_kategori.php" class="active">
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
            <h4 class="page-title">Kelola Kategori Berita</h4>
            <div>
                <span class="badge bg-primary">
                    <i class="fas fa-layer-group me-1"></i>
                    <?php echo mysqli_num_rows($result); ?> Kategori
                </span>
            </div>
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
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Form Tambah/Edit Kategori -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-2"></i>
                    <?php echo $edit_data ? 'Edit Kategori' : 'Tambah Kategori Baru'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="formKategori">
                    <?php if ($edit_data): ?>
                    <input type="hidden" name="id_kategori" value="<?php echo $edit_data['id_kategori']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nama_kategori" class="form-label required">Nama Kategori</label>
                                <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" 
                                       value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama_kategori']) : ''; ?>" 
                                       placeholder="Contoh: Liga Inggris, Transfer Pemain, dll." required>
                                <div class="form-text">Nama kategori akan ditampilkan di website.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Slug (Otomatis)</label>
                                <div class="slug-display" id="slugPreview">
                                    <?php if ($edit_data): ?>
                                    <?php echo htmlspecialchars($edit_data['slug']); ?>
                                    <?php else: ?>
                                    slug-akan-tergenerate-otomatis
                                    <?php endif; ?>
                                </div>
                                <div class="form-text">Slug untuk URL. Di-generate otomatis dari nama kategori.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div>
                            <?php if ($edit_data): ?>
                            <a href="manage_kategori.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Batal Edit
                            </a>
                            <?php endif; ?>
                        </div>
                        <div>
                            <button type="submit" name="<?php echo $edit_data ? 'edit' : 'tambah'; ?>" 
                                    class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>
                                <?php echo $edit_data ? 'Update Kategori' : 'Simpan Kategori'; ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Daftar Kategori -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>Daftar Kategori
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="exportKategori()">
                            <i class="fas fa-file-export me-1"></i>Export
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if(mysqli_num_rows($result_count) > 0): ?>
                <div class="table-container">
                    <table class="data-table" id="tableKategori">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Kategori</th>
                                <th>Slug</th>
                                <th>Jumlah Berita</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            mysqli_data_seek($result_count, 0);
                            while($kategori = mysqli_fetch_assoc($result_count)): 
                                // Cari tanggal dibuat kategori (ambil dari berita pertama jika ada)
                                $query_date = "SELECT MIN(tanggal_publish) as tanggal_dibuat FROM berita WHERE id_kategori = '{$kategori['id_kategori']}'";
                                $result_date = mysqli_query($conn, $query_date);
                                $date_data = mysqli_fetch_assoc($result_date);
                                
                                $tanggal_dibuat = $date_data['tanggal_dibuat'] ? date("d M Y", strtotime($date_data['tanggal_dibuat'])) : '-';
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <span class="category-badge"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></span>
                                </td>
                                <td>
                                    <code class="slug-display"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></code>
                                </td>
                                <td>
                                    <?php if($kategori['jumlah_berita'] > 0): ?>
                                    <span class="count-badge success">
                                        <i class="fas fa-newspaper me-1"></i><?php echo $kategori['jumlah_berita']; ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="count-badge">
                                        <i class="fas fa-times me-1"></i>0
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo $tanggal_dibuat; ?></small>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="manage_kategori.php?action=edit&id=<?php echo $kategori['id_kategori']; ?>" 
                                           class="btn-action btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage_kategori.php?action=delete&id=<?php echo $kategori['id_kategori']; ?>" 
                                           class="btn-action btn-delete" 
                                           title="Hapus"
                                           onclick="return confirmDelete(<?php echo $kategori['jumlah_berita']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Statistik Kategori -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6 class="text-muted mb-2">Total Kategori</h6>
                                <h3 class="mb-0"><?php echo mysqli_num_rows($result_count); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6 class="text-muted mb-2">Total Berita</h6>
                                <h3 class="mb-0">
                                    <?php 
                                    $total_berita = 0;
                                    mysqli_data_seek($result_count, 0);
                                    while($k = mysqli_fetch_assoc($result_count)) {
                                        $total_berita += $k['jumlah_berita'];
                                    }
                                    echo $total_berita;
                                    ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6 class="text-muted mb-2">Rata-rata per Kategori</h6>
                                <h3 class="mb-0">
                                    <?php 
                                    $avg = mysqli_num_rows($result_count) > 0 ? 
                                           round($total_berita / mysqli_num_rows($result_count), 1) : 0;
                                    echo $avg;
                                    ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-list"></i>
                    <h5>Belum ada kategori</h5>
                    <p class="text-muted">Mulai dengan menambahkan kategori pertama menggunakan form di atas.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Panduan Kategori -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-info-circle me-2"></i>Panduan Pengelolaan Kategori</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <div class="me-3 text-primary">
                                <i class="fas fa-lightbulb fa-2x"></i>
                            </div>
                            <div>
                                <h6>Tips Penamaan Kategori</h6>
                                <p class="text-muted mb-0">
                                    Gunakan nama yang singkat, jelas, dan relevan dengan konten berita.
                                    Contoh: Liga Inggris, Transfer Pemain, Tim Nasional.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <div class="me-3 text-warning">
                                <i class="fas fa-exclamation-triangle fa-2x"></i>
                            </div>
                            <div>
                                <h6>Perhatian</h6>
                                <p class="text-muted mb-0">
                                    Kategori yang memiliki berita tidak dapat dihapus. 
                                    Pindahkan atau hapus terlebih dahulu berita pada kategori tersebut.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <div class="me-3 text-success">
                                <i class="fas fa-chart-line fa-2x"></i>
                            </div>
                            <div>
                                <h6>SEO Optimal</h6>
                                <p class="text-muted mb-0">
                                    Slug URL di-generate otomatis dari nama kategori. 
                                    Pastikan nama kategori mengandung kata kunci yang relevan.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <div class="me-3 text-info">
                                <i class="fas fa-sitemap fa-2x"></i>
                            </div>
                            <div>
                                <h6>Struktur Kategori</h6>
                                <p class="text-muted mb-0">
                                    Buat struktur kategori yang logis dan mudah dipahami pengguna. 
                                    Hindari duplikasi dan tumpang tindih antar kategori.
                                </p>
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
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Inisialisasi DataTable
        $(document).ready(function() {
            $('#tableKategori').DataTable({
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ kategori per halaman",
                    "zeroRecords": "Tidak ada kategori ditemukan",
                    "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
                    "infoEmpty": "Tidak ada data tersedia",
                    "infoFiltered": "(disaring dari _MAX_ total kategori)",
                    "search": "Cari:",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Selanjutnya",
                        "previous": "Sebelumnya"
                    }
                },
                "pageLength": 10,
                "order": [[1, 'asc']]
            });
        });
        
        // Auto-generate slug dari nama kategori
        document.getElementById('nama_kategori').addEventListener('input', function() {
            const nama = this.value;
            const slug = generateSlug(nama);
            document.getElementById('slugPreview').textContent = slug || 'slug-akan-tergenerate-otomatis';
        });
        
        function generateSlug(text) {
            return text
                .toLowerCase()
                .replace(/[^\w\s]/gi, '')
                .replace(/\s+/g, '-')
                .trim();
        }
        
        // Konfirmasi sebelum hapus
        function confirmDelete(jumlahBerita) {
            if (jumlahBerita > 0) {
                alert('Tidak dapat menghapus kategori yang memiliki ' + jumlahBerita + ' berita!');
                return false;
            }
            
            return confirm('Yakin ingin menghapus kategori ini?');
        }
        
        // Export data kategori
        function exportKategori() {
            let csv = [];
            let rows = document.querySelectorAll("#tableKategori tr");
            
            // Header
            let header = [];
            document.querySelectorAll("#tableKategori th").forEach(th => {
                if (th.textContent.trim() !== 'Aksi') {
                    header.push('"' + th.textContent.trim() + '"');
                }
            });
            csv.push(header.join(","));
            
            // Data
            for (let i = 1; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td");
                
                for (let j = 0; j < cols.length; j++) {
                    // Skip kolom aksi
                    if (j === 5) continue;
                    
                    let text = cols[j].textContent.replace(/(\r\n|\n|\r)/gm, "").replace(/(\s\s)/gm, " ");
                    row.push('"' + text + '"');
                }
                
                csv.push(row.join(","));        
            }
            
            // Download file CSV
            let csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
            let encodedUri = encodeURI(csvContent);
            let link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "data_kategori_" + new Date().toISOString().slice(0,10) + ".csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Validasi form
        document.getElementById('formKategori').addEventListener('submit', function(e) {
            const namaKategori = document.getElementById('nama_kategori').value.trim();
            
            if (namaKategori.length < 3) {
                e.preventDefault();
                alert('Nama kategori harus minimal 3 karakter!');
                return false;
            }
            
            if (namaKategori.length > 50) {
                e.preventDefault();
                alert('Nama kategori maksimal 50 karakter!');
                return false;
            }
            
            return true;
        });
        
        // Auto-hide alert setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            });
        }, 100);
        
        // Scroll ke form jika sedang edit
        <?php if ($edit_data): ?>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('nama_kategori').focus();
            document.querySelector('.form-container')?.scrollIntoView({ behavior: 'smooth' });
        });
        <?php endif; ?>
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>