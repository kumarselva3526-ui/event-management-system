<?php
session_start();
include "config.php";

$error   = "";
$success = "";
$show    = isset($_GET["register"]) ? "register" : "login";

// LOGIN
if(isset($_POST['login'])){
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);

    if(empty($username) || empty($password)){
        $error = "All fields are required!";
    } else {
        $query = mysqli_query($conn,"SELECT * FROM users WHERE username='$username' LIMIT 1");
        if(mysqli_num_rows($query) == 1){
            $row = mysqli_fetch_assoc($query);
            if($password == $row['password']){
                $_SESSION['user_id']  = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role']     = $row['role'];
                if($row['role'] == "admin") header("Location: admin_dashboard.php");
                else header("Location: student_dashboard.php");
                exit();
            } else { $error = "Invalid Password!"; }
        } else { $error = "User not found!"; }
    }
    $show = "login";
}

// REGISTER
if(isset($_POST['register'])){
    $username = mysqli_real_escape_string($conn, trim($_POST['reg_username']));
    $password = trim($_POST['reg_password']);
    $confirm  = trim($_POST['reg_confirm']);
    $rollno   = mysqli_real_escape_string($conn, trim($_POST['reg_rollno']));

    if(empty($username) || empty($password) || empty($confirm) || empty($rollno)){
        $error = "All fields are required!";
        $show  = "register";
    } elseif(strlen($username) < 3){
        $error = "Username must be at least 3 characters!";
        $show  = "register";
    } elseif($password !== $confirm){
        $error = "Passwords do not match!";
        $show  = "register";
    } else {
        // Check duplicate username
        $chk = mysqli_query($conn,"SELECT id FROM users WHERE username='$username' LIMIT 1");
        if(mysqli_num_rows($chk) > 0){
            $error = "Username already taken!";
            $show  = "register";
        } else {
            // Check duplicate roll number
            $chkR = mysqli_query($conn,"SELECT id FROM users WHERE roll_number='$rollno' LIMIT 1");
            if(mysqli_num_rows($chkR) > 0){
                $error = "Roll number already registered!";
                $show  = "register";
            } else {
                mysqli_query($conn,"INSERT INTO users (username, password, role, roll_number) VALUES ('$username','$password','student','$rollno')");
                $success = "Registered successfully! Please login.";
                $show    = "login";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $show==='register' ? 'Register' : 'Login'; ?> — College Event Management</title>
<style>
.tab-wrap { display:flex; background:#f1f5f9; border-radius:10px; padding:4px; margin-bottom:24px; }
.tab-btn  { flex:1; padding:9px; text-align:center; border-radius:8px; cursor:pointer; font-size:13px; font-weight:600; border:none; background:none; font-family:inherit; color:#6b7280; transition:all 0.2s; }
.tab-btn.active { background:#fff; color:#4f46e5; box-shadow:0 1px 4px rgba(0,0,0,0.1); }
</style>
</head>
<body class="login-page">
<div class="login-box">

  <div class="login-header">
    <div class="login-icon">🎓</div>
    <h2>College Event Management</h2>
    <p><?php echo $show==='register' ? 'Create New Account' : 'Admin / Student Login'; ?></p>
  </div>

  <!-- Tab Switch -->
  <div class="tab-wrap">
    <button class="tab-btn <?php echo $show==='login'?'active':''; ?>" onclick="switchTab('login')">Login</button>
    <button class="tab-btn <?php echo $show==='register'?'active':''; ?>" onclick="switchTab('register')">Register</button>
  </div>

  <?php if(!empty($error)): ?>
  <div class="error-msg" style="margin-bottom:14px;">⚠ <?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>
  <?php if(!empty($success)): ?>
  <div style="background:#d1fae5;border:1px solid #a7f3d0;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:13px;color:#065f46;">
    ✅ <?php echo htmlspecialchars($success); ?>
  </div>
  <?php endif; ?>

  <!-- LOGIN FORM -->
  <div id="form-login" style="display:<?php echo $show==='login'?'block':'none'; ?>;">
    <form method="post">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter your username" required
               value="<?php echo isset($_POST['username'])?htmlspecialchars($_POST['username']):''; ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" id="pass" name="password" placeholder="••••••••" required>
      </div>
      <br>
      <div class="show-pass">
        <input type="checkbox" id="sc" onclick="togglePass()">
        <label for="sc">Show Password</label>
      </div>
      <button type="submit" name="login" class="btn-login">Login</button>
    </form>
  </div>

  <!-- REGISTER FORM -->
  <div id="form-register" style="display:<?php echo $show==='register'?'block':'none'; ?>;">
    <form method="post">
      <div class="form-group">
        <label>Roll Number</label>
        <input type="text" name="reg_rollno" placeholder="e.g. 21CS001" required>
      </div>
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="reg_username" placeholder="Choose a username" required minlength="3">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" id="reg_pass" name="reg_password" placeholder="Min 4 characters" required>
      </div>
      <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" name="reg_confirm" placeholder="Repeat password" required>
      </div>
      <br>
      <div class="show-pass">
        <input type="checkbox" onclick="toggleRegPass()">
        <label>Show Password</label>
      </div>
      <button type="submit" name="register" class="btn-login">Register</button>
    </form>
  </div>

  <div class="login-footer">Event Management System © 2026</div>
</div>

<script>
function switchTab(tab){
    document.getElementById('form-login').style.display    = tab==='login'    ? 'block' : 'none';
    document.getElementById('form-register').style.display = tab==='register' ? 'block' : 'none';
    document.querySelectorAll('.tab-btn').forEach(function(b,i){
        b.classList.toggle('active', (i===0 && tab==='login') || (i===1 && tab==='register'));
    });
}
function togglePass(){ var x=document.getElementById("pass"); x.type=(x.type==="password")?"text":"password"; }
function toggleRegPass(){ var x=document.getElementById("reg_pass"); x.type=(x.type==="password")?"text":"password"; }
</script>
</body>
</html>