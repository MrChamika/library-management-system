<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '1234');
define('DB_NAME', 'library_db');

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Create database and select it
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");

    // Initialize tables if they don't exist (failsafe in case user didn't run schema.sql manually)
    $tablesExist = $pdo->query("SHOW TABLES LIKE 'librarians'")->rowCount() > 0;
    if (!$tablesExist) {
        $sql = file_get_contents(__DIR__ . '/schema.sql');
        if ($sql !== false) {
            $pdo->exec($sql);
        }
    }

    // Failsafe: Ensure at least one librarian is seeded
    $stmt = $pdo->prepare("SELECT id FROM librarians WHERE username = 'admin'");
    $stmt->execute();
    $adminExists = $stmt->fetch();
    if (!$adminExists) {
        $stmt = $pdo->prepare("INSERT INTO librarians (username, password, fullname) VALUES (:username, :password, :fullname)");
        $stmt->execute([
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'fullname' => 'System Librarian'
        ]);
    } else {
        $stmt = $pdo->prepare("UPDATE librarians SET password = :password, fullname = :fullname WHERE username = 'admin'");
        $stmt->execute([
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'fullname' => 'System Librarian'
        ]);
    }

    // Failsafe: Ensure sample books are seeded
    $bookCount = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
    if ($bookCount == 0) {
        $books = [
            ['The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 'Fiction', 5, 'uploads/gatsby.png'],
            ['A Brief History of Time', 'Stephen Hawking', '9780553380163', 'Science', 3, 'uploads/hawking.png'],
            ['The Hobbit', 'J.R.R. Tolkien', '9780261102217', 'Fantasy', 4, 'uploads/hobbit.png']
        ];
        $stmt = $pdo->prepare("INSERT INTO books (title, author, isbn, genre, copies_available, cover_image) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($books as $b) {
            $stmt->execute($b);
        }
    }
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
