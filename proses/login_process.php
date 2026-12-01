
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/../includes/koneksi.php';

// Pastikan login dikirim melalui form POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit;
}

// Ambil data dari form login
$email = trim($_POST["email"] ?? '');
$password = $_POST["password"] ?? '';

// Validasi input
if ($email === '' || $password === '') {
    header("Location: ../login.php?status=gagal&pesan=" .
        urlencode("Email dan password wajib diisi."));
    exit;
}

try {
    // Cari pengguna berdasarkan email
    $query = "SELECT * FROM public.users WHERE email = :email";

    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':email' => $email
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika email tidak ditemukan
    if (!$user) {
        header("Location: ../login.php?status=gagal&pesan=" .
            urlencode("Email atau password salah."));
        exit;
    }

    // Periksa password yang sudah di-hash
    $passwordBenar = password_verify(
        $password,
        $user['password']
    );

    // Mendukung akun lama yang password-nya masih plain text
    if (!$passwordBenar && $password === $user['password']) {

        // Ubah password lama menjadi hash
        $passwordBaru = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $update = $pdo->prepare(
            "UPDATE public.users
             SET password = :password
             WHERE id_user = :id_user"
        );

        $update->execute([
            ':password' => $passwordBaru,
            ':id_user' => $user['id_user']
        ]);

        $passwordBenar = true;
    }

    // Jika password salah
    if (!$passwordBenar) {
        header("Location: ../login.php?status=gagal&pesan=" .
            urlencode("Email atau password salah."));
        exit;
    }

    // Pastikan role pengguna dikenali
    if (!in_array($user['role'], ['Admin', 'Pelanggan'], true)) {
        header("Location: ../login.php?status=gagal&pesan=" .
            urlencode("Role pengguna tidak dikenali."));
        exit;
    }

    // Buat session login
    session_regenerate_id(true);

    $_SESSION['id_user'] = $user['id_user'];
    $_SESSION['nama_user'] = $user['nama_user'];
    $_SESSION['nama'] = $user['nama_user'];
    $_SESSION['role'] = $user['role'];

    if ($user['role'] === 'Pelanggan' && preg_match('/^Mala\d{6}$/', $password)) {
        $_SESSION['wajib_ganti_password'] = true;
        header('Location: ../pelanggan/ubah-password.php');
        exit;
    }

    // Jika bukan password sementara, hapus status wajib ganti password
    unset($_SESSION['wajib_ganti_password']);
    if ($user['role'] === 'Pelanggan') {
        header("Location: ../pelanggan/dashboard.php");
        exit;
    }

    if ($user['role'] === 'Admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    }

} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());

    header("Location: ../login.php?status=gagal&pesan=" .
        urlencode("Terjadi kesalahan saat login."));
    exit;
}
?>
