<?php
require 'config.php'; require_login();
if (is_admin()) { header('Location: courses.php'); exit; }
$title = 'Degree Planner'; $userId = (int)$_SESSION['user']['user_id']; $programId = (int)($_SESSION['user']['program_id'] ?? 0);
$categoryFilter = $_GET['category'] ?? ''; $stateFilter = $_GET['show'] ?? '';
$validCategories = ['Core','Elective','General Education']; $validStates = ['Completed','In Progress','Eligible','Locked'];
if (!in_array($categoryFilter,$validCategories,true)) $categoryFilter = '';
if (!in_array($stateFilter,$validStates,true)) $stateFilter = '';
$query = "SELECT c.course_id,c.code,c.title,c.credits,requirement.category,student.status
 FROM program_requirements requirement JOIN courses c ON c.course_id=requirement.course_id
 LEFT JOIN student_courses student ON student.course_id=c.course_id AND student.user_id=:user_id
 WHERE requirement.program_id=:program_id";
$params = ['user_id'=>$userId,'program_id'=>$programId];
if ($categoryFilter) { $query .= ' AND requirement.category=:category'; $params['category'] = $categoryFilter; }
$statement = $pdo->prepare($query . ' ORDER BY requirement.category,c.code'); $statement->execute($params);
$plannerRows = [];
foreach ($statement->fetchAll() as $row) {
    if ($row['status'] === 'Completed') $row['state'] = 'Completed';
    elseif ($row['status'] === 'In Progress') $row['state'] = 'In Progress';
    else { $row['missing'] = missing_prereqs($pdo,$userId,(int)$row['course_id']); $row['state'] = $row['missing'] ? 'Locked' : 'Eligible'; }
    if (!$stateFilter || $stateFilter === $row['state']) $plannerRows[] = $row;
}
$stateBadge = ['Completed'=>'success','In Progress'=>'warning','Eligible'=>'primary','Locked'=>'danger'];
include 'includes/header.php'; ?>
<h1 class="h2 mb-3">Degree Planner</h1>
<form class="row g-2 mb-3" method="get"><div class="col-md-4"><label class="visually-hidden">Requirement category</label><select name="category" class="form-select"><option value="">All categories</option><?php foreach ($validCategories as $category): ?><option value="<?= e($category) ?>" <?= $categoryFilter === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="visually-hidden">Course state</label><select name="show" class="form-select"><option value="">All states</option><?php foreach ($validStates as $state): ?><option value="<?= e($state) ?>" <?= $stateFilter === $state ? 'selected' : '' ?>><?= e($state) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div><div class="col-md-2"><input id="liveFilter" class="form-control" placeholder="Quick search"></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0" id="filterTable"><thead><tr><th>Category</th><th>Course</th><th>Credits</th><th>State</th><th>Notes</th></tr></thead><tbody>
<?php foreach ($plannerRows as $row): ?><tr><td><?= e($row['category']) ?></td><td><strong><?= e($row['code']) ?></strong> <?= e($row['title']) ?></td><td><?= (int)$row['credits'] ?></td><td><span class="badge text-bg-<?= e($stateBadge[$row['state']]) ?>"><?= e($row['state']) ?></span></td><td class="small text-muted"><?php if ($row['state'] === 'Locked'): ?>Missing: <?= e(implode(', ',$row['missing'])) ?><?php elseif ($row['state'] === 'Eligible'): ?>Prerequisites met<?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$plannerRows): ?><tr><td colspan="5" class="text-center text-muted py-4">No requirements match your filters.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
