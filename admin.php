<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['librarian_id'])) 
  {
    header("Location: login.php");
    exit;
}

$success_msg = '';
$error_msg = '';

// Handle reservation status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') 
  {
    $reservation_id = intval($_POST['reservation_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');

    if ($reservation_id > 0 && in_array($new_status, ['Approved', 'Returned', 'Cancelled', 'Pending'])) 
      {
        try {
            // Get current reservation details to manage inventory changes
            $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = :id");
            $stmt->execute(['id' => $reservation_id]);
            $res = $stmt->fetch();

            if ($res)
               {
                $old_status = $res['status'];
                $book_id = $res['book_id'];

                if ($old_status !== $new_status) 
                  {
                    $pdo->beginTransaction();

                    // Update status
                    $stmt = $pdo->prepare("UPDATE reservations SET status = :status WHERE id = :id");
                    $stmt->execute(['status' => $new_status, 'id' => $reservation_id]);

                    // If transitioning to Returned or Cancelled from Pending/Approved, return book copy to stock
                    if (($new_status === 'Returned' || $new_status === 'Cancelled') && ($old_status === 'Pending' || $old_status === 'Approved')) {
                        $stmt = $pdo->prepare("UPDATE books SET copies_available = copies_available + 1 WHERE id = :id");
                        $stmt->execute(['id' => $book_id]);
                    }
                    // If moving back to Pending/Approved from Returned/Cancelled, check stock and decrement
                    elseif (($new_status === 'Pending' || $new_status === 'Approved') && ($old_status === 'Returned' || $old_status === 'Cancelled')) {
                        // Check if book has copies available
                        $stmt = $pdo->prepare("SELECT copies_available FROM books WHERE id = :id");
                        $stmt->execute(['id' => $book_id]);
                        $book = $stmt->fetch();

                        if ($book && $book['copies_available'] > 0) {
                            $stmt = $pdo->prepare("UPDATE books SET copies_available = copies_available - 1 WHERE id = :id");
                            $stmt->execute(['id' => $book_id]);
                        } else {
                            throw new Exception("Cannot set reservation to active. No copies available in inventory.");
                        }
                    }

                    $pdo->commit();
                    $success_msg = "Reservation status updated successfully.";
                }
            } else {
                $error_msg = "Reservation not found.";
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) 
              {
                $pdo->rollBack();
            }
            $error_msg = "Failed to update reservation: " . htmlspecialchars($e->getMessage());
        }
    } else 
    {
        $error_msg = "Invalid parameters.";
    }
}

// Fetch Metrics
try
 {
    $total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
    $total_copies = $pdo->query("SELECT SUM(copies_available) FROM books")->fetchColumn() ?: 0;
    $active_reservations = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('Pending', 'Approved')")->fetchColumn();
    $out_of_stock = $pdo->query("SELECT COUNT(*) FROM books WHERE copies_available = 0")->fetchColumn();
} catch (PDOException $e) {
    $total_books = $total_copies = $active_reservations = $out_of_stock = 0;
}

// Fetch Reservations for Table
$res_search = trim($_GET['res_search'] ?? '');
$res_status = trim($_GET['res_status'] ?? '');

$res_query = "SELECT r.*, b.title AS book_title, b.author AS book_author, b.isbn AS book_isbn 
              FROM reservations r 
              JOIN books b ON r.book_id = b.id 
              WHERE 1=1";
$res_params = [];


if (!empty($res_search))
   {
    $res_query .= " AND (r.student_name LIKE :search OR r.student_phone LIKE :search OR b.title LIKE :search)";
    $res_params['search'] = '%' . $res_search . '%';
}

if (!empty($res_status))
   {
    $res_query .= " AND r.status = :status";
    $res_params['status'] = $res_status;
}

$res_query .= " ORDER BY r.id DESC";

try {
    $stmt = $pdo->prepare($res_query);
    $stmt->execute($res_params);
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) 
{
    $reservations = [];
}

// Fetch categories for right widget
$genres_stats = [];
try {
    $stmt = $pdo->query("SELECT genre, COUNT(*) as count, SUM(copies_available) as stock FROM books GROUP BY genre ORDER BY count DESC");
    $genres_stats = $stmt->fetchAll();
} catch (PDOException $e)
 {
    
}

require_once 'header.php';
?>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Alert Banner Messages -->
<?php if (!empty($success_msg)): ?>
  <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    <strong>Success!</strong> <?php echo htmlspecialchars($success_msg); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<?php if (!empty($error_msg)): ?>
  <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
    <i class="fas fa-times-circle me-2"></i>
    <strong>Error!</strong> <?php echo htmlspecialchars($error_msg); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<!-- Real-time metrics grid -->
<div class="row g-4 mb-4">
  <!-- Metric Card: Total Books -->
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card card-stats mb-0 h-100">
      <div class="card-body d-flex align-items-center justify-content-between">
        <div>
          <span class="text-uppercase text-muted fw-bold small" style="font-size: 0.75rem;">Total Book Titles</span>
          <h3 class="fw-bold mb-0 text-dark mt-1"><?php echo $total_books; ?></h3>
        </div>
        <div class="icon-shape bg-primary text-white shadow">
          <i class="fas fa-book"></i>
        </div>
      </div>
    </div>
  </div>

 
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card card-stats mb-0 h-100">
      <div class="card-body d-flex align-items-center justify-content-between">
        <div>
          <span class="text-uppercase text-muted fw-bold small" style="font-size: 0.75rem;">Available Copies</span>
          <h3 class="fw-bold mb-0 text-dark mt-1"><?php echo $total_copies; ?></h3>
        </div>
        <div class="icon-shape bg-success text-white shadow">
          <i class="fas fa-cubes"></i>
        </div>
      </div>
    </div>
  </div>

  
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card card-stats mb-0 h-100">
      <div class="card-body d-flex align-items-center justify-content-between">
        <div>
          <span class="text-uppercase text-muted fw-bold small" style="font-size: 0.75rem;">Active Bookings</span>
          <h3 class="fw-bold mb-0 text-dark mt-1"><?php echo $active_reservations; ?></h3>
        </div>
        <div class="icon-shape bg-warning text-white shadow">
          <i class="fas fa-bookmark"></i>
        </div>
      </div>
    </div>
  </div>


  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card card-stats mb-0 h-100">
      <div class="card-body d-flex align-items-center justify-content-between">
        <div>
          <span class="text-uppercase text-muted fw-bold small" style="font-size: 0.75rem;">Out of Stock</span>
          <h3 class="fw-bold mb-0 text-dark mt-1"><?php echo $out_of_stock; ?></h3>
        </div>
        <div class="icon-shape bg-danger text-white shadow">
          <i class="fas fa-exclamation-triangle"></i>
        </div>
      </div>
    </div>
  </div>
</div>


<div class="row g-4 mb-4">

  <div class="col-12 col-lg-8">
    <div class="card mb-0 h-100">
      <div class="card-header bg-white border-bottom-0 pb-0 py-3">
        <h6 class="text-uppercase text-muted ls-1 mb-1 small fw-bold">Overview</h6>
        <h5 class="h3 mb-0 fw-bold text-dark">Library Activity</h5>
      </div>
      <div class="card-body">
        <div class="chart" style="height: 300px; position: relative;">
          <canvas id="chart-activity" class="chart-canvas" style="display: block; width: 100%; height: 100%;"></canvas>
        </div>
      </div>
    </div>
  </div>


  <div class="col-12 col-lg-4">
    <div class="card text-white border-0 h-100 overflow-hidden" style="background: linear-gradient(135deg, #172b4d 0, #1a174d 100%);">
      <div class="card-body d-flex flex-column justify-content-between p-4 position-relative" style="min-height: 300px; z-index: 2;">
        <div>
          <div class="mb-4 d-inline-flex align-items-center justify-content-center bg-white text-dark rounded-circle" style="width: 2.5rem; height: 2.5rem;">
            <i class="fas fa-magic text-primary"></i>
          </div>
          <h4 class="text-white fw-bold mb-2">Get started with Argon</h4>
          <p class="text-white opacity-75 small">
            Manage your student bookings, upload modern covers, and optimize library metrics dynamically with absolute ease.
          </p>
        </div>
        <div>
          <a href="books.php" class="btn btn-sm btn-white bg-white text-dark fw-bold rounded-pill px-4 shadow">
            Add Books Now
          </a>
        </div>
      </div>

      <svg class="position-absolute bottom-0 end-0 opacity-15" style="transform: translate(15%, 15%); z-index: 1;" width="250" height="250" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="100" cy="100" r="100" fill="#ffffff" />
      </svg>
    </div>
  </div>
</div>


<div class="row g-4 mb-4">

  <div class="col-12 col-lg-8">

    <div class="card mb-3">
      <div class="card-body py-3">
        <form method="GET" action="admin.php" class="row g-2 align-items-end">
          <div class="col-12 col-md-6">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white border-end-0 text-muted">
                <i class="fas fa-search"></i>
              </span>
              <input type="text" name="res_search" value="<?php echo htmlspecialchars($res_search); ?>" placeholder="Search student or book..." class="form-control border-start-0 ps-0 form-control-sm">
            </div>
          </div>
          <div class="col-12 col-md-3">
            <select name="res_status" class="form-select form-select-sm bg-white">
              <option value="">All Statuses</option>
              <option value="Pending" <?php if($res_status === 'Pending') echo 'selected'; ?>>Pending</option>
              <option value="Approved" <?php if($res_status === 'Approved') echo 'selected'; ?>>Approved</option>
              <option value="Returned" <?php if($res_status === 'Returned') echo 'selected'; ?>>Returned</option>
              <option value="Cancelled" <?php if($res_status === 'Cancelled') echo 'selected'; ?>>Cancelled</option>
            </select>
          </div>
          <div class="col-12 col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1 fw-bold">Filter</button>
            <?php if (!empty($res_search) || !empty($res_status)): ?>
              <a href="admin.php" class="btn btn-sm btn-light border text-secondary fw-bold">Clear</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <!-- Reservations Card -->
    <div class="card mb-0">
      <div class="card-header bg-white border-bottom py-3">
        <h5 class="mb-0 fw-bold text-dark">Recent Book Reservations</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr class="table-light">
              <th class="py-2 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.68rem;">Student</th>
              <th class="py-2 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.68rem;">Book</th>
              <th class="py-2 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.68rem;">Status</th>
              <th class="py-2 px-4 text-uppercase text-muted fw-bold small text-end" style="font-size: 0.68rem;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reservations)): ?>
              <tr>
                <td colspan="4" class="py-5 text-center text-muted">
                  <i class="fas fa-inbox fs-3 mb-2 text-secondary opacity-55"></i>
                  <div class="small">No reservations found.</div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($reservations as $res): ?>
                <tr>
                  <td class="px-4 py-2.5">
                    <div class="fw-bold text-dark" style="font-size: 0.85rem;"><?php echo htmlspecialchars($res['student_name']); ?></div>
                    <div class="text-secondary" style="font-size: 0.75rem;"><i class="fas fa-phone-alt me-1"></i><?php echo htmlspecialchars($res['student_phone']); ?></div>
                  </td>
                  <td class="px-4 py-2.5">
                    <div class="fw-bold text-dark" style="font-size: 0.85rem;"><?php echo htmlspecialchars($res['book_title']); ?></div>
                    <div class="text-secondary small" style="font-size: 0.72rem;">To Return: <?php echo $res['return_date']; ?></div>
                  </td>
                  <td class="px-4 py-2.5">
                    <?php 
                    $statusBadge = 'bg-light text-dark';
                    if ($res['status'] === 'Approved') $statusBadge = 'bg-primary-subtle text-primary';
                    elseif ($res['status'] === 'Returned') $statusBadge = 'bg-success-subtle text-success';
                    elseif ($res['status'] === 'Cancelled') $statusBadge = 'bg-danger-subtle text-danger';
                    ?>
                    <span class="badge <?php echo $statusBadge; ?> text-uppercase tracking-wider" style="font-size: 0.65rem;">
                      <?php echo $res['status']; ?>
                    </span>
                  </td>
                  <td class="px-4 py-2.5 text-end">
                    <form method="POST" action="admin.php" class="d-inline-flex gap-1">
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                      
                      <?php if ($res['status'] === 'Pending'): ?>
                        <button type="submit" name="status" value="Approved" class="btn btn-xs btn-outline-primary py-0.5 px-2 font-semibold" style="font-size: 0.75rem;">Approve</button>
                      <?php endif; ?>

                      <?php if (in_array($res['status'], ['Pending', 'Approved'])): ?>
                        <button type="submit" name="status" value="Returned" class="btn btn-xs btn-outline-success py-0.5 px-2 font-semibold" style="font-size: 0.75rem;">Return</button>
                        <button type="submit" name="status" value="Cancelled" class="btn btn-xs btn-outline-danger py-0.5 px-2 font-semibold" style="font-size: 0.75rem;">Cancel</button>
                      <?php endif; ?>

                      <?php if (in_array($res['status'], ['Returned', 'Cancelled'])): ?>
                        <span class="text-muted small italic px-2">Archived</span>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Book Genres / Categories Card (Right) -->
  <div class="col-12 col-lg-4">
    <div class="card mb-0 h-100">
      <div class="card-header bg-white border-bottom py-3">
        <h5 class="mb-0 fw-bold text-dark">Book Categories</h5>
      </div>
      <div class="card-body p-0">
        <div class="list-group list-group-flush">
          <?php if (empty($genres_stats)): ?>
            <div class="p-4 text-center text-muted small">No categories registered yet.</div>
          <?php else: ?>
            <?php foreach ($genres_stats as $stat): ?>
              <div class="list-group-item d-flex align-items-center justify-content-between py-3 border-0 border-bottom">
                <div class="d-flex align-items-center">
                  <div class="icon-shape bg-light text-dark rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 2.5rem; height: 2.5rem;">
                    <i class="fas fa-tags text-primary"></i>
                  </div>
                  <div>
                    <h6 class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($stat['genre']); ?></h6>
                    <span class="text-muted small"><?php echo $stat['count']; ?> unique titles</span>
                  </div>
                </div>
                <div>
                  <span class="badge bg-success-subtle text-success rounded-pill fw-bold px-2.5"><?php echo $stat['stock']; ?> copies in stock</span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>


<script>
  document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('chart-activity').getContext('2d');
    
    // Gradient overlay matching screenshot
    const gradient = ctx.createLinearGradient(0, 230, 0, 50);
    gradient.addColorStop(1, 'rgba(94, 114, 228, 0.2)');
    gradient.addColorStop(0.2, 'rgba(94, 114, 228, 0.0)');
    gradient.addColorStop(0, 'rgba(94, 114, 228, 0)');
    
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
          label: 'Book Reservations',
          tension: 0.4,
          borderWidth: 4,
          borderColor: '#5e72e4',
          backgroundColor: gradient,
          fill: true,
          data: [50, 40, 150, 220, 180, 250, 170, 210, 340],
          maxBarThickness: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false,
          }
        },
        interaction: {
          intersect: false,
          mode: 'index',
        },
        scales: {
          y: {
            grid: {
              drawBorder: false,
              display: true,
              drawOnChartArea: true,
              drawTicks: false,
              borderDash: [5, 5]
            },
            ticks: {
              display: true,
              padding: 10,
              color: '#fbfbfb',
              font: {
                size: 11,
                family: "Open Sans",
                style: 'normal',
                lineHeight: 2
              },
            }
          },
          x: {
            grid: {
              drawBorder: false,
              display: false,
              drawOnChartArea: false,
              drawTicks: false,
              borderDash: [5, 5]
            },
            ticks: {
              display: true,
              color: '#ccc',
              padding: 20,
              font: {
                size: 11,
                family: "Open Sans",
                style: 'normal',
                lineHeight: 2
              },
            }
          },
        },
      },
    });
  });
</script>

<?php
require_once 'footer.php';
?>
