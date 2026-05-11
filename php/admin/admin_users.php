<?php
session_start();
include 'db.php';

// Redirect if not logged in as admin
if (!isset($_SESSION["admin_logged_in"])) {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// Fetch users
$users = $conn->query("SELECT * FROM users");

// Add New User
if (isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $mobile = $_POST['mobile'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Insert new user into the database
    $stmt = $conn->prepare("INSERT INTO users (name, email, mobile, password) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $mobile, $password);

    
    if ($stmt->execute()) {
        $message = "New user added successfully!";
    } else {
        $message = "Failed to add new user.";
    }
    $stmt->close();
}

// Update User Details
if (isset($_POST['update_user'])) {
    $id = $_POST['user_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $mobile = $_POST['mobile'];

    // Update user data
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, mobile=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $email, $mobile, $id);
    if ($stmt->execute()) {
        $message = "User updated successfully!";
    } else {
        $message = "Failed to update user.";
    }
    $stmt->close();
}

// Delete User
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = "User deleted successfully.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2 class="mb-4">Manage Users</h2>
    <a href="admin_dashboard.php" class="btn btn-primary mb-3">Back to Dashboard</a>

   <!-- Add New User Button -->
        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addUserModal">Add User</button>
        
        <?php if ($message != ''): ?>
            <div class="alert alert-info">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>


   <!-- Add New User Modal -->
        <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                <input type="text" name="name" class="form-control" placeholder="Name" required>
                </div>
                <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Email" required>
                </div>
                <div class="mb-3">
                <input type="text" name="mobile" class="form-control" placeholder="Mobile" required>
                </div>
                <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_user" class="btn btn-success">Add User</button>
            </div>
            </form>
        </div>
        </div>

    <hr>

    <!-- Users Table -->
    <table class="table table-bordered bg-white">
        <thead class="table-dark">
            <tr>
                <th>User ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php
        while ($user = $users->fetch_assoc()):
        ?>
            <tr>
                <td><?php echo $user['id']; ?></td>
                <td><?php echo $user['name']; ?></td>
                <td><?php echo $user['email']; ?></td>
                <td><?php echo $user['mobile']; ?></td>
                <td>
                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $user['id']; ?>">Edit</button>
                    <a href="?delete_id=<?php echo $user['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure to delete this user?');">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Modal Container (outside the table) -->
<?php
// Loop through users to generate modals
$users->data_seek(0); // Reset the result pointer to the beginning
while ($user = $users->fetch_assoc()):
?>
    <div class="modal fade" id="editModal<?php echo $user['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <input type="text" class="form-control mb-2" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" placeholder="Name" required>
                    <input type="email" class="form-control mb-2" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="Email" required>
                    <input type="text" class="form-control mb-2" name="mobile" value="<?php echo htmlspecialchars($user['mobile']); ?>" placeholder="Mobile" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_user" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
<?php endwhile; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>