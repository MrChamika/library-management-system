<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION['librarian_id']);
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Argon Library System</title>
  <!-- Fonts -->
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />
  <!-- FontAwesome Icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  
  <!-- Custom Argon Theme Styles based on Bootstrap -->
  <style>
    :root {
      --argon-primary: #5e72e4;
      --argon-success: #2dce89;
      --argon-info: #11cdef;
      --argon-warning: #fb6340;
      --argon-danger: #f5365c;
    }
    
    body {
      font-family: 'Open Sans', sans-serif;
      background-color: #f8f9fe;
      color: #525f7f;
      min-height: 100vh;
      overflow-x: hidden;
    }

    /* Background Blue Cover Header */
    .header-bg-cover {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 380px;
      background: linear-gradient(87deg, var(--argon-primary) 0, #825ee4 100%) !important;
      z-index: -1;
    }

    /* Sidebar Styles */
    .sidenav {
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      width: 250px;
      padding: 1.5rem 1rem;
      background-color: #ffffff;
      box-shadow: 0 0 2rem 0 rgba(136, 152, 170, .15);
      z-index: 1030;
      border-radius: 0 1rem 1rem 0;
      transition: all 0.2s ease;
    }

    .sidenav .nav-link {
      display: flex;
      align-items: center;
      padding: 0.75rem 1rem;
      font-size: 0.9rem;
      font-weight: 600;
      color: #525f7f;
      border-radius: 0.375rem;
      margin-bottom: 0.25rem;
      transition: all 0.15s ease;
    }

    .sidenav .nav-link:hover {
      background-color: #f6f9fc;
      color: #32325d;
    }

    .sidenav .nav-link.active {
      background-color: rgba(94, 114, 228, 0.1);
      color: var(--argon-primary);
    }

    .sidenav .nav-link i {
      font-size: 1.1rem;
      width: 1.75rem;
      text-align: center;
      margin-right: 0.75rem;
    }

    /* Main Content Wrapper */
    .main-content {
      margin-left: 250px;
      padding: 2rem;
      transition: all 0.2s ease;
    }

    /* Custom Card Styling */
    .card {
      border: 0;
      box-shadow: 0 0 2rem 0 rgba(136, 152, 170, .15);
      border-radius: 0.75rem;
      margin-bottom: 2rem;
    }

    .card-stats .icon-shape {
      width: 3rem;
      height: 3rem;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      box-shadow: 0 4px 6px rgba(50, 50, 93, .11), 0 1px 3px rgba(0, 0, 0, .08);
    }

    /* Responsive Sidebar Toggle */
    @media (max-width: 991.98px) {
      .sidenav {
        transform: translateX(-100%);
      }
      .sidenav.show {
        transform: translateX(0);
      }
      .main-content {
        margin-left: 0;
        padding: 1rem;
      }
    }
  </style>
</head>
<body>

  <!-- Background Cover -->
  <div class="header-bg-cover"></div>

  <!-- Sidenav -->
  <aside id="sidenav" class="sidenav">
    <div class="d-flex align-items-center justify-content-between mb-4 px-2 pb-3 border-bottom">
      <a class="d-flex align-items-center text-decoration-none" href="index.php">
        <i class="fas fa-book-reader text-primary fs-4 me-2"></i>
        <span class="h5 mb-0 fw-bold text-dark">Argon Library</span>
      </a>
      <button class="btn btn-close d-lg-none" onclick="toggleSidenav()" aria-label="Close"></button>
    </div>

    <ul class="nav flex-column">
      <!-- Public Catalog -->
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="index.php">
          <i class="fas fa-book-open text-primary"></i>
          <span>Book Catalog</span>
        </a>
      </li>

      <?php if ($isLoggedIn): ?>
      <li class="px-3 mt-4 mb-2 text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Librarian Area</li>
      
      <!-- Dashboard -->
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'admin.php') ? 'active' : ''; ?>" href="admin.php">
          <i class="fas fa-chart-pie text-success"></i>
          <span>Dashboard</span>
        </a>
      </li>

      <!-- Manage Books -->
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'books.php') ? 'active' : ''; ?>" href="books.php">
          <i class="fas fa-edit text-warning"></i>
          <span>Manage Books</span>
        </a>
      </li>
      <?php endif; ?>

      <li class="px-3 mt-4 mb-2 text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Session</li>

      <?php if ($isLoggedIn): ?>
      <li class="nav-item">
        <a class="nav-link text-danger" href="logout.php">
          <i class="fas fa-sign-out-alt text-danger"></i>
          <span>Sign Out (<?php echo htmlspecialchars($_SESSION['librarian_name']); ?>)</span>
        </a>
      </li>
      <?php else: ?>
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'login.php') ? 'active' : ''; ?>" href="login.php">
          <i class="fas fa-sign-in-alt text-warning"></i>
          <span>Sign In</span>
        </a>
      </li>
      <?php endif; ?>
    </ul>
  </aside>

  <!-- Main Content -->
  <div class="main-content">
    <!-- Navbar -->
    <nav class="navbar navbar-expand navbar-dark bg-transparent px-0 py-3 mb-4">
      <div class="container-fluid">
        <!-- Breadcrumb / Titles -->
        <div class="d-flex flex-column text-white">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
              <li class="breadcrumb-item"><a href="#" class="text-white opacity-50 text-decoration-none">Pages</a></li>
              <li class="breadcrumb-item active text-white" aria-current="page">
                <?php 
                if ($current_page === 'index.php') echo 'Book Catalog';
                elseif ($current_page === 'admin.php') echo 'Dashboard';
                elseif ($current_page === 'books.php') echo 'Manage Books';
                elseif ($current_page === 'login.php') echo 'Librarian Login';
                else echo 'Library';
                ?>
              </li>
            </ol>
          </nav>
          <h4 class="mb-0 fw-bold capitalize">
            <?php 
            if ($current_page === 'index.php') echo 'Library Catalog';
            elseif ($current_page === 'admin.php') echo 'Dashboard Overview';
            elseif ($current_page === 'books.php') echo 'Inventory Management';
            elseif ($current_page === 'login.php') echo 'Sign In';
            else echo 'Library System';
            ?>
          </h4>
        </div>

        <!-- Right Side Nav Toggle / Status -->
        <div class="ms-auto d-flex align-items-center">
          <button class="btn btn-link text-white d-lg-none me-3" onclick="toggleSidenav()">
            <i class="fas fa-bars fs-4"></i>
          </button>
          
          <?php if ($isLoggedIn): ?>
            <div class="text-white d-flex align-items-center">
              <i class="fas fa-user-circle fs-4 me-2"></i>
              <span class="d-none d-md-inline fw-semibold"><?php echo htmlspecialchars($_SESSION['librarian_name']); ?></span>
            </div>
          <?php else: ?>
            <a href="login.php" class="btn btn-sm btn-white bg-white text-primary fw-bold rounded-pill px-3 py-1.5 shadow-sm">
              <i class="fas fa-user-lock me-1"></i> Librarian Portal
            </a>
          <?php endif; ?>
        </div>
      </div>
    </nav>

    <!-- Main Container -->
    <div class="container-fluid px-0">
