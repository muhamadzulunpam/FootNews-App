<?php
session_start();
require_once '../config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Ambil semua komentar
$query = "SELECT k.*, b.judul, b.slug 
          FROM komentar k 
          JOIN berita b ON k.id_berita = b.id_berita 
          ORDER BY k.tanggal DESC";
$result = mysqli_query($conn, $query);

// Proses aksi (approve/reject/hapus)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $update = "UPDATE komentar SET status = 'approved' WHERE id_komentar = '$id'";
    } elseif ($action == 'reject') {
        $update = "UPDATE komentar SET status = 'pending' WHERE id_komentar = '$id'";
    } elseif ($action == 'delete') {
        $update = "DELETE FROM komentar WHERE id_komentar = '$id'";
    }
    
    if (isset($update) && mysqli_query($conn, $update)) {
        $message = "Komentar berhasil di" . ($action == 'delete' ? 'hapus' : 'diperbarui');
        header("Location: manage_komentar.php?success=" . urlencode($message));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Komentar - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f5f5;
        }
        
        .sidebar {
            min-height: 100vh;
            background-color: #1a73e8;
        }
        
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            display: block;
            border-radius: 5px;
            margin-bottom: 5px;
            transition: background-color 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(255,255,255,0.1);
        }
        
        .content {
            padding: 20px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .status-approved {
            background-color: #198754;
            color: white;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-3">
                    <h4 class="text-white mb-4">Admin Panel</h4>
                    <a href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                    <a href="manage_berita.php"><i class="fas fa-newspaper me-2"></i> Berita</a>
                    <a href="manage_kategori.php"><i class="fas fa-list me-2"></i> Kategori</a>
                    <a href="manage_komentar.php" class="active"><i class="fas fa-comments me-2"></i> Komentar</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10">
                <div class="content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Manajemen Komentar</h2>
                        <a href="../index.php" class="btn btn-outline-primary" target="_blank">
                            <i class="fas fa-external-link-alt me-1"></i> Lihat Website
                        </a>
                    </div>
                    
                    <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($_GET['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nama</th>
                                            <th>Email</th>
                                            <th>Komentar</th>
                                            <th>Berita</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        while ($row = mysqli_fetch_assoc($result)): 
                                            $tanggal = date("d M Y, H:i", strtotime($row['tanggal']));
                                            $excerpt = strlen($row['isi_komentar']) > 100 ? 
                                                substr($row['isi_komentar'], 0, 100) . "..." : 
                                                $row['isi_komentar'];
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo nl2br(htmlspecialchars($excerpt)); ?></td>
                                            <td>
                                                <a href="../berita.php?slug=<?php echo $row['slug']; ?>" target="_blank">
                                                    <?php echo htmlspecialchars($row['judul']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo $tanggal; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $row['status']; ?>">
                                                    <?php echo ucfirst($row['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] == 'pending'): ?>
                                                <a href="?action=approve&id=<?php echo $row['id_komentar']; ?>" 
                                                   class="btn btn-sm btn-success" 
                                                   title="Setujui">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <?php else: ?>
                                                <a href="?action=reject&id=<?php echo $row['id_komentar']; ?>" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Tolak">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                                <?php endif; ?>
                                                
                                                <a href="?action=delete&id=<?php echo $row['id_komentar']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   title="Hapus"
                                                   onclick="return confirm('Yakin ingin menghapus komentar ini?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                        
                                        <?php if (mysqli_num_rows($result) == 0): ?>
                                        <tr>
                                            <td colspan="8" class="text-center">Belum ada komentar.</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alert setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            });
        }, 100);
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>