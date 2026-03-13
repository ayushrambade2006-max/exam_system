<?php
require_once '../includes/config.php';
if (!isLoggedIn() || isAdmin()) redirect(SITE_URL . '/index.php');

$student_id = $_SESSION['user_id'];

// Available exams
$now = date('Y-m-d H:i:s');
$avail_exams = $conn->query("
    SELECT e.*, s.name as subject_name,
        (SELECT COUNT(*) FROM questions WHERE exam_id=e.id) as q_count,
        (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.id AND student_id=$student_id AND status IN('completed','submitted','timed_out')) as my_attempts
    FROM exams e
    LEFT JOIN subjects s ON e.subject_id=s.id
    WHERE e.is_active=1
    AND (e.start_time IS NULL OR e.start_time <= '$now')
    AND (e.end_time IS NULL OR e.end_time >= '$now')
    ORDER BY e.created_at DESC
");

// My results
$my_results = $conn->query("
    SELECT ea.*, e.title as exam_title, e.total_marks, e.pass_marks, s.name as subject_name
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id=e.id
    LEFT JOIN subjects s ON e.subject_id=s.id
    WHERE ea.student_id=$student_id AND ea.status IN('completed','submitted','timed_out')
    ORDER BY ea.end_time DESC LIMIT 10
");

// Stats
$total_attempts = $conn->query("SELECT COUNT(*) as c FROM exam_attempts WHERE student_id=$student_id AND status IN('completed','submitted','timed_out')")->fetch_assoc()['c'];
$avg_score = $conn->query("SELECT AVG(percentage) as a FROM exam_attempts WHERE student_id=$student_id AND status IN('completed','submitted','timed_out')")->fetch_assoc()['a'];
$best_score = $conn->query("SELECT MAX(percentage) as m FROM exam_attempts WHERE student_id=$student_id")->fetch_assoc()['m'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--gold:#f59e0b;--text:#e2eaf8;--muted:#7a90b8;--success:#10b981;--error:#ef4444;--sidebar-w:260px}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);position:fixed;top:0;left:0;height:100vh;z-index:100;display:flex;flex-direction:column}
        .sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px}
        .s-icon{width:40px;height:40px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px}
        .logo-name{font-family:'Syne',sans-serif;font-weight:800;font-size:16px;background:linear-gradient(135deg,var(--text),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent}
        .nav-section{padding:16px 12px 8px;font-size:10px;letter-spacing:1.5px;color:#3d5280;text-transform:uppercase;font-weight:600}
        .nav-item{display:flex;align-items:center;gap:12px;padding:11px 16px;margin:2px 8px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:all .2s}
        .nav-item:hover{background:rgba(59,130,246,.08);color:var(--text)}
        .nav-item.active{background:rgba(59,130,246,.15);color:var(--accent)}
        .sidebar-footer{margin-top:auto;padding:16px;border-top:1px solid var(--border)}
        .user-card{display:flex;align-items:center;gap:10px;padding:10px;background:var(--card);border-radius:10px}
        .ua{width:36px;height:36px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px}
        .main{margin-left:var(--sidebar-w);flex:1}
        .topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between}
        .topbar h1{font-family:'Syne',sans-serif;font-size:20px;font-weight:700}
        .content{padding:28px}
        .welcome-banner{background:linear-gradient(135deg,rgba(59,130,246,.15),rgba(6,182,212,.1));border:1px solid rgba(59,130,246,.2);border-radius:20px;padding:28px;margin-bottom:28px;position:relative;overflow:hidden}
        .welcome-banner::before{content:'🎓';position:absolute;right:28px;top:50%;transform:translateY(-50%);font-size:64px;opacity:.3}
        .welcome-banner h2{font-family:'Syne',sans-serif;font-size:24px;font-weight:800;margin-bottom:6px}
        .welcome-banner p{color:var(--muted);font-size:14px}
        .stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:28px}
        .stat-mini{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;animation:fadeInUp .5s ease forwards;opacity:0}
        .stat-mini:nth-child(1){animation-delay:.1s}.stat-mini:nth-child(2){animation-delay:.2s}.stat-mini:nth-child(3){animation-delay:.3s}
        @keyframes fadeInUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
        .stat-mini .val{font-family:'Syne',sans-serif;font-size:32px;font-weight:800;margin:8px 0 4px}
        .stat-mini .lbl{font-size:12px;color:var(--muted)}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;animation:fadeInUp .5s ease .4s forwards;opacity:0}
        .panel-header{padding:18px 22px;border-bottom:1px solid var(--border);font-family:'Syne',sans-serif;font-size:15px;font-weight:700}
        /* Exam cards */
        .exam-cards{padding:18px;display:flex;flex-direction:column;gap:12px}
        .exam-card{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:16px;transition:all .2s}
        .exam-card:hover{border-color:var(--accent);transform:translateX(4px)}
        .exam-card-top{display:flex;align-items:start;justify-content:space-between;margin-bottom:10px}
        .exam-card h4{font-family:'Syne',sans-serif;font-size:14px;font-weight:700;line-height:1.3}
        .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-blue{background:rgba(59,130,246,.15);color:#93c5fd}
        .badge-gold{background:rgba(245,158,11,.15);color:#fcd34d}
        .badge-success{background:rgba(16,185,129,.15);color:#6ee7b7}
        .badge-error{background:rgba(239,68,68,.15);color:#fca5a5}
        .exam-meta{display:flex;gap:12px;font-size:12px;color:var(--muted);margin-bottom:12px}
        .exam-meta span{display:flex;align-items:center;gap:4px}
        .btn-start{display:block;text-align:center;background:linear-gradient(135deg,var(--accent),#2563eb);color:white;padding:9px 14px;border-radius:9px;text-decoration:none;font-size:13px;font-weight:700;font-family:'Syne',sans-serif;transition:all .2s}
        .btn-start:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(59,130,246,.4)}
        .btn-disabled{background:rgba(255,255,255,.05);border:1px solid var(--border);color:var(--muted);display:block;text-align:center;padding:9px 14px;border-radius:9px;font-size:13px}
        /* Results table */
        table{width:100%;border-collapse:collapse}
        thead th{padding:12px 18px;text-align:left;font-size:11px;font-weight:600;color:#3d5280;text-transform:uppercase;letter-spacing:.8px;background:rgba(255,255,255,.02)}
        tbody tr{border-top:1px solid rgba(99,180,255,.06)}
        tbody td{padding:12px 18px;font-size:13px}
        .pass{color:var(--success)}.fail{color:var(--error)}
        .empty-state{padding:36px;text-align:center;color:var(--muted);font-size:14px}
        .progress-bar{height:6px;background:rgba(255,255,255,.06);border-radius:99px;overflow:hidden;margin-top:8px}
        .progress-fill{height:100%;border-radius:99px;transition:width 1s ease}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo"><div class="s-icon">🎓</div><div><div class="logo-name">ExamPortal Pro</div></div></div>
    <div class="nav-section">Student Panel</div>
    <a href="dashboard.php" class="nav-item active"><span>📊</span> Dashboard</a>
    <a href="my_exams.php" class="nav-item"><span>📝</span> Available Exams</a>
    <a href="my_results.php" class="nav-item"><span>🏆</span> My Results</a>
    <a href="profile.php" class="nav-item"><span>👤</span> Profile</a>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="ua"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
            <div style="flex:1"><strong style="display:block;font-size:13px"><?= htmlspecialchars($_SESSION['name']) ?></strong><span style="font-size:11px;color:var(--muted)">Student</span></div>
            <a href="../logout.php" style="color:var(--muted);font-size:16px;text-decoration:none">🚪</a>
        </div>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <h1>Student Dashboard</h1>
        <span style="font-size:13px;color:var(--muted)">📅 <?= date('D, d M Y') ?></span>
    </div>
    <div class="content">
        <div class="welcome-banner">
            <h2>Hello, <?= htmlspecialchars($_SESSION['name']) ?>! 👋</h2>
            <p>You have <?= $avail_exams->num_rows ?> exam(s) available. Good luck!</p>
        </div>

        <div class="stats-row">
            <div class="stat-mini">
                <div style="font-size:26px">📝</div>
                <div class="val"><?= $total_attempts ?></div>
                <div class="lbl">Exams Taken</div>
            </div>
            <div class="stat-mini">
                <div style="font-size:26px">📊</div>
                <div class="val"><?= round($avg_score ?? 0, 1) ?>%</div>
                <div class="lbl">Avg Score</div>
            </div>
            <div class="stat-mini">
                <div style="font-size:26px">🏆</div>
                <div class="val"><?= round($best_score ?? 0, 1) ?>%</div>
                <div class="lbl">Best Score</div>
            </div>
        </div>

        <div class="grid2">
            <!-- Available Exams -->
            <div class="panel">
                <div class="panel-header">🎯 Available Exams</div>
                <div class="exam-cards">
                    <?php if($avail_exams->num_rows === 0): ?>
                    <div class="empty-state">No exams available right now.</div>
                    <?php else: ?>
                    <?php while($e = $avail_exams->fetch_assoc()): ?>
                    <div class="exam-card">
                        <div class="exam-card-top">
                            <h4><?= htmlspecialchars($e['title']) ?></h4>
                            <span class="badge badge-blue"><?= htmlspecialchars($e['subject_name'] ?? 'General') ?></span>
                        </div>
                        <div class="exam-meta">
                            <span>⏱️ <?= $e['duration_minutes'] ?> min</span>
                            <span>❓ <?= $e['q_count'] ?> questions</span>
                            <span>🎯 <?= $e['total_marks'] ?> marks</span>
                        </div>
                        <?php if($e['my_attempts'] >= $e['attempts_allowed']): ?>
                        <span class="btn-disabled">✓ Completed (<?= $e['my_attempts'] ?>/<?= $e['attempts_allowed'] ?> attempts)</span>
                        <?php else: ?>
                        <a href="take_exam.php?exam_id=<?= $e['id'] ?>" class="btn-start">Start Exam →</a>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Results -->
            <div class="panel">
                <div class="panel-header">📊 Recent Results</div>
                <?php if($my_results->num_rows === 0): ?>
                <div class="empty-state">No results yet.<br>Take an exam to see your score!</div>
                <?php else: ?>
                <table>
                    <thead><tr><th>Exam</th><th>Score</th><th>Grade</th></tr></thead>
                    <tbody>
                    <?php while($r = $my_results->fetch_assoc()):
                        $pct = $r['percentage'];
                        $passed = $r['obtained_marks'] >= $r['pass_marks'];
                        $grade = $pct >= 90 ? 'A+' : ($pct >= 80 ? 'A' : ($pct >= 70 ? 'B' : ($pct >= 60 ? 'C' : ($pct >= 40 ? 'D' : 'F'))));
                    ?>
                    <tr>
                        <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['exam_title']) ?></td>
                        <td>
                            <?= $r['obtained_marks'] ?>/<?= $r['total_marks'] ?>
                            <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $passed?'var(--success)':'var(--error)' ?>"></div></div>
                        </td>
                        <td>
                            <span class="badge <?= $passed?'badge-success':'badge-error' ?>"><?= $grade ?></span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
