<?php
include 'config.php';
session_start();

if (!isset($_SESSION['center_id'])) {
    header("Location: center_login.php");
    exit;
}
$center_id = $_SESSION['center_id'];

// ---- Handle donation actions ----
if (isset($_POST['action'], $_POST['donation_id'])) {
    $id = intval($_POST['donation_id']);
    $action = $_POST['action'];

    // Get donor ID for notification
    $donorQ = $conn->query("SELECT user_id FROM donation WHERE id=$id AND center_id=$center_id");
    $donor = $donorQ->fetch_assoc();
    $userId = $donor['user_id'] ?? null;

    if ($action == "accept") {
        $conn->query("UPDATE donation SET status='approved' WHERE id=$id AND center_id=$center_id");
        if ($userId) {
            $msg = "✅ Your donation (ID: $id) was approved. Kindly provide your pickup location if it was not included in the donation form. Our volunteer will arrange to collect your donation shortly.";
            $conn->query("INSERT INTO notifications (user_id, message) VALUES ($userId, '".$conn->real_escape_string($msg)."')");
        }
    } elseif ($action == "reject") {
        $conn->query("UPDATE donation SET status='rejected' WHERE id=$id AND center_id=$center_id");
        if ($userId) {
            $msg = "❌ Your donation (ID: $id) was rejected by the center.";
            $conn->query("INSERT INTO notifications (user_id, message) VALUES ($userId, '".$conn->real_escape_string($msg)."')");
        }
    }
    header("Location: center-dashboard.php");
    exit;
}

// ---- Stats ----
$donorResult = $conn->query("
    SELECT COUNT(DISTINCT d.user_id) AS total_donors
    FROM donation d
    WHERE d.center_id = $center_id
");
$donors = $donorResult->fetch_assoc()['total_donors'] ?? 0;

$donationResult = $conn->query("
    SELECT COUNT(*) AS total_donations
    FROM donation d
    WHERE d.center_id = $center_id
");
$donations = $donationResult->fetch_assoc()['total_donations'] ?? 0;

// ---- Recent Donors ----
$recentResult = $conn->query("
    SELECT u.name, d.donation_type, d.created_at
    FROM donation d
    JOIN users u ON d.user_id = u.id
    WHERE d.center_id = $center_id
    ORDER BY d.created_at DESC
    LIMIT 5
");
$recentDonors = $recentResult ? $recentResult->fetch_all(MYSQLI_ASSOC) : [];

// ---- Pending Donations ----
$pendingResult = $conn->query("
    SELECT d.id, u.name, d.donation_type, d.created_at
    FROM donation d
    JOIN users u ON d.user_id = u.id
    WHERE d.center_id = $center_id AND d.status='pending'
    ORDER BY d.created_at DESC
");
$pendingDonations = $pendingResult ? $pendingResult->fetch_all(MYSQLI_ASSOC) : [];

// ---- Approved Donations (with pickup details) ----
$approvedResult = $conn->query("
    SELECT d.id, u.name, d.donation_type, d.created_at, d.pickup_address, d.pickup_shared
    FROM donation d
    JOIN users u ON d.user_id = u.id
    WHERE d.center_id = $center_id AND d.status='approved'
    ORDER BY d.created_at DESC
");
$approvedDonations = $approvedResult ? $approvedResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Center Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    * { box-sizing: border-box; margin:0; padding:0; }
    body { font-family: 'Segoe UI', sans-serif; background:#f4f6f9; display:flex; min-height:100vh; }

    /* Sidebar */
    .sidebar { width: 220px; background: linear-gradient(180deg,#4facfe,#00f2fe); color:white; padding:20px; display:flex; flex-direction:column; }
    .sidebar h2 { margin-bottom:30px; font-size:22px; text-align:center; }
    .sidebar a { color:white; text-decoration:none; padding:12px 15px; border-radius:8px; margin:5px 0; display:block; transition:0.3s; }
    .sidebar a:hover { background:rgba(255,255,255,0.2); transform:translateX(5px); }

    /* Main */
    .main { flex:1; padding:20px; display:flex; flex-direction:column; }

    /* Topbar */
    .topbar { background:white; padding:15px 25px; border-radius:12px; box-shadow:0 3px 10px rgba(0,0,0,0.1); display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
    .topbar .profile { font-weight:bold; }

    /* Cards */
    .cards { display:grid; grid-template-columns: repeat(auto-fit, minmax(250px,1fr)); gap:20px; margin-bottom:30px; }
    .card { background:white; border-radius:16px; padding:20px; box-shadow:0 5px 15px rgba(0,0,0,0.1); display:flex; flex-direction:column; align-items:center; animation: fadeInUp 1s ease; }
    canvas { width:140px !important; height:140px !important; }

    /* Sections */
    .box { background:white; padding:20px; border-radius:16px; box-shadow:0 5px 15px rgba(0,0,0,0.1); margin-bottom:20px; }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:10px; border-bottom:1px solid #ddd; text-align:left; }
    th { background:#4facfe; color:white; }
    .btn { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; color:white; }
    .accept { background:#28a745; }
    .reject { background:#dc3545; }

    @keyframes fadeInUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <h2>Center Panel</h2>
  <a href="dashboard.php">🏠 Dashboard</a>
  <a href="#">👥 Donors</a>
  <a href="#">🎁 Donations</a>
  <a href="#">📊 Reports</a>
  <a href="#">⚙ Settings</a>
</div>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <div>🌟 Welcome Center Dashboard</div>
    <div class="profile">Logged in: Center #<?php echo $center_id; ?> | <a href="center-login.php">Logout</a></div>
  </div>

  <!-- Stats -->
  <div class="cards">
    <div class="card"><canvas id="donorsChart"></canvas><h3><?php echo $donors; ?> Donors</h3></div>
    <div class="card"><canvas id="donationsChart"></canvas><h3><?php echo $donations; ?> Donations</h3></div>
    <div class="card"><canvas id="pendingChart"></canvas><h3><?php echo count($pendingDonations); ?> Pending</h3></div>
  </div>

  <!-- Pending Donations -->
  <div class="box">
    <h3>⚠ Pending Donations</h3>
    <table>
      <tr><th>ID</th><th>Donor</th><th>Type</th><th>Date</th><th>Action</th></tr>
      <?php if (count($pendingDonations) > 0): ?>
        <?php foreach($pendingDonations as $row): ?>
        <tr>
          <td><?= $row['id']; ?></td>
          <td><?= htmlspecialchars($row['name']); ?></td>
          <td><?= htmlspecialchars($row['donation_type']); ?></td>
          <td><?= date("M d, Y", strtotime($row['created_at'])); ?></td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="donation_id" value="<?= $row['id']; ?>">
              <button type="submit" name="action" value="accept" class="btn accept">Accept</button>
            </form>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="donation_id" value="<?= $row['id']; ?>">
              <button type="submit" name="action" value="reject" class="btn reject">Reject</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="5">No pending donations</td></tr>
      <?php endif; ?>
    </table>
  </div>

  <!-- Approved Donations with Pickup -->
  <div class="box">
    <h3>✅ Approved Donations (Pickup Details)</h3>
    <table>
      <tr><th>ID</th><th>Donor</th><th>Type</th><th>Date</th><th>Pickup Address</th></tr>
      <?php if (count($approvedDonations) > 0): ?>
        <?php foreach($approvedDonations as $row): ?>
        <tr>
          <td><?= $row['id']; ?></td>
          <td><?= htmlspecialchars($row['name']); ?></td>
          <td><?= htmlspecialchars($row['donation_type']); ?></td>
          <td><?= date("M d, Y", strtotime($row['created_at'])); ?></td>
          <td>
            <?php if ($row['pickup_shared'] == 1): ?>
              <?= htmlspecialchars($row['pickup_address']); ?>
            <?php else: ?>
              Not shared yet
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="5">No approved donations yet</td></tr>
      <?php endif; ?>
    </table>
  </div>

  <!-- Recent Donors -->
  <div class="box">
    <h3>📌 Recent Donors</h3>
    <ul>
      <?php foreach($recentDonors as $row): ?>
        <li><b><?= htmlspecialchars($row['name']); ?></b> donated 
          <span><?= htmlspecialchars($row['donation_type']); ?></span> 
          on <?= date("M d, Y", strtotime($row['created_at'])); ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<script>
function ringChart(ctx, value, label, color) {
  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: [label,''],
      datasets: [{ data: [value, Math.max(10-value,0)], backgroundColor: [color, '#f1f1f1'], borderWidth:0 }]
    },
    options: { cutout:'70%', plugins:{legend:{display:false}} }
  });
}
ringChart(document.getElementById('donorsChart'), <?php echo $donors; ?>, 'Donors','#36a2eb');
ringChart(document.getElementById('donationsChart'), <?php echo $donations; ?>, 'Donations','#ff6384');
ringChart(document.getElementById('pendingChart'), <?php echo count($pendingDonations); ?>, 'Pending','#ffce56');
</script>
</body>
</html>
