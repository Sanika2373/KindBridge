<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Fetch all centers
$centers = $conn->query("SELECT * FROM center ORDER BY id DESC");

// Handle delete
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $conn->query("DELETE FROM center WHERE id=$delete_id");
    header("Location: manage_centers.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Centers</title>
<link rel="stylesheet" href="admincss.css">
</head>
<body>
<div class="sidebar">
<h2 style="text-align:center; padding:20px 0;">Admin Panel</h2>
<a href="admin_dashboard.php">Dashboard</a>
<a href="manage_doners.php">Manage Donors</a>
<a href="manage_centers.php">Manage Centers</a>
<a href="manage_donations.php">Manage Donations</a>
<a href="logout.php">Logout</a>
</div>

<div class="main">
<h1>Manage Centers</h1>
<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Address</th>
    <th>Action</th>
</tr>
<?php
if ($centers->num_rows > 0) {
    while ($row = $centers->fetch_assoc()) {
        echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['name']}</td>
            <td>{$row['email']}</td>
            <td>{$row['address']}</td>
            <td>
                <a href='manage_centers.php?delete_id={$row['id']}' style='color:red;' onclick=\"return confirm('Are you sure?')\">Delete</a>
            </td>
        </tr>";
    }
} else {
    echo "<tr><td colspan='5' style='text-align:center;'>No centers found</td></tr>";
}
?>
</table>
</div>
</body>
</html>
