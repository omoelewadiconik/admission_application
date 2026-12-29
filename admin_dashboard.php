<?php
require_once __DIR__ . '/admin_lib.php';

$admin = requireAdmin();
$page  = (string) ($_GET['page'] ?? 'home');
$allowedPages = ['home', 'candidates', 'view'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'home';
}

$q = trim((string) ($_GET['q'] ?? ''));
$viewId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($page === 'view' && $viewId < 1) {
    $page = 'candidates';
}

require __DIR__ . '/admin_sections/header.php';
require __DIR__ . '/admin_sections/stats.php';

if ($page === 'home') {
    echo '<p class="section-note">Overview of submitted admission applications. Open Candidates for the full list.</p>';
    $compact = true;
    require __DIR__ . '/admin_sections/list_candidates.php';
} elseif ($page === 'candidates') {
    echo '<div class="layout">';
    $compact = false;
    require __DIR__ . '/admin_sections/list_candidates.php';
    require __DIR__ . '/admin_sections/view_candidate.php';
    echo '</div>';
} else {
    echo '<div class="layout">';
    $compact = false;
    require __DIR__ . '/admin_sections/list_candidates.php';
    require __DIR__ . '/admin_sections/view_candidate.php';
    echo '</div>';
}

require __DIR__ . '/admin_sections/footer.php';