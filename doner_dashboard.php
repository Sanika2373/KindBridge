<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ---- Donor Info ----
$userResult = $conn->query("SELECT name, email FROM users WHERE id = $user_id");
$user = $userResult ? $userResult->fetch_assoc() : ["name" => "Donor", "email" => ""];

// ---- Get Most Recent Notification ----
$notifyResult = $conn->query("
    SELECT message, created_at, is_read 
    FROM notifications 
    WHERE user_id = $user_id 
    ORDER BY created_at DESC 
    LIMIT 1
");
$notification = $notifyResult ? $notifyResult->fetch_assoc() : null;

// ---- Donation History ----
$donationResult = $conn->query("
    SELECT d.id, d.donation_type, d.status, d.created_at, d.pickup_address, d.pickup_shared,
           c.name AS center_name
    FROM donation d
    LEFT JOIN center c ON d.center_id = c.id
    WHERE d.user_id = $user_id 
    ORDER BY d.created_at DESC
");
$donations = $donationResult ? $donationResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Donor Dashboard</title>
  <style>
    * { box-sizing: border-box; margin:0; padding:0; }
    body { font-family: 'Segoe UI', sans-serif; background:#f4f6f9; display:flex; min-height:100vh; }

    /* Sidebar */
    .sidebar {
      width: 220px;
      background: linear-gradient(180deg,#00c6ff,#0072ff);
      color:white;
      padding:20px;
      display:flex;
      flex-direction:column;
    }
    .sidebar h2 { margin-bottom:30px; font-size:22px; text-align:center; }
    .sidebar a {
      color:white; text-decoration:none; padding:12px 15px; border-radius:8px;
      margin:5px 0; display:block; transition:0.3s;
    }
    .sidebar a:hover { background:rgba(255,255,255,0.2); transform:translateX(5px); }

    /* Main */
    .main { flex:1; padding:20px; display:flex; flex-direction:column; }

    /* Topbar */
    .topbar {
      background:white; padding:15px 25px; border-radius:12px; 
      box-shadow:0 3px 10px rgba(0,0,0,0.1);
      display:flex; justify-content:space-between; align-items:center;
      margin-bottom:20px;
    }
    .topbar .profile { font-weight:bold; }

    /* Box sections */
    .box {
      background:white;
      padding:20px;
      border-radius:12px;
      box-shadow:0 5px 15px rgba(0,0,0,0.1);
      margin-bottom:20px;
    }
    .box h2 { margin-bottom:15px; font-size:20px; }

    /* Notifications */
    .notifications p, .notifications li { font-size:15px; }
    .notifications small { color:gray; }

    /* Table */
    table { width:100%; border-collapse:collapse; }
    th, td { padding:10px; border-bottom:1px solid #ddd; text-align:left; }
    th { background:#0072ff; color:white; }
    .status-pending { color:orange; font-weight:bold; }
    .status-approved { color:green; font-weight:bold; }
    .status-rejected { color:red; font-weight:bold; }

    input[type="text"] {
      padding:5px;
      width:180px;
      border:1px solid #ccc;
      border-radius:6px;
    }
    button {
      padding:5px 10px;
      background:#0072ff;
      color:white;
      border:none;
      border-radius:6px;
      cursor:pointer;
    }
    button:hover { background:#0056cc; }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <h2>Donor Panel</h2>
  <a href="dashboard.php">🏠 Dashboard</a>
  <a href="dashboard.php#donate">➕ Make Donation</a>
  <a href="logout.php">🚪 Logout</a>
</div>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <div>🌟 Welcome, <?php echo htmlspecialchars($user['name']); ?></div>
    <div class="profile"><?php echo $user['email']; ?></div>
  </div>

  <!-- Notifications -->
  <div class="box notifications">
    <h2>🔔 Your Notifications</h2>
    <?php if ($notification): ?>
      <p>
        <?= htmlspecialchars($notification['message']); ?>
        <small>(<?= date("M d, Y H:i", strtotime($notification['created_at'])); ?>)</small>
      </p>
    <?php else: ?>
      <p>No notifications yet.</p>
    <?php endif; ?>
  </div>

  <!-- Donation History -->
  <div class="box">
    <h2>📜 Donation History</h2>
    <table>
      <tr>
        <th>ID</th>
        <th>Type</th>
        <th>Status</th>
        <th>Date</th>
        <th>Center</th>
        <th>Pickup Location</th>
      </tr>
      <?php if (count($donations) > 0): ?>
        <?php foreach ($donations as $row): ?>
        <tr>
          <td><?= $row['id']; ?></td>
          <td><?= htmlspecialchars($row['donation_type']); ?></td>
          <td>
            <span class="status-<?= strtolower($row['status']); ?>">
              <?= ucfirst($row['status']); ?>
            </span>
          </td>
          <td><?= date("M d, Y", strtotime($row['created_at'])); ?></td>
          <td><?= htmlspecialchars($row['center_name']); ?></td>
          <td id="pickup-cell-<?= $row['id']; ?>">
  <?php if (strtolower($row['status']) === 'approved'): ?>
    <?php if ($row['pickup_shared'] == 1): ?>
      <?= htmlspecialchars($row['pickup_address']); ?>
    <?php else: ?>
      <form onsubmit="sharePickup(event, <?= $row['id']; ?>)">
        <input type="text" id="pickup-input-<?= $row['id']; ?>" placeholder="Enter pickup location" required>
        <button type="submit">Share</button>
      </form>
    <?php endif; ?>
  <?php else: ?>
    Not available
  <?php endif; ?>
</td>

        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="6">No donations yet.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</div>
<script>
function sharePickup(event, donationId) {
    event.preventDefault();
    const input = document.getElementById("pickup-input-" + donationId);
    const address = input.value.trim();

    if (!address) return;

    fetch("update_pickup.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "donation_id=" + donationId + "&pickup_address=" + encodeURIComponent(address)
    })
    .then(res => res.text())
    .then(response => {
        // Replace the form with the entered address
        document.getElementById("pickup-cell-" + donationId).innerHTML = address;
    })
    .catch(err => {
        console.error("Error:", err);
    });
}
</script>

</body>
</html>
