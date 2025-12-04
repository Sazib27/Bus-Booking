<?php
session_start();
require_once 'includes/db.php';

/* -----------------------------------------------
   AUTO LOGIN USING "REMEMBER ME" COOKIE
------------------------------------------------ */
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {

    $token = $_COOKIE['remember_token'];
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE remember_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_name'] = $row['name'];
        header("Location: index.php");
        exit();
    }
}


/* -----------------------------------------------
   LOGIN SUBMIT
------------------------------------------------ */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input = $_POST['email'];   
    $pass  = $_POST['password'];
    $remember = isset($_POST['remember']);

    $ip = $_SERVER['REMOTE_ADDR'];

    /* ---------------------------
       1️⃣ CHECK LOGIN ATTEMPT LIMIT
    ------------------------------ */
    $stmt = $conn->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE username=?");
    $stmt->bind_param("s", $input);
    $stmt->execute();
    $attemptRes = $stmt->get_result();

    if ($attempt = $attemptRes->fetch_assoc()) {
        
        if ($attempt['attempts'] >= 5) {

            $time_diff = time() - strtotime($attempt['last_attempt']);

            if ($time_diff < 300) { // 5 minutes
                $remaining = 300 - $time_diff;
                $error = "Too many failed attempts. Try again after $remaining seconds.";
                goto END;
            } else {
                // Reset attempts if 5 minutes passed
                $conn->query("UPDATE login_attempts SET attempts=0 WHERE username='$input'");
            }
        }
    }


    /* ---------------------------
       2️⃣ CHECK ADMIN LOGIN
    ------------------------------ */
    $stmt = $conn->prepare("SELECT id, username, password FROM admin_users WHERE username = ?");
    $stmt->bind_param("s", $input);
    $stmt->execute();
    $adminRes = $stmt->get_result();

    if ($admin = $adminRes->fetch_assoc()) {

        if (password_verify($pass, $admin['password'])) {

            // SUCCESS → RESET ATTEMPTS
            $conn->query("DELETE FROM login_attempts WHERE username='$input'");

            // LOGIN LOG
            $conn->query("INSERT INTO login_logs (user_type, username, status, ip_address) 
                VALUES ('admin', '$input', 'success', '$ip')");

            session_regenerate_id(true);
            $_SESSION['admin'] = $admin['username'];

            header("Location: admin/dashboard.php");
            exit();

        } else {
            // FAILED ADMIN LOGIN
            $conn->query("
                INSERT INTO login_attempts (username, attempts) 
                VALUES ('$input', 1)
                ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()
            ");

            $conn->query("INSERT INTO login_logs (user_type, username, status, ip_address) 
                VALUES ('admin', '$input', 'failed', '$ip')");

            $error = "Incorrect admin password.";
            goto END;
        }
    }


    /* ---------------------------
       3️⃣ CHECK USER LOGIN
    ------------------------------ */
    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $input);
    $stmt->execute();
    $userRes = $stmt->get_result();

    if ($user = $userRes->fetch_assoc()) {

        if (password_verify($pass, $user['password'])) {

            // SUCCESS: RESET ATTEMPTS
            $conn->query("DELETE FROM login_attempts WHERE username='$input'");

            // LOGIN LOG
            $conn->query("INSERT INTO login_logs (user_type, username, status, ip_address) 
                VALUES ('user', '$input', 'success', '$ip')");

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            /* ---------------------------
               REMEMBER ME COOKIE
            ------------------------------ */
            if ($remember) {
                $token = bin2hex(random_bytes(16));

                $stmt = $conn->prepare("UPDATE users SET remember_token=? WHERE id=?");
                $stmt->bind_param("si", $token, $user['id']);
                $stmt->execute();

                setcookie("remember_token", $token, time() + (86400 * 30), "/", "", false, true);
            }

            header("Location: index.php");
            exit();

        } else {
            // FAILED USER LOGIN
            $conn->query("
                INSERT INTO login_attempts (username, attempts) 
                VALUES ('$input', 1)
                ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()
            ");

            $conn->query("INSERT INTO login_logs (user_type, username, status, ip_address) 
                VALUES ('user', '$input', 'failed', '$ip')");

            $error = "Incorrect password.";
        }

    } else {
        $error = "No admin or user found.";
    }
}

END:
?>
<!DOCTYPE html>
<html>
<head>
  <title>Login</title>
  <link rel="stylesheet" href="assets/login.css">

  <style>
    .show-pass {
      position: absolute;
      right: 12px;
      top: 38px;
      cursor: pointer;
      font-size: 14px;
    }
  </style>

</head>
<body>

<div class="login-container">

  <form method="post" class="login-card">
  
    <h2>Login</h2>

    <?php if (!empty($error)) { ?>
        <p class="error-msg"><?= $error ?></p>
    <?php } ?>

    <div class="input-group">
      <label>Email / Admin Username</label>
      <input type="text" name="email" required>
    </div>

    <div class="input-group" style="position:relative;">
      <label>Password</label>
      <input type="password" name="password" id="pass" required>
      <span class="show-pass" onclick="togglePass()">👁️</span>
    </div>

    <label><input type="checkbox" name="remember"> Remember me</label>

    <input type="submit" value="Login" class="btn-submit">

    <p class="signup-link">Don’t have an account? <a href="register.php">Sign up</a></p>

  </form>

</div>

<script>
function togglePass() {
    let p = document.getElementById("pass");
    p.type = (p.type === "password") ? "text" : "password";
}
</script>

</body>
</html>
