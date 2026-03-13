<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

// Handle delete/toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRF($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['toggle_exam'])) {
        $eid = (int)$_POST['exam_id'];
        $conn->query("UPDATE exams SET is_active = NOT is_active WHERE id=$eid");
    } elseif (isset($_POST['delete_exam'])) {
        $eid = (int)$_POST['exam_id'];
        $conn->query("DELETE FROM exams WHERE id=$eid");
    }
    redirect(SITE_URL . '/admin/exams.php');
}

$exams = $conn->query("
    SELECT e.*, s.name as subject_name,
        (SELECT COUNT(*) FROM questions WHERE exam_id=e.id) as q_count,
        (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.id) as attempt_count,
        u.name as creator_name
    FROM exams e
    LEFT JOIN subjects s ON e.subject_id=s.id
    LEFT JOIN users u ON e.created_by=u.id
    ORDER BY e.created_at DESC
");
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Exams — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--text:#e2eaf8;--muted:#7a90b8;--success:#10b981;--error:#ef4444;--warning:#f59e0b;--sidebar-w:260px}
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
        .btn-primary{background:linear-gradient(135deg,var(--accent),#2563eb);color:white;border:none;padding:10px 20px;border-radius:10px;font-family:'Syne',sans-serif;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;transition:all .2s}
        .btn-primary:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(59,130,246,.4)}
        .content{padding:28px}
        .search-bar{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:10px 16px;width:300px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;transition:all .2s}
        .search-bar:focus{border-color:var(--accent)}
        .exams-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px;margin-top:24px}
        .exam-card{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;transition:all .25s;animation:fadeInUp .4s ease forwards;opacity:0}
        @keyframes fadeInUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
        .exam-card:hover{border-color:rgba(59,130,246,.3);transform:translateY(-3px);box-shadow:0 20px 40px rgba(0,0,0,.3)}
        .exam-card-header{padding:20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:start}
        .exam-card-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:700;line-height:1.3;margin-bottom:4px}
        .exam-subject{font-size:12px;color:var(--muted)}
        .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-active{background:rgba(16,185,129,.15);color:#6ee7b7}
        .badge-inactive{background:rgba(239,68,68,.15);color:#fca5a5}
        .exam-card-body{padding:16px 20px}
        .meta-row{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px}
        .meta-item{background:var(--surface);border-radius:8px;padding:8px 10px;font-size:12px}
        .meta-item span{color:var(--muted);display:block;font-size:10px;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px}
        .exam-card-footer{padding:14px 20px;border-top:1px solid var(--border);display:flex;gap:8px;background:rgba(255,255,255,.02)}
        .action-btn{flex:1;text-align:center;padding:8px 6px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;border:none;transition:all .2s}
        .ab-blue{background:rgba(59,130,246,.12);color:var(--accent)}.ab-blue:hover{background:rgba(59,130,246,.2)}
        .ab-green{background:rgba(16,185,129,.12);color:var(--success)}.ab-green:hover{background:rgba(16,185,129,.2)}
        .ab-yellow{background:rgba(245,158,11,.12);color:var(--warning)}.ab-yellow:hover{background:rgba(245,158,11,.2)}
        .ab-red{background:rgba(239,68,68,.12);color:var(--error)}.ab-red:hover{background:rgba(239,68,68,.2)}
        .empty-state{text-align:center;padding:60px;color:var(--muted)}
        .empty-state div{font-size:48px;margin-bottom:16px}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo"><div class="s-icon">🎓</div><div><div class="logo-name">ExamPortal Pro</div></div></div>
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item"><span>📊</span> Dashboard</a>
    <a href="exams.php" class="nav-item active"><span>📝</span> Exams</a>
    <a href="questions.php" class="nav-item"><span>❓</span> Questions</a>
    <a href="subjects.php" class="nav-item"><span>📚</span> Subjects</a>
    <div class="nav-section">People</div>
    <a href="students.php" class="nav-item"><span>👥</span> Students</a>
    <a href="results.php" class="nav-item"><span>🏆</span> Results</a>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="ua"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
            <div style="flex:1"><strong style="display:block;font-size:13px"><?= htmlspecialchars($_SESSION['name']) ?></strong></div>
            <a href="../logout.php" style="color:var(--muted);font-size:16px;text-decoration:none">🚪</a>
        </div>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <h1>Manage Exams</h1>
        <div style="display:flex;gap:12px;align-items:center">
            <input type="text" class="search-bar" placeholder="🔍 Search exams..." id="searchInput" oninput="filterExams()">
            <a href="create_exam.php" class="btn-primary">+ Create Exam</a>
        </div>
    </div>
    <div class="content">
        <?php if($exams->num_rows === 0): ?>
        <div class="empty-state"><div>📝</div><p>No exams created yet.</p><br><a href="create_exam.php" class="btn-primary">Create Your First Exam</a></div>
        <?php else: ?>
        <div class="exams-grid" id="examsGrid">
            <?php $i=1; while($e = $exams->fetch_assoc()): ?>
            <div class="exam-card" style="animation-delay:<?= $i*0.05 ?>s" data-title="<?= strtolower(htmlspecialchars($e['title'])) ?>">
                <div class="exam-card-header">
                    <div>
                        <div class="exam-card-title"><?= htmlspecialchars($e['title']) ?></div>
                        <div class="exam-subject">📚 <?= htmlspecialchars($e['subject_name'] ?? 'General') ?></div>
                    </div>
                    <span class="badge <?= $e['is_active'] ? 'badge-active' : 'badge-inactive' ?>"><?= $e['is_active'] ? '● Active' : '○ Inactive' ?></span>
                </div>
                <div class="exam-card-body">
                    <div class="meta-row">
                        <div class="meta-item"><span>Questions</span><?= $e['q_count'] ?></div>
                        <div class="meta-item"><span>Duration</span><?= $e['duration_minutes'] ?> min</div>
                        <div class="meta-item"><span>Total Marks</span><?= $e['total_marks'] ?></div>
                        <div class="meta-item"><span>Attempts</span><?= $e['attempt_count'] ?></div>
                    </div>
                    <?php if($e['start_time']): ?>
                    <div style="font-size:12px;color:var(--muted)">📅 <?= date('d M Y, H:i', strtotime($e['start_time'])) ?> → <?= $e['end_time'] ? date('d M Y, H:i', strtotime($e['end_time'])) : 'No end' ?></div>
                    <?php endif; ?>
                </div>
                <div class="exam-card-footer">
                    <a href="add_questions.php?exam_id=<?= $e['id'] ?>" class="action-btn ab-blue">+ Questions</a>
                    <a href="results.php?exam_id=<?= $e['id'] ?>" class="action-btn ab-green">Results</a>
                    <form method="POST" style="flex:1">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="exam_id" value="<?= $e['id'] ?>">
                        <button type="submit" name="toggle_exam" class="action-btn ab-yellow" style="width:100%"><?= $e['is_active'] ? 'Disable' : 'Enable' ?></button>
                    </form>
                    <form method="POST" style="flex:1" onsubmit="return confirm('Delete exam? This is irreversible!')">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="exam_id" value="<?= $e['id'] ?>">
                        <button type="submit" name="delete_exam" class="action-btn ab-red" style="width:100%">Delete</button>
                    </form>
                </div>
            </div>
            <?php $i++; endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
function filterExams() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.exam-card').forEach(c => {
        c.style.display = c.dataset.title.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>
