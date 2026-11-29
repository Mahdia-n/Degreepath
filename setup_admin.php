<?php
require 'config.php';
$title = 'Initial Administrator Setup';
$adminExists = (bool)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$errors = [];
if ($adminExists) {
    http_response_code(403);
    exit('An administrator already exists. This setup page is disabled.');
}
if ($adminSetupKey === '') {
    http_response_code(503);
    exit('Administrator setup is not configured. Add a temporary setup key in config.local.php.');
}
$programs = $pdo->query('SELECT program_id, name FROM programs ORDER BY name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $setupKey = $_POST['setup_key'] ?? '';
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $programId = (int)($_POST['program_id'] ?? 0);
    if (!hash_equals($adminSetupKey, $setupKey)) $errors[] = 'Setup key is incorrect.';
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!$programId || !in_array($programId, array_map('intval', array_column($programs, 'program_id')), true)) $errors[] = 'Choose a valid program.';
    if (!$errors) {
        try {
            $statement = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role,program_id) VALUES (?,?,?,?,?)');
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin', $programId]);
            flash('Administrator account created. Remove the temporary setup key from config.local.php.');
            header('Location: login.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'Could not create the account. The email may already be registered.';
        }
    }
}
include 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-6"><div class="card"><div class="card-body p-4">
<h1 class="h3 mb-3">Initial administrator setup</h1>
<p class="text-muted">This page works only before an administrator account exists. After setup, it automatically becomes unavailable.</p>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="validate" novalidate>
<?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Setup key</label><input type="password" name="setup_key" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Full name</label><input name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">Program</label><select name="program_id" class="form-select" required><option value="">Select...</option><?php foreach ($programs as $program): ?><option value="<?= (int)$program['program_id'] ?>"><?= e($program['name']) ?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label">Password (minimum 8 characters)</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-primary">Create administrator</button>
</form></div></div></div></div>
<?php include 'includes/footer.php'; ?>
