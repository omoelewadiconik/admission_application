<?php
/** @var PDO $pdo */

$stats = [
    'total'    => (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'pending'  => 0,
    'accepted' => 0,
    'rejected' => 0,
    'avg_jamb' => null,
];
$avg = $pdo->query('SELECT AVG(jamb_score) FROM students WHERE jamb_score IS NOT NULL')->fetchColumn();
if ($avg !== null) {
    $stats['avg_jamb'] = (int) round((float) $avg);
}

try {
    $counts = $pdo->query(
        'SELECT admission_status, COUNT(*) AS total
         FROM students
         GROUP BY admission_status'
    );
    foreach ($counts as $row) {
        $key = (string) $row['admission_status'];
        if (isset($stats[$key])) {
            $stats[$key] = (int) $row['total'];
        }
    }
} catch (PDOException $e) {
    // Column not added yet — keep zeros until students_admission_status.sql is run.
}
?>
<section class="stats">
  <div class="stat"><span>Total</span><strong><?= (int) $stats['total'] ?></strong></div>
  <div class="stat"><span>Pending</span><strong><?= (int) $stats['pending'] ?></strong></div>
  <div class="stat"><span>Accepted</span><strong><?= (int) $stats['accepted'] ?></strong></div>
  <div class="stat"><span>Rejected</span><strong><?= (int) $stats['rejected'] ?></strong></div>
  <div class="stat"><span>Average JAMB</span><strong><?= $stats['avg_jamb'] !== null ? (int) $stats['avg_jamb'] : '—' ?></strong></div>
</section>