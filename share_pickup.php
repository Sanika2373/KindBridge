<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: donor_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $donation_id = intval($_POST['donation_id']);
    $pickup_address = trim($_POST['pickup_address']);

    if (!empty($pickup_address)) {
        $user_id = $_SESSION['user_id'];

        // Update pickup address for accepted donation
        $stmt = $conn->prepare("UPDATE donation SET pickup_address=?, pickup_shared=1 WHERE id=? AND user_id=? AND status='accepted'");
        $stmt->bind_param("sii", $pickup_address, $donation_id, $user_id);
        $stmt->execute();
        $stmt->close();

        // Notify center
        $centerQ = $conn->query("SELECT center_id FROM donation WHERE id=$donation_id");
        $center = $centerQ->fetch_assoc();
        if ($center) {
            $msg = "📍 Donor shared pickup address for donation ID: $donation_id.";
            $conn->query("INSERT INTO notifications (user_id, message) VALUES (".$center['center_id'].", '".$conn->real_escape_string($msg)."')");
        }
    }
}

header("Location: donor-dashboard.php");
exit;
?>
