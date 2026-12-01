<?php

require basePath('Framework/Database.php');
require_once basePath('App/controllers/AdminController/shared.php');

$config      = require basePath('config/config-db2.php');
$adminConfig = require basePath('config/config-db.php');

$db      = new Database($config);
$adminDb = new Database($adminConfig);

adminEnsureTeacherUsersSchema($adminDb);
ensureAssessmentConfigsSchema($db);

$assignedSubjects = adminSubjectsFromStorage(Session::get('user')['assigned_subjects'] ?? '');
if (empty($assignedSubjects)) {
    $assignedSubjects = ['english'];
}

$available      = adminAvailableSubjects($adminDb);
$subjectOptions = [];
foreach ($assignedSubjects as $subjectKey) {
    $subjectOptions[$subjectKey] = $available[$subjectKey] ?? ucwords(str_replace('_', ' ', $subjectKey));
}

// Fetch all assessment_configs belonging to the teacher's assigned subjects.
// Each row is a question bank the teacher can simulate.
$placeholders = implode(', ', array_map(fn($i) => ":sub{$i}", array_keys($assignedSubjects)));
$subjectParams = [];
foreach ($assignedSubjects as $i => $subjectKey) {
    $subjectParams["sub{$i}"] = $subjectKey;
}

$bankRows = $db->query(
    "SELECT id, subject, student_class, task_type, header_text, term_key,
            duration_seconds, question_limit, table_name
     FROM   assessment_configs
     WHERE  subject IN ({$placeholders})
     ORDER  BY subject ASC, student_class ASC, task_type ASC, header_text ASC, id ASC",
    $subjectParams
)->fetchAll();

// Only keep banks whose table actually has at least one question.
$banks = [];
foreach ($bankRows as $row) {
    $tbl = safeTableName((string) ($row['table_name'] ?? ''));
    if ($tbl === '_' || $tbl === '') {
        continue;
    }
    try {
        $check = $db->query("SHOW TABLES LIKE :t", ['t' => $tbl])->fetch();
        if (!$check) {
            continue;
        }
        $cnt = (int) ($db->query("SELECT COUNT(*) AS n FROM {$tbl}")->fetch()['n'] ?? 0);
        if ($cnt === 0) {
            continue;
        }
        $row['question_count'] = $cnt;
    } catch (\Exception $e) {
        continue;
    }
    $banks[] = $row;
}

$taskOptions  = assessmentTaskOptions();
$termOptions  = examTermOptions();

loadView('teacher/simulate-list', [
    'banks'          => $banks,
    'subjectOptions' => $subjectOptions,
    'taskOptions'    => $taskOptions,
    'termOptions'    => $termOptions,
]);
