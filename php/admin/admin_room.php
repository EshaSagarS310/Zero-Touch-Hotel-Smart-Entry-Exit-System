<?php
session_start();
include 'db.php';

if (!isset($_SESSION["admin_logged_in"])) {
    header("Location: admin_login.php");
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Add Room
    if (isset($_POST['add_room'])) {
        $name = $_POST['room_name'];
        $type = $_POST['room_type'];
        $price = $_POST['price'];
        $total = $_POST['total_rooms'];
        $room_numbers_input = $_POST['room_numbers'];
    
        // Split and sanitize room numbers
        $room_numbers_array = array_map('trim', explode(',', $room_numbers_input));
    
        if (count($room_numbers_array) != $total) {
            $message = "The number of room numbers entered does not match the total rooms!";
        } else {
            $stmt = $conn->prepare("INSERT INTO rooms (room_name, room_type, price, total_rooms) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssdi", $name, $type, $price, $total);
    
            if ($stmt->execute()) {
                $room_id = $stmt->insert_id;
    
                foreach ($room_numbers_array as $room_number) {
                    if (!is_numeric($room_number)) continue;
    
                    $insertRoomNumbers = $conn->prepare("INSERT INTO room_numbers (room_id, room_number, is_booked) VALUES (?, ?, 0)");
                    $insertRoomNumbers->bind_param("ii", $room_id, $room_number);
                    $insertRoomNumbers->execute();
                    $insertRoomNumbers->close();
                }
    
                $message = "Room and room numbers added successfully!";
            } else {
                $message = "Failed to add room.";
            }
    
            $stmt->close();
        }
    }
    
    

    // Update Room
    if (isset($_POST['update_room'])) {
        $id = $_POST['room_id'];
        $name = $_POST['room_name'];
        $type = $_POST['room_type'];
        $price = $_POST['price'];
        $total = $_POST['total_rooms'];

        $stmt = $conn->prepare("UPDATE rooms SET room_name=?, room_type=?, price=?, total_rooms=? WHERE id=?");
        $stmt->bind_param("ssdii", $name, $type, $price, $total, $id);
        $stmt->execute();
        $stmt->close();
        $message = "Room updated successfully!";
    }
}

// Delete Room
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = "Room deleted.";
}

// Fetch rooms
$rooms = $conn->query("SELECT * FROM rooms");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2 class="mb-4">Manage Rooms</h2>
    <a href="admin_dashboard.php" class="btn btn-primary mb-3">Back to Dashboard</a>&nbsp;
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addRoomModal">Add Room</button>

    <table class="table table-bordered bg-white">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Room Name</th>
                <th>Type</th>
                <th>Price</th>
                <th>Total Rooms</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $modal_html = [];
        while ($room = $rooms->fetch_assoc()):
        ?>
            <tr>
                <td><?php echo $room['id']; ?></td>
                <td><?php echo $room['room_name']; ?></td>
                <td><?php echo $room['room_type']; ?></td>
                <td><?php echo $room['price']; ?></td>
                <td><?php echo $room['total_rooms']; ?></td>
                <td>
                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $room['id']; ?>">Edit</button>
                    <a href="?delete_id=<?php echo $room['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure to delete this room?');">Delete</a>
                </td>
            </tr>

            <?php
            ob_start(); // Store modal HTML in buffer
            ?>
            <!-- Edit Room Modal -->
            <div class="modal fade" id="editModal<?php echo $room['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                <form method="POST" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Room</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                        <input type="text" class="form-control mb-2" name="room_name" value="<?php echo htmlspecialchars($room['room_name']); ?>" placeholder="Room Name" required>
                        <input type="text" class="form-control mb-2" name="room_type" value="<?php echo htmlspecialchars($room['room_type']); ?>" placeholder="Room Type" required>
                        <input type="number" class="form-control mb-2" name="price" value="<?php echo $room['price']; ?>" placeholder="Price" required>
                        <input type="number" class="form-control mb-2" name="total_rooms" value="<?php echo $room['total_rooms']; ?>" placeholder="Total Rooms" required>                                                     
                     </div>
                    <div class="modal-footer">
                      <button type="submit" name="update_room" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>

                </div>
            </div>
            <?php
            $modal_html[] = ob_get_clean(); // Store modal HTML
            ?>
        <?php endwhile; ?>
        </tbody>
    </table>


    <!-- Add Room Modal -->
    <div class="modal fade" id="addRoomModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Room</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-2" name="room_name" placeholder="Room Name" required>
                    <input type="text" class="form-control mb-2" name="room_type" placeholder="Room Type" required>
                    <input type="number" class="form-control mb-2" name="price" placeholder="Price" required>
                    <input type="number" class="form-control mb-2" name="total_rooms" placeholder="Total Rooms" required>
                    <textarea class="form-control mb-2" name="room_numbers" placeholder="Enter room numbers (comma separated, e.g., 101,102,103)" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_room" class="btn btn-primary">Add Room</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Output all edit modals here -->
    <?php foreach ($modal_html as $modal) echo $modal; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>