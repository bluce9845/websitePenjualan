<?php
// File: resetPasswordAdmin.php
// Cara penggunaan: http://localhost/websitePenjualan/resetPasswordAdmin.php

require_once 'koneksi.php';

// Password baru yang akan diatur
$new_password = 'admin123'; // Ganti dengan password yang diinginkan

// Email admin yang akan direset passwordnya
$admin_email = 'admin@example.com'; // Sesuaikan dengan email admin Anda

try {
    // Hash password baru
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // Update password admin
    $query = "UPDATE admins SET password_hash = ? WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $hashed_password, $admin_email);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Password berhasil direset
            echo "<!DOCTYPE html>
            <html lang='id'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <title>Reset Password Berhasil</title>
                <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
                <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css'>
                <style>
                    body {
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        background-color: #f8f9fa;
                        height: 100vh;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .reset-container {
                        max-width: 500px;
                        width: 100%;
                        padding: 30px;
                        background-color: white;
                        border-radius: 10px;
                        box-shadow: 0 0 20px rgba(0,0,0,0.1);
                    }
                    .reset-header {
                        text-align: center;
                        margin-bottom: 30px;
                    }
                    .reset-header h2 {
                        font-weight: bold;
                        color: #28a745;
                    }
                    .credentials {
                        background-color: #f8f9fa;
                        border-radius: 8px;
                        padding: 15px;
                        margin: 20px 0;
                    }
                </style>
            </head>
            <body>
                <div class='reset-container'>
                    <div class='reset-header'>
                        <i class='bi bi-check-circle-fill fs-1 text-success'></i>
                        <h2 class='mt-2'>Reset Password Berhasil!</h2>
                        <p class='text-muted'>Password admin telah berhasil direset</p>
                    </div>
                    
                    <div class='credentials'>
                        <h5>Informasi Login:</h5>
                        <p><strong>Email:</strong> " . htmlspecialchars($admin_email) . "</p>
                        <p><strong>Password Baru:</strong> " . htmlspecialchars($new_password) . "</p>
                    </div>
                    
                    <div class='alert alert-info'>
                        <i class='bi bi-info-circle-fill'></i> Silakan login dengan password baru di <a href='admin_login.php'>halaman login</a>.
                    </div>
                    
                    <div class='d-grid gap-2'>
                        <a href='admin_login.php' class='btn btn-primary'>
                            <i class='bi bi-box-arrow-in-right'></i> Ke Halaman Login
                        </a>
                        <a href='index.php' class='btn btn-outline-secondary'>
                            <i class='bi bi-house-door'></i> Ke Halaman Utama
                        </a>
                    </div>
                </div>
            </body>
            </html>";
        } else {
            // Email admin tidak ditemukan
            echo "<!DOCTYPE html>
            <html lang='id'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <title>Reset Password Gagal</title>
                <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
                <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css'>
                <style>
                    body {
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        background-color: #f8f9fa;
                        height: 100vh;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .reset-container {
                        max-width: 500px;
                        width: 100%;
                        padding: 30px;
                        background-color: white;
                        border-radius: 10px;
                        box-shadow: 0 0 20px rgba(0,0,0,0.1);
                    }
                    .reset-header {
                        text-align: center;
                        margin-bottom: 30px;
                    }
                    .reset-header h2 {
                        font-weight: bold;
                        color: #dc3545;
                    }
                </style>
            </head>
            <body>
                <div class='reset-container'>
                    <div class='reset-header'>
                        <i class='bi bi-x-circle-fill fs-1 text-danger'></i>
                        <h2 class='mt-2'>Reset Password Gagal!</h2>
                        <p class='text-muted'>Email admin tidak ditemukan dalam database</p>
                    </div>
                    
                    <div class='alert alert-warning'>
                        <i class='bi bi-exclamation-triangle-fill'></i> Pastikan email admin <strong>" . htmlspecialchars($admin_email) . "</strong> sudah terdaftar dalam database.
                    </div>
                    
                    <div class='d-grid gap-2'>
                        <a href='admin_login.php' class='btn btn-primary'>
                            <i class='bi bi-box-arrow-in-right'></i> Ke Halaman Login
                        </a>
                        <a href='index.php' class='btn btn-outline-secondary'>
                            <i class='bi bi-house-door'></i> Ke Halaman Utama
                        </a>
                    </div>
                </div>
            </body>
            </html>";
        }
    } else {
        // Terjadi kesalahan saat update
        echo "<!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Reset Password Gagal</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
            <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css'>
            <style>
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background-color: #f8f9fa;
                    height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .reset-container {
                    max-width: 500px;
                    width: 100%;
                    padding: 30px;
                    background-color: white;
                    border-radius: 10px;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                .reset-header {
                    text-align: center;
                    margin-bottom: 30px;
                }
                .reset-header h2 {
                    font-weight: bold;
                    color: #dc3545;
                }
            </style>
        </head>
        <body>
            <div class='reset-container'>
                <div class='reset-header'>
                    <i class='bi bi-x-circle-fill fs-1 text-danger'></i>
                    <h2 class='mt-2'>Reset Password Gagal!</h2>
                    <p class='text-muted'>Terjadi kesalahan saat mereset password</p>
                </div>
                
                <div class='alert alert-danger'>
                    <i class='bi bi-exclamation-triangle-fill'></i> Error: " . htmlspecialchars($conn->error) . "
                </div>
                
                <div class='d-grid gap-2'>
                    <a href='admin_login.php' class='btn btn-primary'>
                        <i class='bi bi-box-arrow-in-right'></i> Ke Halaman Login
                    </a>
                    <a href='index.php' class='btn btn-outline-secondary'>
                        <i class='bi bi-house-door'></i> Ke Halaman Utama
                    </a>
                </div>
            </div>
        </body>
        </html>";
    }

    $stmt->close();
} catch (Exception $e) {
    // Tangkap exception
    echo "<!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Reset Password Gagal</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css'>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background-color: #f8f9fa;
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .reset-container {
                max-width: 500px;
                width: 100%;
                padding: 30px;
                background-color: white;
                border-radius: 10px;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
            }
            .reset-header {
                text-align: center;
                margin-bottom: 30px;
            }
            .reset-header h2 {
                font-weight: bold;
                color: #dc3545;
            }
        </style>
    </head>
    <body>
        <div class='reset-container'>
            <div class='reset-header'>
                <i class='bi bi-x-circle-fill fs-1 text-danger'></i>
                <h2 class='mt-2'>Reset Password Gagal!</h2>
                <p class='text-muted'>Terjadi kesalahan saat mereset password</p>
            </div>
            
            <div class='alert alert-danger'>
                <i class='bi bi-exclamation-triangle-fill'></i> Error: " . htmlspecialchars($e->getMessage()) . "
            </div>
            
            <div class='d-grid gap-2'>
                <a href='admin_login.php' class='btn btn-primary'>
                    <i class='bi bi-box-arrow-in-right'></i> Ke Halaman Login
                </a>
                <a href='index.php' class='btn btn-outline-secondary'>
                    <i class='bi bi-house-door'></i> Ke Halaman Utama
                </a>
            </div>
        </div>
    </body>
    </html>";
}

$conn->close();
