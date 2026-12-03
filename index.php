<?php include 'db_connect.php';
if (isset($_POST['login'])) {
  $email = $_POST['email'];
  $pass = $_POST['password'];
  $res = $conn->query("SELECT * FROM users WHERE email='$email' AND password='$pass'");
  if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    if ($row['is_verified'] == 0) {
      $_SESSION['verify_email'] = $row['email'];
      $_SESSION['temp_code'] = $row['verification_code'];
      header("Location: verify.php");
      exit();
    }
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['fullname'] = $row['fullname'];
    $_SESSION['role'] = $row['role'];
    $_SESSION['office'] = $row['office'];
    if ($row['role'] == 'admin') header("Location: dashboard_admin.php");
    else header("Location: dashboard_user.php");
    exit();
  } else $error = "Invalid email or password!";
}
?>
<!DOCTYPE html>
<html>

<head>
  <title>CTU Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <div class="container mt-5">
    <div class="row justify-content-center">
      <div class="col-md-5">
        <div class="card shadow p-4">
          <h3 class="text-center text-primary">CTU Daanbantayan</h3>
          <p class="text-center">Document Tracking System</p>
          <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
          <?php if (isset($_GET['verified'])) echo "<div class='alert alert-success'>Account verified! You can login now.</div>"; ?>
          <form method="POST"><label>Email Address</label><input type="email" name="email" class="form-control mb-3" placeholder="example@gmail.com" required>
            <label>Password</label><input type="password" name="password" class="form-control mb-3" required>
            <button name="login" class="btn btn-primary w-100">LOGIN</button>
          </form>
          <p class="text-center mt-3"><a href="register.php">Sign Up</a></p>
        </div>
      </div>
    </div>
  </div>
</body>

</html>