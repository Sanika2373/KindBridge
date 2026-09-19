<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Not logged in");
}

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['donation_id'], $_POST['pickup_address'])) {
    $donationId = intval($_POST['donation_id']);
    $pickupAddress = trim($_POST['pickup_address']);
    $userId = $_SESSION['user_id'];

    if ($pickupAddress !== "") {
        $stmt = $conn->prepare("UPDATE donation 
                                SET pickup_address = ?, pickup_shared = 1 
                                WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $pickupAddress, $donationId, $userId);

        if ($stmt->execute()) {
            echo "success";
        } else {
            echo "error";
        }
        $stmt->close();
    } else {
        echo "empty";
    }
} else {
    echo "invalid";
}
