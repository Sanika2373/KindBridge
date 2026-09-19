<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Fetch all donations
$donations = $conn->query("
    SELECT d.*, u.name AS donor_name, c.name AS center_name
    FROM donation d
    JOIN users u ON d.user_id = u.id
    JOIN center c ON d.center_id = c.id
    ORDER BY d.created_at DESC
");

// Handle status update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $donation_id = (int)$_GET['id'];
    $new_status = $_GET['status'];
    $conn->query("UPDATE donation SET status='$new_status' WHERE id=$donation_id");
    header("Location: manage_donations.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Donations</title>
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
<h1>Manage Donations</h1>
<table>
<tr>
    <th>ID</th>
    <th>Donor</th>
    <th>Type</th>
    <th>Center</th>
    <th>Status</th>
    <th>Created At</th>
    <th>Actions</th>
</tr>
<?php
if ($donations->num_rows > 0) {
    while ($row = $donations->fetch_assoc()) {
        echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['donor_name']}</td>
            <td>{$row['donation_type']}</td>
            <td>{$row['center_name']}</td>
            <td>{$row['status']}</td>
            <td>{$row['created_at']}</td>
            <td>
                <a href='manage_donations.php?id={$row['id']}&status=approved' style='color:green;'>Approve</a> |
                <a href='manage_donations.php?id={$row['id']}&status=rejected' style='color:red;'>Reject</a>
            </td>
        </tr>";
    }
} else {
    echo "<tr><td colspan='7' style='text-align:center;'>No donations found</td></tr>";
}
?>
</table>
</div>
</body>
</html>
