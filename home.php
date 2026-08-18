<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SIPMS - Home</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>
body{
    font-family: Arial, sans-serif;
    margin:0;
    background:#f4f6f9;
}

/* NAVBAR */
.navbar{
    background:#2c3e50;
    padding:15px 60px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    color:white;
}

.navbar a{
    color:white;
    text-decoration:none;
    margin-left:20px;
    font-size:14px;
}

/* HERO */
.hero{
    background:linear-gradient(rgba(44,62,80,0.9), rgba(44,62,80,0.9));
    color:white;
    padding:90px 60px;
    text-align:center;
}

.hero h1{
    font-size:40px;
    margin-bottom:15px;
}

.hero p{
    font-size:16px;
    opacity:0.9;
}

.hero button{
    margin-top:25px;
    padding:12px 25px;
    border:none;
    background:#3498db;
    color:white;
    cursor:pointer;
    border-radius:5px;
}

/* STATS */
.stats{
    display:flex;
    justify-content:center;
    gap:50px;
    padding:40px;
    background:white;
}

.stat-box{
    text-align:center;
}

.stat-box h2{
    color:#2c3e50;
}

/* MODULES */
.modules{
    padding:60px;
    text-align:center;
}

.module-container{
    display:flex;
    justify-content:center;
    gap:30px;
    margin-top:40px;
}

.module-box{
    background:white;
    padding:30px;
    width:260px;
    border-radius:8px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
    transition:0.3s;
}

.module-box:hover{
    transform:translateY(-8px);
}

/* ABOUT */
.about{
    padding:60px;
    text-align:center;
    background:#ecf0f1;
}

/* CTA */
.cta{
    padding:60px;
    text-align:center;
}

.cta button{
    padding:12px 25px;
    margin:10px;
    border:none;
    border-radius:5px;
    cursor:pointer;
}

.login-btn{
    background:#2c3e50;
    color:white;
}

.register-btn{
    background:#e67e22;
    color:white;
}

/* FOOTER */
.footer{
    background:#2c3e50;
    color:white;
    text-align:center;
    padding:20px;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <h2>SIPMS</h2>

    <div>
        <a href="index.php">Login</a>
        <a href="index.php">Register</a>
    </div>
</div>

<!-- HERO -->
<div class="hero">
    <h1>Smart Internship & Placement System</h1>
    <p>Manage internships, placements, and recruitment in one platform.</p>

    <button onclick="goLogin()">Get Started</button>
</div>

<!-- STATS (NEW PROFESSIONAL TOUCH) -->
<div class="stats">
    <div class="stat-box">
        <h2>100+</h2>
        <p>Students</p>
    </div>

    <div class="stat-box">
        <h2>50+</h2>
        <p>Companies</p>
    </div>

    <div class="stat-box">
        <h2>200+</h2>
        <p>Applications</p>
    </div>
</div>

<!-- MODULES -->
<div class="modules">
    <h2>System Modules</h2>

    <div class="module-container">
        <div class="module-box">
            <h3>Student</h3>
            <p>Apply for internships and track your progress.</p>
        </div>

        <div class="module-box">
            <h3>Company</h3>
            <p>Post jobs and manage candidates efficiently.</p>
        </div>

        <div class="module-box">
            <h3>Admin</h3>
            <p>Control and monitor system activities.</p>
        </div>
    </div>
</div>

<!-- ABOUT -->
<div class="about">
    <h2>About SIPMS</h2>
    <p>
        SIPMS is designed to simplify internship and placement workflows 
        with a centralized and efficient management system.
    </p>
</div>

<!-- CTA -->
<div class="cta">
    <h2>Start Using SIPMS Today</h2>
    <button class="login-btn" onclick="goLogin()">Login</button>
    <button class="register-btn" onclick="goRegister()">Register</button>
</div>

<!-- FOOTER -->
<div class="footer">
    <p>© 2026 SIPMS Project</p>
</div>

<script>
function goLogin(){
    window.location.href="index.php";
}

function goRegister(){
    window.location.href="pages/register.php";
}
</script>

</body>
</html>