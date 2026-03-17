<?php
$page_title = 'Admin Panel';
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();
if (!isAdmin()) { header('Location: dashboard.php'); exit; }
require_once 'includes/header.php';

// Stats
$stats = [
    'users'       => $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    'students'    => $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetch_row()[0],
    'instructors' => $conn->query("SELECT COUNT(*) FROM users WHERE role IN('instructor','admin')")->fetch_row()[0],
    'courses'     => $conn->query("SELECT COUNT(*) FROM courses")->fetch_row()[0],
    'published'   => $conn->query("SELECT COUNT(*) FROM courses WHERE status='published'")->fetch_row()[0],
    'enrollments' => $conn->query("SELECT COUNT(*) FROM enrollments")->fetch_row()[0],
];

// Recent users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

// All courses
$all_courses = $conn->query("SELECT c.*, u.name as instructor_name,
    (SELECT COUNT(*) FROM enrollments WHERE course_id=c.id) as student_count
    FROM courses c LEFT JOIN users u ON c.instructor_id=u.id
    ORDER BY c.created_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'change_status') {
        $cid = intval($_POST['course_id']);
        $status = in_array($_POST['status'], ['draft','published','archived']) ? $_POST['status'] : 'draft';
        $s = $conn->prepare("UPDATE courses SET status=? WHERE id=?");
        $s->bind_param("si", $status, $cid);
        $s->execute();
        header('Location: admin.php');
        exit;
    }
    if ($_POST['action'] === 'change_role') {
        $uid  = intval($_POST['user_id']);
        $role = in_array($_POST['role'], ['student','instructor','admin']) ? $_POST['role'] : 'student';
        $s = $conn->prepare("UPDATE users SET role=? WHERE id=?");
        $s->bind_param("si", $role, $uid);
        $s->execute();
        header('Location: admin.php');
        exit;
    }
}
$active_tab = $_GET['tab'] ?? 'overview';
?>

<style>
:root {
    --admin-primary: #4f46e5;
    --admin-success: #10b981;
    --admin-warning: #f59e0b;
    --admin-danger: #ef4444;
    --admin-info: #3b82f6;
    --admin-dark: #1f2937;
    --admin-light: #f9fafb;
    --admin-border: #e5e7eb;
}

/* Admin Header */
.admin-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0 30px;
    margin-bottom: 30px;
    border-radius: 0 0 30px 30px;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
}

.admin-header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: white;
}

.admin-welcome h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 5px;
    color: white;
}

.admin-welcome p {
    font-size: 1rem;
    opacity: 0.9;
    margin: 0;
}

.admin-badge {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    padding: 10px 20px;
    border-radius: 50px;
    font-weight: 600;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 20px;
    margin-bottom: 40px;
}

.stat-card-modern {
    background: white;
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
    border: 1px solid var(--admin-border);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-card-modern:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(79, 70, 229, 0.1);
    border-color: var(--admin-primary);
}

.stat-icon-modern {
    width: 50px;
    height: 50px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
}

.stat-icon-modern.purple { background: rgba(79, 70, 229, 0.1); color: var(--admin-primary); }
.stat-icon-modern.cyan { background: rgba(59, 130, 246, 0.1); color: var(--admin-info); }
.stat-icon-modern.green { background: rgba(16, 185, 129, 0.1); color: var(--admin-success); }
.stat-icon-modern.amber { background: rgba(245, 158, 11, 0.1); color: var(--admin-warning); }

.stat-info-modern h3 {
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0;
    line-height: 1.2;
    color: var(--admin-dark);
}

.stat-info-modern p {
    margin: 0;
    color: #6b7280;
    font-size: 0.85rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Tabs */
.tabs-modern {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
    border-bottom: 2px solid var(--admin-border);
    padding-bottom: 0;
}

.tab-modern {
    padding: 12px 25px;
    font-weight: 600;
    color: #6b7280;
    border-radius: 10px 10px 0 0;
    transition: all 0.3s ease;
    text-decoration: none;
    position: relative;
}

.tab-modern:hover {
    color: var(--admin-primary);
    background: rgba(79, 70, 229, 0.05);
}

.tab-modern.active {
    color: var(--admin-primary);
    background: rgba(79, 70, 229, 0.1);
}

.tab-modern.active::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--admin-primary);
    border-radius: 2px 2px 0 0;
}

/* Cards */
.card-modern {
    background: white;
    border-radius: 20px;
    border: 1px solid var(--admin-border);
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
}

.card-header-modern {
    padding: 20px 25px;
    border-bottom: 1px solid var(--admin-border);
    background: #fafafa;
}

.card-header-modern h5 {
    margin: 0;
    font-weight: 600;
    color: var(--admin-dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-header-modern h5 i {
    color: var(--admin-primary);
}

/* Tables */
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
    padding: 15px 20px;
    background: #f8fafc;
    font-weight: 600;
    font-size: 0.85rem;
    color: #4b5563;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--admin-border);
}

.table-modern td {
    padding: 15px 20px;
    border-bottom: 1px solid var(--admin-border);
    color: #374151;
}

.table-modern tr:hover td {
    background: #f8fafc;
}

/* User Avatar */
.user-avatar-modern {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--admin-primary), #818cf8);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1rem;
}

.user-info-modern {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-details-modern .name {
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--admin-dark);
}

.user-details-modern .email {
    font-size: 0.8rem;
    color: #6b7280;
}

/* Badges */
.badge-modern {
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-success-modern { background: #d1fae5; color: #065f46; }
.badge-warning-modern { background: #fef3c7; color: #92400e; }
.badge-danger-modern { background: #fee2e2; color: #991b1b; }
.badge-primary-modern { background: #dbeafe; color: #1e40af; }
.badge-muted-modern { background: #f3f4f6; color: #4b5563; }

/* Form Controls */
.form-control-modern {
    padding: 8px 15px;
    border: 1px solid var(--admin-border);
    border-radius: 10px;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    background: white;
}

.form-control-modern:focus {
    outline: none;
    border-color: var(--admin-primary);
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

/* Buttons */
.btn-modern {
    padding: 8px 16px;
    border-radius: 10px;
    font-weight: 500;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-primary-modern {
    background: var(--admin-primary);
    color: white;
}

.btn-primary-modern:hover {
    background: #4338ca;
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
}

.btn-danger-modern {
    background: var(--admin-danger);
    color: white;
}

.btn-danger-modern:hover {
    background: #dc2626;
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
}

.btn-sm-modern {
    padding: 5px 12px;
    font-size: 0.8rem;
}

/* Action Group */
.action-group-modern {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

/* Grid */
.grid-2-modern {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

/* Responsive */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .grid-2-modern {
        grid-template-columns: 1fr;
    }
    .admin-header-content {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    .tabs-modern {
        flex-wrap: wrap;
    }
    .tab-modern {
        flex: 1;
        text-align: center;
        padding: 10px;
    }
}
</style>

<!-- Admin Header -->
<div class="admin-header">
    <div class="container admin-header-content">
        <div class="admin-welcome">
            <h2><i class="fas fa-shield-alt" style="margin-right: 10px;"></i> Admin Dashboard</h2>
            <p>Manage users, courses, and platform settings with ease</p>
        </div>
        <div class="admin-badge">
            <i class="fas fa-crown" style="margin-right: 8px;"></i> Administrator Access
        </div>
    </div>
</div>

<div class="container" style="padding: 0 0 64px">
    <!-- Stats Overview -->
    <div class="stats-grid">
        <?php
        $stat_cards = [
            ['icon'=>'users','color'=>'purple','label'=>'Total Users','val'=>$stats['users']],
            ['icon'=>'user-graduate','color'=>'cyan','label'=>'Students','val'=>$stats['students']],
            ['icon'=>'chalkboard-teacher','color'=>'green','label'=>'Instructors','val'=>$stats['instructors']],
            ['icon'=>'book','color'=>'amber','label'=>'Total Courses','val'=>$stats['courses']],
            ['icon'=>'globe','color'=>'purple','label'=>'Published','val'=>$stats['published']],
            ['icon'=>'certificate','color'=>'cyan','label'=>'Enrollments','val'=>$stats['enrollments']],
        ];
        foreach ($stat_cards as $sc): ?>
        <div class="stat-card-modern">
            <div class="stat-icon-modern <?= $sc['color'] ?>">
                <i class="fas fa-<?= $sc['icon'] ?>"></i>
            </div>
            <div class="stat-info-modern">
                <h3><?= number_format($sc['val']) ?></h3>
                <p><?= $sc['label'] ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabs -->
    <div class="tabs-modern">
        <a href="?tab=overview" class="tab-modern <?= $active_tab==='overview'?'active':'' ?>">
            <i class="fas fa-chart-pie" style="margin-right: 5px;"></i> Overview
        </a>
        <a href="?tab=users" class="tab-modern <?= $active_tab==='users'?'active':'' ?>">
            <i class="fas fa-users" style="margin-right: 5px;"></i> Users <span class="badge-modern badge-muted-modern" style="margin-left: 5px;"><?= $stats['users'] ?></span>
        </a>
        <a href="?tab=courses" class="tab-modern <?= $active_tab==='courses'?'active':'' ?>">
            <i class="fas fa-book" style="margin-right: 5px;"></i> Courses <span class="badge-modern badge-muted-modern" style="margin-left: 5px;"><?= $stats['courses'] ?></span>
        </a>
    </div>

    <?php if ($active_tab === 'overview'): ?>
    <div class="grid-2-modern">
        <!-- Recent Users -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h5><i class="fas fa-user-plus"></i> Recent Registrations</h5>
            </div>
            <div class="table-wrap-modern">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($users, 0, 5) as $u): ?>
                        <tr>
                            <td>
                                <div class="user-info-modern">
                                    <div class="user-avatar-modern"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                                    <div class="user-details-modern">
                                        <div class="name"><?= htmlspecialchars($u['name']) ?></div>
                                        <div class="email"><?= htmlspecialchars($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-modern <?= $u['role']==='admin'?'badge-danger-modern':($u['role']==='instructor'?'badge-primary-modern':'badge-muted-modern') ?>">
                                    <?= ucfirst($u['role']) ?>
                                </span>
                            </td>
                            <td style="color: #6b7280; font-size: 0.85rem;">
                                <i class="far fa-calendar-alt" style="margin-right: 5px;"></i>
                                <?= date('M d, Y', strtotime($u['created_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Recent Courses -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h5><i class="fas fa-clock"></i> Recent Courses</h5>
            </div>
            <div class="table-wrap-modern">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Students</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($all_courses, 0, 5) as $c): ?>
                        <tr>
                            <td>
                                <div class="name" style="font-weight: 600; margin-bottom: 3px;"><?= htmlspecialchars($c['title']) ?></div>
                                <div style="font-size: 0.8rem; color: #6b7280;">
                                    <i class="fas fa-user-tie" style="margin-right: 3px;"></i> <?= htmlspecialchars($c['instructor_name']) ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 600;"><?= $c['student_count'] ?></span>
                                <small style="color: #6b7280;">students</small>
                            </td>
                            <td>
                                <span class="badge-modern <?= $c['status']==='published'?'badge-success-modern':'badge-warning-modern' ?>">
                                    <?= ucfirst($c['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php elseif ($active_tab === 'users'): ?>
    <div class="card-modern">
        <div class="card-header-modern">
            <h5><i class="fas fa-users-cog"></i> Manage Users</h5>
        </div>
        <div class="table-wrap-modern">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div class="user-info-modern">
                                <div class="user-avatar-modern"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                                <div class="user-details-modern">
                                    <div class="name"><?= htmlspecialchars($u['name']) ?></div>
                                    <div class="email"><?= htmlspecialchars($u['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge-modern <?= $u['role']==='admin'?'badge-danger-modern':($u['role']==='instructor'?'badge-primary-modern':'badge-muted-modern') ?>">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td style="color: #6b7280; font-size: 0.85rem;">
                            <i class="far fa-calendar-alt" style="margin-right: 5px;"></i>
                            <?= date('M d, Y', strtotime($u['created_at'])) ?>
                        </td>
                        <td>
                            <form method="POST" class="action-group-modern">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <select name="role" class="form-control-modern" style="width: 130px;">
                                    <option value="student" <?= $u['role']==='student'?'selected':'' ?>>Student</option>
                                    <option value="instructor" <?= $u['role']==='instructor'?'selected':'' ?>>Instructor</option>
                                    <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Admin</option>
                                </select>
                                <button type="submit" class="btn-modern btn-primary-modern btn-sm-modern">
                                    <i class="fas fa-save"></i> Update
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php elseif ($active_tab === 'courses'): ?>
    <div class="card-modern">
        <div class="card-header-modern">
            <h5><i class="fas fa-book-open"></i> Manage Courses</h5>
        </div>
        <div class="table-wrap-modern">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Instructor</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_courses as $c): ?>
                    <tr>
                        <td>
                            <div class="name" style="font-weight: 600; margin-bottom: 3px;"><?= htmlspecialchars($c['title']) ?></div>
                            <div style="font-size: 0.8rem; color: #6b7280;">
                                <span class="badge-modern badge-muted-modern" style="font-size: 0.7rem;"><?= ucfirst($c['level']) ?></span>
                                <span style="margin-left: 5px;"><?= $c['price']>0?'$'.number_format($c['price'],2):'Free' ?></span>
                            </div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 5px;">
                                <i class="fas fa-user-tie" style="color: #6b7280;"></i>
                                <?= htmlspecialchars($c['instructor_name']) ?>
                            </div>
                        </td>
                        <td>
                            <span style="font-weight: 600;"><?= $c['student_count'] ?></span>
                            <small style="color: #6b7280;">enrolled</small>
                        </td>
                        <td>
                            <span class="badge-modern <?= $c['status']==='published'?'badge-success-modern':($c['status']==='draft'?'badge-warning-modern':'badge-muted-modern') ?>">
                                <?= ucfirst($c['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group-modern">
                                <form method="POST" style="display: flex; gap: 6px;">
                                    <input type="hidden" name="action" value="change_status">
                                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                    <select name="status" class="form-control-modern" style="width: 120px;">
                                        <option value="draft" <?= $c['status']==='draft'?'selected':'' ?>>Draft</option>
                                        <option value="published" <?= $c['status']==='published'?'selected':'' ?>>Published</option>
                                        <option value="archived" <?= $c['status']==='archived'?'selected':'' ?>>Archived</option>
                                    </select>
                                    <button type="submit" class="btn-modern btn-primary-modern btn-sm-modern">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                                <a href="php/delete_course.php?id=<?= $c['id'] ?>" 
                                   onclick="return confirm('Delete this course? This action cannot be undone.')" 
                                   class="btn-modern btn-danger-modern btn-sm-modern">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>