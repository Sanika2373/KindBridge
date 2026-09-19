<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Fetch all donors
$donors = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// Handle delete
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $conn->query("DELETE FROM users WHERE id=$delete_id");
    header("Location: manage_doners.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Donors</title>
<link rel="stylesheet" href="admincss.css">
<style>
/* Specific table improvements for manage donors */
table th, table td {
    text-align: center;
}

table th {
    background-color: #40739e;
}

.delete-btn {
    color: #e84118;
    font-weight: 500;
    transition: 0.3s;
}

.delete-btn:hover {
    text-decoration: underline;
}
</style>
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
<h1>Manage Donors</h1>

<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Address</th>
    <th>Created At</th>
    <th>Action</th>
</tr>
<?php
if ($donors->num_rows > 0) {
    while ($row = $donors->fetch_assoc()) {
        echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['name']}</td>
            <td>{$row['email']}</td>
            <td>{$row['address']}</td>
            <td>" . date('d M Y, H:i', strtotime($row['created_at'])) . "</td>
            <td>
                <a class='delete-btn' href='manage_donors.php?delete_id={$row['id']}' onclick=\"return confirm('Are you sure you want to delete this donor?')\">Delete</a>
            </td>
        </tr>";
    }
} else {
    echo "<tr><td colspan='6' style='text-align:center;'>No donors found</td></tr>";
}
?>
</table>
</div>

</body>
</html>
