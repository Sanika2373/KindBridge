<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin info
$adminQuery = $conn->query("SELECT name, email FROM admins WHERE id = $admin_id");
$admin = $adminQuery->fetch_assoc();

// Fetch statistics
$totalDonations = $conn->query("SELECT COUNT(*) AS total FROM donation")->fetch_assoc()['total'];
$totalDonors = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$totalCenters = $conn->query("SELECT COUNT(*) AS total FROM center")->fetch_assoc()['total'];
$pendingDonations = $conn->query("SELECT COUNT(*) AS total FROM donation WHERE status='pending'")->fetch_assoc()['total'];

// Sum money donations
$totalMoney = $conn->query("SELECT SUM(CAST(details AS UNSIGNED)) AS total FROM donation WHERE donation_type='money'")->fetch_assoc()['total'];

// Fetch latest 10 donations
$recentDonations = $conn->query("
    SELECT d.id, u.name AS donor_name, d.donation_type, d.status, c.name AS center_name, d.created_at
    FROM donation d
    JOIN users u ON d.user_id = u.id
    JOIN center c ON d.center_id = c.id
    ORDER BY d.created_at DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="admincss.css">
<style>
body { font-family: Arial, sans-serif; margin:0; padding:0; background:#f4f4f4; }
.sidebar { width:200px; background:#333; color:#fff; height:100vh; float:left; }
.sidebar a { display:block; color:#fff; padding:15px; text-decoration:none; }
.sidebar a:hover { background:#444; }
.main { margin-left:200px; padding:20px; }
.card { display:inline-block; background:#fff; padding:20px; margin:10px; border-radius:8px; box-shadow:0 0 5px rgba(0, 0, 0, 0.1); width:200px; text-align:center; }
table { width:100%; border-collapse: collapse; margin-top:20px; background:#fff; }
table th, table td { border:1px solid #ddd; padding:10px; text-align:left; }
table th { background:#333; color:#fff; }
.shortcut-btn { display:inline-block; margin:10px 5px; padding:10px 15px; background:#333; color:#fff; text-decoration:none; border-radius:5px; }
.shortcut-btn:hover { background:#555; }
.welcome { margin-bottom:20px; }
.notifications { margin-top:20px; background:#fff; padding:15px; border-radius:8px; box-shadow:0 0 5px rgba(0,0,0,0.1); }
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
<div class="welcome">
    <h1>Welcome, <?php echo $admin['name']; ?>!</h1>
    <p>Email: <?php echo $admin['email']; ?></p>
</div>

<!-- Key Statistics -->
<div class="cards">
    <div class="card"><h3>Total Donations</h3><p><?php echo $totalDonations; ?></p></div>
    <div class="card"><h3>Total Donors</h3><p><?php echo $totalDonors; ?></p></div>
    <div class="card"><h3>Total Centers</h3><p><?php echo $totalCenters; ?></p></div>
    <div class="card"><h3>Pending Donations</h3><p><?php echo $pendingDonations; ?></p></div>
    <div class="card"><h3>Total Money Donated</h3><p>₹<?php echo $totalMoney ?: 0; ?></p></div>
</div>

<!-- Shortcut Buttons -->
<div class="shortcuts">
    <a class="shortcut-btn" href="manage_doners.php">Manage Donors</a>
    <a class="shortcut-btn" href="manage_centers.php">Manage Centers</a>
    <a class="shortcut-btn" href="manage_donations.php">Manage Donations</a>
</div>

<!-- Notifications -->
<div class="notifications">
    <h3>Notifications</h3>
    <p>Pending Donations: <?php echo $pendingDonations; ?></p>
</div>

<!-- Recent Donations Table -->
<h2>Recent Donations</h2>
<table>
<tr>
    <th>ID</th>
    <th>Donor</th>
    <th>Type</th>
    <th>Status</th>
    <th>Center</th>
    <th>Date</th>
</tr>
<?php
if ($recentDonations->num_rows > 0) {
    while ($row = $recentDonations->fetch_assoc()) {
        echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['donor_name']}</td>
            <td>{$row['donation_type']}</td>
            <td>{$row['status']}</td>
            <td>{$row['center_name']}</td>
            <td>{$row['created_at']}</td>
        </tr>";
    }
} else {
    echo "<tr><td colspan='6' style='text-align:center;'>No donations found</td></tr>";
}
?>
</table>
</div>
</body>
</html>
