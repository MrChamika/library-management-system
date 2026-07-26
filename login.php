<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['librarian_id'])) {
    header("Location: admin.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM librarians WHERE username = :username");
            $stmt->execute(['username' => $username]);
            $librarian = $stmt->fetch();

            if ($librarian && password_verify($password, $librarian['password'])) {
                $_SESSION['librarian_id'] = $librarian['id'];
                $_SESSION['librarian_username'] = $librarian['username'];
                $_SESSION['librarian_name'] = $librarian['fullname'];
                
                header("Location: admin.php");
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error occurred: ' . htmlspecialchars($e->getMessage());
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Librarian Sign In - Argon Library</title>
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      font-family: 'Open Sans', sans-serif;
      background-color: #f8f9fe;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .header-bg-cover {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 400px;
      background: linear-gradient(87deg, #5e72e4 0, #825ee4 100%) !important;
      z-index: -1;
    }
    .login-card {
      border: 0;
      box-shadow: 0 15px 35px rgba(50, 50, 93, .1), 0 5px 15px rgba(0, 0, 0, .07);
      border-radius: 1rem;
      width: 100%;
      max-width: 420px;
      background-color: #ffffff;
      padding: 2.5rem;
      z-index: 10;
    }
  </style>
</head>
<body>
  <div class="header-bg-cover"></div>
  
  <div class="login-card shadow-lg">
    <div class="text-center mb-4">
      <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle mb-3" style="width: 3rem; height: 3rem;">
        <i class="fas fa-user-lock fs-4 text-primary"></i>
      </div>
      <h3 class="fw-extrabold text-dark mb-1">Sign in to Argon Library</h3>
      <p class="text-muted small">Access the Librarian Admin Portal</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger d-flex align-items-center" role="alert">
        <i class="fas fa-times-circle me-2"></i>
        <div><?php echo htmlspecialchars($error); ?></div>
      </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
      <div class="mb-3">
        <label for="username" class="form-label small fw-bold text-uppercase text-secondary">Username</label>
        <div class="input-group">
          <span class="input-group-text bg-white border-end-0 text-muted">
            <i class="fas fa-user"></i>
          </span>
          <input id="username" name="username" type="text" required class="form-control border-start-0 ps-0" placeholder="e.g. admin" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
        </div>
      </div>
      
      <div class="mb-4">
        <label for="password" class="form-label small fw-bold text-uppercase text-secondary">Password</label>
        <div class="input-group">
          <span class="input-group-text bg-white border-end-0 text-muted">
            <i class="fas fa-lock"></i>
          </span>
          <input id="password" name="password" type="password" required class="form-control border-start-0 ps-0" placeholder="Password">
        </div>
      </div>

      <div class="d-grid mb-3">
        <button type="submit" class="btn btn-primary py-2.5 fw-bold shadow-sm">
          Sign In
        </button>
      </div>

      <div class="text-center">
        <a href="index.php" class="text-decoration-none small fw-bold text-primary">
          <i class="fas fa-arrow-left me-1"></i> Back to Public Catalog
        </a>
      </div>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
