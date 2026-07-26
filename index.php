<?php
require_once 'db.php';

$success_msg = '';
$error_msg = '';

// Handle reservation request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reserve') {
    $book_id = intval($_POST['book_id'] ?? 0);
    $student_name = trim($_POST['student_name'] ?? '');
    $student_phone = trim($_POST['student_phone'] ?? '');
    $reserve_date = trim($_POST['reserve_date'] ?? '');
    $return_date = trim($_POST['return_date'] ?? '');

    if ($book_id > 0 && !empty($student_name) && !empty($student_phone) && !empty($reserve_date) && !empty($return_date)) {
        $datetime1 = new DateTime($reserve_date);
        $datetime2 = new DateTime($return_date);
        $interval = $datetime1->diff($datetime2);
        $days = $interval->days;

        if ($return_date < $reserve_date) {
            $error_msg = "Return date cannot be earlier than reserve date.";
        } elseif ($days > 14) {
            $error_msg = "A book can only be reserved for a maximum of 14 days.";
        } elseif (!preg_match('/^(?:\+94|0)?7[0-9]{8}$/', $student_phone)) {
            $error_msg = "Invalid Sri Lankan phone number format (use +947xxxxxxxx or 07xxxxxxxx).";
        } else {
            try {
                // Check if book is available
                $stmt = $pdo->prepare("SELECT copies_available FROM books WHERE id = :id");
                $stmt->execute(['id' => $book_id]);
                $book = $stmt->fetch();

                if ($book) {
                    if ($book['copies_available'] > 0) {
                        // Begin transaction
                        $pdo->beginTransaction();

                        // Insert reservation
                        $stmt = $pdo->prepare("INSERT INTO reservations (book_id, student_name, student_phone, reserve_date, return_date, status) VALUES (:book_id, :student_name, :student_phone, :reserve_date, :return_date, 'Pending')");
                        $stmt->execute([
                            'book_id' => $book_id,
                            'student_name' => $student_name,
                            'student_phone' => $student_phone,
                            'reserve_date' => $reserve_date,
                            'return_date' => $return_date
                        ]);

                        // Update book copies
                        $stmt = $pdo->prepare("UPDATE books SET copies_available = copies_available - 1 WHERE id = :id");
                        $stmt->execute(['id' => $book_id]);

                        $pdo->commit();
                        $success_msg = "Book reserved successfully! Please check status at librarian desk.";
                    } else {
                        $error_msg = "Sorry, this book is currently out of stock.";
                    }
                } else {
                    $error_msg = "Book not found.";
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error_msg = "Failed to make reservation: " . htmlspecialchars($e->getMessage());
            }
        }
    } else {
        $error_msg = "All fields are required.";
    }
}

// Fetch filter parameters
$search = trim($_GET['search'] ?? '');
$genre = trim($_GET['genre'] ?? '');

// Fetch unique genres for filter dropdown
$genres = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre != '' ORDER BY genre ASC");
    $genres = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Fail silently
}

// Build books query
$queryStr = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $queryStr .= " AND (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if (!empty($genre)) {
    $queryStr .= " AND genre = :genre";
    $params['genre'] = $genre;
}

$queryStr .= " ORDER BY id DESC";

try {
    $stmt = $pdo->prepare($queryStr);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $books = [];
    $error_msg = "Error loading books: " . htmlspecialchars($e->getMessage());
}

require_once 'header.php';
?>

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

<!-- Search and Filter Form Panel -->
<div class="card mb-4">
  <div class="card-body">
    <form method="GET" action="index.php" class="row g-3 align-items-end">
      <div class="col-12 col-md-5">
        <label class="form-label small fw-bold text-uppercase text-secondary">Search Catalog</label>
        <div class="input-group">
          <span class="input-group-text bg-white border-end-0 text-muted">
            <i class="fas fa-search"></i>
          </span>
          <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search title, author, or ISBN..." class="form-control border-start-0 ps-0">
        </div>
      </div>

      <div class="col-12 col-md-3">
        <label class="form-label small fw-bold text-uppercase text-secondary">Filter Genre</label>
        <select name="genre" class="form-select bg-white">
          <option value="">All Genres</option>
          <?php foreach ($genres as $g): ?>
            <option value="<?php echo htmlspecialchars($g); ?>" <?php if($genre === $g) echo 'selected'; ?>>
              <?php echo htmlspecialchars($g); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-grow-1 fw-bold">
          <i class="fas fa-filter me-1"></i> Filter
        </button>
        <?php if (!empty($search) || !empty($genre)): ?>
          <a href="index.php" class="btn btn-light text-secondary border fw-bold flex-grow-1">
            Clear
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Books Catalog Grid -->
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
  <?php if (empty($books)): ?>
    <div class="col-12 w-100">
      <div class="card text-center p-5">
        <div class="card-body text-muted">
          <i class="fas fa-book-dead fs-1 text-secondary mb-3"></i>
          <h5 class="fw-bold">No books found</h5>
          <p class="small mb-0">Try clearing the search or using different filters.</p>
        </div>
      </div>
    </div>
  <?php else: ?>
    <?php foreach ($books as $book): ?>
      <div class="col">
        <div class="card h-100 shadow-sm border-0 d-flex flex-column justify-content-between overflow-hidden">
          <div>
            <!-- Cover image area -->
            <div class="position-relative bg-light border-bottom text-center d-flex align-items-center justify-content-center" style="height: 240px;">
              <?php if (!empty($book['cover_image']) && file_exists(__DIR__ . '/' . $book['cover_image'])): ?>
                <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" alt="Cover" class="w-full h-100 object-fit-cover" style="width: 100%; object-fit: cover;">
              <?php else: ?>
                <div class="p-4 text-muted">
                  <i class="fas fa-book text-primary fs-1 mb-2 opacity-50"></i>
                  <div class="small fw-bold text-uppercase tracking-wider">No Cover Image</div>
                </div>
              <?php endif; ?>
              <span class="position-absolute top-0 end-0 m-3 badge bg-primary text-uppercase tracking-wider">
                <?php echo htmlspecialchars($book['genre']); ?>
              </span>
            </div>

            <!-- Content -->
            <div class="card-body">
              <h5 class="card-title fw-bold text-dark text-truncate mb-1" title="<?php echo htmlspecialchars($book['title']); ?>">
                <?php echo htmlspecialchars($book['title']); ?>
              </h5>
              <p class="card-text text-secondary mb-2 small fw-semibold">
                <i class="fas fa-user-nib me-1.5 opacity-75"></i><?php echo htmlspecialchars($book['author']); ?>
              </p>
              <div class="text-muted font-monospace" style="font-size: 0.75rem;">
                ISBN: <?php echo htmlspecialchars($book['isbn']); ?>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div class="card-footer bg-white border-top-0 pt-0 pb-4 px-4 d-flex align-items-center justify-content-between">
            <div class="d-flex flex-column">
              <span class="text-uppercase text-secondary font-weight-bold" style="font-size: 0.7rem;">Stock</span>
              <?php if ($book['copies_available'] > 0): ?>
                <span class="text-success fw-bold small"><?php echo $book['copies_available']; ?> available</span>
              <?php else: ?>
                <span class="text-danger fw-bold small">Out of stock</span>
              <?php endif; ?>
            </div>

            <?php if ($book['copies_available'] > 0): ?>
              <button onclick="triggerReservation(<?php echo $book['id']; ?>, '<?php echo htmlspecialchars(addslashes($book['title'])); ?>')" class="btn btn-sm btn-primary px-3 rounded-pill fw-bold shadow-sm">
                Reserve
              </button>
            <?php else: ?>
              <button disabled class="btn btn-sm btn-light border text-muted px-3 rounded-pill fw-bold">
                Reserve
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Bootstrap Reservation Modal -->
<div class="modal fade" id="reserveModal" tabindex="-1" aria-labelledby="reserveModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold text-dark" id="reserveModalLabel">Reserve Book</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="index.php">
        <div class="modal-body">
          <input type="hidden" name="action" value="reserve">
          <input type="hidden" name="book_id" id="modalBookId">

          <div class="mb-3">
            <label for="student_name" class="form-label small fw-bold text-uppercase text-secondary">Student Full Name</label>
            <input type="text" name="student_name" id="student_name" required placeholder="e.g. John Doe" class="form-control">
          </div>

          <div class="mb-3">
            <label for="student_phone" class="form-label small fw-bold text-uppercase text-secondary">Telephone Number</label>
            <input type="text" name="student_phone" id="student_phone" required placeholder="e.g. +94771234567" class="form-control">
          </div>

          <div class="row g-3">
            <div class="col-6">
              <label for="reserve_date" class="form-label small fw-bold text-uppercase text-secondary">Reserve Date</label>
              <input type="date" name="reserve_date" id="reserve_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" class="form-control">
            </div>
            <div class="col-6">
              <label for="return_date" class="form-label small fw-bold text-uppercase text-secondary">Return Date</label>
              <input type="date" name="return_date" id="return_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" class="form-control">
            </div>
          </div>
        </div>
        <div class="modal-footer border-top-0 pt-0">
          <button type="button" class="btn btn-light border font-semibold" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-semibold px-4 shadow-sm">Confirm Reservation</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  function triggerReservation(bookId, bookTitle) {
    document.getElementById('modalBookId').value = bookId;
    document.getElementById('reserveModalLabel').innerText = 'Reserve: ' + bookTitle;
    
    // Initialize and trigger Bootstrap modal
    const reserveModal = new bootstrap.Modal(document.getElementById('reserveModal'));
    reserveModal.show();
  }
</script>

<?php
require_once 'footer.php';
?>
