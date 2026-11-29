<?php
require 'config.php';
$title = 'Register';
$errors = [];
$programs = $pdo->query('SELECT program_id, name FROM programs ORDER BY name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $programId = (int)($_POST['program_id'] ?? 0);
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!$programId || !in_array($programId, array_map('intval', array_column($programs, 'program_id')), true)) $errors[] = 'Select a valid program.';
    if (!$errors) {
        try {
            $statement = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role,program_id) VALUES (?,?,?,?,?)');
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'student', $programId]);
            flash('Account created. Please log in.');
            header('Location: login.php'); exit;
        } catch (PDOException $exception) {
            $errors[] = 'That email is already registered.';
        }
    }
}
include 'includes/header.php'; ?>
<div class="row justify-content-center"><div class="col-md-6"><div class="card"><div class="card-body p-4">
<h1 class="h3 mb-3">Create student account</h1>
<?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="validate" novalidate><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Full name</label><input name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" data-rule="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">Degree program</label><select name="program_id" class="form-select" required><option value="">Choose...</option><?php foreach ($programs as $program): ?><option value="<?= (int)$program['program_id'] ?>" <?= (int)($_POST['program_id'] ?? 0) === (int)$program['program_id'] ? 'selected' : '' ?>><?= e($program['name']) ?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label">Password (minimum 8 characters)</label><input type="password" name="password" class="form-control" data-rule="password" required></div>
<div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="confirm" class="form-control" required></div>
<button class="btn btn-primary w-100">Register</button>
</form></div></div></div></div>
<?php include 'includes/footer.php'; ?>
