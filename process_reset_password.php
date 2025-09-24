<?php
session_start();
require_once 'koneksi.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email']);

    // Query untuk mendapatkan data admin
    $query = "SELECT * FROM admins WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();

        // Generate token reset password
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Update token dan expiry di database
        $update_query = "UPDATE admins SET reset_token = ?, reset_token_expiry = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ssi", $token, $expiry, $admin['id']);

        if ($stmt->execute()) {
            // Simpan token di session untuk langsung redirect ke halaman reset
            $_SESSION['reset_token'] = $token;
            $_SESSION['reset_email'] = $email;

            $response['success'] = true;
            $response['message'] = 'Link reset password telah dikirim! Mengalihkan...';
        } else {
            $response['message'] = 'Gagal membuat token reset password!';
        }
    } else {
        $response['message'] = 'Email tidak ditemukan!';
    }

    $stmt->close();
} else {
    $response['message'] = 'Metode request tidak valid!';
}

$conn->close();

echo json_encode($response);
