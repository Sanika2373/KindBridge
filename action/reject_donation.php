<?php
session_start();
include("../config.php");

if (!isset($_SESSION['center_id'])) {
    header("Location: ../center-login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['donation_id'])) {
    $donationId = intval($_POST['donation_id']);
    $centerId = $_SESSION['center_id'];

    // ✅ First update donation status
    $stmt = $conn->prepare("UPDATE donation SET status='rejected' WHERE id=? AND center_id=?");
    $stmt->bind_param("ii", $donationId, $centerId);

    if ($stmt->execute()) {
        // ✅ Find the donor (user_id)
        $donation = $conn->query("SELECT user_id FROM donation WHERE id=$donationId")->fetch_assoc();
        $userId = $donation['user_id'];

        // ✅ Insert notification
        $msg = "Your donation #$donationId has been REJECTED by the center.";
        $notify = $conn->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $notify->bind_param("is", $userId, $msg);
        $notify->execute();

        $_SESSION['success'] = "Donation rejected successfully.";
    } else {
        $_SESSION['error'] = "Error rejecting donation.";
    }
}
header("Location: ../center-dashboard.php");
exit;
