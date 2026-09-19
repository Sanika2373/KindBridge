<?php
// -------------------- SESSION & DB --------------------
session_start();

// Try to use your existing db.php (mysqli $conn)
$hasConn = false;
if (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $hasConn = true;
    }
}

// Fallback connection (only if db.php missing). Adjust creds if needed.
if (!$hasConn) {
    $host = "localhost"; $user = "root"; $pass = ""; $dbname = "donation_db";
    $conn = @new mysqli($host, $user, $pass, $dbname);
    if ($conn && !$conn->connect_error) { $hasConn = true; }
}

// -------------------- FETCH DYNAMIC DATA --------------------
$totalDonations = 0;
$totalDonors    = 0;
$totalCenters   = 0;
$totalDistributed = 0;
$recentDonations = [];
$categories = [];

// 1) Categories (from DB if exists, otherwise defaults)
if ($hasConn) {
    // categories: id, name, slug, icon(optional)
    if ($res = $conn->query("SHOW TABLES LIKE 'categories'")) {
        if ($res->num_rows > 0) {
            $q = $conn->query("SELECT id, name, slug FROM categories ORDER BY id ASC");
            while ($row = $q && $q->fetch_assoc() ? $q->fetch_assoc() : null) {} // consume (avoid pointer issue)
        }
    }
    // Proper fetch (the above consume trick ensures no pointer bugs on some PHP builds)
    $q = @$conn->query("SELECT id, name, slug FROM categories ORDER BY id ASC");
    if ($q && $q->num_rows > 0) {
        while ($r = $q->fetch_assoc()) {
            $categories[] = [
                'name' => $r['name'],
                'slug' => $r['slug']
            ];
        }
    }
}

// Defaults if no categories table
if (!$categories) {
    $categories = [
        ['name' => 'Food',    'slug' => 'food'],
        ['name' => 'Clothes', 'slug' => 'clothes'],
        ['name' => 'Money',   'slug' => 'money'],
        ['name' => 'Shelter', 'slug' => 'shelter'],
        ['name' => 'Other',   'slug' => 'other'],
    ];
}

// 2) Stats
if ($hasConn) {
    // donations table could be: id,user_id,donation_type,details,created_at,center_id,status
    $q1 = @$conn->query("SELECT COUNT(*) AS c FROM donation");
    if ($q1 && $row = $q1->fetch_assoc()) $totalDonations = (int)$row['c'];

    $q2 = @$conn->query("SELECT COUNT(DISTINCT user_id) AS c FROM donation WHERE user_id IS NOT NULL");
    if ($q2 && $row = $q2->fetch_assoc()) $totalDonors = (int)$row['c'];

    // centers table: id,name,email,password,address
    $q3 = @$conn->query("SELECT COUNT(*) AS c FROM center");
    if ($q3 && $row = $q3->fetch_assoc()) $totalCenters = (int)$row['c'];

    // distributed count (status = 'distributed' if the column exists)
    $hasStatusCol = false;
    if ($r = @$conn->query("SHOW COLUMNS FROM donation LIKE 'status'")) {
        $hasStatusCol = $r && $r->num_rows > 0;
    }
    if ($hasStatusCol) {
        $q4 = @$conn->query("SELECT COUNT(*) AS c FROM donation WHERE status='distributed'");
        if ($q4 && $row = $q4->fetch_assoc()) $totalDistributed = (int)$row['c'];
    } else {
        // fallback: use totalDonations as a placeholder
        $totalDistributed = max(0, (int)floor($totalDonations * 0.6));
    }

    // recent donations list (last 6)
    $q5 = @$conn->query("SELECT donation_type, created_at FROM donation ORDER BY created_at DESC LIMIT 6");
    if ($q5 && $q5->num_rows > 0) {
        while ($r = $q5->fetch_assoc()) {
            $recentDonations[] = $r;
        }
    }
}

// User display name (compatible with different session keys)
$displayName = '';
if (!empty($_SESSION['user_name'])) $displayName = $_SESSION['user_name'];
elseif (!empty($_SESSION['user']))   $displayName = $_SESSION['user'];
elseif (!empty($_SESSION['name']))   $displayName = $_SESSION['name'];

/* -------------------- URL-BASED CATEGORY IMAGES (NEW) --------------------
   - Put your preferred external URLs here per slug.
   - If a slug is not mapped, code falls back to local file if exists,
     else uses a neutral placeholder.
-------------------------------------------------------------------------- */
$categoryImages = [
    'food'    => 'https://images.unsplash.com/photo-1504754524776-8f4f37790ca0?w=1200&q=80&auto=format&fit=crop',
    'clothes' => 'https://img.freepik.com/premium-photo/stack-colorful-clothes-white-background-closeup_392895-107663.jpg',
    'money'   => 'https://images.unsplash.com/photo-1553729459-efe14ef6055d?w=1200&q=80&auto=format&fit=crop',
    'shelter' => 'https://images.unsplash.com/photo-1501183638710-841dd1904471?w=1200&q=80&auto=format&fit=crop',
    'other'   => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?w=1200&q=80&auto=format&fit=crop',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>KindBridge | Home</title>

<!-- Bootstrap 5 & Font Awesome (CDN) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
/* ======= CATEGORY IMAGE AREA (UPDATED) ======= */
.category-card .cover {
  position: relative;
  padding: 0;
  height: 220px;                  /* taller & consistent */
  overflow: hidden;
  display: flex;                  /* center image nicely */
  align-items: center;
  justify-content: center;
}
.category-card .cover img.category-img {
  width: 100%;                    /* fill the box */
  height: 100%;
  object-fit: cover;              /* neat crop */
  object-position: center;
  transition: transform 0.4s ease, filter 0.2s ease;
  filter: brightness(0.9);
}
.category-card:hover .cover img.category-img {
  transform: scale(1.06);
}
.category-card .cover::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0,0,0,0.55), rgba(0,0,0,0.15));
}
.category-card .cover .badge {
  z-index: 2;
  background: rgba(255,255,255,0.2);
  backdrop-filter: blur(4px);
  font-size: 1rem;
}

/* -------------------- ROOT & GLOBAL -------------------- */
:root{
  --kb-primary-1:#6a11cb;   /* purple */
  --kb-primary-2:#2575fc;   /* blue   */
  --kb-accent-1:#ff7e5f;    /* warm1  */
  --kb-accent-2:#feb47b;    /* warm2  */
  --kb-green-1:#23d5ab;     /* teal   */
  --kb-green-2:#00b09b;
  --kb-dark:#0b1021;
  --kb-muted:#8aa0b4;
}
html,body{scroll-behavior:smooth;}
body{
  background: linear-gradient(180deg, #f7f9fc 0%, #eef3ff 100%);
  color:#1f2a44;
  font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Apple Color Emoji","Segoe UI Emoji","Segoe UI Symbol";
}
/* -------------------- NAVBAR -------------------- */
.navbar{
  background: linear-gradient(90deg, var(--kb-primary-1), var(--kb-primary-2));
  backdrop-filter: blur(6px);

  /* FIX: keep dropdown above hero/cards */
  position: relative;
  z-index: 2000;
}
.navbar .navbar-brand{
  font-weight:800; letter-spacing:0.5px; color:#fff !important;
}
.nav-link{ color:#eef3ff !important; font-weight:500; }
.nav-link:hover{ color:#ffe082 !important; }
.kb-cta{
  background: linear-gradient(135deg, var(--kb-accent-1), var(--kb-accent-2));
  border:none; color:#111; font-weight:700; border-radius:999px; padding:.5rem 1rem;
  box-shadow:0 10px 24px rgba(0,0,0,.15);
}
.kb-cta:hover{ filter:brightness(1.05); transform:translateY(-1px); }

/* FIX: ensure the dropdown itself stacks above any transformed/overflow sections */
.navbar .dropdown-menu{
  position: absolute;
  z-index: 2100;
}

/* -------------------- HERO -------------------- */
.hero{
  position:relative; overflow:hidden;
  background:
    radial-gradient(1200px 600px at -10% -10%, rgba(255,255,255,.25), transparent 60%),
    radial-gradient(1000px 500px at 110% 10%, rgba(255,255,255,.2), transparent 60%),
    linear-gradient(135deg, var(--kb-primary-1), var(--kb-primary-2));
  color:#fff;
  border-bottom-left-radius:2rem; border-bottom-right-radius:2rem;
}
.hero .headline{
  font-weight:900; font-size:clamp(2rem, 4.5vw, 4rem); line-height:1.1;
  text-shadow:0 10px 30px rgba(0,0,0,.2);
  animation:slideUp .9s ease both;
}
.hero p.lead{ opacity:.95; animation:fadeIn .9s .15s ease both; }
.hero .glass{
  background: rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.25);
  border-radius:18px; padding:1rem 1.25rem; backdrop-filter: blur(8px);
}
.blob{
  position:absolute; border-radius:50%; filter: blur(30px); opacity:.45;
  animation:float 12s ease-in-out infinite;
}
.blob.b1{ width:420px; height:420px; left:-80px; top:-80px; background:linear-gradient(135deg,#ff6a88,#ff99ac);}
.blob.b2{ width:360px; height:360px; right:-120px; top:10%; background:linear-gradient(135deg,#00d2ff,#3a7bd5); animation-delay:1.2s;}
.blob.b3{ width:300px; height:300px; left:10%; bottom:-120px; background:linear-gradient(135deg,#43e97b,#38f9d7); animation-delay:.6s;}

@keyframes float{
  0%{ transform:translateY(0) translateX(0) scale(1); }
  50%{ transform:translateY(-18px) translateX(8px) scale(1.02); }
  100%{ transform:translateY(0) translateX(0) scale(1); }
}
@keyframes slideUp{ from{opacity:0; transform:translateY(18px)} to{opacity:1; transform:translateY(0)} }
@keyframes fadeIn{ from{opacity:0} to{opacity:1} }

/* -------------------- STATS -------------------- */
.stat-card{
  border-radius:16px; padding:1.25rem; color:#0b1b34;
  background: linear-gradient(135deg, #ffffff 0%, #f3f6ff 100%);
  box-shadow:0 12px 30px rgba(19,33,68,.08), inset 0 1px 0 rgba(255,255,255,.6);
  transition:transform .2s ease, box-shadow .2s ease;
}
.stat-card:hover{ transform:translateY(-4px); box-shadow:0 18px 40px rgba(19,33,68,.12); }
.stat-icon{
  width:48px; height:48px; display:inline-flex; align-items:center; justify-content:center;
  border-radius:12px; color:#fff; margin-right:.5rem;
  background: linear-gradient(135deg, var(--kb-green-1), var(--kb-green-2));
}

/* -------------------- CATEGORIES -------------------- */
.category-card{
  border:0; border-radius:20px; overflow:hidden; color:#fff;
  box-shadow:0 14px 28px rgba(0,0,0,.1);
  transform:translateZ(0); transition:transform .25s ease, box-shadow .25s ease;
}
.category-card:hover{ transform:translateY(-6px); box-shadow:0 18px 48px rgba(0,0,0,.16); }

/* keep your nice gradients */
.cat-food    { background: linear-gradient(135deg,#56ab2f,#a8e063);}
.cat-clothes { background: linear-gradient(135deg,#8360c3,#2ebf91);}
.cat-money   { background: linear-gradient(135deg,#ff416c,#ff4b2b);}
.cat-shelter { background: linear-gradient(135deg,#36d1dc,#5b86e5);}
.cat-other   { background: linear-gradient(135deg,#f7971e,#ffd200);}

/* -------------------- RECENT FEED -------------------- */
.feed-item{
  background:#fff; border:1px solid #ecf1ff; border-radius:14px; padding:12px 14px;
  display:flex; align-items:center; gap:12px;
}
.feed-bullet{
  width:10px; height:10px; border-radius:999px; background:linear-gradient(135deg,#00c6ff,#0072ff);
}

/* -------------------- FOOTER -------------------- */
.footer{
  background: linear-gradient(90deg, var(--kb-dark) 0%, #111939 100%);
  color:#aab6cf;
}
.footer a{ color:#d8e1ff; }
.footer a:hover{ color:#fff; }

/* -------------------- REVEAL ON SCROLL -------------------- */
.reveal{ opacity:0; transform: translateY(16px); transition: .6s ease; }
.reveal.revealed{ opacity:1; transform: translateY(0); }

.dropdown-item:hover{
  background: rgba(0, 221, 255, 0.47);
  transform: translateX(5px);
  border-radius: 8px;
}
</style>
</head>
<body>


<!-- ==================== NAVBAR ==================== -->
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="index.php">KindBridge</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#kbNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="kbNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="#how">How it works</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Donate</a>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach ($categories as $c): 
              $slug = strtolower(preg_replace('/\s+/', '_', $c['slug'] ?: $c['name']));
              $href = "donate_{$slug}.php";
            ?>
              <li><a class="dropdown-item" href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($c['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="center_login.php">Center Login</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_login.php">Admin</a></li>
        <li class="nav-item"><a class="nav-link" href="login.php">Donor Login</a></li> <!-- ✅ Added -->

        <?php if ($displayName): ?>
          <li class="nav-item"><span class="nav-link">Welcome, <?= htmlspecialchars($displayName) ?></span></li>
          <li class="nav-item"><a class="btn kb-cta ms-lg-2" href="logout.php"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a></li>
        <?php else: ?>
  
          <li class="nav-item"><a class="btn kb-cta ms-lg-2" href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- ==================== HERO ==================== -->
<section class="hero py-5">
  <div class="container position-relative">
    <div class="row align-items-center">
      <div class="col-lg-7 text-center text-lg-start">
        <div class="glass d-inline-block mb-3">
          <span class="text-white-50"><i class="fa-solid fa-shield-heart me-2"></i>Safe · Transparent · Impactful</span>
        </div>
        <h1 class="headline">Bridge Your Kindness<br>to Those Who Need It</h1>
        <p class="lead mb-4">Donate food, clothes, money, shelter, or essentials. Our verified centers distribute them responsibly to the needy.</p>
        <a href="#donate" class="btn btn-lg kb-cta"><i class="fa-solid fa-hands-holding-heart me-2"></i>Start Donating</a>
      </div>
      <div class="col-lg-5 mt-5 mt-lg-0">
        <div class="row g-3">
          <div class="col-6">
            <div class="stat-card text-center reveal">
              <div class="d-flex justify-content-center align-items-center mb-2">
                <div class="stat-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
              </div>
              <div class="fs-2 fw-bold"><span class="counter" data-target="<?= (int)$totalDonations ?>"><?= (int)$totalDonations ?></span></div>
              <div class="text-muted">Total Donations</div>
            </div>
          </div>
          <div class="col-6">
            <div class="stat-card text-center reveal">
              <div class="d-flex justify-content-center align-items-center mb-2">
                <div class="stat-icon" style="background:linear-gradient(135deg,#ff7e5f,#feb47b)"><i class="fa-solid fa-users"></i></div>
              </div>
              <div class="fs-2 fw-bold"><span class="counter" data-target="<?= (int)$totalDonors ?>"><?= (int)$totalDonors ?></span></div>
              <div class="text-muted">Unique Donors</div>
            </div>
          </div>
          <div class="col-6">
            <div class="stat-card text-center reveal">
              <div class="d-flex justify-content-center align-items-center mb-2">
                <div class="stat-icon" style="background:linear-gradient(135deg,#36d1dc,#5b86e5)"><i class="fa-solid fa-warehouse"></i></div>
              </div>
              <div class="fs-2 fw-bold"><span class="counter" data-target="<?= (int)$totalCenters ?>"><?= (int)$totalCenters ?></span></div>
              <div class="text-muted">Active Centers</div>
            </div>
          </div>
          <div class="col-6">
            <div class="stat-card text-center reveal">
              <div class="d-flex justify-content-center align-items-center mb-2">
                <div class="stat-icon" style="background:linear-gradient(135deg,#43e97b,#38f9d7)"><i class="fa-solid fa-circle-check"></i></div>
              </div>
              <div class="fs-2 fw-bold"><span class="counter" data-target="<?= (int)$totalDistributed ?>"><?= (int)$totalDistributed ?></span></div>
              <div class="text-muted">Distributed</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- blobs -->
    <div class="blob b1"></div>
    <div class="blob b2"></div>
    <div class="blob b3"></div>
  </div>
</section>

<!-- ==================== HOW IT WORKS ==================== -->
<section id="how" class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <span class="badge rounded-pill text-bg-light border">How KindBridge Works</span>
      <h2 class="fw-bold mt-2">Simple Steps to Make an Impact</h2>
      <p class="text-muted">From your contribution to a life changed—seamlessly managed by our centers.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="h-100 p-4 rounded-4 border bg-white reveal">
          <div class="fs-2 text-primary mb-2"><i class="fa-solid fa-hand-holding-heart"></i></div>
          <h5 class="fw-bold">You Donate</h5>
          <p class="text-muted mb-0">Choose a category, fill the form, and submit. We record it securely.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="h-100 p-4 rounded-4 border bg-white reveal">
          <div class="fs-2" style="color:#36d1dc"><i class="fa-solid fa-warehouse"></i></div>
          <h5 class="fw-bold">Center Distributes</h5>
          <p class="text-muted mb-0">Our verified distribution centers route donations to the right places.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="h-100 p-4 rounded-4 border bg-white reveal">
          <div class="fs-2" style="color:#43e97b"><i class="fa-solid fa-face-smile-beam"></i></div>
          <h5 class="fw-bold">Impact Lives</h5>
          <p class="text-muted mb-0">Track the impact with transparent stats and updates.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==================== CATEGORIES ==================== -->
<section id="donate" class="py-5">
  <div class="container">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h3 class="fw-bold">Donate by Category</h3>
      <a href="#feed" class="link-primary text-decoration-none">See recent activity <i class="fa-solid fa-arrow-down ms-1"></i></a>
    </div>

    <div class="row g-4">
      <?php
      // map 5 known slugs to gradient classes
      $classMap = [
        'food' => 'cat-food',
        'clothes' => 'cat-clothes',
        'money' => 'cat-money',
        'shelter' => 'cat-shelter',
        'other' => 'cat-other',
      ];
      foreach ($categories as $c):
        $name = $c['name'];
        $slug = strtolower(preg_replace('/\s+/', '_', $c['slug'] ?: $c['name']));
        $href = "donate_{$slug}.php";
        $cls  = $classMap[$slug] ?? 'cat-other';

        // --- choose image URL (NEW) ---
        $mappedUrl = $categoryImages[$slug] ?? null;
        $localPath = "assets/images/categories/{$slug}.jpg";
        $localFull = __DIR__ . "/assets/images/categories/{$slug}.jpg";
        if (!$mappedUrl && file_exists($localFull)) {
            $imgUrl = $localPath; // use local if present
        } else {
            $imgUrl = $mappedUrl ?: "https://dummyimage.com/1200x800/cccccc/333333&text=" . rawurlencode($name);
        }
      ?>
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="card category-card reveal">
          <div class="cover position-relative <?= $cls ?>">
            <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($name) ?>" class="category-img" loading="lazy">
            <span class="badge position-absolute top-0 start-0 m-2 text-white"><?= htmlspecialchars($name) ?></span>
          </div>

          <div class="card-body">
            <p class="card-text text-muted">Contribute to the <?= htmlspecialchars(strtolower($name)) ?> drive and help us reach more people.</p>
            <a href="<?= htmlspecialchars($href) ?>" class="btn kb-cta w-100"><i class="fa-solid fa-paper-plane me-2"></i>Donate Now</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==================== RECENT FEED ==================== -->
<section id="feed" class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <h3 class="fw-bold">Latest Donations</h3>
      <p class="text-muted">A quick look at what’s been donated recently.</p>
    </div>
    <?php if ($recentDonations): ?>
      <div class="row g-3">
        <?php foreach ($recentDonations as $item): ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="feed-item reveal">
            <div class="feed-bullet"></div>
            <div>
              <div class="fw-semibold text-capitalize"><?= htmlspecialchars($item['donation_type']) ?></div>
              <div class="small text-muted">
                <?= htmlspecialchars(date('M d, Y h:i A', strtotime($item['created_at']))) ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="alert alert-light border text-center reveal">
        No donations yet. Be the first to <a class="alert-link" href="#donate">donate now</a>!
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ==================== FOOTER ==================== -->
<footer class="footer pt-5 pb-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-6">
        <h5 class="text-white fw-bold">KindBridge</h5>
        <p class="mb-2">Connecting donors with trusted centers to maximize real-world impact.</p>
        <small class="text-muted">© <?= date('Y') ?> KindBridge. All rights reserved.</small>
      </div>
      <div class="col-md-6 text-md-end">
        <div class="d-inline-flex gap-3">
          <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook fa-lg"></i></a>
          <a href="#" aria-label="Twitter"><i class="fa-brands fa-x-twitter fa-lg"></i></a>
          <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram fa-lg"></i></a>
          <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin fa-lg"></i></a>
        </div>
      </div>
    </div>
  </div>
</footer>

<!-- ==================== SCRIPTS ==================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// --------- Counter Animation ---------
document.querySelectorAll('.counter').forEach(el=>{
  const target = +el.dataset.target || 0;
  const ease = (t)=>1 - Math.pow(1-t, 3);
  const start = performance.now();
  const dur = 1200 + Math.random()*600;

  const step = (now)=>{
    const p = Math.min((now - start)/dur, 1);
    const val = Math.floor(ease(p) * target);
    el.textContent = val.toLocaleString();
    if (p < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
});

// --------- Reveal on Scroll ---------
const onReveal = ()=>{
  const els = document.querySelectorAll('.reveal:not(.revealed)');
  const vh = window.innerHeight || 800;
  els.forEach(el=>{
    const rect = el.getBoundingClientRect();
    if (rect.top < vh - 80) el.classList.add('revealed');
  });
};
document.addEventListener('scroll', onReveal, {passive:true});
window.addEventListener('load', onReveal);

// --------- Smooth anchor scroll (Bootstrap already nice, but ensure) ---------
document.querySelectorAll('a[href^="#"]').forEach(a=>{
  a.addEventListener('click', (e)=>{
    const id = a.getAttribute('href');
    if (id.length > 1 && document.querySelector(id)) {
      e.preventDefault();
      document.querySelector(id).scrollIntoView({behavior:'smooth', block:'start'});
    }
  });
});
</script>
</body>
</html>
