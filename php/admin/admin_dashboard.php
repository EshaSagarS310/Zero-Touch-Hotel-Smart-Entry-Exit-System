<?php
session_start();
if (!isset($_SESSION["admin_logged_in"])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .container {
            margin-top: 40px;
        }
        .card {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            transition: 0.3s;
            box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.1);
        }
        .card:hover {
            transform: scale(1.05);
        }
        .icon {
            font-size: 40px;
            margin-bottom: 10px;
            color: #007bff;
        }
        .logout-btn {
            position: absolute;
            top: 20px;
            right: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Logout Button at Top Right -->
    <a href="admin_logout.php" class="btn btn-danger logout-btn">Logout</a>

    <h2 class="text-center mb-4">Admin Dashboard</h2>

    <!-- First Row -->
    <div class="row justify-content-center">
        <div class="col-md-4 mb-4">
            <a href="admin_room.php" class="text-decoration-none">
                <div class="card">
                    <div class="icon">🏨</div>
                    <h5>Manage Rooms</h5>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-4">
            <a href="admin_users.php" class="text-decoration-none">
                <div class="card">
                    <div class="icon">👤</div>
                    <h5>Manage Users</h5>
                </div>
            </a>
        </div>
    </div>

    <!-- Second Row -->
    <div class="row justify-content-center">
        <div class="col-md-4 mb-4">
            <a href="admin_documents.php" class="text-decoration-none">
                <div class="card">
                    <div class="icon">📄</div>
                    <h5>Manage Document Verification</h5>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-4">
            <a href="admin_payments.php" class="text-decoration-none">
                <div class="card">
                    <div class="icon">💳</div>
                    <h5>Manage Payments</h5>
                </div>
            </a>
        </div>
    </div>

    <!-- Third Row - Centered -->
    <div class="row justify-content-center">
        <div class="col-md-4 mb-4">
            <a href="admin_checkin_checkout.php" class="text-decoration-none">
                <div class="card">
                    <div class="icon">🚪</div>
                    <h5>Manage Check-ins/<br>Check-outs</h5>
                </div>
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
