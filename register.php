<?php 
require_once 'includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $pass);

    if ($stmt->execute()) {
        header("Location: login.php?registered=1");
        exit();
    } else {
        $error = "Registration failed or email already taken.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register</title>
  <link rel="stylesheet" href="assets/register.css">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
</head>
<body>
  <div class="register-container">
    <form method="post" class="register-card">
      <h2>Create Account</h2>

      <?php if (!empty($error)) { ?>
        <p class="error-msg"><?php echo $error; ?></p>
      <?php } ?>

      <div class="input-group">
        <label>Name</label>
        <input type="text" name="name" required>
      </div>

      <div class="input-group">
        <label>Email</label>
        <input type="email" name="email" required>
      </div>

      <div class="input-group">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>

      <input type="submit" value="Register" class="btn-submit">

      <p class="login-link">Already have an account? <a href="login.php">Login</a></p>

      <!-- Social Login Section -->
      <div class="social-login">
        <p>Or sign up with</p>
        <div class="social-icons">
          <a href="oauth/google.php" class="google"><i class="fab fa-google"></i></a>
          <a href="oauth/facebook.php" class="facebook"><i class="fab fa-facebook-f"></i></a>
          <a href="oauth/github.php" class="github"><i class="fab fa-github"></i></a>
          <a href="oauth/linkedin.php" class="linkedin"><i class="fab fa-linkedin-in"></i></a>
        </div>
      </div>
    </form>
  </div>
</body>
</html>
