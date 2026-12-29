<?php
require_once __DIR__ . '/admin_lib.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php?page=candidates');
    exit;
}

$id     = (int) ($_POST['id'] ?? 0);
$status = strtolower(trim((string) ($_POST['admission_status'] ?? 'pending')));
$reason = trim((string) ($_POST['admission_reason'] ?? ''));
$q      = trim((string) ($_POST['q'] ?? ''));

if ($id < 1 || !array_key_exists($status, admissionStatuses())) {
    header('Location: admin_dashboard.php?page=candidates');
    exit;
}

$decidedAt = $status === 'pending' ? null : date('Y-m-d H:i:s');

$stmt = $pdo->prepare(
    'UPDATE students
     SET admission_status = :status,
         admission_reason = :reason,
         decided_at = :decided_at
     WHERE id = :id'
);
$stmt->execute([
    ':status'     => $status,
    ':reason'     => $reason !== '' ? $reason : null,
    ':decided_at' => $decidedAt,
    ':id'         => $id,
]);

header('Location: admin_dashboard.php?page=view&id=' . $id . dashboardQuery($q));
exit;