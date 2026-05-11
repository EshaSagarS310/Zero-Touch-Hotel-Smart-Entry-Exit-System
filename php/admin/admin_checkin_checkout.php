<?php
session_start();
if (!isset($_SESSION["admin_logged_in"])) {
    header("Location: admin_login.php");
    exit();
}

include('db.php');

if (isset($_GET['action']) && isset($_GET['booking_id'])) {
    $booking_id = $_GET['booking_id'];
    $action = $_GET['action'];

    if ($action == 'checkin') {
        $query = "UPDATE bookings SET digital_key_status = 'used', checkin_status = 'Checked In' WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = "Booking ID $booking_id has been checked-in.";
    } // Checkout logic
    elseif ($action == 'checkout') {
        // Update booking status
        $query = "UPDATE bookings SET digital_key_status = 'used', checkin_status = 'Checked Out' WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $stmt->close();
    
        // Fetch the room_id and room_number associated with this booking
        $room_stmt = $conn->prepare("SELECT room_id, room_number FROM bookings WHERE id = ?");
        $room_stmt->bind_param("i", $booking_id);
        $room_stmt->execute();
        $room_stmt->bind_result($room_id, $room_number);
        $room_stmt->fetch();
        $room_stmt->close();
    
        // Update the room's availability in room_numbers table
        $update_room = $conn->prepare("UPDATE room_numbers SET is_booked = 0 WHERE room_id = ? AND room_number = ?");
        $update_room->bind_param("is", $room_id, $room_number);
        $update_room->execute();
        $update_room->close();
    
        $_SESSION['message'] = "Booking ID $booking_id has been checked-out and room $room_number is now available.";
    }
    
    

    header("Location: admin_checkin_checkout.php");
    exit();
}

$query = "SELECT * FROM bookings WHERE digital_key_status IN ('not used', 'used') ORDER BY id DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Check-in/Check-out</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
    <h2 class="text-center">Manage Check-ins and Check-outs</h2>
    <a href="admin_dashboard.php" class="btn btn-primary mb-3">Back to Dashboard</a>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-info mt-3">
            <?= $_SESSION['message']; unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-hover mt-4">
        <thead class="table-dark">
            <tr>
                <th>Booking ID</th>
                <th>User ID</th>
                <th>Room Type</th>
                <th>Check-in Date</th>
                <th>Check-out Date</th>
                <th>Digital Key Status</th>
                <th>Check-in Action</th>
                <th>Check-out Action</th>
                <th>Check-in Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id']; ?></td>
                    <td><?= $row['user_id']; ?></td>
                    <td><?= $row['room_type']; ?></td>
                    <td><?= $row['checkin_date']; ?></td>
                    <td><?= $row['checkout_date']; ?></td>
                    <td>
                        <span class="badge <?= $row['digital_key_status'] == 'used' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= ucfirst($row['digital_key_status']); ?>
                        </span>
                    </td>

                    <!-- Check-in Action Column -->
                    <td>
                        <a href="admin_checkin_checkout.php?action=checkin&booking_id=<?= $row['id']; ?>"
                        class="btn btn-success btn-sm <?= $row['digital_key_status'] == 'used' || $row['checkin_status'] == 'Checked In' ? 'disabled' : '' ?>"
                        <?= $row['digital_key_status'] == 'used' || $row['checkin_status'] == 'Checked In' ? 'style="pointer-events: none;"' : '' ?>>
                            Check-in
                        </a>
                    </td>

                    <!-- Check-out Action Column -->
                    <td>
                        <a href="admin_checkin_checkout.php?action=checkout&booking_id=<?= $row['id']; ?>"
                        class="btn btn-danger btn-sm <?= $row['checkin_status'] == 'Checked Out' ? 'disabled' : '' ?>"
                        <?= $row['checkin_status'] == 'Checked Out' ? 'style="pointer-events: none;"' : '' ?>>
                            Check-out
                        </a>
                    </td>

                    <td><?= $row['checkin_status']; ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
