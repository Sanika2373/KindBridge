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

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $centerId      = $_POST['center_id'] ?? '';
    $details       = trim($_POST['details'] ?? '');
    $contact       = trim($_POST['contact'] ?? '');
    $pickupAddress = trim($_POST['pickup_address'] ?? '');
    $pickupShared  = isset($_POST['pickup_shared']) ? 1 : 0;

    if ($centerId && $details && $contact && $pickupAddress) {
        $stmt = $conn->prepare("INSERT INTO donation 
            (user_id, donation_type, details, contact, created_at, center_id, status, pickup_address, pickup_shared) 
            VALUES (?, 'shelter', ?, ?, NOW(), ?, 'pending', ?, ?)");
        $stmt->bind_param("issisi", $userId, $details, $contact, $centerId, $pickupAddress, $pickupShared);

        if ($stmt->execute()) {
            $success = "✅ Shelter donation submitted successfully!";
        } else {
            $error = "❌ Failed to submit shelter donation.";
        }
        $stmt->close();
    } else {
        $error = "⚠ All fields are required.";
    }
}

// Load centers
$centers = [];
$res = $conn->query("SELECT id, name FROM center");
while ($row = $res->fetch_assoc()) {
    $centers[] = $row;
}

// Load user shelter donations
$donations = [];
$stmt = $conn->prepare("SELECT d.details, d.created_at, c.name AS center_name, d.status 
                        FROM donation d 
                        JOIN center c ON d.center_id = c.id 
                        WHERE d.user_id = ? AND d.donation_type = 'shelter'
                        ORDER BY d.created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $donations[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Donate Shelter</title>
  <style>
    body{background:#f4f6f9;font-family:Segoe UI;margin:0;padding:0;}
    .container{max-width:900px;margin:40px auto;padding:20px;}
    .card{background:#fff;border-radius:15px;box-shadow:0 8px 25px rgba(0,0,0,.1);padding:30px;}
    .card-title{text-align:center;font-weight:600;color:#2c3e50;margin-bottom:20px;}
    .form-label{font-weight:500;color:#34495e;}
    .form-control,.form-select{width:100%;padding:10px;margin-top:5px;border-radius:8px;border:1px solid #ced4da;}
    .btn-success{width:100%;padding:10px;border-radius:8px;border:none;background:#198754;color:#fff;font-weight:600;}
    .btn-success:hover{background:#157347;}
    .alert{padding:12px;border-radius:8px;margin-bottom:15px;font-weight:500;}
    .alert-success{background:#d1e7dd;color:#0f5132;}
    .alert-danger{background:#f8d7da;color:#842029;}
    .table{width:100%;border-collapse:collapse;margin-top:15px;}
    .table thead{background:#2c3e50;color:#fff;}
    .table th,.table td{padding:12px;text-align:center;border:1px solid #ddd;}
    .badge{padding:6px 12px;border-radius:12px;font-size:.85rem;color:#fff;}
    .bg-success{background:#198754}.bg-warning{background:#ffc107;color:#000}.bg-danger{background:#dc3545}
  </style>
</head>
<body>
<div class="container">
  <div class="card">
    <h2 class="card-title">🏠 Donate Shelter</h2>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <form method="POST">
      <label class="form-label">Select Center</label>
      <select name="center_id" class="form-select" required>
        <option value="">-- Choose Center --</option>
        <?php foreach ($centers as $c): ?>
          <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
        <?php endforeach; ?>
      </select>

      <label class="form-label">Shelter Details</label>
      <textarea name="details" class="form-control" required></textarea>

      <label class="form-label">Contact</label>
      <input type="text" name="contact" class="form-control" required>

      <label class="form-label">Pickup Address</label>
      <input type="text" name="pickup_address" class="form-control" required>

      <label><input type="checkbox" name="pickup_shared" value="1"> Share pickup details</label>

      <button type="submit" class="btn-success">Donate Shelter</button>
    </form>

    <?php if ($donations): ?>
    <h4>📝 Previous Shelter Donations</h4>
    <table class="table">
      <thead><tr><th>#</th><th>Details</th><th>Center</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($donations as $i => $d): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= htmlspecialchars($d['details']) ?></td>
          <td><?= htmlspecialchars($d['center_name']) ?></td>
          <td>
            <span class="badge bg-<?= $d['status']=='approved'?'success':($d['status']=='pending'?'warning':'danger') ?>">
              <?= ucfirst($d['status']) ?>
            </span>
          </td>
          <td><?= date("d M Y, H:i", strtotime($d['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
