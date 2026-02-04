<?php
// proses_komentar.php
require_once 'config.php';

// Cek apakah form dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari form
    $id_berita = mysqli_real_escape_string($conn, $_POST['id_berita']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $komentar = mysqli_real_escape_string($conn, $_POST['komentar']);
    $tanggal = date('Y-m-d H:i:s');
    
    // Validasi data
    if (empty($id_berita) || empty($nama) || empty($email) || empty($komentar)) {
        $error = "Semua field harus diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        // Cek apakah berita ada
        $check_berita = "SELECT id_berita, slug FROM berita WHERE id_berita = '$id_berita' AND status = 'publish'";
        $result_check = mysqli_query($conn, $check_berita);
        
        if (mysqli_num_rows($result_check) > 0) {
            $berita_data = mysqli_fetch_assoc($result_check);
            $slug = $berita_data['slug'];
            
            // Simpan komentar ke database
            $query = "INSERT INTO komentar (id_berita, nama, email, isi_komentar, tanggal, status) 
                     VALUES ('$id_berita', '$nama', '$email', '$komentar', '$tanggal', 'pending')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Komentar berhasil dikirim! Menunggu persetujuan admin.";
            } else {
                $error = "Terjadi kesalahan: " . mysqli_error($conn);
            }
        } else {
            $error = "Berita tidak ditemukan!";
        }
    }
    
    // Redirect kembali ke halaman berita
    if (isset($slug)) {
        header("Location: berita.php?slug=" . $slug . "&success=" . urlencode($success ?? '') . "&error=" . urlencode($error ?? ''));
    } else {
        header("Location: index.php");
    }
    exit();
} else {
    // Jika akses langsung tanpa POST
    header("Location: index.php");
    exit();
}
?>