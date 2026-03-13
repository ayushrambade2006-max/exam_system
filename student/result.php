<?php
require_once '../includes/config.php';
if (!isLoggedIn() || isAdmin()) redirect(SITE_URL . '/index.php');

$attempt_id = (int)($_GET['attempt_id'] ?? 0);
$student_id = $_SESSION['user_id'];

$attempt = $conn->query("
    SELECT ea.*, e.title, e.total_marks, e.pass_marks, e.duration_minutes, e.show_result, e.exam_type,
           s.name as subject_name
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id=e.id
    LEFT JOIN subjects s ON e.subject_id=s.id
    WHERE ea.id=$attempt_id AND ea.student_id=$student_id
")->fetch_assoc();

if (!$attempt) redirect(SITE_URL . '/student/dashboard.php');

$passed = $attempt['obtained_marks'] >= $attempt['pass_marks'];
$pct = $attempt['percentage'];
$grade = $pct >= 90 ? 'A+' : ($pct >= 80 ? 'A' : ($pct >= 70 ? 'B' : ($pct >= 60 ? 'C' : ($pct >= 40 ? 'D' : 'F'))));

// Get answers for review
$answers = $conn->query("
    SELECT sa.*, q.question_text, q.question_type, q.marks,
           o.option_text as selected_text,
           (SELECT option_text FROM options WHERE question_id=q.id AND is_correct=1 LIMIT 1) as correct_text,
           (SELECT id FROM options WHERE question_id=q.id AND is_correct=1 LIMIT 1) as correct_option_id
    FROM student_answers sa
    JOIN questions q ON sa.question_id=q.id
    LEFT JOIN options o ON sa.selected_option_id=o.id
    WHERE sa.attempt_id=$attempt_id
    ORDER BY q.order_num, q.id
");
$answers_arr = [];
while($a = $answers->fetch_assoc()) $answers_arr[] = $a;

$time_taken = $attempt['time_taken_seconds'];
$mins = floor($time_taken / 60);
$secs = $time_taken % 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result — <?= htmlspecialchars($attempt['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--gold:#f59e0b;--text:#e2eaf8;--muted:#7a90b8;--success:#10b981;--error:#ef4444}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}

        /* Header */
        .result-header{background:var(--surface);border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between}
        .result-header h1{font-family:'Syne',sans-serif;font-size:18px;font-weight:700}
        .back-btn{color:var(--muted);text-decoration:none;font-size:14px;background:var(--card);border:1px solid var(--border);padding:8px 14px;border-radius:9px}

        .content{max-width:900px;margin:0 auto;padding:32px 24px}

        /* Score card */
        .score-card{border-radius:24px;padding:40px;text-align:center;margin-bottom:28px;position:relative;overflow:hidden;animation:scoreIn .7s cubic-bezier(.16,1,.3,1)}
        @keyframes scoreIn{from{opacity:0;transform:scale(.9)}to{opacity:1;transform:scale(1)}}
        .score-card.pass{background:linear-gradient(135deg,rgba(16,185,129,.15),rgba(6,182,212,.1));border:1px solid rgba(16,185,129,.3)}
        .score-card.fail{background:linear-gradient(135deg,rgba(239,68,68,.12),rgba(245,158,11,.08));border:1px solid rgba(239,68,68,.3)}
        .result-badge{font-size:72px;margin-bottom:16px;display:block}
        .result-status{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:8px}
        .result-status.pass{color:var(--success)}.result-status.fail{color:var(--error)}
        .score-big{font-family:'Syne',sans-serif;font-size:72px;font-weight:800;line-height:1}
        .score-label{font-size:16px;color:var(--muted);margin-top:4px}

        /* Circular progress */
        .circle-wrap{position:relative;width:180px;height:180px;margin:20px auto}
        .circle-svg{transform:rotate(-90deg)}
        .circle-bg{fill:none;stroke:rgba(255,255,255,.06);stroke-width:12}
        .circle-fill{fill:none;stroke-width:12;stroke-linecap:round;transition:stroke-dashoffset 1.5s cubic-bezier(.16,1,.3,1)}
        .circle-text{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center}
        .circle-pct{font-family:'Syne',sans-serif;font-size:32px;font-weight:800}
        .circle-sub{font-size:12px;color:var(--muted)}

        /* Stats row */
        .stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
        .stat-box{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;animation:fadeInUp .5s ease forwards;opacity:0}
        .stat-box:nth-child(1){animation-delay:.1s}.stat-box:nth-child(2){animation-delay:.2s}.stat-box:nth-child(3){animation-delay:.3s}.stat-box:nth-child(4){animation-delay:.4s}
        @keyframes fadeInUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
        .stat-box .val{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;margin:6px 0 4px}
        .stat-box .lbl{font-size:12px;color:var(--muted)}

        /* Section */
        .section-title{font-family:'Syne',sans-serif;font-size:17px;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)}

        /* Answer review */
        .answer-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px;margin-bottom:12px;transition:all .2s}
        .answer-card.correct{border-color:rgba(16,185,129,.3);background:rgba(16,185,129,.04)}
        .answer-card.incorrect{border-color:rgba(239,68,68,.3);background:rgba(239,68,68,.04)}
        .answer-card.skipped{border-color:rgba(245,158,11,.2)}
        .ans-header{display:flex;align-items:start;justify-content:space-between;margin-bottom:12px;gap:12px}
        .ans-num{font-size:11px;color:var(--muted);flex-shrink:0}
        .ans-q{font-size:14px;font-weight:500;flex:1;line-height:1.5}
        .badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;flex-shrink:0}
        .badge-success{background:rgba(16,185,129,.15);color:#6ee7b7}
        .badge-error{background:rgba(239,68,68,.15);color:#fca5a5}
        .badge-warning{background:rgba(245,158,11,.15);color:#fcd34d}
        .ans-detail{font-size:13px;margin-top:8px}
        .ans-detail span{color:var(--muted)}.ans-detail strong{color:var(--text)}
        .correct-ans{color:var(--success)!important}
        .wrong-ans{color:var(--error)!important;text-decoration:line-through}

        .btn-home{display:block;text-align:center;background:linear-gradient(135deg,var(--accent),#2563eb);color:white;padding:14px;border-radius:12px;text-decoration:none;font-family:'Syne',sans-serif;font-weight:700;font-size:15px;margin-top:24px;transition:all .2s}
        .btn-home:hover{transform:translateY(-2px);box-shadow:0 10px 25px rgba(59,130,246,.4)}

        .grade-badge{display:inline-block;width:64px;height:64px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin:0 auto 16px}
    </style>
</head>
<body>

<div class="result-header">
    <h1>📊 Exam Result</h1>
    <a href="dashboard.php" class="back-btn">← Dashboard</a>
</div>

<div class="content">
    <!-- Score Card -->
    <div class="score-card <?= $passed ? 'pass' : 'fail' ?>">
        <span class="result-badge"><?= $passed ? '🏆' : '📚' ?></span>
        <div class="result-status <?= $passed ? 'pass' : 'fail' ?>"><?= $passed ? 'PASSED!' : 'FAILED' ?></div>
        <div style="margin:4px 0 20px;color:var(--muted);font-size:14px"><?= htmlspecialchars($attempt['title']) ?></div>

        <div class="circle-wrap">
            <svg class="circle-svg" width="180" height="180" viewBox="0 0 180 180">
                <circle class="circle-bg" cx="90" cy="90" r="74"/>
                <circle class="circle-fill" cx="90" cy="90" r="74"
                    stroke="<?= $passed ? '#10b981' : '#ef4444' ?>"
                    stroke-dasharray="<?= 2 * M_PI * 74 ?>"
                    stroke-dashoffset="<?= 2 * M_PI * 74 ?>"
                    id="circleAnim"/>
            </svg>
            <div class="circle-text">
                <div class="circle-pct" style="color:<?= $passed ? 'var(--success)' : 'var(--error)' ?>"><?= round($pct) ?>%</div>
                <div class="circle-sub">Score</div>
            </div>
        </div>

        <div style="margin:0 auto;display:inline-flex;align-items:center;gap:20px;background:rgba(255,255,255,.05);padding:16px 32px;border-radius:16px;margin-top:8px">
            <div style="text-align:center"><div style="font-family:'Syne',sans-serif;font-size:28px;font-weight:800;color:<?= $passed?'var(--success)':'var(--error)' ?>"><?= $attempt['obtained_marks'] ?></div><div style="font-size:12px;color:var(--muted)">Obtained</div></div>
            <div style="color:var(--muted);font-size:20px">/</div>
            <div style="text-align:center"><div style="font-family:'Syne',sans-serif;font-size:28px;font-weight:800"><?= $attempt['total_marks'] ?></div><div style="font-size:12px;color:var(--muted)">Total</div></div>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-box">
            <div style="font-size:24px">📊</div>
            <div class="val" style="color:<?= $pct>=40?'var(--success)':'var(--error)' ?>"><?= round($pct,1) ?>%</div>
            <div class="lbl">Percentage</div>
        </div>
        <div class="stat-box">
            <div style="font-size:24px">🎓</div>
            <div class="val" style="color:var(--gold)"><?= $grade ?></div>
            <div class="lbl">Grade</div>
        </div>
        <div class="stat-box">
            <div style="font-size:24px">⏱️</div>
            <div class="val"><?= $mins ?>:<?= str_pad($secs,2,'0',STR_PAD_LEFT) ?></div>
            <div class="lbl">Time Taken</div>
        </div>
        <div class="stat-box">
            <div style="font-size:24px">🎯</div>
            <div class="val"><?= $attempt['pass_marks'] ?></div>
            <div class="lbl">Pass Marks</div>
        </div>
    </div>

    <!-- Answer Review -->
    <?php if(!empty($answers_arr)): ?>
    <h3 class="section-title">📋 Answer Review (<?= count($answers_arr) ?> Questions)</h3>

    <?php foreach($answers_arr as $i => $a): ?>
    <?php
    $status = 'skipped';
    if($a['selected_option_id'] || $a['text_answer']) {
        $status = $a['is_correct'] ? 'correct' : 'incorrect';
    }
    ?>
    <div class="answer-card <?= $status ?>">
        <div class="ans-header">
            <span class="ans-num">Q<?= $i+1 ?></span>
            <div class="ans-q"><?= nl2br(htmlspecialchars($a['question_text'])) ?></div>
            <?php if($status === 'correct'): ?>
            <span class="badge badge-success">✓ +<?= $a['marks_obtained'] ?></span>
            <?php elseif($status === 'incorrect'): ?>
            <span class="badge badge-error">✗ <?= $a['marks_obtained'] ?></span>
            <?php else: ?>
            <span class="badge badge-warning">– Skipped</span>
            <?php endif; ?>
        </div>
        <?php if($a['question_type'] === 'mcq' || $a['question_type'] === 'true_false'): ?>
        <div class="ans-detail">
            <span>Your answer: </span>
            <?php if($a['selected_text']): ?>
            <strong class="<?= $status==='correct'?'correct-ans':'wrong-ans' ?>"><?= htmlspecialchars($a['selected_text']) ?></strong>
            <?php else: ?><strong style="color:var(--muted)">Not answered</strong><?php endif; ?>
            <?php if($status === 'incorrect'): ?>
            <br><span>Correct: </span><strong class="correct-ans"><?= htmlspecialchars($a['correct_text'] ?? '—') ?></strong>
            <?php endif; ?>
        </div>
        <?php elseif($a['text_answer']): ?>
        <div class="ans-detail">
            <span>Your answer: </span><strong><?= nl2br(htmlspecialchars($a['text_answer'])) ?></strong>
            <br><span style="color:var(--gold);font-size:12px">⏳ Pending manual review by teacher</span>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <a href="dashboard.php" class="btn-home">← Back to Dashboard</a>
</div>

<script>
// Animate circle
window.addEventListener('load', function() {
    const circle = document.getElementById('circleAnim');
    const pct = <?= $pct ?>;
    const circumference = 2 * Math.PI * 74;
    const offset = circumference - (pct / 100) * circumference;
    setTimeout(() => { circle.style.strokeDashoffset = offset; }, 300);
});
</script>
</body>
</html>
