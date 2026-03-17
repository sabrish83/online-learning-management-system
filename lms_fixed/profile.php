<?php
$page_title = 'My Profile';
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/header.php';

$uid = getCurrentUser()['id'];

// Fetch full user data
$user_data = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_data->bind_param("i", $uid);
$user_data->execute();
$user = $user_data->get_result()->fetch_assoc();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = sanitize($_POST['name'] ?? '');
    $bio   = sanitize($_POST['bio'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $pass  = $_POST['new_password'] ?? '';

    if ($name && $email) {
        if ($pass) {
            if (strlen($pass) < 6) {
                $msg = '<div class="alert alert-error">Password must be at least 6 characters.</div>';
            } else {
                $hashed = password_hash($pass, PASSWORD_DEFAULT);
                $s = $conn->prepare("UPDATE users SET name=?, email=?, bio=?, password=? WHERE id=?");
                $s->bind_param("ssssi", $name, $email, $bio, $hashed, $uid);
                $s->execute();
                $_SESSION['name'] = $name;
                $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Profile updated with new password!</div>';
            }
        } else {
            $s = $conn->prepare("UPDATE users SET name=?, email=?, bio=? WHERE id=?");
            $s->bind_param("sssi", $name, $email, $bio, $uid);
            $s->execute();
            $_SESSION['name'] = $name;
            $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Profile updated!</div>';
        }
        // Re-fetch
        $user_data->execute();
        $user = $user_data->get_result()->fetch_assoc();
    }
}

// Stats
$enrolled_count = $conn->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id=?");
$enrolled_count->bind_param("i", $uid);
$enrolled_count->execute();
$enrolled_num = $enrolled_count->get_result()->fetch_row()[0];

$completed_lessons = $conn->prepare("SELECT COUNT(*) FROM lesson_progress WHERE user_id=? AND completed=1");
$completed_lessons->bind_param("i", $uid);
$completed_lessons->execute();
$done_lessons = $completed_lessons->get_result()->fetch_row()[0];
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap');

:root {
    --profile-primary: #4f46e5;
    --profile-primary-dark: #4338ca;
    --profile-primary-light: #818cf8;
    --profile-secondary: #06b6d4;
    --profile-accent: #8b5cf6;
    --profile-success: #10b981;
    --profile-warning: #f59e0b;
    --profile-danger: #ef4444;
    --profile-dark: #0f172a;
    --profile-darker: #020617;
    --profile-light: #f8fafc;
    --profile-border: #e2e8f0;
    --profile-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

/* Hero Section */
.profile-hero {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    padding: 60px 0 40px;
    margin-bottom: 40px;
    border-radius: 0 0 40px 40px;
    color: white;
    position: relative;
    overflow: hidden;
}

.profile-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
    animation: rotate 40s linear infinite;
}

.profile-hero::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 80px;
    background: linear-gradient(to top, rgba(0,0,0,0.2), transparent);
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.hero-content {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}

.hero-avatar {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, var(--profile-primary), var(--profile-accent));
    border-radius: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-family: 'Syne', sans-serif;
    font-size: 3rem;
    font-weight: 700;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    border: 4px solid rgba(255,255,255,0.2);
    transition: all 0.3s ease;
}

.hero-avatar:hover {
    transform: scale(1.05) rotate(5deg);
}

.hero-info h1 {
    font-family: 'Syne', sans-serif;
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 10px;
    color: white;
}

.hero-info p {
    font-size: 1rem;
    color: rgba(255,255,255,0.8);
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.hero-info p i {
    color: var(--profile-warning);
}

.role-badge {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    padding: 6px 16px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 600;
    border: 1px solid rgba(255,255,255,0.3);
}

/* Main Layout */
.profile-layout {
    display: grid;
    grid-template-columns: 340px 1fr;
    gap: 30px;
    padding: 0 0 80px;
}

/* Sidebar Cards */
.sidebar-card {
    background: white;
    border-radius: 30px;
    border: 1px solid var(--profile-border);
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(0,0,0,0.02);
    transition: all 0.3s ease;
    margin-bottom: 25px;
}

.sidebar-card:hover {
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.1);
    border-color: var(--profile-primary);
}

.profile-summary {
    text-align: center;
    padding: 35px 25px;
    background: linear-gradient(135deg, #f8fafc, #ffffff);
}

.summary-avatar {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--profile-primary), var(--profile-accent));
    border-radius: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-family: 'Syne', sans-serif;
    font-size: 3.5rem;
    font-weight: 700;
    margin: 0 auto 20px;
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
    border: 4px solid white;
}

.summary-name {
    font-family: 'Syne', sans-serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--profile-dark);
    margin-bottom: 8px;
}

.summary-email {
    color: #6b7280;
    font-size: 0.9rem;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

.summary-email i {
    color: var(--profile-primary);
}

.summary-bio {
    color: #4b5563;
    font-size: 0.9rem;
    line-height: 1.7;
    padding: 15px 0;
    border-top: 1px solid var(--profile-border);
    margin-top: 15px;
}

/* Stats Card */
.stats-card {
    padding: 25px;
}

.stats-title {
    font-family: 'Syne', sans-serif;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--profile-dark);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.stats-title i {
    color: var(--profile-primary);
    background: rgba(79, 70, 229, 0.1);
    padding: 8px;
    border-radius: 12px;
}

.stats-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.stat-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px 0;
    border-bottom: 1px solid var(--profile-border);
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-label {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #6b7280;
    font-size: 0.9rem;
}

.stat-label i {
    color: var(--profile-primary);
    font-size: 1rem;
}

.stat-value {
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    color: var(--profile-dark);
    background: #f1f5f9;
    padding: 5px 12px;
    border-radius: 50px;
    font-size: 0.9rem;
}

/* Main Form Card */
.form-card {
    background: white;
    border-radius: 30px;
    border: 1px solid var(--profile-border);
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(0,0,0,0.02);
}

.form-header {
    padding: 25px 30px;
    background: linear-gradient(135deg, #f8fafc, #ffffff);
    border-bottom: 1px solid var(--profile-border);
}

.form-header h5 {
    font-family: 'Syne', sans-serif;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--profile-dark);
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}

.form-header h5 i {
    color: var(--profile-primary);
    background: rgba(79, 70, 229, 0.1);
    padding: 10px;
    border-radius: 12px;
}

.form-body {
    padding: 30px;
}

/* Form Elements */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--profile-dark);
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid var(--profile-border);
    border-radius: 16px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: #f9fafb;
    font-family: 'Inter', sans-serif;
}

.form-control:focus {
    outline: none;
    border-color: var(--profile-primary);
    background: white;
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
}

.form-control:hover {
    border-color: var(--profile-primary-light);
}

textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

/* Password Section */
.password-section {
    border-top: 2px solid var(--profile-border);
    padding-top: 25px;
    margin-top: 15px;
}

.password-section h5 {
    font-family: 'Syne', sans-serif;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--profile-dark);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.password-section h5 i {
    color: var(--profile-primary);
}

/* Alert Messages */
.alert-modern {
    padding: 16px 24px;
    border-radius: 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-modern.success {
    background: #d1fae5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}

.alert-modern.error {
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #991b1b;
}

.alert-modern i {
    font-size: 1.2rem;
}

/* Submit Button */
.btn-save {
    padding: 16px 32px;
    background: linear-gradient(135deg, var(--profile-primary), var(--profile-accent));
    color: white;
    border: none;
    border-radius: 60px;
    font-weight: 700;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.2);
}

.btn-save:hover {
    transform: translateY(-3px);
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.3);
}

.btn-save i {
    transition: transform 0.3s ease;
}

.btn-save:hover i {
    transform: translateX(5px);
}

/* Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.sidebar-card, .form-card {
    animation: fadeInUp 0.6s ease forwards;
    opacity: 0;
}

.sidebar-card:first-child { animation-delay: 0.1s; }
.sidebar-card:last-child { animation-delay: 0.15s; }
.form-card { animation-delay: 0.2s; }

/* Responsive */
@media (max-width: 1024px) {
    .profile-layout {
        grid-template-columns: 1fr;
    }
    
    .hero-content {
        flex-direction: column;
        text-align: center;
    }
    
    .hero-info p {
        justify-content: center;
    }
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .hero-info h1 {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .profile-hero {
        padding: 40px 0 30px;
    }
    
    .hero-avatar {
        width: 80px;
        height: 80px;
        font-size: 2.2rem;
    }
    
    .form-body {
        padding: 20px;
    }
    
    .btn-save {
        width: 100%;
        justify-content: center;
    }
}
</style>

<!-- Profile Hero Section -->
<div class="profile-hero">
    <div class="container hero-content">
        <div class="hero-avatar">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        <div class="hero-info">
            <h1><?= htmlspecialchars($user['name']) ?></h1>
            <p>
                <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
                <span class="role-badge">
                    <i class="fas fa-shield-alt"></i> <?= ucfirst($user['role']) ?>
                </span>
            </p>
        </div>
    </div>
</div>

<div class="container profile-layout">
    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Profile Summary Card -->
        <div class="sidebar-card">
            <div class="profile-summary">
                <div class="summary-avatar">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
                <h3 class="summary-name"><?= htmlspecialchars($user['name']) ?></h3>
                <div class="summary-email">
                    <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
                </div>
                <span class="badge badge-primary" style="margin: 5px 0 10px; display: inline-block;">
                    <i class="fas fa-user-tag"></i> <?= ucfirst($user['role']) ?>
                </span>
                <?php if ($user['bio']): ?>
                <div class="summary-bio">
                    <i class="fas fa-quote-left" style="color: var(--profile-primary); opacity: 0.5; margin-right: 5px;"></i>
                    <?= htmlspecialchars($user['bio']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Card -->
        <div class="sidebar-card stats-card">
            <h5 class="stats-title">
                <i class="fas fa-chart-line"></i> Learning Statistics
            </h5>
            <ul class="stats-list">
                <li class="stat-item">
                    <span class="stat-label">
                        <i class="fas fa-book-open"></i> Enrolled Courses
                    </span>
                    <span class="stat-value"><?= $enrolled_num ?></span>
                </li>
                <li class="stat-item">
                    <span class="stat-label">
                        <i class="fas fa-check-circle"></i> Lessons Completed
                    </span>
                    <span class="stat-value"><?= $done_lessons ?></span>
                </li>
                <li class="stat-item">
                    <span class="stat-label">
                        <i class="fas fa-calendar-alt"></i> Member Since
                    </span>
                    <span class="stat-value"><?= date('M Y', strtotime($user['created_at'])) ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="form-card">
        <div class="form-header">
            <h5>
                <i class="fas fa-user-edit"></i> Edit Profile Information
            </h5>
        </div>
        <div class="form-body">
            <?= $msg ?>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Bio</label>
                    <textarea name="bio" class="form-control" placeholder="Tell us about yourself... Share your learning goals and interests."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>

                <!-- Password Change Section -->
                <div class="password-section">
                    <h5>
                        <i class="fas fa-lock"></i> Change Password
                    </h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: #6b7280; margin-top: 10px;">
                        <i class="fas fa-info-circle"></i> Password must be at least 6 characters long
                    </p>
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Add smooth scroll behavior -->
<style>
    html {
        scroll-behavior: smooth;
    }
</style>

<script>
// Confirm password validation
document.querySelector('form').addEventListener('submit', function(e) {
    const newPass = document.querySelector('input[name="new_password"]').value;
    const confirmPass = document.querySelector('input[name="confirm_password"]').value;
    
    if (newPass && newPass !== confirmPass) {
        e.preventDefault();
        alert('Passwords do not match!');
    }
});

// Animate stats on page load
document.addEventListener('DOMContentLoaded', function() {
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(stat => {
        const value = stat.innerText;
        if (!isNaN(parseInt(value))) {
            // Optional: Add counting animation here
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>