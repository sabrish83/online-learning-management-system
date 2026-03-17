<?php
$page_title = 'Instructor Panel';
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();
if (!isInstructor()) { header('Location: dashboard.php'); exit; }
require_once 'includes/header.php';

$uid = getCurrentUser()['id'];

// Instructor's courses
$my_courses = $conn->prepare("SELECT c.*,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count,
    (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as lesson_count,
    (SELECT AVG(rating) FROM reviews WHERE course_id = c.id) as avg_rating
    FROM courses c WHERE c.instructor_id = ? ORDER BY c.created_at DESC");
$my_courses->bind_param("i", $uid);
$my_courses->execute();
$courses = $my_courses->get_result()->fetch_all(MYSQLI_ASSOC);

$total_students = array_sum(array_column($courses, 'student_count'));
$total_courses  = count($courses);

// Handle course creation / edit
$course_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'create_course') {
        $title  = sanitize($_POST['title'] ?? '');
        $desc   = sanitize($_POST['description'] ?? '');
        $catid  = intval($_POST['category_id'] ?? 0);
        $level  = in_array($_POST['level']??'',['beginner','intermediate','advanced']) ? $_POST['level'] : 'beginner';
        $price  = floatval($_POST['price'] ?? 0);
        $hours  = floatval($_POST['duration_hours'] ?? 0);
        $status = in_array($_POST['status']??'',['draft','published']) ? $_POST['status'] : 'draft';
        $slug   = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title)) . '-' . uniqid();

        // Handle thumbnail upload
        $thumb = null;
        if (!empty($_FILES['thumbnail']['name'])) {
            $ext = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg','jpeg','png','webp'];
            if (in_array(strtolower($ext), $allowed)) {
                $thumb = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['thumbnail']['tmp_name'], "uploads/thumbnails/$thumb");
            }
        }

        $ins = $conn->prepare("INSERT INTO courses (title, slug, description, instructor_id, category_id, level, price, duration_hours, status, thumbnail) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $ins->bind_param("sssiisddss", $title, $slug, $desc, $uid, $catid, $level, $price, $hours, $status, $thumb);
        if ($ins->execute()) {
            $course_msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Course created successfully!</div>';
            header("Location: instructor.php?created=1");
            exit;
        }
    }

    if ($_POST['action'] === 'add_lesson') {
        $cid   = intval($_POST['course_id'] ?? 0);
        $ltitle = sanitize($_POST['lesson_title'] ?? '');
        $lcont  = $_POST['lesson_content'] ?? '';
        $lvideo = sanitize($_POST['video_url'] ?? '');
        $ldur   = intval($_POST['duration_minutes'] ?? 0);
        $lpos   = intval($_POST['position'] ?? 0);
        $lfree  = isset($_POST['is_free']) ? 1 : 0;

        // Verify ownership
        $own = $conn->prepare("SELECT id FROM courses WHERE id=? AND instructor_id=?");
        $own->bind_param("ii", $cid, $uid);
        $own->execute();
        if ($own->get_result()->num_rows > 0) {
            $ins = $conn->prepare("INSERT INTO lessons (course_id, title, content, video_url, duration_minutes, position, is_free) VALUES (?,?,?,?,?,?,?)");
            $ins->bind_param("issssii", $cid, $ltitle, $lcont, $lvideo, $ldur, $lpos, $lfree);
            $ins->execute();
            header("Location: instructor.php?lesson_added=1");
            exit;
        }
    }
}

// Categories for dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&display=swap');

:root {
    --instructor-primary: #4f46e5;
    --instructor-primary-dark: #4338ca;
    --instructor-primary-light: #818cf8;
    --instructor-secondary: #06b6d4;
    --instructor-accent: #8b5cf6;
    --instructor-success: #10b981;
    --instructor-warning: #f59e0b;
    --instructor-danger: #ef4444;
    --instructor-dark: #0f172a;
    --instructor-darker: #020617;
    --instructor-light: #f8fafc;
    --instructor-border: #e2e8f0;
}

/* Instructor Header */
.instructor-header-modern {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4f46e5 100%);
    padding: 60px 0 40px;
    margin-bottom: 40px;
    border-radius: 0 0 40px 40px;
    color: white;
    position: relative;
    overflow: hidden;
}

.instructor-header-modern::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
    animation: rotate 60s linear infinite;
}

.instructor-header-modern::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 80px;
    background: linear-gradient(to top, rgba(0,0,0,0.1), transparent);
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Floating Shapes */
.floating-shape-instructor {
    position: absolute;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
    pointer-events: none;
}

.shape-1-instructor {
    width: 300px;
    height: 300px;
    top: -150px;
    left: -150px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: float 20s ease-in-out infinite;
}

.shape-2-instructor {
    width: 500px;
    height: 500px;
    bottom: -250px;
    right: -250px;
    background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
    animation: float 25s ease-in-out infinite reverse;
}

@keyframes float {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    33% { transform: translate(30px, -30px) rotate(120deg); }
    66% { transform: translate(-20px, 20px) rotate(240deg); }
}

.header-content-modern {
    position: relative;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
}

.header-title-modern h2 {
    font-family: 'Syne', sans-serif;
    font-size: 2.5rem;
    font-weight: 800;
    color: white;
    margin-bottom: 5px;
}

.header-title-modern p {
    font-size: 1.1rem;
    color: rgba(255,255,255,0.9);
}

.btn-create-modern {
    background: white;
    color: var(--instructor-primary);
    padding: 14px 28px;
    border-radius: 60px;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.btn-create-modern:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.btn-create-modern i {
    font-size: 1rem;
}

/* Stats Grid Modern */
.stats-grid-modern {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 25px;
    margin-bottom: 40px;
}

.stat-card-modern {
    background: white;
    border-radius: 24px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    border: 1px solid var(--instructor-border);
    transition: all 0.3s ease;
    box-shadow: 0 5px 20px rgba(0,0,0,0.02);
}

.stat-card-modern:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.1);
    border-color: var(--instructor-primary);
}

.stat-icon-modern {
    width: 60px;
    height: 60px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
}

.stat-icon-modern.purple { background: rgba(79, 70, 229, 0.1); color: var(--instructor-primary); }
.stat-icon-modern.cyan { background: rgba(6, 182, 212, 0.1); color: var(--instructor-secondary); }
.stat-icon-modern.green { background: rgba(16, 185, 129, 0.1); color: var(--instructor-success); }
.stat-icon-modern.amber { background: rgba(245, 158, 11, 0.1); color: var(--instructor-warning); }

.stat-info-modern h3 {
    font-size: 2rem;
    font-weight: 800;
    margin: 0;
    line-height: 1.2;
    color: var(--instructor-dark);
}

.stat-info-modern p {
    margin: 5px 0 0;
    color: #6b7280;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Card Modern */
.card-modern {
    background: white;
    border-radius: 30px;
    border: 1px solid var(--instructor-border);
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(0,0,0,0.02);
}

.card-header-modern {
    padding: 25px 30px;
    background: #f8fafc;
    border-bottom: 1px solid var(--instructor-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.card-header-modern h4 {
    margin: 0;
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    color: var(--instructor-dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-header-modern h4 i {
    color: var(--instructor-primary);
    background: rgba(79, 70, 229, 0.1);
    padding: 10px;
    border-radius: 12px;
}

/* Table Modern */
.table-wrap-modern {
    padding: 0;
    overflow-x: auto;
}

.table-modern {
    width: 100%;
    border-collapse: collapse;
}

.table-modern th {
    text-align: left;
    padding: 20px 25px;
    background: #f8fafc;
    font-weight: 700;
    font-size: 0.85rem;
    color: #4b5563;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--instructor-border);
}

.table-modern td {
    padding: 20px 25px;
    border-bottom: 1px solid var(--instructor-border);
    color: #374151;
    vertical-align: middle;
}

.table-modern tr:hover td {
    background: #f8fafc;
}

.course-info-modern {
    display: flex;
    flex-direction: column;
}

.course-title-modern {
    font-weight: 700;
    font-size: 1rem;
    color: var(--instructor-dark);
    margin-bottom: 5px;
}

.course-meta-modern {
    font-size: 0.8rem;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 10px;
}

.course-meta-modern i {
    color: var(--instructor-primary);
}

/* Badges Modern */
.badge-modern {
    padding: 6px 14px;
    border-radius: 60px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-success-modern { background: #d1fae5; color: #065f46; }
.badge-warning-modern { background: #fef3c7; color: #92400e; }
.badge-muted-modern { background: #f3f4f6; color: #4b5563; }

/* Action Buttons */
.action-group-modern {
    display: flex;
    gap: 8px;
    align-items: center;
}

.btn-action-modern {
    width: 36px;
    height: 36px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    font-size: 0.9rem;
}

.btn-action-modern.view { background: #6b7280; }
.btn-action-modern.lesson { background: var(--instructor-primary); }
.btn-action-modern.delete { background: var(--instructor-danger); }

.btn-action-modern:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-action-modern.view:hover { background: #4b5563; }
.btn-action-modern.lesson:hover { background: var(--instructor-primary-dark); }
.btn-action-modern.delete:hover { background: #dc2626; }

/* Empty State */
.empty-state-modern {
    text-align: center;
    padding: 80px 40px;
}

.empty-emoji-modern {
    font-size: 4rem;
    margin-bottom: 20px;
    animation: bounce 2s infinite;
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
}

.empty-state-modern h4 {
    font-family: 'Syne', sans-serif;
    font-size: 1.8rem;
    margin-bottom: 10px;
    color: var(--instructor-dark);
}

.empty-state-modern p {
    color: #6b7280;
    margin-bottom: 25px;
    font-size: 1rem;
}

.btn-empty-modern {
    background: var(--instructor-primary);
    color: white;
    padding: 14px 32px;
    border-radius: 60px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-empty-modern:hover {
    background: var(--instructor-primary-dark);
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(79, 70, 229, 0.3);
}

/* Modal Modern */
.modal-overlay-modern {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.modal-overlay-modern.active {
    display: flex;
    opacity: 1;
}

.modal-modern {
    background: white;
    border-radius: 40px;
    width: 90%;
    max-width: 650px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 40px 80px rgba(0,0,0,0.4);
    transform: translateY(30px);
    transition: transform 0.4s ease;
}

.modal-overlay-modern.active .modal-modern {
    transform: translateY(0);
}

.modal-header-modern {
    padding: 25px 30px;
    border-bottom: 1px solid var(--instructor-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, #f8fafc, #ffffff);
    border-radius: 40px 40px 0 0;
}

.modal-header-modern h4 {
    margin: 0;
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    color: var(--instructor-dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-header-modern h4 i {
    color: var(--instructor-primary);
}

.modal-close-modern {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #f3f4f6;
    border: none;
    color: #6b7280;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1.1rem;
}

.modal-close-modern:hover {
    background: var(--instructor-danger);
    color: white;
    transform: rotate(90deg);
}

.modal-body-modern {
    padding: 30px;
}

.modal-footer-modern {
    padding: 20px 30px;
    border-top: 1px solid var(--instructor-border);
    display: flex;
    justify-content: flex-end;
    gap: 15px;
    background: #f8fafc;
}

/* Form Elements Modern */
.form-grid-modern {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group-modern {
    margin-bottom: 20px;
}

.form-group-modern.full-width {
    grid-column: 1 / -1;
}

.form-label-modern {
    display: block;
    font-size: 0.85rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--instructor-dark);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-control-modern {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid var(--instructor-border);
    border-radius: 16px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: white;
}

.form-control-modern:focus {
    outline: none;
    border-color: var(--instructor-primary);
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
}

.form-control-modern:hover {
    border-color: var(--instructor-primary-light);
}

textarea.form-control-modern {
    resize: vertical;
    min-height: 120px;
}

select.form-control-modern {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
    padding-right: 45px;
}

/* File Input Modern */
.file-input-modern {
    position: relative;
    border: 2px dashed var(--instructor-border);
    border-radius: 16px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-input-modern:hover {
    border-color: var(--instructor-primary);
    background: rgba(79, 70, 229, 0.02);
}

.file-input-modern input {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    opacity: 0;
    cursor: pointer;
}

.file-preview-modern {
    margin-top: 15px;
    max-width: 200px;
    border-radius: 12px;
    display: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

/* Checkbox Modern */
.checkbox-modern {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 10px 0;
}

.checkbox-modern input {
    width: 20px;
    height: 20px;
    accent-color: var(--instructor-primary);
}

/* Buttons Modern */
.btn-modern {
    padding: 14px 28px;
    border-radius: 60px;
    font-weight: 700;
    font-size: 0.95rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-primary-modern {
    background: var(--instructor-primary);
    color: white;
}

.btn-primary-modern:hover {
    background: var(--instructor-primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(79, 70, 229, 0.3);
}

.btn-light-modern {
    background: #f3f4f6;
    color: #4b5563;
}

.btn-light-modern:hover {
    background: #e5e7eb;
    transform: translateY(-2px);
}

/* Alerts */
.alert-modern {
    padding: 16px 24px;
    border-radius: 16px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    border-left: 4px solid var(--instructor-success);
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.alert-modern i {
    font-size: 1.2rem;
    color: var(--instructor-success);
}

/* Responsive */
@media (max-width: 1024px) {
    .stats-grid-modern {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .header-content-modern {
        flex-direction: column;
        text-align: center;
    }
    
    .stats-grid-modern {
        grid-template-columns: 1fr;
    }
    
    .form-grid-modern {
        grid-template-columns: 1fr;
    }
    
    .action-group-modern {
        flex-wrap: wrap;
    }
    
    .modal-modern {
        width: 95%;
        margin: 20px;
    }
}
</style>

<?php if (isset($_GET['created'])): ?>
<div class="container" style="margin-top:20px">
    <div class="alert-modern">
        <i class="fas fa-check-circle"></i>
        <span>Course created successfully! 🎉</span>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['lesson_added'])): ?>
<div class="container" style="margin-top:20px">
    <div class="alert-modern">
        <i class="fas fa-check-circle"></i>
        <span>Lesson added successfully! 📚</span>
    </div>
</div>
<?php endif; ?>

<!-- Instructor Header Modern -->
<div class="instructor-header-modern">
    <div class="floating-shape-instructor shape-1-instructor"></div>
    <div class="floating-shape-instructor shape-2-instructor"></div>
    
    <div class="container">
        <div class="header-content-modern">
            <div class="header-title-modern">
                <h2>Instructor Panel</h2>
                <p>Manage your courses and track student progress</p>
            </div>
            <button class="btn-create-modern" data-modal-open="create-course-modal">
                <i class="fas fa-plus"></i> Create New Course
            </button>
        </div>
    </div>
</div>

<div class="container" style="padding:0 0 64px">
    <!-- Stats Modern -->
    <div class="stats-grid-modern">
        <div class="stat-card-modern">
            <div class="stat-icon-modern purple">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-info-modern">
                <h3><?= $total_courses ?></h3>
                <p>Total Courses</p>
            </div>
        </div>
        <div class="stat-card-modern">
            <div class="stat-icon-modern cyan">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info-modern">
                <h3><?= number_format($total_students) ?></h3>
                <p>Total Students</p>
            </div>
        </div>
        <div class="stat-card-modern">
            <div class="stat-icon-modern green">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-info-modern">
                <h3><?= count(array_filter($courses, fn($c) => $c['status']==='published')) ?></h3>
                <p>Published</p>
            </div>
        </div>
        <div class="stat-card-modern">
            <div class="stat-icon-modern amber">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-info-modern">
                <h3><?= count(array_filter($courses, fn($c) => $c['status']==='draft')) ?></h3>
                <p>Drafts</p>
            </div>
        </div>
    </div>

    <!-- Courses Table Modern -->
    <div class="card-modern">
        <div class="card-header-modern">
            <h4><i class="fas fa-graduation-cap"></i> My Courses</h4>
        </div>
        
        <?php if (empty($courses)): ?>
        <div class="empty-state-modern">
            <div class="empty-emoji-modern">📝</div>
            <h4>No courses yet</h4>
            <p>Create your first course to start teaching!</p>
            <button class="btn-empty-modern" data-modal-open="create-course-modal">
                <i class="fas fa-plus"></i> Create Your First Course
            </button>
        </div>
        <?php else: ?>
        <div class="table-wrap-modern">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Students</th>
                        <th>Lessons</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $c): ?>
                    <tr>
                        <td>
                            <div class="course-info-modern">
                                <div class="course-title-modern"><?= htmlspecialchars($c['title']) ?></div>
                                <div class="course-meta-modern">
                                    <span><i class="fas fa-signal"></i> <?= ucfirst($c['level']) ?></span>
                                    <span><i class="fas fa-tag"></i> <?= $c['price']>0?'$'.number_format($c['price'],2):'Free' ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <strong><?= number_format($c['student_count']) ?></strong>
                        </td>
                        <td>
                            <span class="badge-modern badge-muted-modern">
                                <i class="fas fa-video"></i> <?= $c['lesson_count'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($c['avg_rating']): ?>
                            <span style="color: #f59e0b; font-weight: 700;">
                                ⭐ <?= number_format($c['avg_rating'],1) ?>
                            </span>
                            <?php else: ?>
                            <span style="color: #9ca3af;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge-modern <?= $c['status']==='published' ? 'badge-success-modern' : 'badge-warning-modern' ?>">
                                <?= ucfirst($c['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group-modern">
                                <a href="course.php?id=<?= $c['id'] ?>" class="btn-action-modern view" title="View Course">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button onclick="openAddLesson(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['title'])) ?>')" class="btn-action-modern lesson" title="Add Lesson">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <a href="php/delete_course.php?id=<?= $c['id'] ?>" onclick="return confirm('Delete this course? This action cannot be undone.')" class="btn-action-modern delete" title="Delete Course">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create Course Modal Modern -->
<div class="modal-overlay-modern" id="create-course-modal">
    <div class="modal-modern">
        <div class="modal-header-modern">
            <h4><i class="fas fa-plus-circle"></i> Create New Course</h4>
            <button class="modal-close-modern" data-modal-close="create-course-modal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create_course">
            <div class="modal-body-modern">
                <div class="form-grid-modern">
                    <div class="form-group-modern full-width">
                        <label class="form-label-modern">Course Title *</label>
                        <input type="text" name="title" class="form-control-modern" placeholder="e.g. Complete JavaScript Bootcamp" required>
                    </div>
                    
                    <div class="form-group-modern full-width">
                        <label class="form-label-modern">Description</label>
                        <textarea name="description" class="form-control-modern" placeholder="What will students learn? Describe your course..."></textarea>
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Category</label>
                        <select name="category_id" class="form-control-modern">
                            <option value="">— Select Category —</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Level</label>
                        <select name="level" class="form-control-modern">
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Price (USD)</label>
                        <input type="number" name="price" class="form-control-modern" value="0" min="0" step="0.01" placeholder="0 = Free">
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Duration (hours)</label>
                        <input type="number" name="duration_hours" class="form-control-modern" value="0" min="0" step="0.5">
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Status</label>
                        <select name="status" class="form-control-modern">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Thumbnail</label>
                        <div class="file-input-modern">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: var(--instructor-primary); margin-bottom: 10px; display: block;"></i>
                            <span style="color: #6b7280;">Click or drag to upload</span>
                            <input type="file" name="thumbnail" accept="image/*" onchange="previewImage(this, 'thumb-preview')">
                        </div>
                        <img id="thumb-preview" class="file-preview-modern" alt="Preview">
                    </div>
                </div>
            </div>
            <div class="modal-footer-modern">
                <button type="button" class="btn-modern btn-light-modern" data-modal-close="create-course-modal">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn-modern btn-primary-modern">
                    <i class="fas fa-save"></i> Create Course
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Lesson Modal Modern -->
<div class="modal-overlay-modern" id="add-lesson-modal">
    <div class="modal-modern">
        <div class="modal-header-modern">
            <h4 id="lesson-modal-title"><i class="fas fa-plus-circle"></i> Add Lesson</h4>
            <button class="modal-close-modern" data-modal-close="add-lesson-modal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_lesson">
            <input type="hidden" name="course_id" id="lesson-course-id">
            <div class="modal-body-modern">
                <div class="form-group-modern full-width">
                    <label class="form-label-modern">Lesson Title *</label>
                    <input type="text" name="lesson_title" class="form-control-modern" placeholder="e.g. Introduction to Variables" required>
                </div>
                
                <div class="form-grid-modern">
                    <div class="form-group-modern">
                        <label class="form-label-modern">Video URL</label>
                        <input type="url" name="video_url" class="form-control-modern" placeholder="https://youtube.com/watch?v=...">
                    </div>
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Duration (minutes)</label>
                        <input type="number" name="duration_minutes" class="form-control-modern" value="0" min="0">
                    </div>
                </div>
                
                <div class="form-group-modern full-width">
                    <label class="form-label-modern">Lesson Content</label>
                    <textarea name="lesson_content" class="form-control-modern" placeholder="Enter lesson notes, transcript, or text content..."></textarea>
                </div>
                
                <div class="form-group-modern">
                    <label class="form-label-modern">Position (order)</label>
                    <input type="number" name="position" class="form-control-modern" value="1" min="1">
                </div>
                
                <label class="checkbox-modern">
                    <input type="checkbox" name="is_free">
                    <span>Free preview lesson (visible without enrollment)</span>
                </label>
            </div>
            <div class="modal-footer-modern">
                <button type="button" class="btn-modern btn-light-modern" data-modal-close="add-lesson-modal">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn-modern btn-primary-modern">
                    <i class="fas fa-save"></i> Add Lesson
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal functionality
function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    document.body.style.overflow = 'auto';
}

// Open modal buttons
document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
        const modalId = btn.getAttribute('data-modal-open');
        openModal(modalId);
    });
});

// Close modal buttons
document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
        const modalId = btn.getAttribute('data-modal-close');
        closeModal(modalId);
    });
});

// Close modal when clicking overlay
document.querySelectorAll('.modal-overlay-modern').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            overlay.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    });
});

// Open add lesson modal
function openAddLesson(courseId, courseTitle) {
    document.getElementById('lesson-course-id').value = courseId;
    document.getElementById('lesson-modal-title').innerHTML = '<i class="fas fa-plus-circle"></i> Add Lesson to: ' + courseTitle;
    openModal('add-lesson-modal');
}

// Image preview
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

// Animated counters
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        element.innerHTML = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Animate stats on page load
document.addEventListener('DOMContentLoaded', function() {
    const statNumbers = document.querySelectorAll('.stat-info-modern h3');
    statNumbers.forEach(stat => {
        const value = parseInt(stat.innerText.replace(/,/g, ''));
        if (!isNaN(value)) {
            animateValue(stat, 0, value, 2000);
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>