<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirect kalau sudah login
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, nama_lengkap FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SiPusBuku</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg: #0f1117;
            --surface: #1a1d27;
            --border: #2e3247;
            --accent: #f0a500;
            --text: #e8eaf0;
            --text-muted: #7b82a0;
            --danger: #e74c3c;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }
        .login-left {
            flex: 1;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }
        .login-left::before {
            content: '';
            position: absolute;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(240,165,0,0.08) 0%, transparent 70%);
            top: -100px; left: -100px;
        }
        .login-left::after {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(240,165,0,0.05) 0%, transparent 70%);
            bottom: -80px; right: -80px;
        }
        .brand { position: relative; z-index:1; text-align:center; }
        .brand-icon {
            width: 80px; height: 80px;
            background: rgba(240,165,0,0.12);
            border: 1px solid rgba(240,165,0,0.3);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: var(--accent);
            margin: 0 auto 24px;
        }
        .brand h1 { font-family: 'Playfair Display', serif; font-size: 2.4rem; color: var(--accent); }
        .brand p { color: var(--text-muted); margin-top: 8px; font-size: 0.9rem; }
        .brand-features { margin-top: 48px; display: flex; flex-direction: column; gap: 16px; }
        .feature-item {
            display: flex; align-items: center; gap: 14px;
            color: var(--text-muted); font-size: 0.88rem;
        }
        .feature-item i { color: var(--accent); width: 20px; }

        .login-right {
            width: 480px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px;
        }
        .login-box { width: 100%; }
        .login-box h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 8px;
        }
        .login-box p { color: var(--text-muted); font-size: 0.88rem; margin-bottom: 32px; }
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.09em;
            margin-bottom: 8px;
        }
        .input-wrap { position: relative; }
        .input-wrap i {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted); font-size: 0.9rem;
        }
        .form-control {
            width: 100%;
            padding: 12px 14px 12px 42px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.18s;
        }
        .form-control:focus { border-color: var(--accent); }
        .alert-error {
            padding: 12px 16px;
            background: rgba(231,76,60,0.1);
            border: 1px solid rgba(231,76,60,0.3);
            border-radius: 8px;
            color: #e74c3c;
            font-size: 0.84rem;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }
        .btn-login {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            border: none;
            border-radius: 10px;
            color: #000;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.18s;
            letter-spacing: 0.03em;
        }
        .btn-login:hover { background: #e07b00; }
        .hint-box {
            margin-top: 24px;
            padding: 14px 16px;
            background: rgba(240,165,0,0.06);
            border: 1px solid rgba(240,165,0,0.2);
            border-radius: 8px;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .hint-box strong { color: var(--accent); }

        @media (max-width: 768px) {
            .login-left { display: none; }
            .login-right { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="login-left">
        <div class="brand">
            <div class="brand-icon"><i class="fas fa-book-open"></i></div>
            <h1>SiPusBuku</h1>
            <p>Sistem Informasi Perpustakaan</p>
            <div class="brand-features">
                <div class="feature-item"><i class="fas fa-book"></i> Manajemen Koleksi Buku</div>
                <div class="feature-item"><i class="fas fa-users"></i> Manajemen Anggota</div>
                <div class="feature-item"><i class="fas fa-clipboard-list"></i> Pencatatan Peminjaman</div>
                <div class="feature-item"><i class="fas fa-tags"></i> Kategorisasi Buku</div>
            </div>
        </div>
    </div>
    <div class="login-right">
        <div class="login-box">
            <h2>Selamat Datang 👋</h2>
            <p>Masuk ke panel administrator perpustakaan</p>

            <?php if ($error): ?>
            <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrap">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" class="form-control"
                               placeholder="Masukkan username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control"
                               placeholder="Masukkan password" required>
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </button>
            </form>

            <div class="hint-box">
                <strong>Default akun:</strong> username <strong>admin</strong> / password <strong>admin123</strong>
            </div>
        </div>
    </div>
</body>
</html>
