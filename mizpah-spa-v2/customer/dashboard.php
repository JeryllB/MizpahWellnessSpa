<?php
session_start();
include '../includes/db.php';

if(!isset($_SESSION['user_id'])){
header("Location: ../login.php");
exit;
}

$user_id = $_SESSION['user_id'];
$name    = $_SESSION['name'];

/* PROFILE PIC */
$userQ = mysqli_query($conn,"
SELECT profile_pic
FROM users
WHERE id='$user_id'
LIMIT 1
");

$userRow = mysqli_fetch_assoc($userQ);
$profilePic = $userRow['profile_pic'] ?? '';

if($profilePic == ''){
$profilePic = '../assets/images/default-profile.png';
}else{
$profilePic = '../uploads/profile/' . $profilePic;
}

/* STATS */
$total = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total
FROM bookings
WHERE user_id='$user_id'
"))['total'] ?? 0;

$pending = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total
FROM bookings
WHERE user_id='$user_id' AND status='Pending'
"))['total'] ?? 0;

$approved = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total
FROM bookings
WHERE user_id='$user_id'
AND status IN('Approved','Confirmed')
"))['total'] ?? 0;

$completed = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total
FROM bookings
WHERE user_id='$user_id'
AND status='Completed'
"))['total'] ?? 0;

/* LATEST BOOKINGS */
$bookings = mysqli_query($conn,"
SELECT *
FROM bookings
WHERE user_id='$user_id'
ORDER BY id DESC
LIMIT 5
");

/* NOTIFICATIONS */
$notif = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total
FROM notifications
WHERE user_id='$user_id'
AND is_read=0
"))['total'] ?? 0;
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customer Dashboard</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Poppins,sans-serif;
}

body{
background:
linear-gradient(rgba(0,0,0,.72),rgba(0,0,0,.82)),
url('../assets/images/hero.jpg') center/cover fixed no-repeat;
color:#fff;
min-height:100vh;
}

/* HEADER */
header{
display:flex;
justify-content:space-between;
align-items:center;
padding:14px 8%;
background:rgba(10,10,10,.88);
backdrop-filter:blur(10px);
border-bottom:1px solid rgba(255,255,255,.08);
position:sticky;
top:0;
z-index:99;
}

.logo{
display:flex;
align-items:center;
gap:10px;
font-weight:600;
color:#D6C29C;
}

.logo img{
height:40px;
}

/* NAV */
nav{
display:flex;
gap:18px;
flex-wrap:wrap;
align-items:center;
}

nav a{
color:#fff;
text-decoration:none;
font-size:14px;
opacity:.75;
transition:.2s;
position:relative;
}

nav a:hover,
nav a.active{
opacity:1;
color:#D6C29C;
}

/* PROFILE PIC NAV */
.profile-mini{
width:34px;
height:34px;
border-radius:50%;
object-fit:cover;
border:2px solid #D6C29C;
}

/* RED DOT */
.dot{
position:absolute;
top:-4px;
right:-7px;
width:8px;
height:8px;
background:#ff4d4d;
border-radius:50%;
}

/* CONTENT */
.wrap{
padding:30px 8%;
}

/* HERO */
.hero{
background:rgba(20,20,20,.70);
backdrop-filter:blur(8px);
border:1px solid rgba(255,255,255,.08);
border-radius:18px;
padding:28px;
display:flex;
align-items:center;
gap:18px;
}

.hero-pic{
width:72px;
height:72px;
border-radius:50%;
object-fit:cover;
border:3px solid #D6C29C;
}

.hero h1{
font-size:28px;
color:#D6C29C;
margin-bottom:8px;
}

.hero p{
color:#ddd;
font-size:14px;
}

/* GRID */
.grid{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
gap:16px;
margin-top:22px;
}

.card{
background:rgba(20,20,20,.72);
backdrop-filter:blur(8px);
border:1px solid rgba(255,255,255,.08);
border-radius:16px;
padding:22px;
text-align:center;
transition:.2s;
}

.card:hover{
transform:translateY(-4px);
border-color:#D6C29C;
}

.card h3{
font-size:14px;
color:#aaa;
font-weight:500;
}

.card h2{
font-size:28px;
margin-top:8px;
color:#D6C29C;
}

/* SECTION */
.section-head{
margin-top:35px;
display:flex;
justify-content:space-between;
align-items:center;
gap:15px;
flex-wrap:wrap;
}

.section-head h2{
font-size:20px;
color:#D6C29C;
}

.view-btn{
text-decoration:none;
color:#111;
background:#D6C29C;
padding:10px 14px;
border-radius:10px;
font-size:13px;
font-weight:600;
}

/* BOOKING CARD */
.booking{
margin-top:14px;
background:rgba(20,20,20,.72);
backdrop-filter:blur(8px);
border:1px solid rgba(255,255,255,.08);
border-radius:16px;
padding:18px;
display:flex;
justify-content:space-between;
align-items:center;
gap:15px;
flex-wrap:wrap;
}

.booking:hover{
border-color:#D6C29C;
}

.left b{
font-size:16px;
}

.small{
font-size:13px;
color:#aaa;
margin-top:4px;
display:block;
}

.right{
text-align:right;
}

/* STATUS */
.badge{
padding:6px 12px;
border-radius:50px;
font-size:12px;
font-weight:600;
display:inline-block;
}

.pending{background:#5c4b13;color:#ffd86a;}
.approved{background:#0f5132;color:#74ffb2;}
.completed{background:#1b3e74;color:#8fc1ff;}
.cancelled{background:#5a1d1d;color:#ff9999;}

/* RATE BTN */
.rate-btn{
display:inline-block;
margin-top:10px;
padding:8px 12px;
font-size:12px;
border-radius:10px;
text-decoration:none;
background:#D6C29C;
color:#111;
font-weight:600;
}

/* MOBILE */
@media(max-width:768px){

header{
padding:15px;
flex-direction:column;
gap:12px;
}

nav{
justify-content:center;
}

.wrap{
padding:20px;
}

.hero{
flex-direction:column;
text-align:center;
}

.hero h1{
font-size:22px;
}

.booking{
flex-direction:column;
align-items:flex-start;
}

.right{
text-align:left;
width:100%;
}
}
</style>
</head>
<body>

<header>

<div class="logo">
<img src="../assets/images/logo.png">
<span>Mizpah Wellness Spa</span>
</div>

<nav>
<a href="dashboard.php" class="active">Home</a>
<a href="booking.php">Book</a>
<a href="mybookings.php">My Bookings</a>

<a href="notifications.php">
Notifications
<?php if($notif>0): ?>
<span class="dot"></span>
<?php endif; ?>
</a>

<a href="profile.php">Profile</a>

<a href="profile.php">
<img src="<?= $profilePic ?>" class="profile-mini">
</a>

<a href="logout.php">Logout</a>
</nav>

</header>

<div class="wrap">

<!-- HERO -->
<div class="hero">

<img src="<?= $profilePic ?>" class="hero-pic">

<div>
<h1>Welcome, <?= htmlspecialchars($name) ?></h1>
<p>Manage your bookings, schedules, and therapist ratings.</p>
</div>

</div>