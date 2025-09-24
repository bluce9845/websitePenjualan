<?php
session_start();

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin_dashboard.php');
    exit;
}

require_once 'koneksi.php';

$error = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    // Query untuk mendapatkan data admin
    $query = "SELECT * FROM admins WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();

        // Verifikasi password
        if (password_verify($password, $admin['password_hash'])) {
            // Password benar, set session
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['nama'];
            $_SESSION['admin_email'] = $admin['email'];

            // Redirect ke dashboard
            header('Location: admin_dashboard.php');
            exit;
        } else {
            $error = 'Password salah!';
        }
    } else {
        $error = 'Email tidak ditemukan!';
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Aplikasi Penjualan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            font-weight: bold;
            color: #343a40;
        }

        .form-control:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 0 0.25rem rgba(108, 99, 255, 0.25);
        }

        .btn-primary {
            background-color: #6c63ff;
            border-color: #6c63ff;
        }

        .btn-primary:hover {
            background-color: #5a52d5;
            border-color: #5a52d5;
        }

        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }

        .reset-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            display: none;
        }

        .reset-section.active {
            display: block;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <i class="bi bi-person-circle fs-1 text-primary"></i>
            <h2 class="mt-2">Login Admin</h2>
            <p class="text-muted">Masukkan email dan password Anda</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="loginForm" action="admin_login.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" value="admin@example.com" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">Login</button>
            </div>
        </form>

        <div class="forgot-password">
            <a href="#" id="showResetForm">Lupa Password?</a>
        </div>

        <!-- Reset Password Section -->
        <div id="resetSection" class="reset-section">
            <h5 class="mb-3">Reset Password</h5>
            <p class="text-muted">Masukkan email admin untuk mereset password</p>

            <div id="resetAlert"></div>

            <form id="resetForm">
                <div class="mb-3">
                    <label for="resetEmail" class="form-label">Email Admin</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="resetEmail" value="admin@example.com" required>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-warning">Kirim Link Reset</button>
                    <button type="button" class="btn btn-outline-secondary" id="cancelReset">Batal</button>
                </div>
            </form>
        </div>

        <div class="mt-4 text-center text-muted small">
            <p>Default login: admin@example.com / admin123</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle password visibility
            document.getElementById('togglePassword').addEventListener('click', function() {
                const passwordInput = document.getElementById('password');
                const icon = this.querySelector('i');

                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });

            // Show reset form
            document.getElementById('showResetForm').addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('resetSection').classList.add('active');
                document.getElementById('loginForm').style.display = 'none';
                document.querySelector('.forgot-password').style.display = 'none';
            });

            // Hide reset form
            document.getElementById('cancelReset').addEventListener('click', function() {
                document.getElementById('resetSection').classList.remove('active');
                document.getElementById('loginForm').style.display = 'block';
                document.querySelector('.forgot-password').style.display = 'block';
            });

            // Handle reset password form
            document.getElementById('resetForm').addEventListener('submit', function(e) {
                e.preventDefault();

                const email = document.getElementById('resetEmail').value;
                const alertDiv = document.getElementById('resetAlert');

                // Simulate API call
                fetch('process_reset_password.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'email=' + encodeURIComponent(email)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alertDiv.innerHTML = `
                            <div class="alert alert-success" role="alert">
                                <i class="bi bi-check-circle-fill"></i> ${data.message}
                            </div>
                        `;

                            // Redirect to reset password page after a short delay
                            setTimeout(() => {
                                window.location.href = 'reset_password.php';
                            }, 2000);
                        } else {
                            alertDiv.innerHTML = `
                            <div class="alert alert-danger" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i> ${data.message}
                            </div>
                        `;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alertDiv.innerHTML = `
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i> Terjadi kesalahan. Silakan coba lagi.
                        </div>
                    `;
                    });
            });
        });
    </script>
</body>

</html>