<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

$exam_filter = (int)($_GET['exam_id'] ?? 0);

$where = $exam_filter ? "WHERE ea.exam_id=$exam_filter" : "";

$results = $conn->query("
    SELECT ea.*, u.name as student_name, u.roll_number, e.title as exam_title, e.pass_marks,
           s.name as subject_name
    FROM exam_attempts ea
    JOIN users u ON ea.student_id=u.id
    JOIN exams e ON ea.exam_id=e.id
    LEFT JOIN subjects s ON e.subject_id=s.id
    $where
    ORDER BY ea.end_time DESC
");

$exams_list = $conn->query("SELECT id, title FROM exams ORDER BY title");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Results — ExamPortal Pro</title>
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
        .content{padding:28px}
        .filters{display:flex;gap:12px;margin-bottom:24px;align-items:center}
        .filter-select{background:var(--surface);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;padding:10px 14px;outline:none;cursor:pointer}
        .filter-select:focus{border-color:var(--accent)}
        .filter-select option{background:var(--surface)}
        .search-bar{background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:10px 16px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;width:250px}
        .search-bar:focus{border-color:var(--accent)}
        .table-wrap{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        table{width:100%;border-collapse:collapse}
        thead th{padding:14px 20px;text-align:left;font-size:11px;font-weight:600;color:#3d5280;text-transform:uppercase;letter-spacing:.8px;background:rgba(255,255,255,.02);white-space:nowrap}
        tbody tr{border-top:1px solid rgba(99,180,255,.06);transition:background .2s}
        tbody tr:hover{background:rgba(59,130,246,.04)}
        tbody td{padding:14px 20px;font-size:13.5px;vertical-align:middle}
        .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-success{background:rgba(16,185,129,.15);color:#6ee7b7}
        .badge-error{background:rgba(239,68,68,.15);color:#fca5a5}
        .badge-warning{background:rgba(245,158,11,.15);color:#fcd34d}
        .progress-bar{height:5px;background:rgba(255,255,255,.06);border-radius:99px;margin-top:6px;width:100px}
        .progress-fill{height:100%;border-radius:99px}
        .student-cell{display:flex;align-items:center;gap:10px}
        .student-av{width:32px;height:32px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0}
        .empty-state{padding:60px;text-align:center;color:var(--muted)}
        .view-btn{background:rgba(59,130,246,.12);color:var(--accent);padding:5px 12px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:600}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo"><div class="s-icon">🎓</div><div><div class="logo-name">ExamPortal Pro</div></div></div>
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item"><span>📊</span> Dashboard</a>
    <a href="exams.php" class="nav-item"><span>📝</span> Exams</a>
    <a href="subjects.php" class="nav-item"><span>📚</span> Subjects</a>
    <div class="nav-section">People</div>
    <a href="students.php" class="nav-item"><span>👥</span> Students</a>
    <a href="results.php" class="nav-item active"><span>🏆</span> Results</a>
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
        <h1>🏆 Exam Results</h1>
        <span style="font-size:13px;color:var(--muted)"><?= $results->num_rows ?> total results</span>
    </div>
    <div class="content">
        <div class="filters">
            <form method="GET" style="display:flex;gap:12px">
                <select name="exam_id" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Exams</option>
                    <?php while($el = $exams_list->fetch_assoc()): ?>
                    <option value="<?= $el['id'] ?>" <?= $exam_filter==$el['id']?'selected':'' ?>><?= htmlspecialchars($el['title']) ?></option>
                    <?php endwhile; ?>
                </select>
            </form>
            <input type="text" class="search-bar" placeholder="🔍 Search student..." oninput="filterTable(this.value)">
        </div>

        <div class="table-wrap">
            <?php if($results->num_rows === 0): ?>
            <div class="empty-state"><div style="font-size:48px">🏆</div><p>No results yet.</p></div>
            <?php else: ?>
            <table id="resultsTable">
                <thead><tr>
                    <th>Student</th>
                    <th>Exam</th>
                    <th>Score</th>
                    <th>%</th>
                    <th>Grade</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr></thead>
                <tbody>
                <?php while($r = $results->fetch_assoc()):
                    $passed = $r['obtained_marks'] >= $r['pass_marks'];
                    $pct = round($r['percentage'], 1);
                    $grade = $pct>=90?'A+':($pct>=80?'A':($pct>=70?'B':($pct>=60?'C':($pct>=40?'D':'F'))));
                    $color = $passed ? 'var(--success)' : 'var(--error)';
                ?>
                <tr data-name="<?= strtolower(htmlspecialchars($r['student_name'])) ?>">
                    <td>
                        <div class="student-cell">
                            <div class="student-av"><?= strtoupper(substr($r['student_name'],0,1)) ?></div>
                            <div>
                                <div style="font-weight:600"><?= htmlspecialchars($r['student_name']) ?></div>
                                <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($r['roll_number'] ?? '') ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['exam_title']) ?></td>
                    <td><?= $r['obtained_marks'] ?>/<?= $r['total_marks'] ?></td>
                    <td>
                        <div><?= $pct ?>%</div>
                        <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div></div>
                    </td>
                    <td><span class="badge <?= $passed?'badge-success':'badge-error' ?>"><?= $grade ?></span></td>
                    <td><span class="badge <?= $passed?'badge-success':'badge-error' ?>"><?= $passed?'✓ Pass':'✗ Fail' ?></span></td>
                    <td style="font-size:12px;color:var(--muted)"><?= $r['end_time'] ? date('d M, H:i', strtotime($r['end_time'])) : '—' ?></td>
                    <td><a href="../student/result.php?attempt_id=<?= $r['id'] ?>" class="view-btn" target="_blank">View →</a></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function filterTable(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#resultsTable tbody tr').forEach(r => {
        r.style.display = r.dataset.name.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>
