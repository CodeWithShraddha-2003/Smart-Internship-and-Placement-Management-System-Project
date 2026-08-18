<!DOCTYPE html>
<html>
<head>
    <title>SIPMS Login</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
        }
        .login-box {
            width: 400px;
            margin: 100px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0px 10px 25px rgba(0,0,0,0.2);
        }
        h2 {
            text-align: center;
            color: #2a5298;
        }
        select {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #2a5298;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .title {
            text-align: center;
            color: white;
            font-size: 28px;
            margin-top: 40px;
        }
    </style>
</head>

<body>

<div class="title">
    Smart Internship & Placement System
</div>

<div class="login-box">
    <h2>Login Portal</h2>

    <form action="pages/login.php" method="POST">
        
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="student">👨‍🎓 Student</option>
            <option value="admin">👨‍💼 Admin</option>
            <option value="company">🏢 Company</option>
        </select>

        <input type="email" name="email" placeholder="Enter Email" required>
        <input type="password" name="password" placeholder="Enter Password" required>

        <button type="submit">Login</button>
    </form>
    <p id="registerLink" style="text-align:center;"></p>
</div>

<script>
function updateRegisterLink() {
    var role = document.querySelector("select[name='role']").value;
    var link = document.getElementById("registerLink");

    if(role === "student") {
        link.innerHTML = "New Student? <a href='pages/student_register.php'>Register Here</a>";
    }
    else if(role === "company") {
        link.innerHTML = "New Company? <a href='pages/company_register.php'>Register Here</a>";
    }
    else {
        link.innerHTML = "";
    }
}

document.querySelector("select[name='role']").addEventListener("change", updateRegisterLink);
</script>

</body>
</html>