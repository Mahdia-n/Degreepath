<?php
require 'config.php';
$title = 'Login';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $statement = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => (int)$user['user_id'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'program_id' => $user['program_id'] ? (int)$user['program_id'] : null,
        ];
        unset($_SESSION['csrf_token']);
        header('Location: index.php'); exit;
    }
    $error = 'Invalid email or password.';
}
include 'includes/header.php'; ?>
<div class="row justify-content-center"><div class="col-md-5"><div class="card"><div class="card-body p-4">
<h1 class="h3 mb-3">Login</h1>
<?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="validate" novalidate><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" data-rule="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-primary w-100">Login</button>
</form><p class="mt-3 mb-0 small">No student account? <a href="register.php">Register</a></p></div></div></div></div>
<?php include 'includes/footer.php'; ?>
