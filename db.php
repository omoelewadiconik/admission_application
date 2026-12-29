<?php
// Database connection — update these four values to match your setup.
// Defaults below match a typical local XAMPP/MAMP install (root user, no password).

$host     = '127.0.0.1';
$dbname   = 'elewa_admissions';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // In production, log this instead of showing it to the applicant.
    die('Database connection failed: ' . $e->getMessage());
}

/**
 * Fetch a lookup table as [code => label].
 */
function fetchLookupMap(PDO $pdo, string $table, string $orderBy = 'label'): array
{
    $allowed = ['genders', 'exam_types', 'subjects', 'grades'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Unknown lookup table.');
    }

    $orderColumn = in_array($table, ['subjects', 'grades'], true) ? 'sort_order, label' : $orderBy;
    $sql = "SELECT `code`, `label` FROM `{$table}` ORDER BY {$orderColumn}";
    $map = [];
    foreach ($pdo->query($sql) as $row) {
        $map[$row['code']] = $row['label'];
    }
    return $map;
}

function getGenderLabels(PDO $pdo): array
{
    return fetchLookupMap($pdo, 'genders');
}

function getExamTypeLabels(PDO $pdo): array
{
    return fetchLookupMap($pdo, 'exam_types');
}

function getSubjectLabels(PDO $pdo): array
{
    return fetchLookupMap($pdo, 'subjects');
}

function getGradeLabels(PDO $pdo): array
{
    return fetchLookupMap($pdo, 'grades');
}