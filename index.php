<?php
require_once __DIR__ . '/db.php';

$genderLabels   = function_exists('getGenderLabels')   ? getGenderLabels($pdo)   : [];
$examTypeLabels = function_exists('getExamTypeLabels') ? getExamTypeLabels($pdo) : [];
$subjectLabels  = function_exists('getSubjectLabels')  ? getSubjectLabels($pdo)  : [];

$gradeLabels = [];
if (function_exists('getGradeLabels')) {
    try {
        $gradeLabels = getGradeLabels($pdo);
    } catch (Throwable $e) {
        $gradeLabels = [];
    }
}

if (!$gradeLabels) {
    // Works even if db.php has not been updated yet, or the grades table
    // has not been imported in phpMyAdmin.
    $gradeLabels = [
        'A1' => 'A1',
        'B2' => 'B2',
        'B3' => 'B3',
        'C4' => 'C4',
        'C5' => 'C5',
        'C6' => 'C6',
        'D7' => 'D7',
        'E8' => 'E8',
        'F9' => 'F9',
    ];
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function renderOptions(array $map, string $placeholder, string $selected = ''): void
{
    $placeholderSelected = $selected === '' ? ' selected' : '';
    echo '<option value="" disabled' . $placeholderSelected . '>' . h($placeholder) . '</option>';
    foreach ($map as $code => $label) {
        $isSelected = (string) $code === $selected ? ' selected' : '';
        echo '<option value="' . h((string) $code) . '"' . $isSelected . '>' . h((string) $label) . '</option>';
    }
}

$defaultSubjectRows = [
    'english-language',
    'mathematics',
    '',
    '',
    '',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Elewa University — Admission Application</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="app">

  <aside class="rail">
    <div class="rail-crest">
      <span class="rail-crest-mark">EU</span>
      <div>
        <p class="rail-crest-name">Elewa</p>
        <p class="rail-crest-name">University</p>
      </div>
    </div>

    <ol class="steps">
      <li class="step is-active" data-step="1">
        <span class="step-index">1</span>
        <span class="step-label">Biodata</span>
      </li>
      <li class="step" data-step="2">
        <span class="step-index">2</span>
        <span class="step-label">Exam Grades</span>
      </li>
      <li class="step" data-step="3">
        <span class="step-index">3</span>
        <span class="step-label">JAMB Result</span>
      </li>
      <li class="step" data-step="4">
        <span class="step-index">4</span>
        <span class="step-label">Review &amp; Submit</span>
      </li>
    </ol>

    <p class="rail-note">Applications for the 2026/2027 session close 30 November 2026. Already applied? <a href="check_admission.php">Check your admission status</a>.</p>
  </aside>

  <main class="panel">
    <form id="admission-form" method="POST" action="process.php" novalidate>

      <section class="form-step is-active" data-step-panel="1">
        <header class="step-header">
          <p class="step-eyebrow">Step 1 of 4</p>
          <h1>Biodata</h1>
          <p class="step-hint">Enter your details exactly as they appear on your birth certificate or national ID.</p>
        </header>

        <fieldset>
          <legend>Personal information</legend>

          <div class="field-row">
            <div class="field">
              <label for="surname">Surname</label>
              <input type="text" id="surname" name="surname" required>
            </div>
            <div class="field">
              <label for="firstname">First name</label>
              <input type="text" id="firstname" name="firstname" required>
            </div>
            <div class="field">
              <label for="othernames">Other names</label>
              <input type="text" id="othernames" name="othernames">
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="dob">Date of birth</label>
              <input type="date" id="dob" name="dob" required>
            </div>
            <div class="field">
              <label for="gender">Gender</label>
              <select id="gender" name="gender" required>
                <?php renderOptions($genderLabels, 'Select'); ?>
              </select>
            </div>
            <div class="field">
              <label for="nationality">Nationality</label>
              <input type="text" id="nationality" name="nationality" value="Nigerian" required>
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="state-of-origin">State of origin</label>
              <input type="text" id="state-of-origin" name="stateOfOrigin" required>
            </div>
            <div class="field">
              <label for="lga">Local government area</label>
              <input type="text" id="lga" name="lga" required>
            </div>
          </div>
        </fieldset>

        <fieldset>
          <legend>Contact information</legend>

          <div class="field-row">
            <div class="field">
              <label for="phone">Phone number</label>
              <input type="tel" id="phone" name="phone" required>
            </div>
            <div class="field">
              <label for="email">Email address</label>
              <input type="email" id="email" name="email" required>
            </div>
          </div>

          <div class="field">
            <label for="address">Home address</label>
            <textarea id="address" name="address" rows="2" required></textarea>
          </div>
        </fieldset>

        <fieldset>
          <legend>Next of kin</legend>

          <div class="field-row">
            <div class="field">
              <label for="kin-name">Full name</label>
              <input type="text" id="kin-name" name="kinName" required>
            </div>
            <div class="field">
              <label for="kin-relationship">Relationship</label>
              <input type="text" id="kin-relationship" name="kinRelationship" required>
            </div>
            <div class="field">
              <label for="kin-phone">Phone number</label>
              <input type="tel" id="kin-phone" name="kinPhone" required>
            </div>
          </div>
        </fieldset>

        <div class="step-actions">
          <span></span>
          <button type="button" class="btn-primary" data-action="next">Continue to Exam Grades</button>
        </div>
      </section>

      <section class="form-step" data-step-panel="2">
        <header class="step-header">
          <p class="step-eyebrow">Step 2 of 4</p>
          <h1>Examination Grades</h1>
          <p class="step-hint">Enter your WAEC and/or NECO results. Add a row for each subject — a minimum of five, including English Language and Mathematics.</p>
        </header>

        <fieldset>
          <legend>Examination details</legend>

          <div class="field-row">
            <div class="field">
              <label for="exam-type">Examination body</label>
              <select id="exam-type" name="examType" required>
                <?php renderOptions($examTypeLabels, 'Select'); ?>
              </select>
            </div>
            <div class="field">
              <label for="exam-number">Examination number</label>
              <input type="text" id="exam-number" name="examNumber" required>
            </div>
            <div class="field">
              <label for="exam-year">Examination year</label>
              <input type="number" id="exam-year" name="examYear" min="2000" max="2026" required>
            </div>
          </div>
        </fieldset>

        <fieldset>
          <legend>Subjects and grades</legend>

          <div class="subject-table">
            <div class="subject-table-head">
              <span>Subject</span>
              <span>Grade</span>
              <span></span>
            </div>

            <div class="subject-rows" id="subject-rows">
              <?php foreach ($defaultSubjectRows as $index => $selectedSubject): ?>
              <div class="subject-row">
                <select name="subject[]" required>
                  <?php renderOptions($subjectLabels, 'Select subject', $selectedSubject); ?>
                </select>
                <select name="grade[]" required>
                  <?php renderOptions($gradeLabels, 'Grade'); ?>
                </select>
                <button type="button" class="btn-remove-row" data-action="remove-subject" aria-label="Remove subject"<?= $index < 2 ? ' disabled' : '' ?>>&times;</button>
              </div>
              <?php endforeach; ?>
            </div>

            <button type="button" class="btn-add-subject" data-action="add-subject">+ Add another subject</button>
          </div>
        </fieldset>

        <div class="step-actions">
          <button type="button" class="btn-secondary" data-action="back">Back to Biodata</button>
          <button type="button" class="btn-primary" data-action="next">Continue to JAMB Result</button>
        </div>
      </section>

      <section class="form-step" data-step-panel="3">
        <header class="step-header">
          <p class="step-eyebrow">Step 3 of 4</p>
          <h1>JAMB Result</h1>
          <p class="step-hint">Enter your JAMB registration number and total UTME score exactly as they appear on your result slip.</p>
        </header>

        <fieldset>
          <legend>UTME result</legend>

          <div class="field-row">
            <div class="field">
              <label for="jamb-reg-no">JAMB registration number</label>
              <input type="text" id="jamb-reg-no" name="jambRegNo" placeholder="e.g. 12345678AB" required>
            </div>
            <div class="field">
              <label for="jamb-score">Total score</label>
              <input type="number" id="jamb-score" name="jambScore" min="0" max="400" required>
            </div>
          </div>
        </fieldset>

        <div class="step-actions">
          <button type="button" class="btn-secondary" data-action="back">Back to Exam Grades</button>
          <button type="button" class="btn-primary" data-action="next">Continue to Review</button>
        </div>
      </section>

      <section class="form-step" data-step-panel="4">
        <header class="step-header">
          <p class="step-eyebrow">Step 4 of 4</p>
          <h1>Review &amp; Submit</h1>
          <p class="step-hint">Check that everything below is correct before you submit. You can go back to any step to make changes.</p>
        </header>

        <div class="review-group">
          <div class="review-group-head">
            <h3>Biodata</h3>
            <button type="button" class="btn-edit" data-jump="0">Edit</button>
          </div>
          <dl class="review-list" id="review-biodata"></dl>
        </div>

        <div class="review-group">
          <div class="review-group-head">
            <h3>Examination grades</h3>
            <button type="button" class="btn-edit" data-jump="1">Edit</button>
          </div>
          <dl class="review-list" id="review-exam"></dl>
        </div>

        <div class="review-group">
          <div class="review-group-head">
            <h3>JAMB result</h3>
            <button type="button" class="btn-edit" data-jump="2">Edit</button>
          </div>
          <dl class="review-list" id="review-jamb"></dl>
        </div>

        <fieldset>
          <legend>Declaration</legend>
          <label class="checkbox-field">
            <input type="checkbox" id="declaration" name="declaration" required>
            <span>I declare that the information provided in this application is true and correct to the best of my knowledge.</span>
          </label>
        </fieldset>

        <div class="step-actions">
          <button type="button" class="btn-secondary" data-action="back">Back to JAMB Result</button>
          <button type="submit" class="btn-primary">Submit Application</button>
        </div>
      </section>

    </form>
  </main>

</div>

<script src="script.js" defer></script>

</body>
</html>