<?php
// Start session and DB connection
session_start();
$conn = new mysqli("localhost", "root", "", "donation_db");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch blogs
$sql = "SELECT id, title, content, image, created_at FROM blogs ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KindBridge | Blogs</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Reset */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }

        body {
            background: linear-gradient(135deg, #f6f8fc, #e3f2fd);
            color: #333;
            padding: 0;
        }

        header {
            background: linear-gradient(90deg, #6a11cb, #2575fc);
            color: #fff;
            text-align: center;
            padding: 20px 0;
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 15px;
        }

        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .blog-card {
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }

        .blog-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.15);
        }

        .blog-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .blog-content {
            padding: 20px;
        }

        .blog-content h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #2575fc;
        }

        .blog-content p {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .read-more {
            display: inline-block;
            padding: 10px 18px;
            background: linear-gradient(90deg, #6a11cb, #2575fc);
            color: #fff;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .read-more:hover {
            background: linear-gradient(90deg, #2575fc, #6a11cb);
        }

        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(30px);}
            to {opacity: 1; transform: translateY(0);}
        }

        .blog-card {
            animation: fadeIn 0.8s ease forwards;
        }
    </style>
</head>
<body>
<header>
    KindBridge Blog
</header>

<div class="container">
    <h2 style="text-align:center; margin-bottom:20px; font-size:28px;">Latest Stories & Updates</h2>
    <div class="blog-grid">
        <?php
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $shortDesc = substr(strip_tags($row['content']), 0, 100) . '...';
                $img = !empty($row['image']) ? "assets/images/blogs/".$row['image'] : "assets/images/blogs/default.jpg";
                echo '
                <div class="blog-card">
                    <img src="'.$img.'" alt="'.$row['title'].'">
                    <div class="blog-content">
                        <h3>'.$row['title'].'</h3>
                        <p>'.$shortDesc.'</p>
                        <a class="read-more" href="blog-details.php?id='.$row['id'].'">Read More</a>
                    </div>
                </div>';
            }
        } else {
            // Static fallback if no blogs exist
            for($i=1;$i<=3;$i++){
                echo '
                <div class="blog-card">
                    <img src="assets/images/blogs/sample'.$i.'.jpg" alt="Sample Blog">
                    <div class="blog-content">
                        <h3>Sample Blog Title '.$i.'</h3>
                        <p>This is a sample blog post description. Add real stories from your database.</p>
                        <a class="read-more" href="#">Read More</a>
                    </div>
                </div>';
            }
        }
        ?>
    </div>
</div>

</body>
</html>
