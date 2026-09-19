<?php
session_start();
include("config.php");

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$success = "";
$error = "";

// Handle donation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $centerId       = $_POST['center_id'] ?? '';
    $details        = trim($_POST['details'] ?? '');
    $contact        = trim($_POST['contact'] ?? '');
    $pickupAddress  = trim($_POST['pickup_address'] ?? '');
    $pickupShared   = isset($_POST['pickup_shared']) ? 1 : 0;

    if ($centerId && $details && $contact && $pickupAddress) {
        $stmt = $conn->prepare("INSERT INTO donation 
            (user_id, donation_type, details, contact, created_at, center_id, status, pickup_address, pickup_shared) 
            VALUES (?, 'food', ?, ?, NOW(), ?, 'pending', ?, ?)");
        $stmt->bind_param("issisi", $userId, $details, $contact, $centerId, $pickupAddress, $pickupShared);

        if ($stmt->execute()) {
            $success = "✅ Food donation submitted successfully!";
        } else {
            $error = "❌ Failed to submit food donation.";
        }
        $stmt->close();
    } else {
        $error = "⚠ All fields are required.";
    }
}

// Fetch centers
$centers = [];
$res = $conn->query("SELECT id, name FROM center");
while ($row = $res->fetch_assoc()) {
    $centers[] = $row;
}

// Fetch previous food donations
$foodDonations = [];
$stmt = $conn->prepare("SELECT d.id, d.details, d.created_at, c.name AS center_name, d.status 
                        FROM donation d 
                        JOIN center c ON d.center_id = c.id 
                        WHERE d.user_id = ? AND d.donation_type = 'food' 
                        ORDER BY d.created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $foodDonations[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Donate Food</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Custom CSS (same as clothes donate) -->
  <style>
    /* 🔹 Your CSS kept unchanged */
    body {
        background-color: #f4f6f9;
        font-family: 'Segoe UI', sans-serif;
        margin: 0;
        padding: 0;
    }
    .container {
        max-width: 900px;
        margin: 40px auto;
        padding: 20px;
    }
    .card {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        padding: 30px;
        animation: fadeIn 0.5s ease-in-out;
    }
    .card-title {
        text-align: center;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 20px;
    }
    .form-label { font-weight: 500; color: #34495e; }
    .form-control, .form-select {
        width: 100%; padding: 10px; margin-top: 5px;
        border-radius: 8px; border: 1px solid #ced4da;
        transition: all 0.2s;
    }
    .form-control:focus, .form-select:focus {
        border-color: #198754;
        box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        outline: none;
    }
    .btn-success {
        width: 100%; font-weight: 600; padding: 10px;
        border-radius: 8px; border: none;
        background-color: #198754; color: #fff;
        cursor: pointer; transition: background 0.3s ease-in-out;
    }
    .btn-success:hover { background-color: #157347; }
    .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: 500; }
    .alert-success { background-color: #d1e7dd; color: #0f5132; }
    .alert-danger { background-color: #f8d7da; color: #842029; }
    h4 { margin-top: 30px; text-align: center; font-weight: 600; color: #2c3e50; }
    .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    .table thead { background-color: #2c3e50; color: #fff; }
    .table th, .table td { padding: 12px; text-align: center; border: 1px solid #ddd; }
    .table tbody tr:hover { background-color: #f1f1f1; }
    .badge { padding: 6px 12px; border-radius: 12px; font-size: 0.85rem; color: #fff; }
    .bg-success { background-color: #198754; }
    .bg-warning { background-color: #ffc107; color: #000; }
    .bg-danger { background-color: #dc3545; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
  </style>
</head>
<body>

<div class="container">
  <div class="card">
    <h2 class="card-title">🍲 Donate Food</h2>

    <!-- Success / Error Alerts -->
    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Donation Form -->
    <form method="POST">
      <div class="mb-3">
        <label for="center_id" class="form-label">Select Center</label>
        <select name="center_id" id="center_id" class="form-select" required>
          <option value="">-- Choose Center --</option>
          <?php foreach ($centers as $center): ?>
            <option value="<?= $center['id'] ?>"><?= htmlspecialchars($center['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label for="details" class="form-label">Food Details</label>
        <textarea name="details" id="details" class="form-control" rows="4" placeholder="E.g. Rice (5kg), Vegetables (10kg)" required></textarea>
      </div>

      <div class="mb-3">
        <label for="contact" class="form-label">Contact</label>
        <input type="text" name="contact" id="contact" class="form-control" placeholder="Enter your contact number" required>
      </div>

      <div class="mb-3">
        <label for="pickup_address" class="form-label">Pickup Address</label>
        <input type="text" name="pickup_address" id="pickup_address" class="form-control" placeholder="Enter pickup address" required>
      </div>

      <div class="mb-3">
        <label class="form-label">
          <input type="checkbox" name="pickup_shared" value="1"> Share pickup details
        </label>
      </div>

      <button type="submit" class="btn-success">Donate Food</button>
    </form>

    <!-- Previous Donations Table -->
    <?php if (count($foodDonations)): ?>
      <h4>📝 Your Previous Food Donations</h4>
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Details</th>
            <th>Center</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($foodDonations as $index => $donation): ?>
          <tr>
            <td><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($donation['details']) ?></td>
            <td><?= htmlspecialchars($donation['center_name']) ?></td>
            <td>
              <span class="badge bg-<?= $donation['status'] === 'approved' ? 'success' : ($donation['status'] === 'pending' ? 'warning' : 'danger') ?>">
                <?= ucfirst($donation['status']) ?>
              </span>
            </td>
            <td><?= date("d M Y, H:i", strtotime($donation['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
