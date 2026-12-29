<?php
// Elewa University — Admission Application handler
// Receives the POSTed form data, sanitizes it, stores it in MySQL,
// and renders a confirmation page using the same visual system.

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function clean($value) {
    return htmlspecialchars(trim((string) ($value ?? '')), ENT_QUOTES, 'UTF-8');
}

// Lookup labels now come from the database (seeded via schema.sql).
$subjectLabels  = getSubjectLabels($pdo);
$examTypeLabels = getExamTypeLabels($pdo);
$genderLabels   = getGenderLabels($pdo);

// ---- Biodata ----
$surname       = clean($_POST['surname'] ?? '');
$firstname     = clean($_POST['firstname'] ?? '');
$othernames    = clean($_POST['othernames'] ?? '');
$dob           = clean($_POST['dob'] ?? '');
$gender        = clean($_POST['gender'] ?? '');
$nationality   = clean($_POST['nationality'] ?? '');
$stateOfOrigin = clean($_POST['stateOfOrigin'] ?? '');
$lga           = clean($_POST['lga'] ?? '');
$phone         = clean($_POST['phone'] ?? '');
$email         = clean($_POST['email'] ?? '');
$address       = clean($_POST['address'] ?? '');
$kinName       = clean($_POST['kinName'] ?? '');
$kinRelation   = clean($_POST['kinRelationship'] ?? '');
$kinPhone      = clean($_POST['kinPhone'] ?? '');

// ---- Examination grades ----
$examType   = clean($_POST['examType'] ?? '');
$examNumber = clean($_POST['examNumber'] ?? '');
$examYear   = clean($_POST['examYear'] ?? '');
$subjects   = $_POST['subject'] ?? [];
$grades     = $_POST['grade'] ?? [];

$subjectRows = [];
if (is_array($subjects)) {
    foreach ($subjects as $i => $subject) {
        $subject = clean($subject);
        $grade   = clean(is_array($grades) ? ($grades[$i] ?? '') : '');
        if ($subject !== '' && $grade !== '' && isset($subjectLabels[$subject])) {
            $subjectRows[] = [
                'code'  => $subject,
                'label' => $subjectLabels[$subject],
                'grade' => $grade,
            ];
        }
    }
}

// ---- JAMB result ----
$jambRegNo = clean($_POST['jambRegNo'] ?? '');
$jambScore = clean($_POST['jambScore'] ?? '');

// ---- Declaration ----
$declared = isset($_POST['declaration']);

if (!$declared || $surname === '' || $firstname === '' || $email === '') {
    header('Location: index.php');
    exit;
}

// Reject unknown lookup codes rather than violating foreign keys.
$genderKey   = array_key_exists($gender, $genderLabels) ? $gender : null;
$examTypeKey = array_key_exists($examType, $examTypeLabels) ? $examType : null;

$reference = 'ELU-' . date('Y') . '-' . strtoupper(substr(uniqid('', true), -6));
$fullName  = trim($firstname . ' ' . $othernames . ' ' . $surname);
$examLabel = $examTypeKey !== null ? $examTypeLabels[$examTypeKey] : ($examType !== '' ? $examType : '—');
$genderLabel = $genderKey !== null ? $genderLabels[$genderKey] : ($gender !== '' ? $gender : '—');

function dash($value) {
    return $value !== '' ? $value : '—';
}

$dobSql = null;
if ($dob !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
    $dobSql = $dob;
}

$jambScoreSql = null;
if ($jambScore !== '' && ctype_digit($jambScore)) {
    $jambScoreSql = (int) $jambScore;
}

try {
    $pdo->beginTransaction();

    $insertStudent = $pdo->prepare(
        'INSERT INTO students (
            reference, surname, firstname, othernames, dob, gender,
            nationality, state_of_origin, lga, phone, email, address,
            kin_name, kin_relationship, kin_phone,
            exam_type, exam_number, exam_year,
            jamb_reg_no, jamb_score, declared
        ) VALUES (
            :reference, :surname, :firstname, :othernames, :dob, :gender,
            :nationality, :state_of_origin, :lga, :phone, :email, :address,
            :kin_name, :kin_relationship, :kin_phone,
            :exam_type, :exam_number, :exam_year,
            :jamb_reg_no, :jamb_score, :declared
        )'
    );

    $insertStudent->execute([
        ':reference'        => $reference,
        ':surname'          => $surname,
        ':firstname'        => $firstname,
        ':othernames'       => $othernames,
        ':dob'              => $dobSql,
        ':gender'           => $genderKey,
        ':nationality'      => $nationality,
        ':state_of_origin'  => $stateOfOrigin,
        ':lga'              => $lga,
        ':phone'            => $phone,
        ':email'            => $email,
        ':address'          => $address,
        ':kin_name'         => $kinName,
        ':kin_relationship' => $kinRelation,
        ':kin_phone'        => $kinPhone,
        ':exam_type'        => $examTypeKey,
        ':exam_number'      => $examNumber,
        ':exam_year'        => $examYear,
        ':jamb_reg_no'      => $jambRegNo,
        ':jamb_score'       => $jambScoreSql,
        ':declared'         => $declared ? 1 : 0,
    ]);

    $studentId = (int) $pdo->lastInsertId();

    if ($subjectRows) {
        $insertGrade = $pdo->prepare(
            'INSERT INTO student_subjects (student_id, subject_code, grade)
             VALUES (:student_id, :subject_code, :grade)'
        );
        foreach ($subjectRows as $row) {
            $insertGrade->execute([
                ':student_id'   => $studentId,
                ':subject_code' => $row['code'],
                ':grade'        => $row['grade'],
            ]);
        }
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // In production, log $e->getMessage() instead of exposing it.
    http_response_code(500);
    echo 'We could not save your application. Please try again or contact Admissions.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Application Submitted — Elewa University</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="styles.css">
<link rel="stylesheet" href="styles-confirmation.css">
<style>
  /* Fallback so the page still looks finished if styles.css
     does not define confirmation layout rules. */
  .confirmation-page .confirmation { max-width: 42rem; margin: 0 auto; padding: 2rem 0 3.5rem; }
  .confirmation-badge { display:inline-flex; align-items:center; justify-content:center; width:3.25rem; height:3.25rem; border-radius:999px; background:#0f6b4c; color:#fff; font-size:1.45rem; margin-bottom:1.1rem; }
  .reference-chip { display:inline-flex; align-items:baseline; gap:.65rem; margin:1.15rem 0 .25rem; padding:.7rem 1rem; background:#f3f7f4; border:1px solid #d5e3db; border-radius:.5rem; }
  .reference-chip span { color:#5b6d64; font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; font-weight:600; }
  .reference-chip strong { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; color:#0f6b4c; letter-spacing:.04em; }
  .confirmation-actions { display:flex; flex-wrap:wrap; gap:.75rem; margin-top:2rem; }
</style>
</head>
<body>
<div class="app confirmation-page">
  <aside class="rail">
    <div class="rail-crest">
      <span class="rail-crest-mark">EU</span>
      <div>
        <p class="rail-crest-name">Elewa</p>
        <p class="rail-crest-name">University</p>
      </div>
    </div>
    <ol class="steps">
      <li class="step is-complete" data-step="1">
        <span class="step-index">1</span>
        <span class="step-label">Biodata</span>
      </li>
      <li class="step is-complete" data-step="2">
        <span class="step-index">2</span>
        <span class="step-label">Exam Grades</span>
      </li>
      <li class="step is-complete" data-step="3">
        <span class="step-index">3</span>
        <span class="step-label">JAMB Result</span>
      </li>
      <li class="step is-active" data-step="4">
        <span class="step-index">4</span>
        <span class="step-label">Submitted</span>
      </li>
    </ol>
    <p class="rail-note">Keep your reference number. Admissions may contact you at the email you provided.</p>
  </aside>
  <main class="panel">
    <div class="confirmation" tabindex="-1">
      <div class="confirmation-badge" aria-hidden="true">✓</div>
      <p class="step-eyebrow">Application received</p>
      <h1>Application submitted</h1>
      <p>Thank you, <?= $firstname ?> — Elewa University has received your admission application for the 2026/2027 session.</p>
      <div class="reference-chip">
        <span>Reference</span>
        <strong><?= $reference ?></strong>
      </div>
      <div class="review-group">
        <div class="review-group-head">
          <h3>Applicant</h3>
        </div>
        <dl class="review-list">
          <div><dt>Full name</dt><dd><?= dash($fullName) ?></dd></div>
          <div><dt>Date of birth</dt><dd><?= dash($dob) ?></dd></div>
          <div><dt>Gender</dt><dd><?= $genderLabel ?></dd></div>
          <div><dt>Nationality</dt><dd><?= dash($nationality) ?></dd></div>
          <div><dt>State of origin</dt><dd><?= dash($stateOfOrigin) ?></dd></div>
          <div><dt>LGA</dt><dd><?= dash($lga) ?></dd></div>
          <div><dt>Phone number</dt><dd><?= dash($phone) ?></dd></div>
          <div><dt>Email address</dt><dd><?= dash($email) ?></dd></div>
          <div><dt>Home address</dt><dd><?= dash($address) ?></dd></div>
          <div><dt>Next of kin</dt><dd><?= dash($kinName) ?> (<?= dash($kinRelation) ?>)</dd></div>
          <div><dt>Next of kin phone</dt><dd><?= dash($kinPhone) ?></dd></div>
        </dl>
      </div>
      <div class="review-group">
        <div class="review-group-head">
          <h3>Examination grades</h3>
        </div>
        <dl class="review-list">
          <div><dt>Examination body</dt><dd><?= $examLabel ?></dd></div>
          <div><dt>Examination number</dt><dd><?= dash($examNumber) ?></dd></div>
          <div><dt>Examination year</dt><dd><?= dash($examYear) ?></dd></div>
          <?php if (!$subjectRows): ?>
            <div><dt>Subjects</dt><dd>—</dd></div>
          <?php else: ?>
            <?php foreach ($subjectRows as $row): ?>
              <div><dt><?= $row['label'] ?></dt><dd><?= $row['grade'] ?></dd></div>
            <?php endforeach; ?>
          <?php endif; ?>
        </dl>
      </div>
      <div class="review-group">
        <div class="review-group-head">
          <h3>JAMB result</h3>
        </div>
        <dl class="review-list">
          <div><dt>Registration number</dt><dd><?= dash($jambRegNo) ?></dd></div>
          <div><dt>Total score</dt><dd><?= dash($jambScore) ?></dd></div>
        </dl>
      </div>
      <p class="confirmation-note">Keep this reference number safe. You will need it for any follow-up enquiries with the Admissions Office.</p>
      <div class="confirmation-actions">
        <button type="button" class="btn-primary" onclick="window.print()">Print confirmation</button>
        <a class="btn-secondary" href="index.php">Start another application</a>
        <a class="btn-secondary" href="check_admission.php?reference=<?= urlencode($reference) ?>">Check admission status</a>
      </div>
    </div>
  </main>
</div>
<script>
  document.querySelector('.confirmation')?.focus();
</script>
</body>
</html>