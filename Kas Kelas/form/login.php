<?php
session_start();
include '../config/connect.php';

if (isset($_POST['login'])) {
    $u = mysqli_real_escape_string($db, $_POST['username']);
    $p = mysqli_real_escape_string($db, $_POST['password']);
    $q = mysqli_query($db, "SELECT * FROM user WHERE username='$u' AND password='$p'");

    if (mysqli_num_rows($q) == 1) {
        $d = mysqli_fetch_assoc($q);
        $_SESSION['login'] = true;
        $_SESSION['role'] = $d['role'];
        header("location:dashboard.php");
    } else {
        $error = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
            body {
                font-family: 'Poppins', sans-serif;
                min-height: 100vh;
                color: #fff;
                background: #000000;
                overflow: hidden;
                position: relative;
            }

            #bg-video {
                position: fixed;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                z-index: -2;
                opacity: 0.95;
                filter: brightness(0.4) contrast(1.1);
            }

            .video-overlay {
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.48);
                z-index: -1;
            }

            @keyframes floatIn {
                from { transform: translateY(24px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }

            .login-box {
                position: relative;
                overflow: hidden;
                width: 360px;
                max-width: 90vw;
                padding: 32px 28px;
                background: rgba(255,255,255,0.08);
                border: 1px solid rgba(255,255,255,0.18);
                border-radius: 22px;
                backdrop-filter: blur(18px);
                -webkit-backdrop-filter: blur(18px);
                box-shadow: 0 28px 80px rgba(0,0,0,0.35);
                animation: floatIn 0.7s ease both;
            }

            .login-box::before,
            .login-box::after {
                content: "";
                position: absolute;
                inset: -30%;
                pointer-events: none;
                border-radius: 50%;
                opacity: 0.28;
            }

            .login-box::before {
                background: radial-gradient(circle, rgba(255,255,255,0.24), transparent 35%);
                filter: blur(40px);
                top: -25%;
                left: -20%;
            }

            .login-box::after {
                background: radial-gradient(circle, rgba(255,255,255,0.16), transparent 35%);
                filter: blur(55px);
                bottom: -25%;
                right: -10%;
            }

            .login-title h4 {
                margin-bottom: 8px;
                letter-spacing: 0.5px;
                font-size: 1.35rem;
            }

            .login-title p {
                margin-bottom: 24px;
                color: rgba(255,255,255,0.76);
                font-size: 0.96rem;
            }

            .input-custom {
                background: rgba(255,255,255,0.12);
                border: 1px solid rgba(255,255,255,0.18);
                color: #fff;
                border-radius: 12px;
                padding: 14px 16px;
                transition: border-color 0.25s ease, box-shadow 0.25s ease, background 0.25s ease;
            }

            .input-custom::placeholder {
                color: rgba(255,255,255,0.6);
            }

            .input-custom:focus {
                outline: none;
                background: rgba(255,255,255,0.14);
                color: #fff;
                border-color: rgba(255,255,255,0.9);
                box-shadow: 0 0 0 4px rgba(255,255,255,0.08);
            }

            .btn-primary {
                width: 100%;
                background: #ffffff;
                color: #111;
                border: none;
                border-radius: 14px;
                padding: 14px 0;
                font-weight: 600;
                transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
            }

            .btn-primary:hover {
                background: #f3f3f3;
                color: #333;
                transform: translateY(-2px);
                box-shadow: 0 20px 45px rgba(255,255,255,0.15);
            }

            .alert-danger {
                background: rgba(255, 80, 80, 0.14);
                border: 1px solid rgba(255, 80, 80, 0.3);
                color: #ffb3b3;
            }
    </style>

</head>

<body class="d-flex justify-content-center align-items-center vh-100">

    <video id="bg-video" autoplay muted loop playsinline>
        <source src="../animation/background.mp4" type="video/mp4">
    </video>
    <div class="video-overlay"></div>

    <form method="post" class="login-box p-4">

        <div class="text-center mb-3">
            <img src="../img/logo.webp" width="60">
        </div>

        <div class="login-title text-center">
            <h4>Login Kas Kelas</h4>
            <p>Masuk untuk mengelola pembayaran dan laporan dengan cepat.</p>
        </div>

        <?php if (isset($error)) : ?>
            <div class="alert alert-danger">Login gagal</div>
        <?php endif; ?>

        <label for="username" class="form-label text-white mb-2">Username</label>
        <input type="text" id="username" name="username" class="form-control mb-3 input-custom" placeholder="Username" required autofocus autocomplete="username">

        <label for="password" class="form-label text-white mb-2">Password</label>
        <input type="password" id="password" name="password" class="form-control mb-2 input-custom" placeholder="Password" required autocomplete="current-password">
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" value="" id="showPassword">
            <label class="form-check-label text-white" for="showPassword">
                Tampilkan password
            </label>
        </div>

        <button type="submit" name="login" class="btn btn-primary w-100">Login</button>

    </form>

</body>

<?php include '../php/loader.php'; ?>

<script>
document.addEventListener("mousemove", function(e) {
    const box = document.querySelector(".login-box");
    const rect = box.getBoundingClientRect();

    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;

    box.style.setProperty("--x", x + "px");
    box.style.setProperty("--y", y + "px");
});

document.querySelector("form").addEventListener("submit", function() {
    document.getElementById("loading").style.display = "flex";
});

document.getElementById('showPassword').addEventListener('change', function() {
    const pwd = document.getElementById('password');
    pwd.type = this.checked ? 'text' : 'password';
});
</script>
</html>
