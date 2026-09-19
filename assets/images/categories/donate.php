<?php
session_start();
include 'db.php';

// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$category = isset($_GET['category']) ? htmlspecialchars($_GET['category']) : 'General';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $item_desc = $_POST['item_desc'];
    $quantity = $_POST['quantity'];
    $pickup = $_POST['pickup'];
    $user_id = $_SESSION['user_id'];

    $sql = "INSERT INTO dfonations (user_id, category, name, email, phone, address, item_desc, quantity, pickup, created_at)
            VALUES ('$user_id', '$category', '$name', '$email', '$phone', '$address', '$item_desc', '$quantity', '$pickup', NOW())";

    if (mysqli_query($conn, $sql)) {
        header("Location: dashboard.php?success=1");
        exit();
    } else {
        $error = "Database Error: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Donate - <?php echo ucfirst($category); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #6a11cb, #2575fc);
    font-family: Arial, sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    color: #fff;
}
.container {
    background: rgba(255,255,255,0.1);
    padding: 25px;
    border-radius: 12px;
    width: 100%;
    max-width: 600px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    animation: fadeIn 1s ease-in-out;
}
h2 {
    text-align: center;
    margin-bottom: 20px;
    font-weight: bold;
}
.form-control {
    background: rgba(255,255,255,0.2);
    color: #fff;
    border: none;
}
.form-control:focus {
    background: rgba(255,255,255,0.3);
    outline: none;
    color: #fff;
}
label {
    font-weight: 500;
}
.btn-submit {
    background: linear-gradient(90deg,#ff6a00,#ee0979);
    color: #fff;
    border: none;
    font-weight: bold;
    padding: 10px;
    transition: 0.3s;
}
.btn-submit:hover {
    background: linear-gradient(90deg,#ee0979,#ff6a00);
    transform: scale(1.05);
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px);}
    to { opacity: 1; transform: translateY(0);}
}
</style>
</head>
<body>

<div class="container">
    <h2>Donate <?php echo ucfirst($category); ?></h2>
    <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Full Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Phone</label>
            <input type="text" name="phone" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Address</label>
            <textarea name="address" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
            <label>Item Description</label>
            <textarea name="item_desc" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
        </div>
        <div class="mb-3">
            <label>Pickup or Drop-off</label><br>
            <input type="radio" name="pickup" value="pickup" required> Pickup
            <input type="radio" name="pickup" value="dropoff" required> Drop-off
        </div>
        <button type="submit" class="btn btn-submit w-100">Donate Now</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
