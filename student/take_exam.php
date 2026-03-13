<?php
require_once '../includes/config.php';
if (!isLoggedIn() || isAdmin()) redirect(SITE_URL . '/index.php');

$exam_id = (int)($_GET['exam_id'] ?? 0);
$student_id = $_SESSION['user_id'];

if (!$exam_id) redirect(SITE_URL . '/student/dashboard.php');

$now = date('Y-m-d H:i:s');
$exam = $conn->query("
    SELECT e.*, s.name as subject_name 
    FROM exams e LEFT JOIN subjects s ON e.subject_id=s.id
    WHERE e.id=$exam_id AND e.is_active=1
")->fetch_assoc();

if (!$exam) {
    redirect(SITE_URL . '/student/dashboard.php');
}

// Check attempts
$attempts_done = $conn->query("SELECT COUNT(*) as c FROM exam_attempts WHERE exam_id=$exam_id AND student_id=$student_id AND status IN('completed','submitted','timed_out')")->fetch_assoc()['c'];
if ($attempts_done >= $exam['attempts_allowed']) {
    redirect(SITE_URL . '/student/dashboard.php?err=maxattempts');
}

// Check if already in progress
$in_progress = $conn->query("SELECT * FROM exam_attempts WHERE exam_id=$exam_id AND student_id=$student_id AND status='in_progress' ORDER BY id DESC LIMIT 1")->fetch_assoc();

$attempt_id = 0;
if ($in_progress) {
    $attempt_id = $in_progress['id'];
    // Check if time expired
    $elapsed = time() - strtotime($in_progress['start_time']);
    if ($elapsed > ($exam['duration_minutes'] * 60)) {
        // Auto-submit
        $conn->query("UPDATE exam_attempts SET status='timed_out', end_time=NOW(), time_taken_seconds=$elapsed WHERE id=$attempt_id");
        redirect(SITE_URL . "/student/result.php?attempt_id=$attempt_id");
    }
    $remaining = ($exam['duration_minutes'] * 60) - $elapsed;
} else {
    // Create new attempt
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO exam_attempts (exam_id, student_id, attempt_number, ip_address, total_marks) VALUES (?,?,?,?,?)");
    $attempt_num = $attempts_done + 1;
    $total_m = $exam['total_marks'];
    $stmt->bind_param("iiisi", $exam_id, $student_id, $attempt_num, $ip, $total_m);
    $stmt->execute();
    $attempt_id = $conn->insert_id;
    $remaining = $exam['duration_minutes'] * 60;
}

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam'])) {
    $answers = $_POST['answers'] ?? [];
    $total_obtained = 0;

    // Get all questions
    $questions_all = $conn->query("SELECT * FROM questions WHERE exam_id=$exam_id");
    while ($q = $questions_all->fetch_assoc()) {
        $qid = $q['id'];
        $ans = $answers[$qid] ?? null;
        $marks_obtained = 0;
        $is_correct = null;
        $selected_opt = null;
        $text_ans = null;

        if ($q['question_type'] === 'mcq' || $q['question_type'] === 'true_false') {
            if ($ans) {
                $selected_opt = (int)$ans;
                $opt = $conn->query("SELECT is_correct FROM options WHERE id=$selected_opt")->fetch_assoc();
                if ($opt && $opt['is_correct']) {
                    $is_correct = 1;
                    $marks_obtained = $q['marks'];
                    $total_obtained += $marks_obtained;
                } else {
                    $is_correct = 0;
                    $marks_obtained = -$q['negative_marks'];
                    $total_obtained += $marks_obtained;
                }
            }
        } else {
            // Subjective - store text, mark for review
            $text_ans = isset($answers[$qid]) ? $conn->real_escape_string($answers[$qid]) : '';
        }

        // Check if answer exists
        $existing = $conn->query("SELECT id FROM student_answers WHERE attempt_id=$attempt_id AND question_id=$qid")->fetch_assoc();
        if ($existing) {
            $conn->query("UPDATE student_answers SET selected_option_id=" . ($selected_opt ?? 'NULL') . ", text_answer='" . ($text_ans ?? '') . "', is_correct=" . ($is_correct === null ? 'NULL' : $is_correct) . ", marks_obtained=$marks_obtained WHERE id=" . $existing['id']);
        } else {
            $conn->query("INSERT INTO student_answers (attempt_id, question_id, selected_option_id, text_answer, is_correct, marks_obtained) VALUES ($attempt_id, $qid, " . ($selected_opt ?? 'NULL') . ", '" . ($text_ans ?? '') . "', " . ($is_correct === null ? 'NULL' : $is_correct) . ", $marks_obtained)");
        }
    }

    $pct = $exam['total_marks'] > 0 ? round(($total_obtained / $exam['total_marks']) * 100, 2) : 0;
    $elapsed_s = time() - strtotime($in_progress ? $in_progress['start_time'] : 'now');
    $conn->query("UPDATE exam_attempts SET status='submitted', end_time=NOW(), obtained_marks=$total_obtained, percentage=$pct, time_taken_seconds=$elapsed_s WHERE id=$attempt_id");

    redirect(SITE_URL . "/student/result.php?attempt_id=$attempt_id");
}

// Load questions
$order = $exam['shuffle_questions'] ? "ORDER BY RAND()" : "ORDER BY order_num, id";
$questions = $conn->query("SELECT * FROM questions WHERE exam_id=$exam_id $order");
$all_q = [];
while($q = $questions->fetch_assoc()) {
    $opt_order = $exam['shuffle_options'] ? "ORDER BY RAND()" : "ORDER BY order_num";
    $opts = $conn->query("SELECT * FROM options WHERE question_id={$q['id']} $opt_order");
    $q['options'] = [];
    while($o = $opts->fetch_assoc()) $q['options'][] = $o;
    $all_q[] = $q;
}
$total_q = count($all_q);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($exam['title']) ?> — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--text:#e2eaf8;--muted:#7a90b8;--success:#10b981;--error:#ef4444;--warning:#f59e0b}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}

        /* Top bar */
        .exam-topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:14px 24px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
        .exam-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700}
        .exam-meta{font-size:12px;color:var(--muted);margin-top:2px}
        .timer-wrap{display:flex;align-items:center;gap:10px}
        .timer{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;padding:8px 20px;background:var(--card);border:1px solid var(--border);border-radius:12px;min-width:120px;text-align:center;transition:all .3s}
        .timer.warning{border-color:var(--warning);color:var(--warning);animation:pulse .8s ease infinite}
        .timer.danger{border-color:var(--error);color:var(--error);animation:pulse .4s ease infinite}
        @keyframes pulse{0%,100%{box-shadow:none}50%{box-shadow:0 0 20px rgba(239,68,68,.4)}}
        .progress-info{font-size:12px;color:var(--muted)}

        .layout{display:grid;grid-template-columns:1fr 280px;gap:0;min-height:calc(100vh - 65px)}

        /* Questions area */
        .questions-area{padding:28px;overflow-y:auto}
        .q-nav-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px}
        .q-counter{font-family:'Syne',sans-serif;font-size:14px;font-weight:700;color:var(--accent)}
        .q-prev,.q-next{background:var(--card);border:1px solid var(--border);color:var(--text);padding:8px 16px;border-radius:9px;cursor:pointer;font-size:13px;transition:all .2s}
        .q-prev:hover,.q-next:hover{border-color:var(--accent);color:var(--accent)}

        .question-block{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;margin-bottom:20px;display:none;animation:slideQ .3s ease}
        .question-block.active{display:block}
        @keyframes slideQ{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}

        .q-number{font-size:12px;color:var(--muted);margin-bottom:10px;text-transform:uppercase;letter-spacing:0.5px}
        .q-text{font-size:16px;line-height:1.7;margin-bottom:24px;font-weight:500}
        .q-marks{font-size:12px;color:var(--accent);background:rgba(59,130,246,.1);padding:4px 10px;border-radius:20px;display:inline-block;margin-bottom:16px}

        /* MCQ Options */
        .options-list{display:flex;flex-direction:column;gap:10px}
        .option-item{display:flex;align-items:center;gap:14px;padding:14px 18px;background:var(--surface);border:1.5px solid var(--border);border-radius:12px;cursor:pointer;transition:all .25s;user-select:none}
        .option-item:hover{border-color:rgba(59,130,246,.4);background:rgba(59,130,246,.05)}
        .option-item.selected{border-color:var(--accent);background:rgba(59,130,246,.1)}
        .option-item input[type="radio"]{display:none}
        .opt-letter{width:32px;height:32px;border-radius:8px;background:rgba(255,255,255,.06);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;transition:all .25s}
        .option-item.selected .opt-letter{background:var(--accent);color:white}
        .opt-text{font-size:14px;line-height:1.5}

        /* Textarea for subjective */
        .subj-input{width:100%;background:var(--surface);border:1.5px solid var(--border);border-radius:12px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;padding:14px;outline:none;resize:vertical;min-height:120px;transition:all .2s}
        .subj-input:focus{border-color:var(--accent);background:rgba(59,130,246,.05)}

        /* Sidebar */
        .exam-sidebar{background:var(--surface);border-left:1px solid var(--border);padding:24px;display:flex;flex-direction:column;gap:20px}
        .sidebar-section h4{font-family:'Syne',sans-serif;font-size:13px;font-weight:700;margin-bottom:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px}

        /* Question grid navigator */
        .q-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:6px}
        .q-dot{width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;cursor:pointer;border:1px solid var(--border);background:var(--card);color:var(--muted);transition:all .2s}
        .q-dot:hover{border-color:var(--accent);color:var(--accent)}
        .q-dot.answered{background:rgba(16,185,129,.15);border-color:rgba(16,185,129,.4);color:var(--success)}
        .q-dot.current{border-color:var(--accent);background:rgba(59,130,246,.2);color:var(--accent)}

        /* Legend */
        .legend{display:flex;gap:12px;flex-wrap:wrap}
        .leg-item{display:flex;align-items:center;gap:6px;font-size:11px;color:var(--muted)}
        .leg-dot{width:12px;height:12px;border-radius:3px}

        /* Submit button */
        .btn-submit-exam{background:linear-gradient(135deg,var(--success),#059669);color:white;border:none;padding:14px;border-radius:12px;font-family:'Syne',sans-serif;font-size:15px;font-weight:700;cursor:pointer;width:100%;transition:all .2s}
        .btn-submit-exam:hover{transform:translateY(-2px);box-shadow:0 10px 25px rgba(16,185,129,.4)}

        .stats-mini{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:12px}
        .stats-mini .row{display:flex;justify-content:space-between;font-size:13px;padding:4px 0}
        .stats-mini .row span:last-child{color:var(--accent);font-weight:600}

        /* Confirm modal */
        .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:1000;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
        .modal-overlay.show{display:flex}
        .modal{background:var(--card);border:1px solid var(--border);border-radius:20px;padding:32px;max-width:420px;width:90%;text-align:center;animation:modalIn .3s cubic-bezier(.16,1,.3,1)}
        @keyframes modalIn{from{opacity:0;transform:scale(.9)}to{opacity:1;transform:scale(1)}}
        .modal h3{font-family:'Syne',sans-serif;font-size:20px;font-weight:700;margin-bottom:12px}
        .modal p{font-size:14px;color:var(--muted);margin-bottom:24px;line-height:1.6}
        .modal-btns{display:flex;gap:12px}
        .btn-cancel{flex:1;padding:12px;background:var(--surface);border:1px solid var(--border);color:var(--text);border-radius:10px;cursor:pointer;font-size:14px}
        .btn-confirm{flex:1;padding:12px;background:linear-gradient(135deg,var(--success),#059669);border:none;color:white;border-radius:10px;cursor:pointer;font-family:'Syne',sans-serif;font-weight:700;font-size:14px}
    </style>
</head>
<body>

<form method="POST" id="examForm">
    <input type="hidden" name="submit_exam" value="1">
    <?php foreach($all_q as $qi => $q): ?>
    <?php if(!empty($q['options'])): foreach($q['options'] as $o): ?>
    <input type="hidden" name="answers_hidden[<?= $q['id'] ?>]" id="hidden_<?= $q['id'] ?>" value="">
    <?php break; endforeach; endif; ?>
    <?php endforeach; ?>

    <!-- Top Bar -->
    <div class="exam-topbar">
        <div>
            <div class="exam-title"><?= htmlspecialchars($exam['title']) ?></div>
            <div class="exam-meta"><?= htmlspecialchars($exam['subject_name'] ?? '') ?> · <?= $total_q ?> Questions · <?= $exam['total_marks'] ?> Marks</div>
        </div>
        <div class="timer-wrap">
            <div class="progress-info" id="progressInfo">Q <span id="curQ">1</span>/<?= $total_q ?></div>
            <div class="timer" id="timer">00:00:00</div>
        </div>
    </div>

    <div class="layout">
        <!-- Questions -->
        <div class="questions-area">
            <div class="q-nav-header">
                <button type="button" class="q-prev" onclick="navigate(-1)">← Previous</button>
                <span class="q-counter">Question <span id="qNumDisp">1</span> of <?= $total_q ?></span>
                <button type="button" class="q-next" onclick="navigate(1)">Next →</button>
            </div>

            <?php foreach($all_q as $qi => $q): ?>
            <div class="question-block <?= $qi === 0 ? 'active' : '' ?>" id="qblock_<?= $qi ?>">
                <div class="q-number">Question <?= $qi+1 ?> of <?= $total_q ?></div>
                <span class="q-marks">+<?= $q['marks'] ?> Mark<?= $q['marks']>1?'s':'' ?><?= $q['negative_marks']>0?' | -'.$q['negative_marks'].' Negative':'' ?></span>
                <div class="q-text"><?= nl2br(htmlspecialchars($q['question_text'])) ?></div>

                <?php if(!empty($q['options'])): ?>
                <div class="options-list" id="opts_<?= $q['id'] ?>">
                    <?php $letters = ['A','B','C','D','E','F']; ?>
                    <?php foreach($q['options'] as $oi => $opt): ?>
                    <label class="option-item" id="opt_label_<?= $opt['id'] ?>" onclick="selectOption(<?= $q['id'] ?>, <?= $opt['id'] ?>, this)">
                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $opt['id'] ?>">
                        <div class="opt-letter"><?= $letters[$oi] ?? $oi+1 ?></div>
                        <div class="opt-text"><?= htmlspecialchars($opt['option_text']) ?></div>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <textarea name="answers[<?= $q['id'] ?>]" class="subj-input"
                    placeholder="Write your answer here..."
                    onchange="markAnswered(<?= $qi ?>)"><?= htmlspecialchars($_POST['answers'][$q['id']] ?? '') ?></textarea>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <div style="display:flex;gap:12px;margin-top:20px">
                <button type="button" class="q-prev" onclick="navigate(-1)" style="flex:1">← Previous</button>
                <button type="button" class="q-next" onclick="navigate(1)" style="flex:1">Next →</button>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="exam-sidebar">
            <div class="sidebar-section">
                <h4>Question Navigator</h4>
                <div class="q-grid" id="qGrid">
                    <?php foreach($all_q as $qi => $q): ?>
                    <div class="q-dot <?= $qi===0?'current':'' ?>" id="qdot_<?= $qi ?>" onclick="goTo(<?= $qi ?>)"><?= $qi+1 ?></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="sidebar-section">
                <h4>Legend</h4>
                <div class="legend">
                    <div class="leg-item"><div class="leg-dot" style="background:rgba(59,130,246,.3);border:1px solid var(--accent)"></div>Current</div>
                    <div class="leg-item"><div class="leg-dot" style="background:rgba(16,185,129,.2);border:1px solid var(--success)"></div>Answered</div>
                    <div class="leg-item"><div class="leg-dot" style="background:var(--card);border:1px solid var(--border)"></div>Not Visited</div>
                </div>
            </div>

            <div class="sidebar-section">
                <h4>Summary</h4>
                <div class="stats-mini">
                    <div class="row"><span>Total Questions</span><span><?= $total_q ?></span></div>
                    <div class="row"><span>Answered</span><span id="answeredCount">0</span></div>
                    <div class="row"><span>Unanswered</span><span id="unansweredCount"><?= $total_q ?></span></div>
                    <div class="row"><span>Time Limit</span><span><?= $exam['duration_minutes'] ?> min</span></div>
                </div>
            </div>

            <button type="button" class="btn-submit-exam" onclick="showSubmitModal()">
                Submit Exam ✓
            </button>
        </div>
    </div>
</form>

<!-- Confirm Submit Modal -->
<div class="modal-overlay" id="submitModal">
    <div class="modal">
        <div style="font-size:48px;margin-bottom:16px">📤</div>
        <h3>Submit Exam?</h3>
        <p>You have answered <strong id="modal_answered">0</strong> of <strong><?= $total_q ?></strong> questions.<br>Once submitted, you cannot change your answers.</p>
        <div class="modal-btns">
            <button class="btn-cancel" onclick="closeModal()">← Go Back</button>
            <button class="btn-confirm" onclick="submitExam()">Submit Now ✓</button>
        </div>
    </div>
</div>

<!-- Auto-submit modal -->
<div class="modal-overlay" id="timeoutModal">
    <div class="modal">
        <div style="font-size:48px;margin-bottom:16px">⏰</div>
        <h3>Time's Up!</h3>
        <p>Your exam time has ended. Your answers are being auto-submitted now.</p>
    </div>
</div>

<script>
const TOTAL_Q = <?= $total_q ?>;
const REMAINING_SECS = <?= $remaining ?>;
let currentQ = 0;
let answered = new Array(TOTAL_Q).fill(false);
let timeLeft = REMAINING_SECS;

// Timer
function updateTimer() {
    if (timeLeft <= 0) {
        document.getElementById('timeoutModal').classList.add('show');
        setTimeout(() => document.getElementById('examForm').submit(), 2000);
        return;
    }

    const h = Math.floor(timeLeft / 3600);
    const m = Math.floor((timeLeft % 3600) / 60);
    const s = timeLeft % 60;
    const str = [h,m,s].map(v => String(v).padStart(2,'0')).join(':');

    const el = document.getElementById('timer');
    el.textContent = str;

    if (timeLeft <= 300) el.className = 'timer danger';
    else if (timeLeft <= 600) el.className = 'timer warning';

    timeLeft--;
}

setInterval(updateTimer, 1000);
updateTimer();

function navigate(dir) {
    const next = currentQ + dir;
    if (next >= 0 && next < TOTAL_Q) goTo(next);
}

function goTo(idx) {
    document.getElementById('qblock_' + currentQ).classList.remove('active');
    document.getElementById('qdot_' + currentQ).classList.remove('current');

    currentQ = idx;

    document.getElementById('qblock_' + currentQ).classList.add('active');
    document.getElementById('qdot_' + currentQ).classList.add('current');
    document.getElementById('qNumDisp').textContent = currentQ + 1;
    document.getElementById('curQ').textContent = currentQ + 1;
}

function selectOption(qid, optId, labelEl) {
    // Unselect all in this question
    document.querySelectorAll('#opts_' + qid + ' .option-item').forEach(l => l.classList.remove('selected'));
    labelEl.classList.add('selected');
    labelEl.querySelector('input[type="radio"]').checked = true;

    markAnswered(currentQ);
}

function markAnswered(qi) {
    if (!answered[qi]) {
        answered[qi] = true;
        const dot = document.getElementById('qdot_' + qi);
        dot.classList.add('answered');
    }
    updateCounts();
}

function updateCounts() {
    const cnt = answered.filter(Boolean).length;
    document.getElementById('answeredCount').textContent = cnt;
    document.getElementById('unansweredCount').textContent = TOTAL_Q - cnt;
    document.getElementById('modal_answered').textContent = cnt;
}

function showSubmitModal() {
    updateCounts();
    document.getElementById('submitModal').classList.add('show');
}

function closeModal() {
    document.getElementById('submitModal').classList.remove('show');
}

function submitExam() {
    document.getElementById('examForm').submit();
}

// Prevent accidental navigation
window.onbeforeunload = function() {
    return "Are you sure you want to leave? Your exam progress may be lost.";
};

document.getElementById('examForm').addEventListener('submit', function() {
    window.onbeforeunload = null;
});
</script>
</body>
</html>
