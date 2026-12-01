<?php loadPartial('question-head') ?>

<?php
$subjectLabel   = ucwords(str_replace('_', ' ', (string) ($subject ?? '')));
$taskLabel      = (string) ($taskLabel ?? ucfirst((string) ($task ?? 'exam')));
$termLabel      = (string) ($termLabel ?? '');
$headerText     = trim((string) ($headerText ?? ''));
$totalQuestions = (int) ($totalQuestions ?? 0);
$durationSeconds = (int) ($durationSeconds ?? 0);
$endsAt         = (int) ($endsAt ?? 0);
$bankId         = (int) ($bankId ?? 0);
$task           = (string) ($task ?? 'exam');

// First question data for initial render
$firstQ = !empty($questions) ? $questions[0] : null;
?>

<style>
.sim-banner {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 9999;
    background: linear-gradient(90deg, #1e40af 0%, #2563eb 100%);
    color: #fff;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,.18);
    font-size: .93rem;
}
.sim-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,.18);
    border-radius: 999px;
    padding: 3px 12px;
    font-weight: 700;
    font-size: .82rem;
    letter-spacing: .02em;
    white-space: nowrap;
}
.sim-info {
    flex: 1;
    font-size: .88rem;
    opacity: .9;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.sim-end-btn {
    background: #fff !important;
    color: #1e40af !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 6px 16px !important;
    font-weight: 700 !important;
    font-size: .85rem !important;
    cursor: pointer;
    text-decoration: none !important;
    white-space: nowrap;
    transition: background .15s, color .15s;
}
.sim-end-btn:hover {
    background: #dbeafe !important;
}
.exam-shell { margin-top: 48px; }

/* Score summary in overlay */
.sim-score-box {
    background: #f0fdf4;
    border: 1.5px solid #86efac;
    border-radius: 10px;
    padding: 14px 18px;
    margin: 12px 0 16px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.sim-score-number {
    font-size: 2rem;
    font-weight: 900;
    color: #166534;
    line-height: 1;
}
.sim-score-label {
    font-size: .88rem;
    color: #15803d;
    font-weight: 600;
}
.sim-score-pct {
    margin-left: auto;
    font-size: 1.2rem;
    font-weight: 800;
    color: #166534;
}
.sim-score-warning {
    background: #fef2f2;
    border: 1px solid #fca5a5;
    color: #991b1b;
    border-radius: 10px;
    padding: 10px 14px;
    margin: 0 0 14px;
    font-size: .85rem;
    font-weight: 700;
}
#simEndOverlay .exam-submit-card {
    width: min(540px, 100%);
}
#simEndOverlay .exam-submit-actions {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}
#simEndOverlay .exam-submit-actions.is-correction-actions {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
@media (max-width: 768px) {
    #simEndOverlay .exam-submit-actions,
    #simEndOverlay .exam-submit-actions.is-correction-actions {
        grid-template-columns: 1fr;
    }
}
.sim-correction-btn {
    min-height: 48px;
    border-radius: 14px;
    border: 1px solid #86efac;
    background: #f0fdf4;
    color: #166534;
    font-weight: 800;
}
.sim-correction-btn:hover {
    background: #dcfce7;
}
.sim-correction-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin: 0 0 12px;
    font-size: .82rem;
    color: #475569;
    font-weight: 600;
}
.sim-correction-meta-tag {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    padding: 3px 10px;
    color: #1e293b;
    font-weight: 700;
}
.sim-correction-meta-key-error {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #991b1b;
}
.answer-map-item.sim-map-correct {
    border-color: #86efac;
    background: #f0fdf4;
    color: #166534;
}
.answer-map-item.sim-map-wrong {
    border-color: #fca5a5;
    background: #fef2f2;
    color: #991b1b;
}
.answer-map-item.sim-map-error {
    box-shadow: inset 0 0 0 2px #dc2626;
}
.answer-map-item.active.sim-map-correct,
.answer-map-item.active.sim-map-wrong {
    box-shadow: 0 0 0 2px #2563eb;
}
.answer-map-dot.sim-dot-correct { background: #22c55e; }
.answer-map-dot.sim-dot-wrong { background: #ef4444; }
.answer-map-dot.sim-dot-error { background: #dc2626; border: 1px solid #991b1b; }
</style>

<!-- Simulation banner -->
<div class="sim-banner" role="banner" aria-label="Simulation mode">
    <span class="sim-badge" id="simBannerBadge">🎓 Simulation Mode</span>
    <span class="sim-info">
        <?= htmlspecialchars($subjectLabel, ENT_QUOTES, 'UTF-8') ?>
        &middot; <?= htmlspecialchars($studentClass ?? '', ENT_QUOTES, 'UTF-8') ?>
        &middot; <?= htmlspecialchars($taskLabel, ENT_QUOTES, 'UTF-8') ?>
        <?php if ($task === 'exam' && $termLabel !== ''): ?>
            &middot; <?= htmlspecialchars($termLabel, ENT_QUOTES, 'UTF-8') ?>
        <?php elseif ($headerText !== ''): ?>
            &middot; <?= htmlspecialchars($headerText, ENT_QUOTES, 'UTF-8') ?>
        <?php endif; ?>
    </span>
    <button type="button" class="sim-end-btn" id="simEndBannerBtn">⏹ End Simulation</button>
</div>

<div class="transition transition-1 is-active"></div>
<div class="exam-shell">
    <!-- Heading row -->
    <div class="heading">
        <span class="leave-room-link" style="cursor:pointer;color:inherit;" id="simHeadingEndBtn">&larr; End Simulation</span>
        <div class="info info-compact">
            <span class="meta-chip"><span class="meta-label">Subject:</span><span class="meta-value"><?= htmlspecialchars($subjectLabel, ENT_QUOTES, 'UTF-8') ?></span></span>
            <span class="meta-chip"><span class="meta-label">Class:</span><span class="meta-value"><?= htmlspecialchars((string) ($studentClass ?? ''), ENT_QUOTES, 'UTF-8') ?></span></span>
            <span class="meta-chip"><span class="meta-label">Task:</span><span class="meta-value"><?= htmlspecialchars($taskLabel, ENT_QUOTES, 'UTF-8') ?></span></span>
            <?php if ($task === 'exam' && $termLabel !== ''): ?>
                <span class="meta-chip"><span class="meta-label">Term:</span><span class="meta-value"><?= htmlspecialchars($termLabel, ENT_QUOTES, 'UTF-8') ?></span></span>
            <?php elseif ($headerText !== ''): ?>
                <span class="meta-chip"><span class="meta-label">Header:</span><span class="meta-value"><?= htmlspecialchars($headerText, ENT_QUOTES, 'UTF-8') ?></span></span>
            <?php endif; ?>
            <span class="meta-chip"><span class="meta-label">Mode:</span><span class="meta-value" id="simHeaderModeValue" style="color:#2563eb;font-weight:700;">Simulation</span></span>
        </div>
    </div>

    <!-- Timer -->
    <div
        class="exam-timer"
        id="examTimer"
        data-end-time="<?= $endsAt ?>"
        data-server-time="<?= time() ?>"
        data-duration="<?= $durationSeconds ?>">
        <p class="timer-kicker" id="timerKicker"><?= $durationSeconds > 0 ? 'Countdown' : 'No Timer' ?></p>
        <p class="timer-value" id="timerValue"><?= $durationSeconds > 0 ? '--:--' : 'No limit' ?></p>
        <div class="timer-bar">
            <span class="timer-progress" id="timerProgress"></span>
        </div>
    </div>

    <!-- Answer map -->
    <aside class="answer-map" aria-label="Answer map">
        <div class="answer-map-head">
            <h2 id="answerMapTitle">Saved Answers</h2>
            <p id="answerMapCounter">1 / <?= $totalQuestions ?></p>
        </div>
        <div class="answer-map-grid" id="answerMapGrid">
            <?php for ($i = 0; $i < $totalQuestions; $i++): ?>
                <button
                    type="button"
                    class="answer-map-item<?= $i === 0 ? ' active' : '' ?>"
                    data-jump-index="<?= $i ?>"
                    aria-label="Question <?= $i + 1 ?>, not answered"
                    aria-current="<?= $i === 0 ? 'step' : 'false' ?>">
                    <?= $i + 1 ?>
                </button>
            <?php endfor; ?>
        </div>
        <div class="answer-map-legend" id="answerMapLegend">
            <span><i class="answer-map-dot answered"></i> Saved</span>
            <span><i class="answer-map-dot flagged"></i> Flagged</span>
            <span><i class="answer-map-dot active"></i> Current</span>
        </div>
        <p class="answer-map-hint" id="answerMapHint">Click any number to jump.</p>
    </aside>

    <!-- Questions container -->
    <div class="questions-container exam-paper">
        <!-- Calculator tool -->
        <div class="exam-tool-row" id="calculatorAnchor">
            <button
                type="button"
                class="mini-calculator-toggle"
                id="calculatorToggle"
                aria-expanded="false"
                aria-controls="calculatorPanel">
                <span class="mini-calculator-toggle-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false">
                        <rect x="5" y="3" width="14" height="18" rx="3"></rect>
                        <rect x="8" y="6" width="8" height="3" rx="1"></rect>
                        <path d="M8 12h2"></path>
                        <path d="M14 12h2"></path>
                        <path d="M8 16h2"></path>
                        <path d="M14 16h2"></path>
                    </svg>
                </span>
                <span class="sr-only">Open calculator</span>
            </button>
        </div>

        <section class="mini-calculator-panel" id="calculatorPanel" aria-label="Mini calculator" hidden>
            <div class="mini-calculator-head" id="calculatorDragHandle">
                <div>
                    <p class="mini-calculator-kicker">Quick Tool</p>
                    <h2>Calculator</h2>
                </div>
                <div class="mini-calculator-head-actions">
                    <button type="button" class="mini-calculator-control" id="calculatorMinimize" aria-label="Minimize calculator">-</button>
                    <button type="button" class="mini-calculator-close" id="calculatorClose" aria-label="Close calculator">x</button>
                </div>
            </div>
            <div class="mini-calculator-body" id="calculatorBody">
                <div class="calculator-shell">
                    <div class="calculator-stage">
                        <p class="mini-calculator-note">Keyboard supported. Trig uses degrees and inverse trig returns degrees.</p>
                        <div class="calculator-display-card">
                            <label class="sr-only" for="calculatorDisplay">Calculator display</label>
                            <input type="text" class="mini-calculator-display" id="calculatorDisplay" value="" inputmode="decimal" autocomplete="off" spellcheck="false" placeholder="0" />
                            <div class="calculator-display-meta">
                                <p class="calculator-memory-status" id="calculatorMemoryStatus" aria-live="polite">Memory: 0</p>
                                <p class="calculator-display-hint">Type numbers or use the keys</p>
                            </div>
                        </div>
                        <div class="calculator-tool-stack">
                            <div class="calculator-mode-switch" role="tablist" aria-label="Calculator mode">
                                <button type="button" class="calculator-mode-btn active" data-mode="basic" aria-selected="true">Basic</button>
                                <button type="button" class="calculator-mode-btn" data-mode="scientific" aria-selected="false">Sci</button>
                            </div>
                            <div class="calculator-quick-tools">
                                <button type="button" class="calculator-section-toggle" id="calculatorMemoryToggle" aria-expanded="false" aria-controls="calculatorMemoryPanel">Memory</button>
                                <button type="button" class="calculator-section-toggle" id="calculatorHistoryToggle" aria-expanded="false" aria-controls="calculatorHistoryCard">History</button>
                            </div>
                        </div>
                        <div class="calculator-drawer-stack">
                            <div class="calculator-memory-row" id="calculatorMemoryPanel" aria-label="Calculator memory controls" hidden>
                                <button type="button" class="calculator-key calculator-key-soft" data-calc-action="memory-clear">MC</button>
                                <button type="button" class="calculator-key calculator-key-soft" data-calc-action="memory-recall">MR</button>
                                <button type="button" class="calculator-key calculator-key-soft" data-calc-action="memory-add">M+</button>
                                <button type="button" class="calculator-key calculator-key-soft" data-calc-action="memory-subtract">M-</button>
                            </div>
                            <section class="calculator-history-card" id="calculatorHistoryCard" aria-label="Recent calculations" hidden>
                                <div class="calculator-history-head">
                                    <p>History</p>
                                    <button type="button" class="calculator-history-clear" data-calc-action="history-clear">Clear</button>
                                </div>
                                <div class="calculator-history-list" id="calculatorHistoryList">
                                    <p class="calculator-history-empty">No calculations yet.</p>
                                </div>
                            </section>
                            <div class="calculator-scientific-panel" id="calculatorScientificPanel" hidden>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="sin(">sin</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="cos(">cos</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="tan(">tan</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="sqrt(">sqrt</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="asin(">sin^-1</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="acos(">cos^-1</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="atan(">tan^-1</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="log(">log</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="pi">pi</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="^">x^y</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-value="%">%</button>
                                <button type="button" class="calculator-key calculator-key-soft calculator-key-function" data-calc-action="sign">+/-</button>
                            </div>
                        </div>
                    </div>
                    <div class="calculator-pad-card">
                        <div class="mini-calculator-grid" aria-label="Calculator keys">
                            <button type="button" class="calculator-key calculator-key-soft" data-calc-action="clear">C</button>
                            <button type="button" class="calculator-key calculator-key-soft" data-calc-action="backspace">DEL</button>
                            <button type="button" class="calculator-key calculator-key-soft" data-calc-value="(">(</button>
                            <button type="button" class="calculator-key calculator-key-soft" data-calc-value=")">)</button>
                            <button type="button" class="calculator-key" data-calc-value="7">7</button>
                            <button type="button" class="calculator-key" data-calc-value="8">8</button>
                            <button type="button" class="calculator-key" data-calc-value="9">9</button>
                            <button type="button" class="calculator-key calculator-key-operator" data-calc-value="/">/</button>
                            <button type="button" class="calculator-key" data-calc-value="4">4</button>
                            <button type="button" class="calculator-key" data-calc-value="5">5</button>
                            <button type="button" class="calculator-key" data-calc-value="6">6</button>
                            <button type="button" class="calculator-key calculator-key-operator" data-calc-value="*">*</button>
                            <button type="button" class="calculator-key" data-calc-value="1">1</button>
                            <button type="button" class="calculator-key" data-calc-value="2">2</button>
                            <button type="button" class="calculator-key" data-calc-value="3">3</button>
                            <button type="button" class="calculator-key calculator-key-operator" data-calc-value="-">-</button>
                            <button type="button" class="calculator-key" data-calc-value="0">0</button>
                            <button type="button" class="calculator-key" data-calc-value=".">.</button>
                            <button type="button" class="calculator-key calculator-key-soft" data-calc-value="%">%</button>
                            <button type="button" class="calculator-key calculator-key-operator" data-calc-value="+">+</button>
                            <button type="button" class="calculator-key calculator-key-equals" data-calc-action="equals">=</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Question area -->
        <p class="exam-question-number" id="simQuestionNumber">Question 1</p>
        <p class="question" id="simQuestionText"><?= htmlspecialchars((string) ($firstQ['question'] ?? ''), ENT_QUOTES, 'UTF-8') ?>?</p>

        <div class="question-image-wrap" id="simImageWrap" style="<?= empty($firstQ['image_path']) ? 'display:none' : '' ?>">
            <img
                src="<?= htmlspecialchars((string) ($firstQ['image_path'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                alt="Question visual"
                class="question-image"
                id="simQuestionImage" />
        </div>

        <!-- Flag + status row -->
        <div class="exam-action-strip">
            <button type="button" class="exam-flag-toggle" id="flagToggle" aria-pressed="false">Flag for Review</button>
            <div class="autosave-status" id="autosaveStatus" aria-live="polite" style="color:#2563eb;font-weight:600;">Simulation — not saved</div>
        </div>

        <!-- Correction summary (shown in correction mode) -->
        <div id="simCorrectionSummaryWrap" hidden></div>

        <!-- Answer choices -->
        <div id="simChoicesWrap">
            <?php
            $letters = ['A', 'B', 'C', 'D'];
            $choiceFields = ['choice1', 'choice2', 'choice3', 'choice4'];
            foreach ($letters as $li => $letter):
                $choiceId   = 'choice' . strtolower($letter);
                $choiceText = (string) ($firstQ[$choiceFields[$li]] ?? '');
            ?>
                <label class="choice option-label" for="<?= htmlspecialchars($choiceId, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="radio" name="choice" id="<?= htmlspecialchars($choiceId, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($choiceText, ENT_QUOTES, 'UTF-8') ?>" />
                    <span class="option-letter"><?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="option-text"><?= htmlspecialchars($choiceText, ENT_QUOTES, 'UTF-8') ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <!-- Navigation buttons -->
        <div class="buttons">
            <button class="button" type="button" id="simPrevBtn" style="display:none;">Previous</button>
            <button class="button button-soft" type="button" id="simReviewBtn">Review Answers</button>
            <button class="button" type="button" id="simNextBtn">Save and Next &rightarrow;</button>
        </div>
    </div><!-- /.questions-container -->
</div><!-- /.exam-shell -->

<!-- End simulation overlay -->
<div class="exam-submit-overlay" id="simEndOverlay" aria-hidden="true">
    <div class="exam-submit-card" role="dialog" aria-modal="true" aria-labelledby="simEndTitle">
        <p class="exam-submit-kicker" id="simEndKicker">End Simulation</p>
        <h2 id="simEndTitle">Finished reviewing?</h2>
        <p class="exam-submit-copy" id="simEndCopy">You are about to end this simulation. No answers are saved or scored on the server.</p>
        <div id="simScoreSummary"></div>
        <div class="exam-submit-actions">
            <button type="button" class="button exam-submit-secondary" id="simEndCancel">Keep Going</button>
            <button type="button" class="button sim-correction-btn" id="simViewCorrectionBtn">View Correction</button>
            <a href="/teacher/simulate" class="button exam-submit-primary" id="simBackToBanksLink">Back to Banks</a>
        </div>
    </div>
</div>

<!-- Review answers overlay -->
<div class="exam-submit-overlay" id="reviewAnswersOverlay" aria-hidden="true">
    <div class="exam-submit-card review-answers-card" role="dialog" aria-modal="true" aria-labelledby="reviewAnswersTitle">
        <p class="exam-submit-kicker">Review Answers</p>
        <h2 id="reviewAnswersTitle">Check your paper</h2>
        <p class="exam-submit-copy">Jump to any question before ending.</p>
        <div class="review-answers-summary" id="reviewAnswersSummary"></div>
        <div class="review-answers-grid" id="reviewAnswersGrid"></div>
        <div class="exam-submit-actions">
            <button type="button" class="button exam-submit-secondary" id="reviewAnswersClose">Keep Working</button>
            <button type="button" class="button exam-submit-primary" id="reviewAnswersEnd">End Simulation</button>
        </div>
    </div>
</div>

<script>
(() => {
    // ── Data injected from PHP ──────────────────────────────────────────────
    let questionsData = <?= json_encode(
        json_decode($questionsJson, true) ?? [],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;
    if (!Array.isArray(questionsData) || questionsData.length === 0) { questionsData = []; }

    const totalQuestions  = <?= (int) $totalQuestions ?>;
    const endTime         = <?= (int) $endsAt ?>;
    const duration        = <?= (int) $durationSeconds ?>;
    const serverTime      = <?= time() ?>;

    // Preload images
    const preloadImages = <?= json_encode(
        array_values(array_filter(array_map('strval', (array) ($preloadImages ?? [])), 'strlen')),
        JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
    ) ?>;
    preloadImages.forEach((src) => { if (src) { (new Image()).src = src; } });

    // ── State ───────────────────────────────────────────────────────────────
    let activeIndex      = 0;
    let isCorrectionMode = false;
    let timerIntervalId  = null;
    let answers          = new Array(totalQuestions).fill('');
    let flaggedState     = new Array(totalQuestions).fill(false);

    // ── DOM refs ────────────────────────────────────────────────────────────
    const timer                  = document.getElementById('examTimer');
    const timerKicker            = document.getElementById('timerKicker');
    const timerValue             = document.getElementById('timerValue');
    const timerProgress          = document.getElementById('timerProgress');
    const simBannerBadge         = document.getElementById('simBannerBadge');
    const simHeaderModeValue     = document.getElementById('simHeaderModeValue');
    const answerMapTitle         = document.getElementById('answerMapTitle');
    const answerMapGrid          = document.getElementById('answerMapGrid');
    const answerMapCounter       = document.getElementById('answerMapCounter');
    const answerMapLegend        = document.getElementById('answerMapLegend');
    const answerMapHint          = document.getElementById('answerMapHint');
    const simEndOverlay          = document.getElementById('simEndOverlay');
    const simEndTitle            = document.getElementById('simEndTitle');
    const simEndCopy             = document.getElementById('simEndCopy');
    const simScoreSummary        = document.getElementById('simScoreSummary');
    const simEndCancel           = document.getElementById('simEndCancel');
    const simViewCorrectionBtn   = document.getElementById('simViewCorrectionBtn');
    const simEndBannerBtn        = document.getElementById('simEndBannerBtn');
    const simHeadingEndBtn       = document.getElementById('simHeadingEndBtn');
    const reviewAnswersOverlay   = document.getElementById('reviewAnswersOverlay');
    const reviewAnswersGrid      = document.getElementById('reviewAnswersGrid');
    const reviewAnswersSummary   = document.getElementById('reviewAnswersSummary');
    const reviewAnswersClose     = document.getElementById('reviewAnswersClose');
    const reviewAnswersEnd       = document.getElementById('reviewAnswersEnd');
    const questionNumberEl       = document.getElementById('simQuestionNumber');
    const questionTextEl         = document.getElementById('simQuestionText');
    const imageWrap              = document.getElementById('simImageWrap');
    const imageEl                = document.getElementById('simQuestionImage');
    const correctionSummaryWrap  = document.getElementById('simCorrectionSummaryWrap');
    const choicesWrap            = document.getElementById('simChoicesWrap');
    const flagToggle             = document.getElementById('flagToggle');
    const autosaveStatus         = document.getElementById('autosaveStatus');
    const prevBtn                = document.getElementById('simPrevBtn');
    const nextBtn                = document.getElementById('simNextBtn');
    const reviewBtn              = document.getElementById('simReviewBtn');

    // ── Helpers ─────────────────────────────────────────────────────────────
    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const normalizedEquals = (a, b) => {
        const left  = String(a ?? '').trim().toLowerCase();
        const right = String(b ?? '').trim().toLowerCase();
        return left !== '' && right !== '' && left === right;
    };

    const hasValidCorrectAnswer = (q) => {
        const correct = String(q?.correct_answer ?? '').trim();
        if (correct === '') return false;
        return ['choice1', 'choice2', 'choice3', 'choice4'].some((field) =>
            normalizedEquals(q[field] ?? '', correct)
        );
    };

    const optionInputs = () => Array.from(choicesWrap.querySelectorAll('input[type="radio"][name="choice"]'));

    const currentChoiceValue = () => {
        if (isCorrectionMode) return answers[activeIndex] || '';
        const checked = optionInputs().find(i => i.checked);
        return checked ? String(checked.value || '') : '';
    };

    const flashSelectedOption = (input) => {
        optionInputs().forEach(r => {
            const card = r.closest('.option-label');
            if (card) {
                card.classList.toggle('option-selected-live', r === input && r.checked);
                card.classList.remove('option-confirming');
            }
        });
        const sel = input.closest('.option-label');
        if (!sel || !input.checked) return;
        void sel.offsetWidth;
        sel.classList.add('option-confirming');
    };

    // ── Score calculation ───────────────────────────────────────────────────
    const calculateScore = () => {
        let correct = 0;
        questionsData.forEach((q, i) => {
            if (normalizedEquals(answers[i] || '', q.correct_answer || '')) correct++;
        });
        return correct;
    };

    // ── Overlay helpers ─────────────────────────────────────────────────────
    const setOverlay = (el, open) => {
        if (!el) return;
        el.classList.toggle('active', open);
        el.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.classList.toggle('modal-open', open);
    };

    const showEndOverlay = () => {
        if (!isCorrectionMode) {
            answers[activeIndex] = currentChoiceValue();
        }

        const correct      = calculateScore();
        const answered     = answers.filter(a => a !== '').length;
        const pct          = totalQuestions > 0 ? Math.round((correct / totalQuestions) * 100) : 0;
        const invalidCount = questionsData.filter((q) => !hasValidCorrectAnswer(q)).length;

        if (simEndTitle) {
            simEndTitle.textContent = isCorrectionMode ? 'Correction summary' : 'Finished reviewing?';
        }
        if (simEndCopy) {
            simEndCopy.textContent = isCorrectionMode
                ? 'Inspect every question and verify that each stored correct answer matches the intended option.'
                : 'You are about to end this simulation. No answers are saved or scored on the server.';
        }
        if (simEndCancel) {
            simEndCancel.textContent = isCorrectionMode ? 'Back to Correction' : 'Keep Going';
        }
        if (simViewCorrectionBtn) {
            simViewCorrectionBtn.style.display = isCorrectionMode ? 'none' : '';
        }
        const simEndActions = simEndOverlay ? simEndOverlay.querySelector('.exam-submit-actions') : null;
        if (simEndActions) {
            simEndActions.classList.toggle('is-correction-actions', isCorrectionMode);
        }

        const invalidWarningHtml = invalidCount > 0
            ? `<div class="sim-score-warning">${invalidCount} question${invalidCount === 1 ? ' has' : 's have'} a missing or mismatched correct answer key. ${isCorrectionMode ? 'Check the red-bordered items in the question map.' : 'Click <strong>View Correction</strong> to check.'}</div>`
            : '';

        simScoreSummary.innerHTML = `
            <div class="sim-score-box">
                <div>
                    <div class="sim-score-number">${correct}<small style="font-size:1rem;font-weight:600;"> / ${totalQuestions}</small></div>
                    <div class="sim-score-label">${answered} answered &bull; ${totalQuestions - answered} skipped</div>
                </div>
                <div class="sim-score-pct">${pct}%</div>
            </div>
            ${invalidWarningHtml}`;
        setOverlay(simEndOverlay, true);
        setTimeout(() => {
            const focusTarget = (!isCorrectionMode && simViewCorrectionBtn)
                ? simViewCorrectionBtn
                : simEndOverlay.querySelector('a.button');
            if (focusTarget) focusTarget.focus();
        }, 20);
    };

    const enterCorrectionMode = (startIndex = 0) => {
        if (!isCorrectionMode) {
            answers[activeIndex] = currentChoiceValue();
            isCorrectionMode = true;
        }

        if (timerIntervalId) {
            clearInterval(timerIntervalId);
            timerIntervalId = null;
        }
        if (timer) {
            timer.classList.remove('danger', 'expired');
        }
        if (timerKicker) timerKicker.textContent = 'Mode';
        if (timerValue)  timerValue.textContent  = 'Correction';
        if (timerProgress) timerProgress.style.width = '100%';

        if (simBannerBadge) {
            simBannerBadge.textContent = '📋 Simulation — Correction';
        }
        if (simHeaderModeValue) {
            simHeaderModeValue.textContent = 'Correction';
            simHeaderModeValue.style.color = '#166534';
        }
        if (flagToggle) {
            flagToggle.style.display = 'none';
        }
        if (reviewBtn) {
            reviewBtn.style.display = 'none';
        }
        if (answerMapTitle) {
            answerMapTitle.textContent = 'Question Review';
        }
        if (answerMapLegend) {
            const hasErrors = questionsData.some((q) => !hasValidCorrectAnswer(q));
            answerMapLegend.innerHTML = `
                <span><i class="answer-map-dot sim-dot-correct"></i> Correct</span>
                <span><i class="answer-map-dot sim-dot-wrong"></i> Wrong</span>
                <span><i class="answer-map-dot active"></i> Current</span>
                ${hasErrors ? '<span><i class="answer-map-dot sim-dot-error"></i> Key Error</span>' : ''}
            `;
        }
        if (answerMapHint) {
            answerMapHint.textContent = 'Click any number to inspect its correct answer.';
        }

        setOverlay(simEndOverlay, false);
        activeIndex = Math.max(0, Math.min(totalQuestions - 1, startIndex));
        renderQuestion(activeIndex);
    };

    // ── renderQuestion ──────────────────────────────────────────────────────
    const renderQuestion = (index) => {
        const q = questionsData[index];
        if (!q) return;

        // Question number & text
        if (questionNumberEl) questionNumberEl.textContent = `Question ${index + 1}`;
        if (questionTextEl)   questionTextEl.textContent   = (q.question || '') + '?';

        // Image
        if (imageWrap && imageEl) {
            if (q.image_path) {
                imageEl.src = q.image_path;
                imageWrap.style.display = 'block';
            } else {
                imageWrap.style.display = 'none';
            }
        }

        const letters      = ['A', 'B', 'C', 'D'];
        const choiceFields = ['choice1', 'choice2', 'choice3', 'choice4'];
        const savedAnswer  = answers[index] || '';

        if (isCorrectionMode) {
            const correctRaw   = String(q.correct_answer ?? '').trim();
            const validKey     = hasValidCorrectAnswer(q);
            const hasAnswer    = savedAnswer.trim() !== '';
            const isCorrect    = hasAnswer && normalizedEquals(savedAnswer, correctRaw);
            const bankQNum     = q.number !== undefined && q.number !== null && String(q.number).trim() !== ''
                ? String(q.number).trim()
                : String(index + 1);

            if (autosaveStatus) {
                autosaveStatus.textContent = `Correction Mode — Bank Q#${bankQNum}`;
                autosaveStatus.style.color = validKey ? '#166534' : '#991b1b';
            }

            if (correctionSummaryWrap) {
                let summaryClass = 'review-summary-neutral';
                let summaryText  = 'No option was selected for this question. The correct answer is highlighted below.';
                if (!validKey) {
                    summaryClass = 'review-summary-wrong';
                    summaryText  = correctRaw === ''
                        ? 'Warning: No correct answer is set for this question in the bank.'
                        : `Warning: Stored correct answer ("${correctRaw}") does not match any option A–D.`;
                } else if (hasAnswer && isCorrect) {
                    summaryClass = 'review-summary-correct';
                    summaryText  = 'Your selected answer is correct.';
                } else if (hasAnswer && !isCorrect) {
                    summaryClass = 'review-summary-wrong';
                    summaryText  = 'Your selected answer is wrong. The correct answer is highlighted below.';
                }

                const matchedLetters = letters.filter((_, li) =>
                    validKey && normalizedEquals(q[choiceFields[li]] ?? '', correctRaw)
                );
                const keyBadgeClass = validKey ? 'sim-correction-meta-tag' : 'sim-correction-meta-tag sim-correction-meta-key-error';
                const keyLabel = validKey
                    ? `Correct Answer Key: Option ${escapeHtml(matchedLetters.join(', '))} (${escapeHtml(correctRaw)})`
                    : `Stored Answer Key: ${correctRaw !== '' ? escapeHtml(correctRaw) : '(empty)'}`;

                correctionSummaryWrap.hidden = false;
                correctionSummaryWrap.innerHTML = `
                    <p class="review-summary ${summaryClass}">${escapeHtml(summaryText)}</p>
                    <div class="sim-correction-meta">
                        <span class="sim-correction-meta-tag">Bank Question #${escapeHtml(bankQNum)}</span>
                        <span class="${keyBadgeClass}">${keyLabel}</span>
                    </div>
                `;
            }

            if (choicesWrap) {
                choicesWrap.innerHTML = letters.map((letter, li) => {
                    const text            = String(q[choiceFields[li]] || '');
                    const isSelectedOpt   = hasAnswer && normalizedEquals(savedAnswer, text);
                    const isCorrectOpt    = validKey && normalizedEquals(correctRaw, text);
                    let classes           = 'choice option-label option-readonly';
                    if (isSelectedOpt)                 classes += ' option-selected';
                    if (isCorrectOpt)                  classes += ' option-correct';
                    if (isSelectedOpt && !isCorrectOpt) classes += ' option-wrong';

                    let stateBadge = '';
                    if (isSelectedOpt && isCorrectOpt) {
                        stateBadge = '<span class="option-state option-state-correct">Picked: Correct</span>';
                    } else if (isSelectedOpt && !isCorrectOpt) {
                        stateBadge = '<span class="option-state option-state-wrong">Picked: Wrong</span>';
                    } else if (isCorrectOpt) {
                        stateBadge = '<span class="option-state option-state-correct">Correct Answer</span>';
                    }

                    return `<div class="${classes}">
                        <span class="option-letter">${letter}</span>
                        <span class="option-text">${escapeHtml(text)}</span>
                        ${stateBadge}
                    </div>`;
                }).join('');
            }

            if (prevBtn) prevBtn.style.display = index > 0 ? '' : 'none';
            if (nextBtn) {
                const isLast = index === totalQuestions - 1;
                nextBtn.textContent = isLast ? 'Finish Correction' : 'Next →';
                nextBtn.classList.toggle('button-primary', isLast);
            }
        } else {
            if (correctionSummaryWrap) {
                correctionSummaryWrap.hidden = true;
                correctionSummaryWrap.innerHTML = '';
            }

            // Rebuild interactive choices
            if (choicesWrap) {
                choicesWrap.innerHTML = letters.map((letter, li) => {
                    const id        = 'choice' + letter.toLowerCase();
                    const text      = String(q[choiceFields[li]] || '');
                    const isChecked = savedAnswer !== '' && text === savedAnswer;
                    return `<label class="choice option-label${isChecked ? ' option-selected-live' : ''}" for="${id}">
                        <input type="radio" name="choice" id="${id}" value="${escapeHtml(text)}" ${isChecked ? 'checked' : ''} />
                        <span class="option-letter">${letter}</span>
                        <span class="option-text">${escapeHtml(text)}</span>
                    </label>`;
                }).join('');

                // Re-attach change listeners
                optionInputs().forEach(input => {
                    input.addEventListener('change', () => {
                        flashSelectedOption(input);
                        answers[activeIndex] = currentChoiceValue();
                        updateMapVisualState();
                        renderReviewAnswers();
                    });
                    if (input.checked) flashSelectedOption(input);
                });
            }

            // Flag toggle
            if (flagToggle) {
                const isFlagged = !!flaggedState[index];
                flagToggle.classList.toggle('active', isFlagged);
                flagToggle.textContent = isFlagged ? 'Flagged for Review' : 'Flag for Review';
                flagToggle.setAttribute('aria-pressed', isFlagged ? 'true' : 'false');
            }

            // Nav buttons
            if (prevBtn) prevBtn.style.display = index > 0 ? '' : 'none';
            if (nextBtn) {
                const isLast = index === totalQuestions - 1;
                nextBtn.textContent = isLast ? '⏹ End Simulation' : 'Save and Next →';
                nextBtn.classList.remove('button-primary');
            }
        }

        // Counter
        if (answerMapCounter) answerMapCounter.textContent = `${index + 1} / ${totalQuestions}`;

        updateMapVisualState();
        if (!isCorrectionMode) {
            renderReviewAnswers();
        }
    };

    // ── navigateTo ──────────────────────────────────────────────────────────
    const navigateTo = (newIndex) => {
        if (newIndex < 0 || newIndex >= totalQuestions) return;
        if (!isCorrectionMode) {
            answers[activeIndex] = currentChoiceValue();
        }
        activeIndex = newIndex;
        renderQuestion(activeIndex);
    };

    // ── Map visual state ────────────────────────────────────────────────────
    const updateMapVisualState = () => {
        if (!answerMapGrid) return;
        answerMapGrid.querySelectorAll('[data-jump-index]').forEach(node => {
            const idx       = Number(node.getAttribute('data-jump-index') ?? -1);
            const isCurrent = idx === activeIndex;

            if (isCorrectionMode) {
                const q        = questionsData[idx];
                const ans      = answers[idx] || '';
                const validKey = q ? hasValidCorrectAnswer(q) : false;
                const isRight  = validKey && ans !== '' && normalizedEquals(ans, q.correct_answer || '');
                const isWrong  = ans !== '' && (!validKey || !isRight);

                node.classList.remove('answered', 'flagged');
                node.classList.toggle('active',          isCurrent);
                node.classList.toggle('sim-map-correct', isRight);
                node.classList.toggle('sim-map-wrong',   isWrong);
                node.classList.toggle('sim-map-error',   !validKey);
                node.setAttribute('aria-current', isCurrent ? 'step' : 'false');
                return;
            }

            const isAnswered = idx === activeIndex ? currentChoiceValue() !== '' : (answers[idx] || '') !== '';
            const isFlagged  = !!flaggedState[idx];
            node.classList.remove('sim-map-correct', 'sim-map-wrong', 'sim-map-error');
            node.classList.toggle('active',   isCurrent);
            node.classList.toggle('answered', !isCurrent && isAnswered);
            node.classList.toggle('flagged',  isFlagged);
            node.setAttribute('aria-current', isCurrent ? 'step' : 'false');
        });
    };

    // ── Review answers panel ────────────────────────────────────────────────
    const renderReviewAnswers = () => {
        if (!reviewAnswersGrid || !reviewAnswersSummary) return;
        let answeredTotal = 0, flaggedTotal = 0;
        const items = [];
        for (let i = 0; i < totalQuestions; i++) {
            const isAnswered = i === activeIndex ? currentChoiceValue() !== '' : (answers[i] || '') !== '';
            const isFlagged  = !!flaggedState[i];
            if (isAnswered) answeredTotal++;
            if (isFlagged)  flaggedTotal++;
            items.push(`<button type="button" class="review-answer-chip ${isAnswered ? 'answered' : 'unanswered'} ${isFlagged ? 'flagged' : ''} ${i === activeIndex ? 'active' : ''}" data-review-jump="${i}">
                <span>Q${i + 1}</span>
                <small>${isAnswered ? 'Saved' : 'Pending'}${isFlagged ? ' - Flagged' : ''}</small>
            </button>`);
        }
        reviewAnswersSummary.innerHTML = `
            <div class="review-answer-stat"><strong>${answeredTotal}</strong><span>Saved</span></div>
            <div class="review-answer-stat"><strong>${Math.max(0, totalQuestions - answeredTotal)}</strong><span>Pending</span></div>
            <div class="review-answer-stat"><strong>${flaggedTotal}</strong><span>Flagged</span></div>`;
        reviewAnswersGrid.innerHTML = items.join('');
    };

    // ── Timer ───────────────────────────────────────────────────────────────
    if (timer && timerValue && timerProgress) {
        if (endTime <= 0 || duration <= 0) {
            timerProgress.style.width = '0%';
        } else {
            const initNow = Math.floor(Date.now() / 1000);
            const offset  = serverTime > 0 ? (serverTime - initNow) : 0;
            const fmt = (s) => {
                const safe = Math.max(0, s);
                const h = Math.floor(safe / 3600);
                const m = Math.floor((safe % 3600) / 60);
                const sec = safe % 60;
                return h > 0
                    ? `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(sec).padStart(2,'0')}`
                    : `${String(m).padStart(2,'0')}:${String(sec).padStart(2,'0')}`;
            };
            const tick = () => {
                if (isCorrectionMode) return;
                const now       = Math.floor(Date.now() / 1000) + offset;
                const remaining = endTime - now;
                const elapsed   = Math.min(duration, Math.max(0, duration - remaining));
                const pct       = Math.max(0, Math.min(100, (elapsed / duration) * 100));
                timerValue.textContent   = fmt(remaining);
                timerProgress.style.width = `${pct}%`;
                if (remaining <= 60) timer.classList.add('danger');
                if (remaining <= 0) {
                    timer.classList.add('expired');
                    if (timerIntervalId) {
                        clearInterval(timerIntervalId);
                        timerIntervalId = null;
                    }
                    answers[activeIndex] = currentChoiceValue();
                    showEndOverlay();
                }
            };
            tick();
            timerIntervalId = setInterval(tick, 1000);
        }
    }

    // ── Event listeners ─────────────────────────────────────────────────────
    if (prevBtn) prevBtn.addEventListener('click', () => navigateTo(activeIndex - 1));

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (isCorrectionMode) {
                if (activeIndex === totalQuestions - 1) {
                    window.location.href = '/teacher/simulate';
                } else {
                    navigateTo(activeIndex + 1);
                }
                return;
            }
            answers[activeIndex] = currentChoiceValue();
            if (activeIndex === totalQuestions - 1) {
                showEndOverlay();
            } else {
                navigateTo(activeIndex + 1);
            }
        });
    }

    if (flagToggle) {
        flagToggle.addEventListener('click', () => {
            if (isCorrectionMode) return;
            const next = !flaggedState[activeIndex];
            flaggedState[activeIndex] = next;
            flagToggle.classList.toggle('active', next);
            flagToggle.textContent = next ? 'Flagged for Review' : 'Flag for Review';
            flagToggle.setAttribute('aria-pressed', next ? 'true' : 'false');
            updateMapVisualState();
            renderReviewAnswers();
        });
    }

    if (answerMapGrid) {
        answerMapGrid.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-jump-index]');
            if (!btn) return;
            const idx = Number(btn.getAttribute('data-jump-index') ?? -1);
            if (!isNaN(idx) && idx >= 0) navigateTo(idx);
        });
    }

    // End simulation buttons
    const triggerEnd = () => {
        if (!isCorrectionMode) {
            answers[activeIndex] = currentChoiceValue();
        }
        showEndOverlay();
    };
    if (simEndBannerBtn)  simEndBannerBtn.addEventListener('click',  triggerEnd);
    if (simHeadingEndBtn) simHeadingEndBtn.addEventListener('click', triggerEnd);
    if (simViewCorrectionBtn) {
        simViewCorrectionBtn.addEventListener('click', () => enterCorrectionMode(0));
    }
    if (simEndCancel) {
        simEndCancel.addEventListener('click', () => setOverlay(simEndOverlay, false));
    }
    if (simEndOverlay) {
        simEndOverlay.addEventListener('click', (e) => {
            if (e.target === simEndOverlay) setOverlay(simEndOverlay, false);
        });
    }

    // Review overlay
    if (reviewBtn) {
        reviewBtn.addEventListener('click', () => {
            if (isCorrectionMode) return;
            renderReviewAnswers();
            setOverlay(reviewAnswersOverlay, true);
        });
    }
    if (reviewAnswersClose) {
        reviewAnswersClose.addEventListener('click', () => setOverlay(reviewAnswersOverlay, false));
    }
    if (reviewAnswersEnd) {
        reviewAnswersEnd.addEventListener('click', () => {
            setOverlay(reviewAnswersOverlay, false);
            showEndOverlay();
        });
    }
    if (reviewAnswersOverlay) {
        reviewAnswersOverlay.addEventListener('click', (e) => {
            if (e.target === reviewAnswersOverlay) setOverlay(reviewAnswersOverlay, false);
        });
    }
    if (reviewAnswersGrid) {
        reviewAnswersGrid.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-review-jump]');
            if (!btn) return;
            const idx = Number(btn.getAttribute('data-review-jump') ?? -1);
            if (!isNaN(idx) && idx >= 0) {
                setOverlay(reviewAnswersOverlay, false);
                navigateTo(idx);
            }
        });
    }

    // Keyboard shortcuts
    document.addEventListener('keydown', (e) => {
        if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.altKey) return;
        if (simEndOverlay && simEndOverlay.classList.contains('active')) {
            if (e.key === 'Escape') { e.preventDefault(); setOverlay(simEndOverlay, false); }
            return;
        }
        if (reviewAnswersOverlay && reviewAnswersOverlay.classList.contains('active')) {
            if (e.key === 'Escape') { e.preventDefault(); setOverlay(reviewAnswersOverlay, false); }
            return;
        }
        const target = e.target;
        if (target instanceof HTMLElement) {
            if (target.closest('#calculatorPanel')) return;
            const tag = target.tagName;
            const type = target instanceof HTMLInputElement ? String(target.type || '').toLowerCase() : '';
            if (target.isContentEditable || tag === 'TEXTAREA' || tag === 'SELECT' ||
                (tag === 'INPUT' && !['radio', 'checkbox', 'button', 'submit'].includes(type))) return;
        }
        const key = String(e.key || '').toUpperCase();
        if (key === 'ARROWLEFT'  || key === 'P') { e.preventDefault(); if (activeIndex > 0) navigateTo(activeIndex - 1); return; }
        if (key === 'ARROWRIGHT' || key === 'N') {
            e.preventDefault();
            if (activeIndex < totalQuestions - 1) navigateTo(activeIndex + 1);
            return;
        }
        if (isCorrectionMode) return;
        if (!['A', 'B', 'C', 'D'].includes(key)) return;
        const inp = document.getElementById(`choice${key.toLowerCase()}`);
        if (!(inp instanceof HTMLInputElement) || inp.disabled) return;
        e.preventDefault();
        inp.checked = true;
        inp.dispatchEvent(new Event('change', { bubbles: true }));
        inp.focus();
    });

    // ── Calculator (copy from student exam) ─────────────────────────────────
    const calcAnchor   = document.getElementById('calculatorAnchor');
    const calcToggle   = document.getElementById('calculatorToggle');
    const calcPanel    = document.getElementById('calculatorPanel');
    const calcClose    = document.getElementById('calculatorClose');
    const calcDisplay  = document.getElementById('calculatorDisplay');
    const calcDrag     = document.getElementById('calculatorDragHandle');
    const calcBody     = document.getElementById('calculatorBody');
    const calcMinimize = document.getElementById('calculatorMinimize');
    const calcSciPanel = document.getElementById('calculatorScientificPanel');
    const calcModeButtons  = Array.from(document.querySelectorAll('.calculator-mode-btn'));
    const calcMemToggle    = document.getElementById('calculatorMemoryToggle');
    const calcHistToggle   = document.getElementById('calculatorHistoryToggle');
    const calcMemPanel     = document.getElementById('calculatorMemoryPanel');
    const calcHistCard     = document.getElementById('calculatorHistoryCard');
    const calcHistList     = document.getElementById('calculatorHistoryList');
    const calcMemStatus    = document.getElementById('calculatorMemoryStatus');

    if (calcAnchor && calcToggle && calcPanel && calcClose && calcDisplay && calcBody && calcMinimize && calcSciPanel && calcHistList && calcMemStatus && calcMemToggle && calcHistToggle && calcMemPanel && calcHistCard) {
        let calcOpen = false, calcMinimized = false, resultLocked = false, calcMode = 'basic';
        let calcMemory = 0, calcHistory = [], memOpen = false, histOpen = false;
        let userPos = null, dragState = null;

        const setCalcOpen = (open) => {
            calcOpen = open;
            calcPanel.classList.toggle('is-open', open);
            calcToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            calcPanel.hidden = !open;
            calcToggle.classList.toggle('is-active', open);
        };
        const posCalc = () => {
            if (!calcOpen) return;
            const pw = Math.min(380, window.innerWidth - 24);
            let left, top;
            if (userPos) {
                left = Math.min(Math.max(12, userPos.left), Math.max(12, window.innerWidth - pw - 12));
                top  = Math.min(Math.max(12, userPos.top),  Math.max(12, window.innerHeight - calcPanel.offsetHeight - 12));
            } else {
                const r = calcAnchor.getBoundingClientRect();
                left = Math.min(Math.max(12, r.right - pw), Math.max(12, window.innerWidth - pw - 12));
                top  = Math.min(Math.max(12, r.bottom + 10), Math.max(12, window.innerHeight - calcPanel.offsetHeight - 12));
            }
            calcPanel.style.left  = `${left}px`;
            calcPanel.style.top   = `${top}px`;
            calcPanel.style.width = `${pw}px`;
        };
        const setCalcMin = (min) => {
            calcMinimized = min;
            calcPanel.classList.toggle('is-minimized', min);
            calcBody.hidden = min;
            calcMinimize.textContent = min ? '+' : '-';
            calcMinimize.setAttribute('aria-label', min ? 'Restore calculator' : 'Minimize calculator');
            setTimeout(posCalc, 0);
        };
        const setCalcMode = (mode) => {
            calcMode = mode === 'scientific' ? 'scientific' : 'basic';
            calcSciPanel.hidden = calcMode !== 'scientific';
            calcModeButtons.forEach(b => {
                const a = b.getAttribute('data-mode') === calcMode;
                b.classList.toggle('active', a);
                b.setAttribute('aria-selected', a ? 'true' : 'false');
            });
            setTimeout(posCalc, 0);
        };
        const renderCalcMem  = () => { calcMemStatus.textContent = `Memory: ${Number(calcMemory.toFixed(10))}`; };
        const renderCalcHist = () => {
            if (!calcHistory.length) { calcHistList.innerHTML = '<p class="calculator-history-empty">No calculations yet.</p>'; return; }
            calcHistList.innerHTML = calcHistory.map((e, i) =>
                `<button type="button" class="calculator-history-item" data-history-index="${i}">
                    <span class="calculator-history-expression">${e.expression}</span>
                    <span class="calculator-history-result">${e.result}</span>
                </button>`
            ).join('');
        };
        const appendCalc = (val) => {
            if (calcDisplay.value === 'Error') calcDisplay.value = '';
            if (resultLocked) {
                if (/^[+\-*/%^]$/.test(val)) { calcDisplay.value += val; resultLocked = false; return; }
                calcDisplay.value = ''; resultLocked = false;
            }
            calcDisplay.value += val;
        };
        const sanitize = (raw) => String(raw || '').replace(/[^0-9+\-*/().%^ ]+/g, '');
        const tokenize = (raw) => {
            const tokens = [], src = String(raw || '').replace(/\s+/g, '');
            const pat = /asin|acos|atan|sin|cos|tan|sqrt|log|pi|\d*\.\d+|\d+|[()+\-*/%^]/g;
            let m;
            while ((m = pat.exec(src)) !== null) tokens.push(m[0]);
            return tokens.join('') !== src ? null : tokens;
        };
        const DEG = Math.PI / 180;
        const evalTokens = (tokens) => {
            let i = 0;
            const peek  = () => tokens[i];
            const consume = () => tokens[i++];
            const parseExpr = () => {
                let left = parseTerm();
                while (peek() === '+' || peek() === '-') {
                    const op = consume();
                    const right = parseTerm();
                    left = op === '+' ? left + right : left - right;
                }
                return left;
            };
            const parseTerm = () => {
                let left = parsePow();
                while (peek() === '*' || peek() === '/' || peek() === '%') {
                    const op = consume();
                    const right = parsePow();
                    if (op === '*') left = left * right;
                    else if (op === '/') left = left / right;
                    else left = left % right;
                }
                return left;
            };
            const parsePow = () => {
                let base = parseUnary();
                if (peek() === '^') { consume(); base = Math.pow(base, parseUnary()); }
                return base;
            };
            const parseUnary = () => {
                if (peek() === '-') { consume(); return -parsePrimary(); }
                if (peek() === '+') { consume(); return  parsePrimary(); }
                return parsePrimary();
            };
            const parsePrimary = () => {
                const t = peek();
                if (t === undefined) throw new Error('Unexpected end');
                if (t === 'pi') { consume(); return Math.PI; }
                const fns = { sin: v => Math.sin(v * DEG), cos: v => Math.cos(v * DEG), tan: v => Math.tan(v * DEG),
                               asin: v => Math.asin(v) / DEG, acos: v => Math.acos(v) / DEG, atan: v => Math.atan(v) / DEG,
                               sqrt: v => Math.sqrt(v), log: v => Math.log10(v) };
                if (fns[t]) { consume(); if (consume() !== '(') throw new Error('Expected ('); const v = parseExpr(); if (consume() !== ')') throw new Error('Expected )'); return fns[t](v); }
                if (t === '(') { consume(); const v = parseExpr(); if (consume() !== ')') throw new Error('Expected )'); return v; }
                if (/^\d*\.?\d+$/.test(t)) { consume(); return parseFloat(t); }
                throw new Error(`Unknown token: ${t}`);
            };
            const result = parseExpr();
            if (i < tokens.length) throw new Error('Unexpected token');
            return result;
        };
        const doCalcEquals = () => {
            const raw = String(calcDisplay.value || '').trim();
            if (!raw) return;
            try {
                const tokens = tokenize(sanitize(raw));
                if (!tokens) throw new Error('Bad expression');
                const result = evalTokens(tokens);
                const formatted = Number.isFinite(result) ? String(Number(result.toFixed(10))) : 'Error';
                calcHistory.unshift({ expression: raw, result: formatted });
                calcHistory = calcHistory.slice(0, 6);
                renderCalcHist();
                calcDisplay.value = formatted;
                resultLocked = true;
            } catch { calcDisplay.value = 'Error'; resultLocked = false; }
        };
        const handleCalcAction = (action) => {
            switch (action) {
                case 'clear':          calcDisplay.value = ''; resultLocked = false; break;
                case 'backspace':      if (calcDisplay.value !== 'Error') calcDisplay.value = calcDisplay.value.slice(0, -1); break;
                case 'equals':         doCalcEquals(); break;
                case 'sign':           { const v = parseFloat(calcDisplay.value); if (!isNaN(v)) { calcDisplay.value = String(-v); resultLocked = false; } } break;
                case 'memory-clear':   calcMemory = 0; renderCalcMem(); break;
                case 'memory-recall':  calcDisplay.value = String(calcMemory); resultLocked = true; break;
                case 'memory-add':     { const v = parseFloat(calcDisplay.value); if (!isNaN(v)) { calcMemory += v; renderCalcMem(); } } break;
                case 'memory-subtract':{ const v = parseFloat(calcDisplay.value); if (!isNaN(v)) { calcMemory -= v; renderCalcMem(); } } break;
                case 'history-clear':  calcHistory = []; renderCalcHist(); break;
            }
        };

        calcToggle.addEventListener('click', () => { setCalcOpen(!calcOpen); if (calcOpen) setTimeout(posCalc, 0); });
        calcClose.addEventListener('click',  () => setCalcOpen(false));
        calcMinimize.addEventListener('click', () => setCalcMin(!calcMinimized));
        calcModeButtons.forEach(b => b.addEventListener('click', () => setCalcMode(b.getAttribute('data-mode') || 'basic')));
        calcMemToggle.addEventListener('click', () => { memOpen = !memOpen; calcMemPanel.hidden = !memOpen; calcMemToggle.setAttribute('aria-expanded', memOpen ? 'true' : 'false'); setTimeout(posCalc, 0); });
        calcHistToggle.addEventListener('click', () => { histOpen = !histOpen; calcHistCard.hidden = !histOpen; calcHistToggle.setAttribute('aria-expanded', histOpen ? 'true' : 'false'); setTimeout(posCalc, 0); });

        calcPanel.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-calc-action],[data-calc-value]');
            if (!btn) return;
            const action = btn.getAttribute('data-calc-action');
            const val    = btn.getAttribute('data-calc-value');
            if (action) handleCalcAction(action);
            else if (val !== null) appendCalc(val);
        });
        calcPanel.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-history-index]');
            if (!btn) return;
            const idx = parseInt(btn.getAttribute('data-history-index') || '-1', 10);
            if (idx >= 0 && calcHistory[idx]) { calcDisplay.value = calcHistory[idx].result; resultLocked = true; }
        });
        calcDisplay.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); doCalcEquals(); }
        });

        // Drag
        let dragPointer = null;
        calcDrag.addEventListener('pointerdown', (e) => {
            if (e.target === calcMinimize || e.target === calcClose) return;
            dragPointer = { startX: e.clientX, startY: e.clientY, origLeft: calcPanel.offsetLeft, origTop: calcPanel.offsetTop };
            calcDrag.setPointerCapture(e.pointerId);
        });
        calcDrag.addEventListener('pointermove', (e) => {
            if (!dragPointer) return;
            userPos = { left: dragPointer.origLeft + e.clientX - dragPointer.startX, top: dragPointer.origTop + e.clientY - dragPointer.startY };
            posCalc();
        });
        calcDrag.addEventListener('pointerup',  () => { dragPointer = null; });
        calcDrag.addEventListener('pointercancel', () => { dragPointer = null; });

        window.addEventListener('resize', posCalc);
    }

    // ── Init ────────────────────────────────────────────────────────────────
    renderQuestion(0);

})();
</script>

<?php loadPartial('end') ?>
