<?php
session_start();
require_once 'db.php';

// Check if librarian is logged in
if (!isset($_SESSION['librarian_id'])) {
    header("Location: login.php");
    exit;
}

$success_msg = '';
$error_msg = '';

// Create uploads folder if not exists
$upload_dir = __DIR__ . '/uploads';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Handle Delete book action
    if ($action === 'delete') {
        $book_id = intval($_POST['book_id'] ?? 0);
        if ($book_id > 0) {
            try {
                // Delete cover image first
                $stmt = $pdo->prepare("SELECT cover_image FROM books WHERE id = :id");
                $stmt->execute(['id' => $book_id]);
                $cover = $stmt->fetchColumn();
                if ($cover && file_exists(__DIR__ . '/' . $cover)) {
                    unlink(__DIR__ . '/' . $cover);
                }

                // Delete book record (on delete cascade handles reservations)
                $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
                $stmt->execute(['id' => $book_id]);

                $success_msg = "Book and its reservation history deleted successfully.";
            } catch (PDOException $e) {
                $error_msg = "Failed to delete book: " . htmlspecialchars($e->getMessage());
            }
        } else {
            $error_msg = "Invalid book ID.";
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $genre = trim($_POST['genre'] ?? '');
        $copies = intval($_POST['copies'] ?? 1);
        $book_id = intval($_POST['book_id'] ?? 0);

        if (!empty($title) && !empty($author) && !empty($isbn) && !empty($genre) && $copies >= 0) {
            $cover_path = null;

        
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['cover_image']['tmp_name'];
                $file_name = $_FILES['cover_image']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

                if (in_array($file_ext, $allowed_exts)) {
                    $new_file_name = uniqid('cover_', true) . '.' . $file_ext;
                    $dest_path = $upload_dir . '/' . $new_file_name;

                    if (move_uploaded_file($file_tmp, $dest_path)) {
                        $cover_path = 'uploads/' . $new_file_name;
                    } else {
                        $error_msg = "Failed to move uploaded file.";
                    }
                } else {
                    $error_msg = "Invalid file type. Allowed formats: JPG, PNG, WEBP.";
                }
            }

            if (empty($error_msg)) {
                try {
                    if ($action === 'add') {
                        // Check if ISBN exists
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE isbn = :isbn");
                        $stmt->execute(['isbn' => $isbn]);
                        if ($stmt->fetchColumn() > 0) {
                            throw new Exception("A book with this ISBN already exists.");
                        }

                        // Insert new book
                        $stmt = $pdo->prepare("INSERT INTO books (title, author, isbn, genre, copies_available, cover_image) VALUES (:title, :author, :isbn, :genre, :copies, :cover)");
                        $stmt->execute([
                            'title' => $title,
                            'author' => $author,
                            'isbn' => $isbn,
                            'genre' => $genre,
                            'copies' => $copies,
                            'cover' => $cover_path
                        ]);
                        $success_msg = "Book added successfully.";
                    } elseif ($action === 'edit' && $book_id > 0) {
                   
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE isbn = :isbn AND id != :id");
                        $stmt->execute(['isbn' => $isbn, 'id' => $book_id]);
                        if ($stmt->fetchColumn() > 0) {
                            throw new Exception("A book with this ISBN already exists.");
                        }

                     
                        if ($cover_path === null) {
                            $stmt = $pdo->prepare("SELECT cover_image FROM books WHERE id = :id");
                            $stmt->execute(['id' => $book_id]);
                            $cover_path = $stmt->fetchColumn();
                        } else {
                            // Delete old cover image if it exists
                            $stmt = $pdo->prepare("SELECT cover_image FROM books WHERE id = :id");
                            $stmt->execute(['id' => $book_id]);
                            $old_cover = $stmt->fetchColumn();
                            if ($old_cover && file_exists(__DIR__ . '/' . $old_cover)) {
                                unlink(__DIR__ . '/' . $old_cover);
                            }
                        }

                        $stmt = $pdo->prepare("UPDATE books SET title = :title, author = :author, isbn = :isbn, genre = :genre, copies_available = :copies, cover_image = :cover WHERE id = :id");
                        $stmt->execute([
                            'title' => $title,
                            'author' => $author,
                            'isbn' => $isbn,
                            'genre' => $genre,
                            'copies' => $copies,
                            'cover' => $cover_path,
                            'id' => $book_id
                        ]);
                        $success_msg = "Book updated successfully.";
                    }
                } catch (Exception $e) {
                    $error_msg = "Database Error: " . htmlspecialchars($e->getMessage());
                }
            }
        } else {
            $error_msg = "Please fill in all required fields.";
        }
    }
}

// Fetch all books
try {
    $stmt = $pdo->query("SELECT * FROM books ORDER BY id DESC");
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $books = [];
    $error_msg = "Error loading inventory: " . htmlspecialchars($e->getMessage());
}

require_once 'header.php';
?>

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

<div class="row">

  <div class="col-12 col-xl-8 mb-4">
    <div class="card h-100 mb-0">
      <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
        <div>
          <h5 class="mb-1 fw-bold text-dark">Book Inventory</h5>
          <p class="mb-0 text-muted small">Manage book titles and stock copies</p>
        </div>
      </div>
      
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr class="table-light">
              <th class="py-3 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.72rem; width: 80px;">Cover</th>
              <th class="py-3 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.72rem;">Book Info</th>
              <th class="py-3 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.72rem;">Genre & ISBN</th>
              <th class="py-3 px-4 text-uppercase text-muted fw-bold small" style="font-size: 0.72rem;">Copies</th>
              <th class="py-3 px-4 text-uppercase text-muted fw-bold small text-end" style="font-size: 0.72rem;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($books)): ?>
              <tr>
                <td colspan="5" class="py-5 text-center text-muted">
                  <i class="fas fa-box-open fs-2 mb-2 text-secondary opacity-55"></i>
                  <div>Inventory is empty. Add your first book!</div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($books as $book): ?>
                <tr>
                  <td class="px-4 py-2">
                    <?php if (!empty($book['cover_image']) && file_exists(__DIR__ . '/' . $book['cover_image'])): ?>
                      <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" alt="Cover" class="img-thumbnail" style="width: 50px; height: 65px; object-fit: cover;">
                    <?php else: ?>
                      <div class="bg-light border text-center d-flex align-items-center justify-content-center rounded" style="width: 50px; height: 65px;">
                        <i class="fas fa-book text-muted small"></i>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="px-4 py-2">
                    <div class="fw-bold text-dark text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($book['title']); ?></div>
                    <div class="text-secondary small mt-0.5"><i class="fas fa-user-nib me-1 small"></i><?php echo htmlspecialchars($book['author']); ?></div>
                  </td>
                  <td class="px-4 py-2">
                    <span class="badge bg-primary-subtle text-primary text-uppercase tracking-wider" style="font-size: 0.68rem;"><?php echo htmlspecialchars($book['genre']); ?></span>
                    <div class="text-secondary font-monospace mt-1" style="font-size: 0.72rem;">ISBN: <?php echo htmlspecialchars($book['isbn']); ?></div>
                  </td>
                  <td class="px-4 py-2">
                    <span class="fw-bold <?php echo ($book['copies_available'] > 0) ? 'text-success' : 'text-danger'; ?>">
                      <?php echo $book['copies_available']; ?> copies
                    </span>
                  </td>
                  <td class="px-4 py-2 text-end">
                    <div class="d-inline-flex gap-2">
                      <button onclick="triggerEditBook(<?php echo htmlspecialchars(json_encode($book)); ?>)" class="btn btn-sm btn-outline-warning py-1 px-2.5 fw-bold">
                        <i class="fas fa-edit"></i> Edit
                      </button>
                      <button type="button" onclick="triggerDeleteBook(<?php echo $book['id']; ?>, '<?php echo htmlspecialchars(addslashes($book['title'])); ?>')" class="btn btn-sm btn-outline-danger py-1 px-2.5 fw-bold">
                        <i class="fas fa-trash-alt"></i> Delete
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-4 mb-4">
    <div class="card h-100">
      <div class="card-header bg-white border-bottom py-3">
        <h5 class="mb-1 fw-bold text-dark" id="formCardTitle">Add New Book</h5>
        <p class="mb-0 text-muted small" id="formCardSub">Upload and register book details</p>
      </div>

      <div class="card-body">
        <form id="bookForm" method="POST" action="books.php" enctype="multipart/form-data">
          <input type="hidden" name="action" id="formAction" value="add">
          <input type="hidden" name="book_id" id="formBookId" value="">

          <div class="mb-3">
            <label for="title" class="form-label small fw-bold text-uppercase text-secondary">Book Title</label>
            <input type="text" name="title" id="title" required placeholder="e.g. The Great Gatsby" class="form-control">
          </div>

          <div class="mb-3">
            <label for="author" class="form-label small fw-bold text-uppercase text-secondary">Author</label>
            <input type="text" name="author" id="author" required placeholder="e.g. F. Scott Fitzgerald" class="form-control">
          </div>

          <div class="mb-3">
            <label for="isbn" class="form-label small fw-bold text-uppercase text-secondary">ISBN</label>
            <input type="text" name="isbn" id="isbn" required placeholder="e.g. 9780743273565" class="form-control">
          </div>

          <div class="mb-3">
            <label for="genre" class="form-label small fw-bold text-uppercase text-secondary">Genre</label>
            <input type="text" name="genre" id="genre" required placeholder="e.g. Fiction, History, Science" class="form-control">
          </div>

          <div class="mb-3">
            <label for="copies" class="form-label small fw-bold text-uppercase text-secondary">Copies Available</label>
            <input type="number" name="copies" id="copies" required min="0" value="1" class="form-control">
          </div>

          <div class="mb-4">
            <label for="cover_image" class="form-label small fw-bold text-uppercase text-secondary">Cover Image (Optional)</label>
            <input type="file" name="cover_image" id="cover_image" accept="image/*" class="form-control">
            <div class="form-text small">Accepted formats: JPG, PNG, WEBP. Max 2MB.</div>
            <div id="currentCoverDisplay" class="mt-2 d-none">
              <span class="text-secondary small fw-bold d-block">Current Cover:</span>
              <img src="" id="currentCoverImg" class="img-thumbnail mt-1" style="width: 50px; height: 65px; object-fit: cover;">
            </div>
          </div>

          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary fw-bold py-2 shadow-sm" id="submitFormBtn">
              Save Book
            </button>
            <button type="button" onclick="resetBookForm()" id="cancelEditBtn" class="btn btn-light border text-secondary fw-semibold d-none">
              Cancel Edit
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-bottom-0">
        <h5 class="modal-title fw-bold text-danger" id="deleteModalLabel">
          <i class="fas fa-exclamation-triangle me-2"></i>Delete Book
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-0">
        <p class="text-secondary mb-0">Are you sure you want to delete <strong id="deleteBookTitle" class="text-dark"></strong>? This will also remove all its reservation history and cannot be undone.</p>
      </div>
      <div class="modal-footer border-top-0">
        <button type="button" class="btn btn-light border fw-semibold" data-bs-dismiss="modal">Cancel</button>
        <form method="POST" action="books.php" id="deleteForm">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="book_id" id="deleteBookId">
          <button type="submit" class="btn btn-danger fw-bold px-4">
            <i class="fas fa-trash-alt me-1"></i>Yes, Delete
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  function triggerDeleteBook(bookId, bookTitle) {
    document.getElementById('deleteBookId').value = bookId;
    document.getElementById('deleteBookTitle').innerText = bookTitle;
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    deleteModal.show();
  }

  function triggerEditBook(book) {
    document.getElementById('formCardTitle').innerText = 'Edit Book Details';
    document.getElementById('formCardSub').innerText = 'Modify book information';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formBookId').value = book.id;
    
    document.getElementById('title').value = book.title;
    document.getElementById('author').value = book.author;
    document.getElementById('isbn').value = book.isbn;
    document.getElementById('genre').value = book.genre;
    document.getElementById('copies').value = book.copies_available;
    
    document.getElementById('submitFormBtn').innerText = 'Update Book';
    document.getElementById('submitFormBtn').classList.replace('btn-primary', 'btn-warning');
    document.getElementById('cancelEditBtn').classList.remove('d-none');
    
    if (book.cover_image) {
      document.getElementById('currentCoverImg').src = book.cover_image;
      document.getElementById('currentCoverDisplay').classList.remove('d-none');
    } else {
      document.getElementById('currentCoverDisplay').classList.add('d-none');
    }
    
    // Scroll to form on mobile devices
    document.getElementById('bookForm').scrollIntoView({ behavior: 'smooth' });
  }

  function resetBookForm() {
    document.getElementById('formCardTitle').innerText = 'Add New Book';
    document.getElementById('formCardSub').innerText = 'Upload and register book details';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formBookId').value = '';
    
    document.getElementById('bookForm').reset();
    
    document.getElementById('submitFormBtn').innerText = 'Save Book';
    document.getElementById('submitFormBtn').classList.replace('btn-warning', 'btn-primary');
    document.getElementById('cancelEditBtn').classList.add('d-none');
    document.getElementById('currentCoverDisplay').classList.add('d-none');
  }
</script>

<?php
require_once 'footer.php';
?>
