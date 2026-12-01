<?php

require basePath('Framework/Database.php');
require_once basePath('App/controllers/AdminController/shared.php');

$config      = require basePath('config/config-db2.php');
$adminConfig = require basePath('config/config-db.php');

$db      = new Database($config);
$adminDb = new Database($adminConfig);

ensureAssessmentConfigsSchema($db);

$bankId = max(0, (int) ($_GET['bank_id'] ?? 0));

if ($bankId === 0) {
    redirect('/teacher/simulate');
}

// Verify the bank exists and belongs to the teacher's assigned subjects.
$assignedSubjects = adminSubjectsFromStorage(Session::get('user')['assigned_subjects'] ?? '');
if (empty($assignedSubjects)) {
    $assignedSubjects = ['english'];
}

$bankRow = $db->query(
    'SELECT id, subject, student_class, task_type, header_text, term_key,
            duration_seconds, question_limit, table_name
     FROM   assessment_configs
     WHERE  id = :id',
    ['id' => $bankId]
)->fetch();

if (!$bankRow || !in_array((string) ($bankRow['subject'] ?? ''), $assignedSubjects, true)) {
    redirect('/teacher/simulate');
}

$tbl = safeTableName((string) ($bankRow['table_name'] ?? ''));
if ($tbl === '_' || $tbl === '') {
    redirect('/teacher/simulate');
}

try {
    $tableExists = $db->query("SHOW TABLES LIKE :t", ['t' => $tbl])->fetch();
    if (!$tableExists) {
        redirect('/teacher/simulate');
    }
} catch (\Exception $e) {
    redirect('/teacher/simulate');
}

$limit = max(0, (int) ($bankRow['question_limit'] ?? 0));
if ($limit > 0) {
    $allQuestions = $db->query("SELECT * FROM {$tbl} ORDER BY number ASC LIMIT {$limit}")->fetchAll();
} else {
    $allQuestions = $db->query("SELECT * FROM {$tbl} ORDER BY number ASC")->fetchAll();
}

if (empty($allQuestions)) {
    redirect('/teacher/simulate');
}

// Shuffle for realistic exam feel.
$questions = randomizeQuestionSet($allQuestions);

$durationSeconds  = max(0, (int) ($bankRow['duration_seconds'] ?? 0));
$startedAt        = time();
$endsAt           = $durationSeconds > 0 ? ($startedAt + $durationSeconds) : 0;

$termOptions  = examTermOptions();
$taskOptions  = assessmentTaskOptions();
$task         = normalizeAssessmentTask($bankRow['task_type'] ?? 'exam');
$term         = normalizeExamTerm($bankRow['term_key'] ?? 'first_term');
$headerText   = trim((string) ($bankRow['header_text'] ?? ''));
$subject      = (string) ($bankRow['subject'] ?? '');
$studentClass = (string) ($bankRow['student_class'] ?? '');

$termLabel = $termOptions[$term] ?? '1st Term';
$taskLabel = $taskOptions[$task] ?? ucfirst($task);

// Build preload images list.
$preloadImages = [];
foreach ($questions as $q) {
    if (!empty($q['image_path'])) {
        $preloadImages[] = $q['image_path'];
    }
}

$questionsJson = json_encode($questions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

loadView('teacher/simulate-exam', [
    'bankId'            => $bankId,
    'bankRow'           => $bankRow,
    'subject'           => $subject,
    'studentClass'      => $studentClass,
    'task'              => $task,
    'taskLabel'         => $taskLabel,
    'term'              => $term,
    'termLabel'         => $termLabel,
    'headerText'        => $headerText,
    'questions'         => $questions,
    'questionsJson'     => $questionsJson,
    'preloadImages'     => $preloadImages,
    'totalQuestions'    => count($questions),
    'durationSeconds'   => $durationSeconds,
    'startedAt'         => $startedAt,
    'endsAt'            => $endsAt,
]);
