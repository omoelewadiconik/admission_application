<?php
// Elewa University — public admission status checker.
// Students look up a decision with their reference number only.
// Contact details and full biodata are never shown on this page.

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function normalizeReference(string $value): string
{
    $value = strtoupper(trim($value));
    return preg_replace('/\s+/', '', $value) ?? '';
}

function statusLabel(?string $status): string
{
    $map = [
        'pending'  => 'Pending',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
    ];
    $status = strtolower(trim((string) $status));
    return $map[$status] ?? 'Pending';
}

$lookupLimit = 8;
$lookupWindow = 600; // 10 minutes
$_SESSION['status_lookups'] = array_values(array_filter(
    $_SESSION['status_lookups'] ?? [],
    static fn($stamp) => is_int($stamp) && $stamp > time() - $lookupWindow
));

$error = '';
$result = null;
$referenceInput = normalizeReference((string) ($_GET['reference'] ?? $_POST['reference'] ?? ''));
$searched = $referenceInput !== '';

if ($searched) {
    if (!preg_match('/^ELU-\d{4}-[A-Z0-9]{5,10}$/', $referenceInput)) {
        $error = 'Enter the reference exactly as it appears on your confirmation, for example ELU-2026-AB12CD.';
    } elseif (count($_SESSION['status_lookups']) >= $lookupLimit) {
        $error = 'Too many checks from this browser. Please wait a few minutes and try again.';
    } else {
        $_SESSION['status_lookups'][] = time();
        try {
            $stmt = $pdo->prepare(
                'SELECT firstname, surname, reference, admission_status, admission_reason, decided_at, created_at
                 FROM students
                 WHERE reference = :reference
                 LIMIT 1'
            );
            $stmt->execute([':reference' => $referenceInput]);
            $result = $stmt->fetch() ?: null;
            if (!$result) {
                $error = 'No application was found for that reference number. Check the code and try again.';
            }
        } catch (PDOException $e) {
            $error = 'The status service is unavailable right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Check admission status — Elewa University</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="styles.css">
<style>
  .checker { max-width: 38rem; }
  .checker h1 { margin: .15rem 0 .4rem; }
  .checker-lead { color: #5b6d64; margin-bottom: 1.25rem; }
  .checker-form { display: grid; gap: .7rem; margin-bottom: 1.4rem; }
  .checker-form label { font-weight: 600; font-size: .9rem; }
  .checker-form input {
    width: 100%; border: 1px solid #d5e3db; border-radius: .45rem;
    padding: .7rem .8rem; font: inherit; letter-spacing: .04em;
  }
  .checker-actions { display: flex; flex-wrap: wrap; gap: .6rem; }
  .notice {
    padding: .75rem .9rem; border-radius: .5rem; margin-bottom: 1rem;
    background: #fdecec; color: #8a1f1f;
  }
  .status-card {
    background: #fff; border: 1px solid #d5e3db; border-radius: .7rem;
    padding: 1rem 1.05rem 1.15rem;
  }
  .status-card h2 { margin: 0 0 .15rem; font-size: 1.35rem; }
  .reference-chip {
    display: inline-flex; align-items: baseline; gap: .65rem;
    margin: .85rem 0 1rem; padding: .7rem 1rem;
    background: #f3f7f4; border: 1px solid #d5e3db; border-radius: .5rem;
  }
  .reference-chip span {
    color: #5b6d64; font-size: .72rem; text-transform: uppercase;
    letter-spacing: .08em; font-weight: 600;
  }
  .reference-chip strong {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    color: #0f6b4c; letter-spacing: .04em;
  }
  .status-pill {
    display: inline-block; border-radius: 999px;
    padding: .2rem .7rem; font-size: .8rem; font-weight: 600;
  }
  .status-pending { background: #eef2f0; color: #4d5e56; }
  .status-accepted { background: #e3f5ea; color: #0f6b4c; }
  .status-rejected { background: #fdecec; color: #8a1f1f; }
  .status-copy { margin: .7rem 0 0; color: #163028; }
  .status-reason {
    margin-top: .9rem; padding: .75rem .85rem;
    background: #f7faf8; border-radius: .45rem; color: #163028;
  }
  .status-reason span { display: block; color: #5b6d64; font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 600; margin-bottom: .25rem; }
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
        <span class="step-label">Apply</span>
      </li>
      <li class="step is-complete" data-step="2">
        <span class="step-index">2</span>
        <span class="step-label">Keep reference</span>
      </li>
      <li class="step is-active" data-step="3">
        <span class="step-index">3</span>
        <span class="step-label">Check status</span>
      </li>
    </ol>
    <p class="rail-note">Use only your own reference number. Do not share it with anyone else.</p>
  </aside>

  <main class="panel">
    <div class="checker">
      <p class="step-eyebrow">2026/2027 session</p>
      <h1>Check admission status</h1>
      <p class="checker-lead">Enter the reference number from your confirmation page. This screen shows the decision only — not your full application file.</p>

      <form class="checker-form" method="get" action="check_admission.php">
        <div>
          <label for="reference">Reference number</label>
          <input
            type="text"
            id="reference"
            name="reference"
            value="<?= h($referenceInput) ?>"
            placeholder="ELU-2026-AB12CD"
            autocomplete="off"
            required
          >
        </div>
        <div class="checker-actions">
          <button type="submit" class="btn-primary">Check status</button>
          <a class="btn-secondary" href="index.php">Back to application form</a>
        </div>
      </form>

      <?php if ($error): ?>
        <div class="notice"><?= h($error) ?></div>
      <?php elseif ($result): ?>
        <?php
          $status = strtolower((string) ($result['admission_status'] ?? 'pending'));
          $displayName = trim($result['firstname'] . ' ' . $result['surname']);
        ?>
        <div class="status-card">
          <h2><?= h($displayName) ?></h2>
          <p class="checker-lead" style="margin-bottom:0;">Application received <?= h(date('d F Y', strtotime((string) $result['created_at']))) ?></p>
          <div class="reference-chip">
            <span>Reference</span>
            <strong><?= h($result['reference']) ?></strong>
          </div>
          <p>
            <span class="status-pill status-<?= h($status) ?>"><?= h(statusLabel($status)) ?></span>
          </p>
          <?php if ($status === 'accepted'): ?>
            <p class="status-copy">Congratulations. Elewa University has offered you admission for the 2026/2027 session. Admissions may contact you with the next steps.</p>
          <?php elseif ($status === 'rejected'): ?>
            <p class="status-copy">This application was not offered admission for the 2026/2027 session.</p>
          <?php else: ?>
            <p class="status-copy">Your application is still being reviewed. Check again later with the same reference number.</p>
          <?php endif; ?>
          <?php if (trim((string) ($result['admission_reason'] ?? '')) !== ''): ?>
            <div class="status-reason">
              <span>Reason from Admissions</span>
              <?= h($result['admission_reason']) ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>