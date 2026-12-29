<?php
/** @var PDO $pdo */
/** @var int $viewId */
/** @var string $q */

$viewId = $viewId ?? 0;
$q = $q ?? '';
$selected = null;
$selectedGrades = [];

if ($viewId > 0) {
    $detail = $pdo->prepare(
        'SELECT s.*,
                g.label AS gender_label,
                e.label AS exam_label
         FROM students s
         LEFT JOIN genders g ON g.code = s.gender
         LEFT JOIN exam_types e ON e.code = s.exam_type
         WHERE s.id = :id'
    );
    $detail->execute([':id' => $viewId]);
    $selected = $detail->fetch() ?: null;

    if ($selected) {
        $gradesStmt = $pdo->prepare(
            'SELECT ss.grade, sub.label AS subject_label
             FROM student_subjects ss
             INNER JOIN subjects sub ON sub.code = ss.subject_code
             WHERE ss.student_id = :id
             ORDER BY sub.sort_order, sub.label'
        );
        $gradesStmt->execute([':id' => $viewId]);
        $selectedGrades = $gradesStmt->fetchAll();
    }
}
?>
<aside class="card">
  <?php if (!$selected): ?>
    <div class="empty">Select a candidate from the list to see the full application.</div>
  <?php else: ?>
    <div class="detail">
      <h2><?= h(candidateName($selected)) ?></h2>
      <p class="muted">Application received <?= h(date('d F Y \a\t H:i', strtotime((string) $selected['created_at']))) ?></p>
      <div class="chip">
        <span>Reference</span>
        <strong><?= h($selected['reference']) ?></strong>
      </div>

      <div class="group">
        <h3>Biodata</h3>
        <dl>
          <div class="kv"><dt>Date of birth</dt><dd><?= dash($selected['dob']) ?></dd></div>
          <div class="kv"><dt>Gender</dt><dd><?= dash($selected['gender_label'] ?? $selected['gender']) ?></dd></div>
          <div class="kv"><dt>Nationality</dt><dd><?= dash($selected['nationality']) ?></dd></div>
          <div class="kv"><dt>State of origin</dt><dd><?= dash($selected['state_of_origin']) ?></dd></div>
          <div class="kv"><dt>LGA</dt><dd><?= dash($selected['lga']) ?></dd></div>
          <div class="kv"><dt>Phone</dt><dd><?= dash($selected['phone']) ?></dd></div>
          <div class="kv"><dt>Email</dt><dd><?= dash($selected['email']) ?></dd></div>
          <div class="kv"><dt>Address</dt><dd><?= dash($selected['address']) ?></dd></div>
          <div class="kv"><dt>Next of kin</dt><dd><?= dash($selected['kin_name']) ?> (<?= dash($selected['kin_relationship']) ?>)</dd></div>
          <div class="kv"><dt>Next of kin phone</dt><dd><?= dash($selected['kin_phone']) ?></dd></div>
        </dl>
      </div>

      <div class="group">
        <h3>Examination grades</h3>
        <dl>
          <div class="kv"><dt>Examination body</dt><dd><?= dash($selected['exam_label'] ?? $selected['exam_type']) ?></dd></div>
          <div class="kv"><dt>Examination number</dt><dd><?= dash($selected['exam_number']) ?></dd></div>
          <div class="kv"><dt>Examination year</dt><dd><?= dash($selected['exam_year']) ?></dd></div>
          <?php if (!$selectedGrades): ?>
            <div class="kv"><dt>Subjects</dt><dd>—</dd></div>
          <?php else: ?>
            <?php foreach ($selectedGrades as $gradeRow): ?>
              <div class="kv"><dt><?= h($gradeRow['subject_label']) ?></dt><dd><?= h($gradeRow['grade']) ?></dd></div>
            <?php endforeach; ?>
          <?php endif; ?>
        </dl>
      </div>

      <div class="group">
        <h3>JAMB result</h3>
        <dl>
          <div class="kv"><dt>Registration number</dt><dd><?= dash($selected['jamb_reg_no']) ?></dd></div>
          <div class="kv"><dt>Total score</dt><dd><?= $selected['jamb_score'] !== null && $selected['jamb_score'] !== '' ? (int) $selected['jamb_score'] : '—' ?></dd></div>
        </dl>
      </div>

      <div class="group">
        <h3>Admission decision</h3>
        <?php $currentStatus = $selected['admission_status'] ?? 'pending'; ?>
        <p class="muted" style="margin:.2rem 0 .8rem;">
          Current status:
          <span class="status-pill status-<?= h($currentStatus) ?>"><?= h(admissionStatusLabel($currentStatus)) ?></span>
          <?php if (!empty($selected['decided_at'])): ?>
            · recorded <?= h(date('d M Y, H:i', strtotime((string) $selected['decided_at']))) ?>
          <?php endif; ?>
        </p>
        <form method="post" action="admin_update_status.php" class="decision-form">
          <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
          <input type="hidden" name="q" value="<?= h($q) ?>">
          <div class="field">
            <label for="admission_status">Status</label>
            <select id="admission_status" name="admission_status" required>
              <?php foreach (admissionStatuses() as $code => $label): ?>
                <option value="<?= h($code) ?>"<?= $currentStatus === $code ? ' selected' : '' ?>><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="admission_reason">Reason</label>
            <textarea id="admission_reason" name="admission_reason" rows="3" placeholder="Why this application is accepted or rejected"><?= h((string) ($selected['admission_reason'] ?? '')) ?></textarea>
          </div>
          <button class="btn btn-primary" type="submit">Save decision</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</aside>