<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

$subjects = $conn->query("SELECT * FROM subjects ORDER BY name");

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_exam') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $title = sanitize($_POST['title']);
        $subject_id = (int)$_POST['subject_id'];
        $description = sanitize($_POST['description']);
        $exam_type = sanitize($_POST['exam_type']);
        $total_marks = (int)$_POST['total_marks'];
        $pass_marks = (int)$_POST['pass_marks'];
        $duration = (int)$_POST['duration_minutes'];
        $start_time = sanitize($_POST['start_time']);
        $end_time = sanitize($_POST['end_time']);
        $instructions = sanitize($_POST['instructions']);
        $shuffle_q = isset($_POST['shuffle_questions']) ? 1 : 0;
        $shuffle_o = isset($_POST['shuffle_options']) ? 1 : 0;
        $show_result = sanitize($_POST['show_result']);
        $attempts = (int)$_POST['attempts_allowed'];
        $admin_id = $_SESSION['user_id'];

        if (empty($title)) { $error = 'Exam title is required.'; }
        elseif ($total_marks < 1) { $error = 'Total marks must be positive.'; }
        elseif ($pass_marks > $total_marks) { $error = 'Pass marks cannot exceed total marks.'; }
        else {
            $stmt = $conn->prepare("INSERT INTO exams (title, subject_id, description, exam_type, total_marks, pass_marks, duration_minutes, start_time, end_time, instructions, shuffle_questions, shuffle_options, show_result, attempts_allowed, is_active, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)");
            $stmt->bind_param("sissiiiissiiisi", $title, $subject_id, $description, $exam_type, $total_marks, $pass_marks, $duration, $start_time, $end_time, $instructions, $shuffle_q, $shuffle_o, $show_result, $attempts, $admin_id);
            if ($stmt->execute()) {
                $new_id = $conn->insert_id;
                redirect(SITE_URL . '/admin/add_questions.php?exam_id=' . $new_id . '&created=1');
            } else {
                $error = 'Failed to create exam.';
            }
        }
    }
}
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Exam — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--text:#e2eaf8;--muted:#7a90b8;--error:#ef4444;--success:#10b981;--sidebar-w:260px; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        .sidebar { width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);position:fixed;top:0;left:0;height:100vh;z-index:100; }
        .sidebar-logo { padding:24px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px; }
        .sidebar-logo .icon { width:40px;height:40px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px; }
        .logo-name { font-family:'Syne',sans-serif;font-weight:800;font-size:16px;background:linear-gradient(135deg,var(--text),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent; }
        .nav-section { padding:16px 12px 8px;font-size:10px;letter-spacing:1.5px;color:#3d5280;text-transform:uppercase;font-weight:600; }
        .nav-item { display:flex;align-items:center;gap:12px;padding:11px 16px;margin:2px 8px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:all .2s; }
        .nav-item:hover { background:rgba(59,130,246,.08);color:var(--text); }
        .nav-item.active { background:rgba(59,130,246,.15);color:var(--accent); }
        .nav-item .ni { width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(255,255,255,.04); }
        .sidebar-footer { position:absolute;bottom:0;left:0;right:0;padding:16px;border-top:1px solid var(--border); }
        .user-card { display:flex;align-items:center;gap:10px;padding:10px;background:var(--card);border-radius:10px; }
        .ua { width:36px;height:36px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px; }

        .main { margin-left:var(--sidebar-w);flex:1; }
        .topbar { background:var(--surface);border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between; }
        .topbar h1 { font-family:'Syne',sans-serif;font-size:20px;font-weight:700; }
        .back-btn { display:flex;align-items:center;gap:6px;color:var(--muted);text-decoration:none;font-size:14px;background:var(--card);border:1px solid var(--border);padding:8px 14px;border-radius:9px;transition:all .2s; }
        .back-btn:hover { color:var(--text);border-color:var(--accent); }

        .content { padding:28px;max-width:900px; }

        .form-card { background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;margin-bottom:20px; }
        .form-card h3 { font-family:'Syne',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px; }

        .form-grid { display:grid;grid-template-columns:1fr 1fr;gap:18px; }
        .form-full { grid-column:1/-1; }
        .form-group { display:flex;flex-direction:column;gap:7px; }
        .form-label { font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px; }
        .form-input, .form-select, .form-textarea {
            background:var(--surface);border:1.5px solid var(--border);border-radius:10px;
            color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;padding:11px 14px;outline:none;transition:all .2s;width:100%;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus { border-color:var(--accent);background:rgba(59,130,246,.05);box-shadow:0 0 0 3px rgba(59,130,246,.1); }
        .form-select option { background:var(--surface); }
        .form-textarea { resize:vertical;min-height:90px; }

        .toggle-group { display:flex;gap:16px; }
        .toggle-item { display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);cursor:pointer; }
        .toggle-item input[type="checkbox"] { accent-color:var(--accent);width:16px;height:16px; }

        .alert { padding:12px 16px;border-radius:10px;font-size:13.5px;margin-bottom:20px;display:flex;align-items:center;gap:8px; }
        .alert-error { background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.25);color:#fca5a5; }
        .alert-success { background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.25);color:#6ee7b7; }

        .btn-row { display:flex;gap:12px;margin-top:8px; }
        .btn-primary { background:linear-gradient(135deg,var(--accent),#2563eb);color:white;border:none;padding:12px 28px;border-radius:10px;font-family:'Syne',sans-serif;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s; }
        .btn-primary:hover { transform:translateY(-2px);box-shadow:0 10px 25px rgba(59,130,246,.4); }
        .btn-outline { background:transparent;border:1px solid var(--border);color:var(--muted);padding:12px 20px;border-radius:10px;font-size:14px;cursor:pointer;text-decoration:none;display:inline-block; }
        .btn-outline:hover { border-color:var(--accent);color:var(--text); }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="icon">🎓</div>
        <div><div class="logo-name">ExamPortal Pro</div></div>
    </div>
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item"><div class="ni">📊</div> Dashboard</a>
    <a href="exams.php" class="nav-item active"><div class="ni">📝</div> Exams</a>
    <a href="questions.php" class="nav-item"><div class="ni">❓</div> Questions</a>
    <a href="subjects.php" class="nav-item"><div class="ni">📚</div> Subjects</a>
    <div class="nav-section">People</div>
    <a href="students.php" class="nav-item"><div class="ni">👥</div> Students</a>
    <a href="results.php" class="nav-item"><div class="ni">🏆</div> Results</a>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="ua"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
            <div style="flex:1"><strong style="display:block;font-size:13px"><?= htmlspecialchars($_SESSION['name']) ?></strong><span style="font-size:11px;color:var(--muted)">Admin</span></div>
            <a href="../logout.php" style="color:var(--muted);font-size:16px;text-decoration:none">🚪</a>
        </div>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <h1>Create New Exam</h1>
        <a href="exams.php" class="back-btn">← Back to Exams</a>
    </div>
    <div class="content">
        <?php if ($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST" id="examForm" novalidate>
            <input type="hidden" name="action" value="create_exam">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <div class="form-card">
                <h3>📋 Basic Information</h3>
                <div class="form-grid">
                    <div class="form-group form-full">
                        <label class="form-label">Exam Title *</label>
                        <input type="text" name="title" class="form-input" placeholder="e.g. Mathematics Mid-Term Exam" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select name="subject_id" class="form-select">
                            <option value="0">— Select Subject —</option>
                            <?php while($s = $subjects->fetch_assoc()): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Exam Type</label>
                        <select name="exam_type" class="form-select">
                            <option value="objective">Objective (MCQ)</option>
                            <option value="subjective">Subjective</option>
                            <option value="mixed">Mixed</option>
                        </select>
                    </div>
                    <div class="form-group form-full">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" placeholder="Brief description of the exam..."></textarea>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <h3>⚙️ Exam Settings</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Total Marks *</label>
                        <input type="number" name="total_marks" class="form-input" value="100" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pass Marks *</label>
                        <input type="number" name="pass_marks" class="form-input" value="40" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Duration (minutes) *</label>
                        <input type="number" name="duration_minutes" class="form-input" value="60" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Attempts Allowed</label>
                        <input type="number" name="attempts_allowed" class="form-input" value="1" min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Start Time</label>
                        <input type="datetime-local" name="start_time" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Time</label>
                        <input type="datetime-local" name="end_time" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Show Result</label>
                        <select name="show_result" class="form-select">
                            <option value="immediate">Immediately after submission</option>
                            <option value="after_end">After exam ends</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Options</label>
                        <div class="toggle-group">
                            <label class="toggle-item"><input type="checkbox" name="shuffle_questions"> Shuffle Questions</label>
                            <label class="toggle-item"><input type="checkbox" name="shuffle_options"> Shuffle Options</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <h3>📜 Instructions</h3>
                <div class="form-group">
                    <textarea name="instructions" class="form-textarea" rows="5" placeholder="1. Read all questions carefully.&#10;2. No negative marking.&#10;3. You cannot go back after submitting."></textarea>
                </div>
            </div>

            <div class="btn-row">
                <button type="submit" class="btn-primary">Save & Add Questions →</button>
                <a href="exams.php" class="btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('examForm').addEventListener('submit', function(e) {
    const title = this.querySelector('[name="title"]').value.trim();
    const total = parseInt(this.querySelector('[name="total_marks"]').value);
    const pass = parseInt(this.querySelector('[name="pass_marks"]').value);
    if (!title) { e.preventDefault(); alert('Exam title is required.'); return; }
    if (pass > total) { e.preventDefault(); alert('Pass marks cannot exceed total marks.'); return; }
});
</script>
</body>
</html>
