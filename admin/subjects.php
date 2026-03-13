<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRF($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['add_subject'])) {
        $name = sanitize($_POST['name']);
        $code = sanitize($_POST['code']);
        $desc = sanitize($_POST['description']);
        $uid = $_SESSION['user_id'];
        if (empty($name) || empty($code)) { $error = 'Name and code are required.'; }
        else {
            $stmt = $conn->prepare("INSERT INTO subjects (name, code, description, created_by) VALUES (?,?,?,?)");
            $stmt->bind_param("sssi", $name, $code, $desc, $uid);
            $success = $stmt->execute() ? 'Subject added!' : 'Failed to add subject.';
        }
    } elseif (isset($_POST['delete_subject'])) {
        $sid = (int)$_POST['subject_id'];
        $conn->query("DELETE FROM subjects WHERE id=$sid");
        $success = 'Subject deleted.';
    }
}

$subjects = $conn->query("SELECT s.*, u.name as creator, (SELECT COUNT(*) FROM exams WHERE subject_id=s.id) as exam_count FROM subjects s LEFT JOIN users u ON s.created_by=u.id ORDER BY s.name");
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Subjects — ExamPortal Pro</title>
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
        .content{padding:28px;display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .panel-header{padding:18px 22px;border-bottom:1px solid var(--border);font-family:'Syne',sans-serif;font-size:15px;font-weight:700}
        .panel-body{padding:22px}
        .form-group{margin-bottom:16px}
        .form-label{display:block;font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px}
        .form-input,.form-textarea{width:100%;background:var(--surface);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;padding:11px 14px;outline:none;transition:all .2s}
        .form-input:focus,.form-textarea:focus{border-color:var(--accent);background:rgba(59,130,246,.05)}
        .form-textarea{resize:vertical;min-height:80px}
        .btn-submit{background:linear-gradient(135deg,var(--accent),#2563eb);color:white;border:none;padding:12px;border-radius:10px;font-family:'Syne',sans-serif;font-size:14px;font-weight:700;cursor:pointer;width:100%;transition:all .2s}
        .btn-submit:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(59,130,246,.4)}
        .alert{padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:16px}
        .alert-success{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.25);color:#6ee7b7}
        .alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.25);color:#fca5a5}
        table{width:100%;border-collapse:collapse}
        thead th{padding:12px 20px;text-align:left;font-size:11px;font-weight:600;color:#3d5280;text-transform:uppercase;letter-spacing:.8px;background:rgba(255,255,255,.02)}
        tbody tr{border-top:1px solid rgba(99,180,255,.06);transition:background .2s}
        tbody tr:hover{background:rgba(59,130,246,.04)}
        tbody td{padding:13px 20px;font-size:13.5px}
        .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;background:rgba(59,130,246,.15);color:#93c5fd}
        .del-btn{background:rgba(239,68,68,.12);color:#fca5a5;border:none;padding:6px 12px;border-radius:7px;font-size:12px;cursor:pointer}
        .subject-icon{width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:18px}
        .si-colors{background:rgba(59,130,246,.15)}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo"><div class="s-icon">🎓</div><div><div class="logo-name">ExamPortal Pro</div></div></div>
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item"><span>📊</span> Dashboard</a>
    <a href="exams.php" class="nav-item"><span>📝</span> Exams</a>
    <a href="subjects.php" class="nav-item active"><span>📚</span> Subjects</a>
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
    <div class="topbar"><h1>📚 Manage Subjects</h1></div>
    <div class="content">
        <!-- Add Subject -->
        <div class="panel">
            <div class="panel-header">+ Add New Subject</div>
            <div class="panel-body">
                <?php if($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <div class="form-group">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" name="name" class="form-input" placeholder="e.g. Mathematics" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject Code *</label>
                        <input type="text" name="code" class="form-input" placeholder="e.g. MATH101" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" placeholder="Brief description..."></textarea>
                    </div>
                    <button type="submit" name="add_subject" class="btn-submit">Add Subject</button>
                </form>
            </div>
        </div>

        <!-- Subjects List -->
        <div class="panel">
            <div class="panel-header">All Subjects (<?= $subjects->num_rows ?>)</div>
            <table>
                <thead><tr><th>Subject</th><th>Code</th><th>Exams</th><th>Action</th></tr></thead>
                <tbody>
                <?php while($s = $subjects->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <div class="subject-icon si-colors">📚</div>
                            <div>
                                <div style="font-weight:600"><?= htmlspecialchars($s['name']) ?></div>
                                <?php if($s['description']): ?><div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars(substr($s['description'],0,50)) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge"><?= htmlspecialchars($s['code']) ?></span></td>
                    <td><?= $s['exam_count'] ?> exams</td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete subject?')">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="subject_id" value="<?= $s['id'] ?>">
                            <button type="submit" name="delete_subject" class="del-btn">🗑 Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
