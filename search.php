<?php
// ============================================================
// search.php — OPAC + Borrowing History for Students
// SSCR Manila — Crimson Red + Golden Yellow Theme
// ============================================================

session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if ($_SESSION['role'] !== 'student') { header('Location: dashboard.php'); exit(); }

$active_tab = $_GET['tab'] ?? 'catalog';

// ============================================================
// FETCH BOOKS — catalog tab
// ============================================================
$search = trim($_GET['search'] ?? '');
$genre  = trim($_GET['genre']  ?? '');

$sql    = "SELECT * FROM books WHERE 1=1";
$params = []; $types = '';

if (!empty($search)) {
    $sql    .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like    = '%' . $search . '%';
    $params  = [$like, $like, $like]; $types .= 'sss';
}
if (!empty($genre)) {
    $sql    .= " AND genre = ?";
    $params[] = $genre; $types .= 's';
}
$sql .= " ORDER BY title ASC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $books_result = $stmt->get_result();
} else {
    $books_result = $conn->query($sql);
}

$genres_result = $conn->query("SELECT DISTINCT genre FROM books WHERE genre != '' ORDER BY genre ASC");
$genres        = $genres_result->fetch_all(MYSQLI_ASSOC);

// ============================================================
// FETCH BORROWING HISTORY — for this student only
// ============================================================
$my_id = intval($_SESSION['user_id']);

$history_sql = "
    SELECT 
        t.id,
        t.quantity,
        t.createdDate,
        t.due_date,
        t.returned_date,
        t.transactionStatus,
        b.title        AS book_title,
        b.author       AS book_author,
        b.isbn         AS book_isbn,
        b.year_published,
        u_student.id          AS student_id,
        u_student.full_name   AS student_name,
        u_student.username    AS student_username,
        u_lib.id              AS librarian_id,
        u_lib.full_name       AS librarian_name,
        u_lib.username        AS librarian_username
    FROM booksTransaction t
    JOIN books b         ON t.bookID    = b.id
    JOIN users u_student ON t.userID    = u_student.id
    LEFT JOIN users u_lib ON t.createdBy = u_lib.id
    WHERE t.userID = ?
    ORDER BY t.createdDate DESC
";
$hs = $conn->prepare($history_sql);
$hs->bind_param("i", $my_id);
$hs->execute();
$history_result = $hs->get_result();

// Stats
$hist_total    = $conn->prepare("SELECT COUNT(*) as c FROM booksTransaction WHERE userID = ?");
$hist_total->bind_param("i", $my_id); $hist_total->execute();
$total_borrowed = $hist_total->get_result()->fetch_assoc()['c'];

$hist_active   = $conn->prepare("SELECT COUNT(*) as c FROM booksTransaction WHERE userID = ? AND transactionStatus = 'borrowed'");
$hist_active->bind_param("i", $my_id); $hist_active->execute();
$active_borrows = $hist_active->get_result()->fetch_assoc()['c'];

$hist_returned = $conn->prepare("SELECT COUNT(*) as c FROM booksTransaction WHERE userID = ? AND transactionStatus = 'returned'");
$hist_returned->bind_param("i", $my_id); $hist_returned->execute();
$total_returned = $hist_returned->get_result()->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSCR Manila — Library Catalog (OPAC)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* History table extras */
        .history-empty { text-align:center; padding:3rem 1rem; color:var(--muted); }
        .history-empty .icon { font-size:3rem; display:block; margin-bottom:0.8rem; opacity:0.4; }
        .tx-id { font-weight:700; color:var(--red); }
        .overdue-row { background: #fff5f5 !important; }
        .overdue-row:hover { background: #ffe8e8 !important; }
    </style>
</head>
<body>

<!-- ==================== NAVBAR ==================== -->
<nav class="navbar">
    <div class="brand">
        <img src="sscr.jpg" alt="SSCR Logo" class="navbar-logo"
             onerror="this.style.display='none'">
        <span>
            <span class="brand-yellow">San Sebastian College Recoletos Manila</span>
            <span class="brand-sub">St. Thomas of Villanova College Library</span>
        </span>
    </div>
    <div class="nav-right">
        <span><strong><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></strong></span>
        <span class="nav-badge">Student</span>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<!-- ==================== TAB NAVIGATION ==================== -->
<nav class="tab-nav">
    <a href="?tab=catalog"  class="<?= $active_tab === 'catalog'  ? 'active' : '' ?>">Book Catalog</a>
    <a href="?tab=history"  class="<?= $active_tab === 'history'  ? 'active' : '' ?>">My Borrowing History</a>
</nav>

<!-- ==================== TAB: CATALOG ==================== -->
<?php if ($active_tab === 'catalog'): ?>

<div class="opac-hero">
    <h2>St. Thomas of Villanova College Library</h2>
    <p>San Sebastian College Recoletos Manila — Search our collection by title, author, ISBN, or genre.</p>
    <form action="" method="GET">
        <input type="hidden" name="tab" value="catalog">
        <div class="search-bar">
            <input type="text" name="search"
                   placeholder="Search by title, author, or ISBN…"
                   value="<?= htmlspecialchars($search) ?>" autofocus>
            <select name="genre">
                <option value="">All Genres</option>
                <?php foreach ($genres as $g): ?>
                    <option value="<?= htmlspecialchars($g['genre']) ?>"
                        <?= $genre === $g['genre'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['genre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Search</button>
        </div>
    </form>
</div>

<main class="main-content">
    <div class="page-header">
        <h2 style="font-size:1.05rem;color:var(--muted);font-weight:500;">
            <?php if ($search || $genre): ?>
                <?= $books_result->num_rows ?> result(s)
                <?= $search ? ' for "<em>' . htmlspecialchars($search) . '</em>"' : '' ?>
                <?= $genre  ? ' in <em>' . htmlspecialchars($genre) . '</em>' : '' ?>
            <?php else: ?>
                All Books (<?= $books_result->num_rows ?>)
            <?php endif; ?>
        </h2>
        <?php if ($search || $genre): ?>
            <a href="?tab=catalog" class="btn btn-cancel btn-small">✕ Clear Search</a>
        <?php endif; ?>
    </div>

    <?php if ($books_result->num_rows === 0): ?>
        <div class="no-results">
            <span class="no-results-icon"></span>
            <p style="font-size:1.05rem;margin:0.4rem 0;">No books found matching your search.</p>
            <p><a href="?tab=catalog">Browse all books</a></p>
        </div>
    <?php else: ?>
        <div class="book-grid">
            <?php while ($book = $books_result->fetch_assoc()):
                $avail = intval($book['copies_available']); ?>
            <div class="book-card">
                <div class="book-title"><?= htmlspecialchars($book['title']) ?></div>
                <div class="book-author">by <?= htmlspecialchars($book['author']) ?></div>
                <?php if ($book['genre']): ?>
                    <div class="book-meta"><span><?= htmlspecialchars($book['genre']) ?></span></div>
                <?php endif; ?>
                <?php if ($book['year_published']): ?>
                    <div class="book-meta"><span><?= $book['year_published'] ?></span></div>
                <?php endif; ?>
                <?php if ($book['isbn']): ?>
                    <div class="book-meta"><span><?= htmlspecialchars($book['isbn']) ?></span></div>
                <?php endif; ?>
                <div style="margin-top:0.75rem;">
                    <?php if ($avail === 0): ?>
                        <span class="badge badge-none">Not Available</span>
                    <?php elseif ($avail === 1): ?>
                        <span class="badge badge-low">Last Copy</span>
                    <?php else: ?>
                        <span class="badge badge-available">Available (<?= $avail ?>)</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <div class="alert alert-info mt-2" style="font-size:0.87rem;">
        <strong>To borrow a book</strong>, visit the library counter with your school ID and show this page to the librarian.
    </div>
</main>

<?php endif; ?>


<!-- ==================== TAB: BORROWING HISTORY ==================== -->
<?php if ($active_tab === 'history'): ?>

<main class="main-content">

    <!-- Student info banner -->
    <div style="background:var(--white);border-radius:var(--radius);border-left:5px solid var(--yellow);padding:1.2rem 1.5rem;margin-bottom:1.5rem;box-shadow:var(--shadow-sm);display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
        <div style="font-size:2rem;"></div>
        <div>
            <div style="font-weight:700;font-size:1.1rem;color:var(--text);">
                <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?>
            </div>
            <div style="font-size:0.85rem;color:var(--muted);">
                Student ID: <code>#<?= str_pad($_SESSION['user_id'], 5, '0', STR_PAD_LEFT) ?></code>
                &nbsp;·&nbsp;
                Username: <code><?= htmlspecialchars($_SESSION['username']) ?></code>
            </div>
        </div>
    </div>

    <!-- Stats row -->
    <div class="stats-row" style="margin-bottom:1.5rem;">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-number"><?= $total_borrowed ?></div>
                <div class="stat-label">Total Borrowed</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-number" style="color:var(--red)"><?= $active_borrows ?></div>
                <div class="stat-label">Currently Borrowed</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-number" style="color:var(--success)"><?= $total_returned ?></div>
                <div class="stat-label">Returned</div>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>My Borrowing History</h3>

        <?php if ($history_result->num_rows === 0): ?>
            <div class="history-empty">
                <span class="icon"></span>
                <p style="font-size:1rem;">You haven't borrowed any books yet.</p>
                <a href="?tab=catalog" class="btn btn-red btn-small" style="margin-top:0.8rem;">Browse the Catalog</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>TX #</th>
                        <th>Book Title</th>
                        <th>Author</th>
                        <th>ISBN</th>
                        <th>Year</th>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Qty</th>
                        <th>Date Borrowed</th>
                        <th>Due Date</th>
                        <th>Date Returned</th>
                        <th>Librarian</th>
                        <th>Librarian ID</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($tx = $history_result->fetch_assoc()):
                    $is_overdue = ($tx['transactionStatus'] === 'borrowed'
                                   && !empty($tx['due_date'])
                                   && strtotime($tx['due_date']) < time());
                    $status     = $is_overdue ? 'overdue' : $tx['transactionStatus'];
                    $badges     = [
                        'borrowed' => '<span class="badge badge-borrowed">Borrowed</span>',
                        'returned' => '<span class="badge badge-returned">Returned</span>',
                        'overdue'  => '<span class="badge badge-overdue">⚠️ Overdue</span>',
                    ];
                    $student_name    = htmlspecialchars($tx['student_name']    ?? $tx['student_username']);
                    $librarian_name  = $tx['librarian_name']
                                        ? htmlspecialchars($tx['librarian_name'])
                                        : ($tx['librarian_username'] ? htmlspecialchars($tx['librarian_username']) : '<span class="text-muted">—</span>');
                    $librarian_id    = $tx['librarian_id']
                                        ? '#' . str_pad($tx['librarian_id'], 5, '0', STR_PAD_LEFT)
                                        : '—';
                ?>
                <tr <?= $is_overdue ? 'class="overdue-row"' : '' ?>>
                    <td class="tx-id">#<?= $tx['id'] ?></td>
                    <td><strong><?= htmlspecialchars($tx['book_title']) ?></strong></td>
                    <td><?= htmlspecialchars($tx['book_author']) ?></td>
                    <td><?= $tx['book_isbn'] ? htmlspecialchars($tx['book_isbn']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $tx['year_published'] ?: '—' ?></td>
                    <td><?= $student_name ?></td>
                    <td><code>#<?= str_pad($tx['student_id'], 5, '0', STR_PAD_LEFT) ?></code></td>
                    <td><?= $tx['quantity'] ?></td>
                    <td><?= $tx['createdDate']   ? date('M d, Y', strtotime($tx['createdDate']))   : '—' ?></td>
                    <td><?= $tx['due_date']       ? date('M d, Y', strtotime($tx['due_date']))       : '—' ?></td>
                    <td><?= $tx['returned_date']  ? date('M d, Y', strtotime($tx['returned_date'])) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $librarian_name ?></td>
                    <td><code><?= $librarian_id ?></code></td>
                    <td><?= $badges[$status] ?? $badges['borrowed'] ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="alert alert-info" style="font-size:0.87rem;">
        For concerns about your borrowing record, please visit the library counter or contact the librarian.
    </div>

</main>

<?php endif; ?>

</body>
</html>