<?php
/** @var PDO $pdo */
/** @var string $q */
/** @var int $viewId */
/** @var bool $compact */

$q = $q ?? '';
$viewId = $viewId ?? 0;
$compact = !empty($compact);

$sql = 'SELECT s.*,
               g.label AS gender_label,
               e.label AS exam_label
        FROM students s
        LEFT JOIN genders g ON g.code = s.gender
        LEFT JOIN exam_types e ON e.code = s.exam_type';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE s.reference LIKE :q
              OR s.surname LIKE :q
              OR s.firstname LIKE :q
              OR s.othernames LIKE :q
              OR s.email LIKE :q
              OR s.phone LIKE :q
              OR s.jamb_reg_no LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY s.created_at DESC, s.id DESC';
if ($compact) {
    $sql .= ' LIMIT 8';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
?>
<section class="card">
  <div class="toolbar">
    <h2><?= $compact ? 'Recent candidates' : 'All candidates' ?></h2>
    <form method="get" action="admin_dashboard.php">
      <input type="hidden" name="page" value="candidates">
      <?php if ($viewId): ?><input type="hidden" name="id" value="<?= (int) $viewId ?>"><?php endif; ?>
      <input type="search" name="q" value="<?= h($q) ?>" placeholder="Search name, email, phone, reference…">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>
  <?php if (!$students): ?>
    <p class="empty">No applications match this view yet.</p>
  <?php else: ?>
    <div style="overflow:auto;">
      <table>
        <thead>
          <tr>
            <th>Reference</th>
            <th>Candidate</th>
            <th>Contact</th>
            <th>JAMB</th>
            <th>Status</th>
            <th>Submitted</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $row): ?>
            <tr class="<?= ((int) $row['id'] === $viewId) ? 'active' : '' ?>">
              <td>
                <a class="ref" href="admin_dashboard.php?page=view&amp;id=<?= (int) $row['id'] ?><?= dashboardQuery($q) ?>"><?= h($row['reference']) ?></a>
              </td>
              <td>
                <strong><?= h(candidateName($row)) ?></strong><br>
                <span class="muted"><?= dash($row['gender_label'] ?? $row['gender']) ?> · <?= dash($row['state_of_origin']) ?></span>
              </td>
              <td>
                <?= dash($row['email']) ?><br>
                <span class="muted"><?= dash($row['phone']) ?></span>
              </td>
              <td><?= $row['jamb_score'] !== null && $row['jamb_score'] !== '' ? (int) $row['jamb_score'] : '—' ?></td>
              <td>
                <?php $status = $row['admission_status'] ?? 'pending'; ?>
                <span class="status-pill status-<?= h($status) ?>"><?= h(admissionStatusLabel($status)) ?></span>
              </td>
              <td class="muted"><?= h(date('d M Y, H:i', strtotime((string) $row['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>