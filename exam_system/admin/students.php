<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRF($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['add_student'])) {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $roll = sanitize($_POST['roll_number']);
        $password = $_POST['password'];
        if (empty($name)||empty($email)||empty($password)) { $error = 'All fields required.'; }
        else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name,email,password,role,roll_number) VALUES (?,?,'$hash','student',?)");
            // Fix: include hash in prepared
            $stmt = $conn->prepare("INSERT INTO users (name,email,password,role,roll_number) VALUES (?,?,?,?,?)");
            $role = 'student';
            $stmt->bind_param("sssss", $name, $email, $hash, $role, $roll);
            $success = $stmt->execute() ? 'Student added!' : 'Email already exists or error.';
        }
    } elseif (isset($_POST['toggle_student'])) {
        $uid = (int)$_POST['user_id'];
        $conn->query("UPDATE users SET is_active = NOT is_active WHERE id=$uid AND role='student'");
        $success = 'Student status updated.';
    }
}

$students = $conn->query("
    SELECT u.*,
        (SELECT COUNT(*) FROM exam_attempts WHERE student_id=u.id) as attempt_count,
        (SELECT AVG(percentage) FROM exam_attempts WHERE student_id=u.id) as avg_score
    FROM users u WHERE u.role='student' ORDER BY u.created_at DESC
");
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Students — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--text:#e2eaf8;--muted:#7a90b8;--success:#10b981;--error:#ef4444;--sidebar-w:260px}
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
        .content{padding:28px;display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .panel-header{padding:18px 22px;border-bottom:1px solid var(--border);font-family:'Syne',sans-serif;font-size:15px;font-weight:700}
        .panel-body{padding:22px}
        .form-group{margin-bottom:14px}
        .form-label{display:block;font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px}
        .form-input{width:100%;background:var(--surface);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;padding:10px 14px;outline:none;transition:all .2s}
        .form-input:focus{border-color:var(--accent);background:rgba(59,130,246,.05)}
        .btn-submit{background:linear-gradient(135deg,var(--accent),#2563eb);color:white;border:none;padding:12px;border-radius:10px;font-family:'Syne',sans-serif;font-size:14px;font-weight:700;cursor:pointer;width:100%;margin-top:4px}
        .alert{padding:10px 14px;border-radius:9px;font-size:13px;margin-bottom:14px}
        .alert-success{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.25);color:#6ee7b7}
        .alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.25);color:#fca5a5}
        table{width:100%;border-collapse:collapse}
        thead th{padding:12px 20px;text-align:left;font-size:11px;font-weight:600;color:#3d5280;text-transform:uppercase;letter-spacing:.8px;background:rgba(255,255,255,.02)}
        tbody tr{border-top:1px solid rgba(99,180,255,.06)}
        tbody tr:hover{background:rgba(59,130,246,.04)}
        tbody td{padding:12px 20px;font-size:13.5px}
        .stu-cell{display:flex;align-items:center;gap:10px}
        .stu-av{width:34px;height:34px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0}
        .badge{display:inline-flex;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-success{background:rgba(16,185,129,.15);color:#6ee7b7}
        .badge-error{background:rgba(239,68,68,.15);color:#fca5a5}
        .toggle-btn{background:rgba(245,158,11,.12);color:#fcd34d;border:none;padding:5px 12px;border-radius:7px;font-size:12px;cursor:pointer}
        .search-bar{background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:9px 14px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:13px;outline:none;width:220px;margin-bottom:16px}
        .search-bar:focus{border-color:var(--accent)}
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
    <a href="students.php" class="nav-item active"><span>👥</span> Students</a>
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
    <div class="topbar"><h1>👥 Manage Students</h1><span style="font-size:13px;color:var(--muted)"><?= $students->num_rows ?> students registered</span></div>
    <div class="content">
        <!-- Add Student -->
        <div class="panel">
            <div class="panel-header">+ Add Student</div>
            <div class="panel-body">
                <?php if($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-input" placeholder="John Doe" required></div>
                    <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-input" placeholder="student@email.com" required></div>
                    <div class="form-group"><label class="form-label">Roll Number</label><input type="text" name="roll_number" class="form-input" placeholder="STU001"></div>
                    <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-input" placeholder="Min 8 chars" required></div>
                    <button type="submit" name="add_student" class="btn-submit">Add Student</button>
                </form>
            </div>
        </div>

        <!-- Students List -->
        <div class="panel">
            <div class="panel-header" style="display:flex;justify-content:space-between;align-items:center">
                All Students
                <input type="text" class="search-bar" placeholder="🔍 Search..." oninput="filterStudents(this.value)" style="margin:0">
            </div>
            <table id="studentsTable">
                <thead><tr><th>Student</th><th>Roll No</th><th>Attempts</th><th>Avg Score</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php while($s = $students->fetch_assoc()): ?>
                <tr data-name="<?= strtolower(htmlspecialchars($s['name'])) ?>">
                    <td>
                        <div class="stu-cell">
                            <div class="stu-av"><?= strtoupper(substr($s['name'],0,1)) ?></div>
                            <div>
                                <div style="font-weight:600"><?= htmlspecialchars($s['name']) ?></div>
                                <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($s['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($s['roll_number'] ?? '—') ?></td>
                    <td><?= $s['attempt_count'] ?></td>
                    <td><?= $s['avg_score'] ? round($s['avg_score'],1).'%' : '—' ?></td>
                    <td><span class="badge <?= $s['is_active']?'badge-success':'badge-error' ?>"><?= $s['is_active']?'Active':'Inactive' ?></span></td>
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                            <button type="submit" name="toggle_student" class="toggle-btn"><?= $s['is_active']?'Disable':'Enable' ?></button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function filterStudents(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#studentsTable tbody tr').forEach(r => {
        r.style.display = r.dataset.name.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>
