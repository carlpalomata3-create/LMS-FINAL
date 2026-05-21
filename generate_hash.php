<?php
// ============================================================
// generate_hash.php — ONE-CLICK PASSWORD + NAME FIXER
// Visit this file in your browser ONCE, then DELETE it.
// ============================================================
session_start();
require_once 'db.php';

// Add full_name column if it doesn't exist yet
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(150) DEFAULT NULL AFTER username");

$accounts = [
    'admin'     => ['password' => 'admin123',   'full_name' => 'System Administrator',  'role' => 'admin'],
    'librarian' => ['password' => 'admin123',   'full_name' => 'Maria Santos',           'role' => 'librarian'],
    'student'   => ['password' => 'student123', 'full_name' => 'Carl Michael Palomata',  'role' => 'student'],
];

$results = [];

foreach ($accounts as $username => $data) {
    $hash = password_hash($data['password'], PASSWORD_BCRYPT);

    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows === 0) {
        $ins = $conn->prepare("INSERT INTO users (username, full_name, password, role) VALUES (?, ?, ?, ?)");
        $ins->bind_param("ssss", $username, $data['full_name'], $hash, $data['role']);
        $ok = $ins->execute();
        $ins->close();
        $results[] = ['user' => $username, 'action' => 'INSERTED', 'ok' => $ok];
    } else {
        $stmt = $conn->prepare("UPDATE users SET password = ?, full_name = ? WHERE username = ?");
        $stmt->bind_param("sss", $hash, $data['full_name'], $username);
        $ok = $stmt->execute();
        $stmt->close();
        $results[] = ['user' => $username, 'action' => 'UPDATED', 'ok' => $ok];
    }
    $check->close();
}

// Verify passwords
$verify = [];
foreach ($accounts as $username => $data) {
    $v = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $v->bind_param("s", $username);
    $v->execute();
    $row = $v->get_result()->fetch_assoc();
    $v->close();
    $verify[$username] = $row ? password_verify($data['password'], $row['password']) : false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Password Fix — SSCR Library</title>
<style>
  body { font-family: sans-serif; max-width: 650px; margin: 3rem auto; padding: 1rem; }
  h2  { color: #B5121B; }
  .ok   { color: #1a7a45; font-weight: bold; }
  .fail { color: #B5121B; font-weight: bold; }
  table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
  th, td { padding: 0.7rem 1rem; border: 1px solid #ddd; text-align: left; font-size:0.9rem; }
  th { background: #f5f5f5; }
  .warn { background: #fff3cd; border: 1px solid #ffc107; padding: 1rem; border-radius: 6px; margin-top: 1.5rem; }
  .btn { display: inline-block; margin-top: 1.5rem; padding: 0.7rem 1.5rem; background: #B5121B; color: white; border-radius: 6px; text-decoration: none; font-weight: bold; }
</style>
</head>
<body>
<h2>SSCR Library — Account Fix Tool</h2>

<table>
  <tr><th>Username</th><th>Full Name</th><th>Password</th><th>Action</th><th>Login Test</th></tr>
  <?php foreach ($accounts as $username => $data):
    $res = array_values(array_filter($results, fn($r) => $r['user'] === $username))[0] ?? null;
  ?>
  <tr>
    <td><strong><?= $username ?></strong></td>
    <td><?= htmlspecialchars($data['full_name']) ?></td>
    <td><code><?= $data['password'] ?></code></td>
    <td><?= $res ? ($res['ok'] ? '<span class="ok">'.$res['action'].'</span>' : '<span class="fail">❌ FAILED</span>') : '?' ?></td>
    <td><?= $verify[$username] ? '<span class="ok">Works!</span>' : '<span class="fail">❌ Broken</span>' ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<?php $allOk = !in_array(false, $verify); ?>
<?php if ($allOk): ?>
  <p class="ok">All accounts working! You can now log in.</p>
  <a href="login.php" class="btn">→ Go to Login Page</a>
<?php else: ?>
  <p class="fail">Some accounts still have issues. Check your db.php credentials.</p>
<?php endif; ?>

<div class="warn">
  <strong>Delete this file from your server after use!</strong>
</div>
</body>
</html>