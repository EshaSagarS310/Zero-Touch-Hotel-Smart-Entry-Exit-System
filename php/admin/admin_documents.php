<?php
session_start();
include 'db.php'; // Database connection

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Required Files
require '../../phpmailer/src/Exception.php';
require '../../phpmailer/src/PHPMailer.php';
require '../../phpmailer/src/SMTP.php';

// Check if admin is logged in
if (!isset($_SESSION["admin_logged_in"])) {
    header("Location: admin_login.php");
    exit();
}

// Handle verification actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["booking_id"]) && isset($_POST["action"])) {
    $booking_id = intval($_POST["booking_id"]);
    $action = $_POST["action"];

    // Fetch user details before updating the status
    $email_query = "SELECT u.email, u.name, b.is_reupload
                    FROM users u 
                    JOIN bookings b ON u.id = b.user_id 
                    WHERE b.id = ?";
    $email_stmt = $conn->prepare($email_query);
    $email_stmt->bind_param("i", $booking_id);
    $email_stmt->execute();
    $email_result = $email_stmt->get_result();

    if ($email_result->num_rows > 0) {
        $user = $email_result->fetch_assoc();
        $user_email = $user['email'];
        $user_name = $user['name'];
        $is_reupload = $user['is_reupload'];

        if ($action === "approve") {
            $update_query = "UPDATE bookings SET id_verification = 'Verified', is_reupload = 0 WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("i", $booking_id);

            if ($stmt->execute()) {
                // Call the function to send an approval email
                sendApprovalEmail($user_email, $user_name, $is_reupload, $booking_id);
                $_SESSION['success_message'] = "Booking ID $booking_id approved, and email sent to the user!";
            } else {
                $_SESSION['error_message'] = "Error updating verification status!";
            }
            $stmt->close();

        } elseif ($action === "reject") {
            $update_query = "UPDATE bookings SET id_verification = 'Rejected' WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("i", $booking_id);

            if ($stmt->execute()) {
                // Call the function to send a rejection email
                sendRejectionEmail($user_email, $user_name, $booking_id);
                $_SESSION['success_message'] = "Booking ID $booking_id rejected, and email sent to the user!";
            } else {
                $_SESSION['error_message'] = "Error updating verification status!";
            }
            $stmt->close();
        }
    } else {
        $_SESSION['error_message'] = "No user found for Booking ID $booking_id.";
    }

    header("Location: admin_documents.php");
    exit();
}

// Fetch bookings with pending or reuploaded documents
$query = "SELECT b.id, u.name, u.email, b.id_proof, b.id_verification, b.is_reupload
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          WHERE b.id_verification = 'Pending' OR b.is_reupload = 1
          ORDER BY b.id DESC"; // Order by Booking ID in descending order


$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Document Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
        .container {
            max-width: 1100px;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .btn {
            margin: 5px;
        }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">Manage Document Verification</h3>
    <a href="admin_dashboard.php" class="btn btn-primary mb-3">Back to Dashboard</a>

    <!-- Display success/error messages -->
    <?php if (isset($_SESSION['success_message'])) { ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php } ?>
    <?php if (isset($_SESSION['error_message'])) { ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php } ?>

    <?php if ($result->num_rows > 0) { ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Booking ID</th> <!-- Added column for Booking ID -->
                    <th>User Name</th>
                    <th>Email</th>
                    <th>ID Proof</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row["id"]); ?></td> <!-- Display Booking ID -->
                        <td><?php echo htmlspecialchars($row["name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["email"]); ?></td>
                        <td>
                            <a href="http://localhost/sample1/php/<?php echo htmlspecialchars($row["id_proof"]); ?>" target="_blank">View ID Proof</a>
                        </td>
                        <td>
                            <?php if ($row["is_reupload"]) { ?>
                                <span class="badge bg-info">Reuploaded</span>
                            <?php } else { ?>
                                <span class="badge bg-secondary">First Upload</span>
                            <?php } ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="booking_id" value="<?php echo $row["id"]; ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                                <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } else { ?>
        <p class="text-center text-muted">No pending documents for verification.</p>
    <?php } ?>

<?php
// Send Approval Email
function sendApprovalEmail($user_email, $user_name, $is_reupload, $booking_id) {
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
        $mail->addAddress($user_email, $user_name);

        $mail->isHTML(true);
        $mail->Subject = "ID Verification Approved";
        $message = $is_reupload ? "reuploaded" : "first-time";

        $mail->Body = "
            <h3>Dear $user_name,</h3>
            <p>Your $message ID verification for booking ID <b>$booking_id</b> has been <b>approved</b>.</p>
            <p>Thank you for choosing our hotel!</p>
            <br>
            <p>Best Regards,<br>Hotel Management Team</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        echo "Error: {$mail->ErrorInfo}";
    }
}

// Send Rejection Email
function sendRejectionEmail($user_email, $user_name, $booking_id) {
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
        $mail->addAddress($user_email, $user_name);

        $mail->isHTML(true);
        $mail->Subject = "ID Verification Rejected";
        $mail->Body = "
            <h3>Dear $user_name,</h3>
            <p>Unfortunately, your ID verification for booking ID <b>$booking_id</b> has been <b>rejected</b>.</p>
            <p>Please upload valid documents again.</p>
            <br>
            <p>Best Regards,<br>Hotel Management Team</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        echo "Error: {$mail->ErrorInfo}";
    }
}
?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
