<?php loadPartial('teacher-head') ?>
<?php loadPartial('sidebar') ?>
<section>
    <?php loadPartial('header') ?>
    <main>
        <div class="dashboard-head">
            <h1>Simulate Exams</h1>
            <p>Pick a question bank and experience it exactly as your students do.</p>
        </div>

        <?php if (empty($banks)): ?>
            <article class="card empty-card">
                <div class="icon">
                    <i class="fa fa-flask" aria-hidden="true"></i>
                </div>
                <div class="info">
                    <p class="main-text">No question banks found</p>
                    <p class="text">Add questions first via <a href="/teacher/add-question">Set Questions</a>.</p>
                </div>
            </article>
        <?php else: ?>
            <div class="simulate-list">
                <?php foreach ($banks as $bank): ?>
                    <?php
                    $bankSubject   = (string) ($bank['subject']       ?? '');
                    $bankClass     = (string) ($bank['student_class'] ?? '');
                    $bankTask      = normalizeAssessmentTask($bank['task_type'] ?? 'exam');
                    $bankTerm      = normalizeExamTerm($bank['term_key'] ?? 'first_term');
                    $bankHeader    = trim((string) ($bank['header_text'] ?? ''));
                    $bankDuration  = max(0, (int) ($bank['duration_seconds'] ?? 0));
                    $bankLimit     = max(0, (int) ($bank['question_limit']   ?? 0));
                    $bankCount     = (int) ($bank['question_count'] ?? 0);
                    $bankId        = (int) ($bank['id'] ?? 0);

                    $subjectLabel  = htmlspecialchars(ucwords(str_replace('_', ' ', $bankSubject)), ENT_QUOTES, 'UTF-8');
                    $taskLabel     = htmlspecialchars($taskOptions[$bankTask] ?? ucfirst($bankTask),  ENT_QUOTES, 'UTF-8');

                    if ($bankTask === 'exam') {
                        $contextLabel = htmlspecialchars($termOptions[$bankTerm] ?? '1st Term', ENT_QUOTES, 'UTF-8');
                    } else {
                        $contextLabel = $bankHeader !== '' ? htmlspecialchars($bankHeader, ENT_QUOTES, 'UTF-8') : '—';
                    }

                    $durationLabel = $bankDuration > 0
                        ? (($bankDuration >= 3600)
                            ? sprintf('%dh %dm', intdiv($bankDuration, 3600), intdiv($bankDuration % 3600, 60))
                            : sprintf('%d min', intdiv($bankDuration, 60)))
                        : 'No timer';

                    $qLabel = $bankLimit > 0 ? min($bankLimit, $bankCount) : $bankCount;
                    ?>
                    <div class="simulate-card">
                        <div class="simulate-card-body">
                            <div class="simulate-card-icon">
                                <i class="fa fa-book" aria-hidden="true"></i>
                            </div>
                            <div class="simulate-card-info">
                                <p class="simulate-card-title">
                                    <?= $subjectLabel ?> &mdash; <?= htmlspecialchars($bankClass, ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p class="simulate-card-meta">
                                    <span class="sim-badge sim-badge-task"><?= $taskLabel ?></span>
                                    <span class="sim-badge"><?= $contextLabel ?></span>
                                    <span class="sim-badge"><i class="fa fa-question-circle" aria-hidden="true"></i> <?= $qLabel ?> question<?= $qLabel !== 1 ? 's' : '' ?></span>
                                    <span class="sim-badge"><i class="fa fa-clock-o" aria-hidden="true"></i> <?= $durationLabel ?></span>
                                </p>
                            </div>
                        </div>
                        <a href="/teacher/simulate/exam?bank_id=<?= $bankId ?>"
                           class="simulate-play-btn"
                           title="Start simulation"
                           aria-label="Simulate <?= $subjectLabel ?> <?= $taskLabel ?>">
                            <i class="fa fa-play" aria-hidden="true"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</section>
<style>
.simulate-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 24px;
    max-width: 760px;
}

.simulate-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
    transition: box-shadow 0.18s ease, border-color 0.18s ease;
}

.simulate-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 4px 16px rgba(37, 99, 235, 0.08);
}

.simulate-card-body {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    flex: 1;
    min-width: 0;
}

.simulate-card-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #eff6ff;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.simulate-card-info {
    flex: 1;
    min-width: 0;
}

.simulate-card-title {
    font-size: 0.95rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 6px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.simulate-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 0;
}

.sim-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #f1f5f9;
    color: #475569;
    font-size: 0.74rem;
    font-weight: 600;
    padding: 2px 10px;
    border-radius: 999px;
    white-space: nowrap;
}

.sim-badge-task {
    background: #dbeafe;
    color: #1d4ed8;
}

.simulate-play-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #2563eb;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    text-decoration: none;
    flex-shrink: 0;
    transition: background 0.16s ease, transform 0.14s ease;
    padding-left: 3px; /* optical centering for play icon */
}

.simulate-play-btn:hover {
    background: #1d4ed8;
    transform: scale(1.08);
}
</style>
<?php loadPartial('end') ?>
