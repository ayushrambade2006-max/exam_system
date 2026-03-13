<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

// Stats
$stats = [];
$stats['students'] = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='student'")->fetch_assoc()['c'];
$stats['exams'] = $conn->query("SELECT COUNT(*) as c FROM exams")->fetch_assoc()['c'];
$stats['attempts'] = $conn->query("SELECT COUNT(*) as c FROM exam_attempts WHERE status='completed'")->fetch_assoc()['c'];
$stats['subjects'] = $conn->query("SELECT COUNT(*) as c FROM subjects")->fetch_assoc()['c'];

// Recent attempts
$recent = $conn->query("
    SELECT ea.*, u.name as student_name, e.title as exam_title
    FROM exam_attempts ea
    JOIN users u ON ea.student_id = u.id
    JOIN exams e ON ea.exam_id = e.id
    ORDER BY ea.start_time DESC LIMIT 8
");

// Active exams
$active_exams = $conn->query("
    SELECT e.*, s.name as subject_name, 
           (SELECT COUNT(*) FROM questions WHERE exam_id=e.id) as q_count,
           (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.id) as attempt_count
    FROM exams e LEFT JOIN subjects s ON e.subject_id=s.id
    WHERE e.is_active=1 ORDER BY e.created_at DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #050a14; --surface: #0d1626; --card: #111d35;
            --border: rgba(99,180,255,0.12); --accent: #3b82f6; --accent2: #06b6d4;
            --gold: #f59e0b; --text: #e2eaf8; --muted: #7a90b8;
            --success: #10b981; --error: #ef4444; --warning: #f59e0b;
            --sidebar-w: 260px;
        }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-w); background: var(--surface); border-right: 1px solid var(--border);
            position: fixed; top: 0; left: 0; height: 100vh; display: flex; flex-direction: column;
            z-index: 100; transition: transform 0.3s;
        }
        .sidebar-logo {
            padding: 24px 20px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
        }
        .sidebar-logo .icon { width: 40px; height: 40px; background: linear-gradient(135deg, var(--accent), var(--accent2)); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .sidebar-logo .name { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 16px; background: linear-gradient(135deg, var(--text), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .sidebar-logo .badge { font-size: 10px; background: rgba(59,130,246,0.2); color: var(--accent); border-radius: 4px; padding: 2px 6px; margin-top: 2px; }

        .nav-section { padding: 16px 12px 8px; font-size: 10px; letter-spacing: 1.5px; color: #3d5280; text-transform: uppercase; font-weight: 600; }

        .nav-item {
            display: flex; align-items: center; gap: 12px; padding: 11px 16px;
            margin: 2px 8px; border-radius: 10px; color: var(--muted); text-decoration: none;
            font-size: 14px; font-weight: 500; transition: all 0.2s; cursor: pointer;
        }
        .nav-item:hover { background: rgba(59,130,246,0.08); color: var(--text); }
        .nav-item.active { background: rgba(59,130,246,0.15); color: var(--accent); }
        .nav-item .icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; background: rgba(255,255,255,0.04); }
        .nav-item.active .icon { background: rgba(59,130,246,0.2); }
        .nav-badge { margin-left: auto; background: var(--accent); color: white; border-radius: 20px; padding: 2px 8px; font-size: 11px; }

        .sidebar-footer { margin-top: auto; padding: 16px; border-top: 1px solid var(--border); }
        .user-card { display: flex; align-items: center; gap: 10px; padding: 10px; background: var(--card); border-radius: 10px; }
        .user-avatar { width: 36px; height: 36px; background: linear-gradient(135deg, var(--accent), var(--accent2)); border-radius: 9px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; }
        .user-info { flex: 1; }
        .user-info strong { display: block; font-size: 13px; }
        .user-info span { font-size: 11px; color: var(--muted); }
        .logout-btn { background: none; border: none; color: var(--muted); cursor: pointer; font-size: 16px; padding: 4px; transition: color 0.2s; }
        .logout-btn:hover { color: var(--error); }

        /* Main content */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }

        .topbar {
            background: var(--surface); border-bottom: 1px solid var(--border);
            padding: 16px 28px; display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 50;
        }
        .topbar h1 { font-family: 'Syne', sans-serif; font-size: 20px; font-weight: 700; }
        .topbar-right { display: flex; align-items: center; gap: 16px; }
        .notif-btn { background: var(--card); border: 1px solid var(--border); border-radius: 9px; width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px; position: relative; }
        .notif-dot { position: absolute; top: 6px; right: 6px; width: 8px; height: 8px; background: var(--error); border-radius: 50%; border: 2px solid var(--surface); }
        .date-badge { background: var(--card); border: 1px solid var(--border); border-radius: 9px; padding: 8px 14px; font-size: 13px; color: var(--muted); }

        /* Content area */
        .content { padding: 28px; flex: 1; }

        /* Stats grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .stat-card {
            background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 22px;
            position: relative; overflow: hidden; animation: fadeInUp 0.5s ease forwards; opacity: 0;
        }
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .stat-card::after {
            content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 2px;
        }
        .stat-card.blue::after { background: linear-gradient(90deg, var(--accent), transparent); }
        .stat-card.cyan::after { background: linear-gradient(90deg, var(--accent2), transparent); }
        .stat-card.gold::after { background: linear-gradient(90deg, var(--gold), transparent); }
        .stat-card.green::after { background: linear-gradient(90deg, var(--success), transparent); }

        .stat-icon { font-size: 28px; margin-bottom: 12px; }
        .stat-value { font-family: 'Syne', sans-serif; font-size: 36px; font-weight: 800; }
        .stat-label { font-size: 13px; color: var(--muted); margin-top: 4px; }
        .stat-trend { font-size: 12px; color: var(--success); margin-top: 8px; }

        /* Grid 2 cols */
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }

        /* Table card */
        .table-card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; animation: fadeInUp 0.5s ease 0.5s forwards; opacity: 0; }
        .table-header { padding: 18px 22px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border); }
        .table-header h3 { font-family: 'Syne', sans-serif; font-size: 16px; font-weight: 700; }
        .btn-sm { padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; border: none; }
        .btn-primary { background: linear-gradient(135deg, var(--accent), #2563eb); color: white; }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--muted); }

        table { width: 100%; border-collapse: collapse; }
        thead th { padding: 12px 22px; text-align: left; font-size: 11px; font-weight: 600; color: #3d5280; text-transform: uppercase; letter-spacing: 0.8px; background: rgba(255,255,255,0.02); }
        tbody tr { border-top: 1px solid rgba(99,180,255,0.06); transition: background 0.2s; }
        tbody tr:hover { background: rgba(59,130,246,0.04); }
        tbody td { padding: 13px 22px; font-size: 13.5px; }

        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-success { background: rgba(16,185,129,0.15); color: #6ee7b7; }
        .badge-error { background: rgba(239,68,68,0.15); color: #fca5a5; }
        .badge-warning { background: rgba(245,158,11,0.15); color: #fcd34d; }
        .badge-info { background: rgba(59,130,246,0.15); color: #93c5fd; }

        .action-btn { padding: 5px 12px; border-radius: 6px; font-size: 12px; cursor: pointer; border: none; font-weight: 500; text-decoration: none; display: inline-block; }
        .ab-blue { background: rgba(59,130,246,0.15); color: var(--accent); }
        .ab-green { background: rgba(16,185,129,0.15); color: var(--success); }
        .ab-red { background: rgba(239,68,68,0.15); color: var(--error); }

        /* Quick actions */
        .quick-actions { display: grid; grid-template-columns: repeat(2,1fr); gap: 12px; padding: 18px; }
        .qa-btn {
            display: flex; align-items: center; gap: 12px; padding: 14px 16px;
            background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
            cursor: pointer; text-decoration: none; color: var(--text); transition: all 0.2s;
        }
        .qa-btn:hover { border-color: var(--accent); background: rgba(59,130,246,0.05); transform: translateY(-2px); }
        .qa-icon { width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .qa-text strong { display: block; font-size: 13px; font-weight: 600; }
        .qa-text span { font-size: 11px; color: var(--muted); }
    </style>
</head>
<body>
<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="icon">🎓</div>
        <div>
            <div class="name">ExamPortal Pro</div>
            <div class="badge">ADMIN</div>
        </div>
    </div>

    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item active"><div class="icon">📊</div> Dashboard</a>
    <a href="exams.php" class="nav-item"><div class="icon">📝</div> Exams <span class="nav-badge"><?= $stats['exams'] ?></span></a>
    <a href="questions.php" class="nav-item"><div class="icon">❓</div> Questions</a>
    <a href="subjects.php" class="nav-item"><div class="icon">📚</div> Subjects</a>

    <div class="nav-section">People</div>
    <a href="students.php" class="nav-item"><div class="icon">👥</div> Students <span class="nav-badge"><?= $stats['students'] ?></span></a>
    <a href="results.php" class="nav-item"><div class="icon">🏆</div> Results</a>

    <div class="nav-section">Reports</div>
    <a href="reports.php" class="nav-item"><div class="icon">📈</div> Analytics</a>
    <a href="settings.php" class="nav-item"><div class="icon">⚙️</div> Settings</a>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['name'], 0, 1)) ?></div>
            <div class="user-info">
                <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>
                <span>Administrator</span>
            </div>
            <a href="../logout.php" class="logout-btn" title="Logout">🚪</a>
        </div>
    </div>
</aside>

<!-- Main -->
<div class="main">
    <div class="topbar">
        <h1>Dashboard Overview</h1>
        <div class="topbar-right">
            <div class="date-badge">📅 <?= date('D, d M Y') ?></div>
            <div class="notif-btn">🔔<div class="notif-dot"></div></div>
        </div>
    </div>

    <div class="content">
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?= $stats['students'] ?></div>
                <div class="stat-label">Total Students</div>
                <div class="stat-trend">↑ Active users</div>
            </div>
            <div class="stat-card cyan">
                <div class="stat-icon">📝</div>
                <div class="stat-value"><?= $stats['exams'] ?></div>
                <div class="stat-label">Total Exams</div>
                <div class="stat-trend">↑ Published</div>
            </div>
            <div class="stat-card gold">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?= $stats['attempts'] ?></div>
                <div class="stat-label">Completed Attempts</div>
                <div class="stat-trend">↑ This month</div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">📚</div>
                <div class="stat-value"><?= $stats['subjects'] ?></div>
                <div class="stat-label">Subjects</div>
                <div class="stat-trend">↑ Active</div>
            </div>
        </div>

        <div class="grid2">
            <!-- Recent Attempts -->
            <div class="table-card">
                <div class="table-header">
                    <h3>Recent Attempts</h3>
                    <a href="results.php" class="btn-sm btn-outline">View All</a>
                </div>
                <table>
                    <thead><tr><th>Student</th><th>Exam</th><th>Score</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php while($row = $recent->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($row['exam_title']) ?></td>
                        <td><?= $row['obtained_marks'] ?>/<?= $row['total_marks'] ?></td>
                        <td>
                            <?php
                            $pct = $row['total_marks'] > 0 ? round(($row['obtained_marks']/$row['total_marks'])*100) : 0;
                            $bc = $pct >= 60 ? 'badge-success' : ($pct >= 40 ? 'badge-warning' : 'badge-error');
                            ?>
                            <span class="badge <?= $bc ?>"><?= $pct ?>%</span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($recent->num_rows === 0): ?>
                    <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No attempts yet</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Quick Actions + Active Exams -->
            <div style="display:flex;flex-direction:column;gap:20px;">
                <div class="table-card" style="animation-delay:0.6s">
                    <div class="table-header"><h3>Quick Actions</h3></div>
                    <div class="quick-actions">
                        <a href="create_exam.php" class="qa-btn">
                            <div class="qa-icon" style="background:rgba(59,130,246,0.15)">➕</div>
                            <div class="qa-text"><strong>New Exam</strong><span>Create test</span></div>
                        </a>
                        <a href="students.php?action=add" class="qa-btn">
                            <div class="qa-icon" style="background:rgba(16,185,129,0.15)">👤</div>
                            <div class="qa-text"><strong>Add Student</strong><span>Register user</span></div>
                        </a>
                        <a href="subjects.php?action=add" class="qa-btn">
                            <div class="qa-icon" style="background:rgba(245,158,11,0.15)">📚</div>
                            <div class="qa-text"><strong>Add Subject</strong><span>New course</span></div>
                        </a>
                        <a href="reports.php" class="qa-btn">
                            <div class="qa-icon" style="background:rgba(6,182,212,0.15)">📈</div>
                            <div class="qa-text"><strong>Reports</strong><span>Analytics</span></div>
                        </a>
                    </div>
                </div>

                <div class="table-card" style="animation-delay:0.7s">
                    <div class="table-header">
                        <h3>Active Exams</h3>
                        <a href="exams.php" class="btn-sm btn-primary">+ New</a>
                    </div>
                    <table>
                        <thead><tr><th>Title</th><th>Questions</th><th>Attempts</th></tr></thead>
                        <tbody>
                        <?php while($e = $active_exams->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($e['title']) ?></td>
                            <td><span class="badge badge-info"><?= $e['q_count'] ?> Q</span></td>
                            <td><?= $e['attempt_count'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
