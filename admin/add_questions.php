<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/index.php');

$exam_id = (int)($_GET['exam_id'] ?? 0);
if (!$exam_id) redirect(SITE_URL . '/admin/exams.php');

$exam = $conn->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();
if (!$exam) redirect(SITE_URL . '/admin/exams.php');

$success = $error = '';

// Handle add question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    elseif ($_POST['action'] === 'add_question') {
        $qtext = sanitize($_POST['question_text']);
        $qtype = sanitize($_POST['question_type']);
        $marks = (int)$_POST['marks'];
        $neg = (float)$_POST['negative_marks'];

        if (empty($qtext)) { $error = 'Question text is required.'; }
        else {
            $stmt = $conn->prepare("INSERT INTO questions (exam_id, question_text, question_type, marks, negative_marks) VALUES (?,?,?,?,?)");
            $stmt->bind_param("issid", $exam_id, $qtext, $qtype, $marks, $neg);
            if ($stmt->execute()) {
                $q_id = $conn->insert_id;
                // Add options for MCQ/true_false
                if (in_array($qtype, ['mcq', 'true_false'])) {
                    $options = $_POST['options'] ?? [];
                    $correct = $_POST['correct_option'] ?? -1;
                    foreach ($options as $i => $opt) {
                        if (empty(trim($opt))) continue;
                        $opt_s = sanitize($opt);
                        $is_c = ($i == $correct) ? 1 : 0;
                        $conn->query("INSERT INTO options (question_id, option_text, is_correct, order_num) VALUES ($q_id, '$opt_s', $is_c, $i)");
                    }
                }
                $success = 'Question added successfully!';
            } else { $error = 'Failed to add question.'; }
        }
    } elseif ($_POST['action'] === 'delete_question') {
        $qid = (int)$_POST['question_id'];
        $conn->query("DELETE FROM questions WHERE id=$qid AND exam_id=$exam_id");
        $success = 'Question deleted.';
    }
}

$questions = $conn->query("SELECT * FROM questions WHERE exam_id=$exam_id ORDER BY order_num, id");
$q_count = $conn->query("SELECT COUNT(*) as c FROM questions WHERE exam_id=$exam_id")->fetch_assoc()['c'];
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Questions — ExamPortal Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--bg:#050a14;--surface:#0d1626;--card:#111d35;--border:rgba(99,180,255,0.12);--accent:#3b82f6;--accent2:#06b6d4;--text:#e2eaf8;--muted:#7a90b8;--error:#ef4444;--success:#10b981;--sidebar-w:260px}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);position:fixed;top:0;left:0;height:100vh;z-index:100}
        .sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px}
        .sidebar-logo .icon{width:40px;height:40px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px}
        .logo-name{font-family:'Syne',sans-serif;font-weight:800;font-size:16px;background:linear-gradient(135deg,var(--text),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent}
        .nav-item{display:flex;align-items:center;gap:12px;padding:11px 16px;margin:2px 8px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:all .2s}
        .nav-item:hover{background:rgba(59,130,246,.08);color:var(--text)}
        .nav-item.active{background:rgba(59,130,246,.15);color:var(--accent)}
        .nav-section{padding:16px 12px 8px;font-size:10px;letter-spacing:1.5px;color:#3d5280;text-transform:uppercase;font-weight:600}
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px;border-top:1px solid var(--border)}
        .user-card{display:flex;align-items:center;gap:10px;padding:10px;background:var(--card);border-radius:10px}
        .ua{width:36px;height:36px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px}
        .main{margin-left:var(--sidebar-w);flex:1}
        .topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between}
        .topbar h1{font-family:'Syne',sans-serif;font-size:18px;font-weight:700}
        .back-btn{display:flex;align-items:center;gap:6px;color:var(--muted);text-decoration:none;font-size:14px;background:var(--card);border:1px solid var(--border);padding:8px 14px;border-radius:9px;transition:all .2s}
        .back-btn:hover{color:var(--text);border-color:var(--accent)}
        .content{padding:28px;display:grid;grid-template-columns:1fr 1.2fr;gap:24px;align-items:start}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .panel-header{padding:18px 22px;border-bottom:1px solid var(--border);font-family:'Syne',sans-serif;font-size:15px;font-weight:700;display:flex;align-items:center;justify-content:space-between}
        .panel-body{padding:22px}
        .form-group{margin-bottom:16px}
        .form-label{display:block;font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:7px}
        .form-input,.form-select,.form-textarea{width:100%;background:var(--surface);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;padding:11px 14px;outline:none;transition:all .2s}
        .form-input:focus,.form-select:focus,.form-textarea:focus{border-color:var(--accent);background:rgba(59,130,246,.05);box-shadow:0 0 0 3px rgba(59,130,246,.1)}
        .form-select option{background:var(--surface)}
        .form-textarea{resize:vertical;min-height:80px}
        .option-row{display:flex;align-items:center;gap:8px;margin-bottom:8px}
        .option-row input[type="radio"]{accent-color:var(--accent);width:16px;height:16px;flex-shrink:0}
        .option-row .form-input{flex:1}
        .btn-add-option{background:rgba(59,130,246,.1);border:1px dashed rgba(59,130,246,.3);color:var(--accent);padding:8px 14px;border-radius:8px;cursor:pointer;font-size:13px;width:100%;margin-top:4px}
        .btn-submit{background:linear-gradient(135deg,var(--accent),#2563eb);color:white;border:none;padding:12px 24px;border-radius:10px;font-family:'Syne',sans-serif;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s;width:100%}
        .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(59,130,246,.4)}
        .alert{padding:12px 16px;border-radius:10px;font-size:13.5px;margin-bottom:16px;display:flex;align-items:center;gap:8px}
        .alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.25);color:#fca5a5}
        .alert-success{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.25);color:#6ee7b7}
        .q-list{max-height:70vh;overflow-y:auto}
        .q-item{padding:16px 22px;border-bottom:1px solid rgba(99,180,255,.06);transition:background .2s}
        .q-item:hover{background:rgba(59,130,246,.04)}
        .q-num{font-size:11px;color:var(--muted);margin-bottom:4px}
        .q-text{font-size:14px;line-height:1.5;margin-bottom:8px}
        .q-meta{display:flex;align-items:center;gap:8px}
        .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-blue{background:rgba(59,130,246,.15);color:#93c5fd}
        .badge-gold{background:rgba(245,158,11,.15);color:#fcd34d}
        .q-del{background:rgba(239,68,68,.1);border:none;color:#fca5a5;padding:4px 10px;border-radius:6px;font-size:12px;cursor:pointer}
        .q-del:hover{background:rgba(239,68,68,.2)}
        .empty-state{padding:40px;text-align:center;color:var(--muted);font-size:14px}
        .exam-info{background:rgba(59,130,246,.07);border:1px solid rgba(59,130,246,.2);border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:13px}
        .exam-info strong{color:var(--accent);display:block;margin-bottom:4px;font-family:'Syne',sans-serif}
        .finish-btn{display:block;text-align:center;background:linear-gradient(135deg,var(--success),#059669);color:white;padding:12px;border-radius:10px;text-decoration:none;font-family:'Syne',sans-serif;font-weight:700;font-size:14px;margin-top:16px;transition:all .2s}
        .finish-btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(16,185,129,.4)}
        #options-container{display:none}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo"><div class="icon">🎓</div><div><div class="logo-name">ExamPortal Pro</div></div></div>
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item"><span>📊</span> Dashboard</a>
    <a href="exams.php" class="nav-item active"><span>📝</span> Exams</a>
    <a href="subjects.php" class="nav-item"><span>📚</span> Subjects</a>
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
        <h1>Add Questions — <?= htmlspecialchars($exam['title']) ?></h1>
        <a href="exams.php" class="back-btn">← Back to Exams</a>
    </div>
    <div class="content">
        <!-- Add Question Form -->
        <div class="panel">
            <div class="panel-header">➕ Add New Question</div>
            <div class="panel-body">
                <?php if($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

                <div class="exam-info">
                    <strong><?= htmlspecialchars($exam['title']) ?></strong>
                    Total Marks: <?= $exam['total_marks'] ?> | Duration: <?= $exam['duration_minutes'] ?> min | Questions Added: <?= $q_count ?>
                </div>

                <form method="POST" id="qForm">
                    <input type="hidden" name="action" value="add_question">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                    <div class="form-group">
                        <label class="form-label">Question Type</label>
                        <select name="question_type" class="form-select" id="qtype" onchange="toggleOptions(this.value)">
                            <option value="mcq">Multiple Choice (MCQ)</option>
                            <option value="true_false">True / False</option>
                            <option value="short_answer">Short Answer</option>
                            <option value="long_answer">Long Answer</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Question Text *</label>
                        <textarea name="question_text" class="form-textarea" placeholder="Enter your question here..." required></textarea>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="form-group">
                            <label class="form-label">Marks</label>
                            <input type="number" name="marks" class="form-input" value="1" min="1">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Negative Marks</label>
                            <input type="number" name="negative_marks" class="form-input" value="0" min="0" step="0.25">
                        </div>
                    </div>

                    <!-- Options for MCQ -->
                    <div id="options-container">
                        <label class="form-label" style="margin-bottom:10px;display:block">Answer Options <small style="color:var(--muted)">(click radio = correct)</small></label>
                        <div id="options-list">
                            <div class="option-row"><input type="radio" name="correct_option" value="0"><input type="text" name="options[]" class="form-input" placeholder="Option A"></div>
                            <div class="option-row"><input type="radio" name="correct_option" value="1"><input type="text" name="options[]" class="form-input" placeholder="Option B"></div>
                            <div class="option-row"><input type="radio" name="correct_option" value="2"><input type="text" name="options[]" class="form-input" placeholder="Option C"></div>
                            <div class="option-row"><input type="radio" name="correct_option" value="3"><input type="text" name="options[]" class="form-input" placeholder="Option D"></div>
                        </div>
                        <button type="button" class="btn-add-option" onclick="addOption()">+ Add Option</button>
                    </div>

                    <button type="submit" class="btn-submit" style="margin-top:20px">Add Question ✓</button>
                </form>

                <a href="exams.php" class="finish-btn">✅ Finish & View All Exams</a>
            </div>
        </div>

        <!-- Questions List -->
        <div class="panel">
            <div class="panel-header">
                📋 Questions (<?= $q_count ?>)
                <span style="font-size:12px;color:var(--muted);font-family:'DM Sans',sans-serif;font-weight:400">Total marks assigned</span>
            </div>
            <div class="q-list">
                <?php if($q_count == 0): ?>
                <div class="empty-state">No questions yet.<br>Add your first question!</div>
                <?php else: ?>
                <?php $i=1; while($q = $questions->fetch_assoc()): ?>
                <div class="q-item">
                    <div class="q-num">Q<?= $i++ ?> · <?= ucfirst(str_replace('_',' ',$q['question_type'])) ?></div>
                    <div class="q-text"><?= nl2br(htmlspecialchars($q['question_text'])) ?></div>
                    <div class="q-meta">
                        <span class="badge badge-gold"><?= $q['marks'] ?> mark<?= $q['marks']>1?'s':'' ?></span>
                        <?php
                        $opts = $conn->query("SELECT * FROM options WHERE question_id=".$q['id']." ORDER BY order_num");
                        if($opts->num_rows > 0):
                        ?>
                        <span class="badge badge-blue"><?= $opts->num_rows ?> options</span>
                        <?php endif; ?>
                        <form method="POST" style="margin-left:auto" onsubmit="return confirm('Delete this question?')">
                            <input type="hidden" name="action" value="delete_question">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                            <button type="submit" class="q-del">🗑 Delete</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
let optCount = 4;

function toggleOptions(type) {
    const c = document.getElementById('options-container');
    if (type === 'mcq') {
        c.style.display = 'block';
        document.getElementById('options-list').innerHTML = `
            <div class="option-row"><input type="radio" name="correct_option" value="0"><input type="text" name="options[]" class="form-input" placeholder="Option A"></div>
            <div class="option-row"><input type="radio" name="correct_option" value="1"><input type="text" name="options[]" class="form-input" placeholder="Option B"></div>
            <div class="option-row"><input type="radio" name="correct_option" value="2"><input type="text" name="options[]" class="form-input" placeholder="Option C"></div>
            <div class="option-row"><input type="radio" name="correct_option" value="3"><input type="text" name="options[]" class="form-input" placeholder="Option D"></div>`;
        optCount = 4;
    } else if (type === 'true_false') {
        c.style.display = 'block';
        document.getElementById('options-list').innerHTML = `
            <div class="option-row"><input type="radio" name="correct_option" value="0"><input type="text" name="options[]" class="form-input" value="True" readonly></div>
            <div class="option-row"><input type="radio" name="correct_option" value="1"><input type="text" name="options[]" class="form-input" value="False" readonly></div>`;
        optCount = 2;
    } else {
        c.style.display = 'none';
    }
}

function addOption() {
    const list = document.getElementById('options-list');
    const div = document.createElement('div');
    div.className = 'option-row';
    div.innerHTML = `<input type="radio" name="correct_option" value="${optCount}"><input type="text" name="options[]" class="form-input" placeholder="Option ${String.fromCharCode(65+optCount)}">`;
    list.appendChild(div);
    optCount++;
}

// Initialize
toggleOptions('mcq');
</script>
</body>
</html>
