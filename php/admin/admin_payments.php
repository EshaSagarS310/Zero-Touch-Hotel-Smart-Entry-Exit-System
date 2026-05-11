<?php
session_start();
include 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../phpmailer/src/Exception.php';
require '../../phpmailer/src/PHPMailer.php';
require '../../phpmailer/src/SMTP.php';

if (!isset($_SESSION["admin_logged_in"])) {
    header("Location: admin_login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["booking_id"], $_POST["action"])) {
    $booking_id = intval($_POST["booking_id"]);
    $action = $_POST["action"];

    // Fetch user details before update
    $get_user = $conn->prepare("SELECT u.email, u.name FROM bookings b JOIN users u ON b.user_id = u.id WHERE b.id = ?");
    $get_user->bind_param("i", $booking_id);
    $get_user->execute();
    $user_result = $get_user->get_result();
    $user = $user_result->fetch_assoc();
    $get_user->close();

    if ($action === "verify") {
        $update_query = "UPDATE bookings SET payment_status = 'Verified' WHERE id = ?";
    } elseif ($action === "reject") {
        $update_query = "UPDATE bookings SET payment_status = 'Failed' WHERE id = ?";
    } else {
        die("Invalid action!");
    }

    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("i", $booking_id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Payment for Booking ID $booking_id updated successfully!";

        if ($user) {
            if ($action === "verify") {
                sendPaymentSuccessEmail($user['email'], $user['name'], $booking_id);
            } elseif ($action === "reject") {
                sendPaymentFailureEmail($user['email'], $user['name'], $booking_id);
            }
        }
    } else {
        $_SESSION['error_message'] = "Error updating payment status!";
    }

    $stmt->close();
    header("Location: admin_payments.php");
    exit();
}

// Fetch all bookings
$query = "SELECT b.id, u.name, u.email, b.checkin_date, b.checkout_date, b.price, b.payment_status, b.transaction_id
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          ORDER BY b.id DESC";

$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();

// Email Functions
function sendPaymentSuccessEmail($email, $name, $booking_id) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'ammuvijayarangan23@gmail.com';
        $mail->Password = 'grcokvegwvzmeoex';
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

        $mail->setFrom('ammuvijayarangan23@gmail.com', 'Hotel Management');
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = "Payment Verified Successfully";

        $mail->Body = "
            <h3>Dear $name,</h3>
            <p>Your payment for <b>Booking ID #$booking_id</b> has been <b>successfully verified</b>.</p>
            <p>We look forward to hosting you soon!</p>
            <br>
            <p>Warm Regards,<br>Hotel Management Team</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Mailer Error: " . $mail->ErrorInfo;
    }
}

function sendPaymentFailureEmail($email, $name, $booking_id) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'ammuvijayarangan23@gmail.com';
        $mail->Password = 'grcokvegwvzmeoex';
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

        $mail->setFrom('ammuvijayarangan23@gmail.com', 'HITS HOTEL');
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = "Payment Rejected";

        $mail->Body = "
            <h3>Dear $name,</h3>
            <p>Unfortunately, your payment for <b>Booking ID #$booking_id</b> has been <b>rejected</b>.</p>
            <p>Please contact us or try again with valid payment information.</p>
            <br>
            <p>Warm Regards,<br>Hotel Management Team</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Mailer Error: " . $mail->ErrorInfo;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Payments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3 text-center">Manage Payments</h3>
    <a href="admin_dashboard.php" class="btn btn-primary mb-3">Back to Dashboard</a>


    <?php if (isset($_SESSION['success_message'])) { ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php } ?>
    <?php if (isset($_SESSION['error_message'])) { ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php } ?>

    <?php if ($result->num_rows > 0) { ?>
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Booking ID</th>
                    <th>User Name</th>
                    <th>Email</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Total Amount</th>
                    <th>Transaction ID</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $count = 1;
                while ($row = $result->fetch_assoc()) {
                    $disabled = ($row["payment_status"] !== "Pending Verification");
                ?>
                <tr>
                    <td><?= htmlspecialchars($row["id"]) ?></td>
                    <td><?= htmlspecialchars($row["name"]) ?></td>
                    <td><?= htmlspecialchars($row["email"]) ?></td>
                    <td><?= date("d M Y", strtotime($row["checkin_date"])) ?></td>
                    <td><?= date("d M Y", strtotime($row["checkout_date"])) ?></td>
                    <?php
    $checkin = new DateTime($row["checkin_date"]);
    $checkout = new DateTime($row["checkout_date"]);
    $days = $checkin->diff($checkout)->days;
    if ($days == 0) $days = 1; // To ensure at least 1 day is counted
    $price_per_day = $row["price"];
    $total_amount = $price_per_day * $days;
?>
<td>₹<?= number_format($total_amount, 2) ?></td>

                    <td><?= htmlspecialchars($row["transaction_id"] ?: 'N/A') ?></td>
                    <td>
                        <?php if ($row["payment_status"] === "Verified") { ?>
                            <span class="badge bg-success">Verified</span>
                        <?php } elseif ($row["payment_status"] === "Pending Verification") { ?>
                            <span class="badge bg-warning text-dark">Pending</span>
                        <?php } else { ?>
                            <span class="badge bg-danger">Failed</span>
                        <?php } ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="booking_id" value="<?= $row["id"] ?>">
                            <button type="submit" name="action" value="verify" class="btn btn-success btn-sm" <?= $disabled ? 'disabled' : '' ?> onclick="return confirm('Verify payment for Booking ID: <?= $row['id'] ?>?')">Verify</button>
                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" <?= $disabled ? 'disabled' : '' ?> onclick="return confirm('Reject payment for Booking ID: <?= $row['id'] ?>?')">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } else { ?>
        <p class="text-center text-muted">No payments to verify.</p>
    <?php } ?>
</div>

</body>
</html>
