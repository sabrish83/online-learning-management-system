<?php
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/header.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: courses.php'); exit; }

// Fetch course
$stmt = $conn->prepare("SELECT c.*, u.name as instructor_name, u.bio as instructor_bio, u.avatar as instructor_avatar, cat.name as category_name,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count,
    (SELECT AVG(rating) FROM reviews WHERE course_id = c.id) as avg_rating,
    (SELECT COUNT(*) FROM reviews WHERE course_id = c.id) as review_count,
    (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as lesson_count,
    (SELECT SUM(duration_minutes) FROM lessons WHERE course_id = c.id) as total_duration
    FROM courses c
    LEFT JOIN users u ON c.instructor_id = u.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.id = ? AND c.status = 'published'");
$stmt->bind_param("i", $id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course) { header('Location: courses.php'); exit; }

$page_title = $course['title'];

// Fetch lessons
$lessons = $conn->query("SELECT * FROM lessons WHERE course_id = $id ORDER BY position ASC, id ASC")->fetch_all(MYSQLI_ASSOC);

// Calculate total duration
$total_minutes = array_sum(array_column($lessons, 'duration_minutes'));
$hours = floor($total_minutes / 60);
$minutes = $total_minutes % 60;

// Fetch reviews
$reviews = $conn->prepare("SELECT r.*, u.name as user_name, u.avatar as user_avatar FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.course_id = ? ORDER BY r.created_at DESC LIMIT 10");
$reviews->bind_param("i", $id);
$reviews->execute();
$reviews_list = $reviews->get_result()->fetch_all(MYSQLI_ASSOC);

// Check enrollment
$is_enrolled = false;
$user_review = null;
if (isLoggedIn()) {
    $uid = getCurrentUser()['id'];
    $enroll_check = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $enroll_check->bind_param("ii", $uid, $id);
    $enroll_check->execute();
    $is_enrolled = $enroll_check->get_result()->num_rows > 0;

    $rev_check = $conn->prepare("SELECT * FROM reviews WHERE user_id = ? AND course_id = ?");
    $rev_check->bind_param("ii", $uid, $id);
    $rev_check->execute();
    $user_review = $rev_check->get_result()->fetch_assoc();
}

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isLoggedIn()) { header('Location: login.php'); exit; }
    $uid = getCurrentUser()['id'];

    if ($_POST['action'] === 'enroll' && !$is_enrolled) {
        $ins = $conn->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)");
        $ins->bind_param("ii", $uid, $id);
        $ins->execute();
        header("Location: course.php?id=$id&enrolled=1");
        exit;
    }

    if ($_POST['action'] === 'review') {
        $rating  = intval($_POST['rating'] ?? 0);
        $comment = sanitize($_POST['comment'] ?? '');
        if ($rating >= 1 && $rating <= 5 && $is_enrolled) {
            $rev = $conn->prepare("INSERT INTO reviews (user_id, course_id, rating, comment) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment)");
            $rev->bind_param("iiis", $uid, $id, $rating, $comment);
            $rev->execute();
            header("Location: course.php?id=$id#reviews");
            exit;
        }
    }
}
?>

<style>
:root {
    --course-primary: #8b5cf6;
    --course-secondary: #ec4899;
    --course-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --course-card-shadow: 0 20px 40px -15px rgba(0,0,0,0.2);
    --course-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Hero Section */
.course-hero {
    background: var(--course-gradient);
    position: relative;
    overflow: hidden;
    padding: 60px 0 80px;
}

.course-hero::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0 0 L100 100 M100 0 L0 100" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></svg>');
    background-size: 30px 30px;
    opacity: 0.3;
}

.course-hero-content {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 50px;
    align-items: start;
    position: relative;
    z-index: 2;
}

.course-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
    color: rgba(255,255,255,0.7);
    font-size: 0.9rem;
}

.course-breadcrumb a {
    color: rgba(255,255,255,0.7);
    text-decoration: none;
    transition: color 0.3s ease;
}

.course-breadcrumb a:hover {
    color: white;
}

.course-breadcrumb i {
    font-size: 0.7rem;
}

.course-meta-top {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.course-category {
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 600;
    color: white;
    border: 1px solid rgba(255,255,255,0.3);
}

.course-level {
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 600;
    background: rgba(0,0,0,0.3);
    color: white;
}

.course-level.beginner { background: #10b981; }
.course-level.intermediate { background: #f59e0b; }
.course-level.advanced { background: #ef4444; }

.course-title {
    color: white;
    font-size: 2.8rem;
    font-weight: 800;
    margin-bottom: 20px;
    line-height: 1.2;
    text-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.course-description {
    color: rgba(255,255,255,0.9);
    font-size: 1.1rem;
    line-height: 1.8;
    margin-bottom: 30px;
    max-width: 600px;
}

.course-stats {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.course-stat {
    display: flex;
    align-items: center;
    gap: 10px;
    color: white;
}

.course-stat i {
    font-size: 1.2rem;
    opacity: 0.8;
}

.course-stat span {
    font-weight: 600;
    font-size: 1.1rem;
}

.course-stat small {
    opacity: 0.7;
    font-size: 0.85rem;
    margin-left: 5px;
}

.course-rating {
    display: flex;
    align-items: center;
    gap: 8px;
    color: white;
}

.course-rating .stars {
    color: #fbbf24;
    letter-spacing: 2px;
}

.course-rating .rating-value {
    font-weight: 700;
    font-size: 1.1rem;
}

.course-rating .review-count {
    opacity: 0.7;
    font-size: 0.85rem;
}

.course-instructor {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
}

.instructor-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    border: 2px solid rgba(255,255,255,0.3);
}

.instructor-info {
    color: white;
}

.instructor-info .label {
    opacity: 0.7;
    font-size: 0.8rem;
    margin-bottom: 2px;
}

.instructor-info .name {
    font-weight: 700;
    font-size: 1.1rem;
}

/* Enrollment Card */
.enrollment-card {
    background: white;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--course-card-shadow);
    position: sticky;
    top: 90px;
    transition: var(--course-transition);
}

.enrollment-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 30px 50px -20px rgba(0,0,0,0.3);
}

.card-thumbnail {
    aspect-ratio: 16/9;
    position: relative;
    overflow: hidden;
}

.card-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.enrollment-card:hover .card-thumbnail img {
    transform: scale(1.05);
}

.card-thumbnail-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: rgba(255,255,255,0.5);
}

.card-content {
    padding: 25px;
}

.price-tag {
    text-align: center;
    margin-bottom: 20px;
}

.price-amount {
    font-family: 'Syne', sans-serif;
    font-size: 2.5rem;
    font-weight: 800;
    color: var(--course-primary);
    line-height: 1;
}

.price-period {
    color: #94a3b8;
    font-size: 0.9rem;
}

.btn-enroll {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 12px;
    background: var(--course-gradient);
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    cursor: pointer;
    transition: var(--course-transition);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-enroll:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(139, 92, 246, 0.4);
}

.btn-continue {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 12px;
    background: #10b981;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    cursor: pointer;
    transition: var(--course-transition);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-continue:hover {
    background: #059669;
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);
}

.card-features {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #e2e8f0;
}

.card-feature {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #475569;
    font-size: 0.9rem;
    margin-bottom: 12px;
}

.card-feature i {
    width: 20px;
    color: var(--course-primary);
}

/* Tabs */
.course-tabs {
    background: white;
    border-radius: 16px;
    padding: 5px;
    display: inline-flex;
    gap: 5px;
    margin-bottom: 30px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.02);
    border: 1px solid #e2e8f0;
}

.course-tab {
    padding: 12px 24px;
    border-radius: 12px;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: var(--course-transition);
    border: none;
    background: none;
    font-size: 0.95rem;
}

.course-tab:hover {
    color: var(--course-primary);
    background: #f8fafc;
}

.course-tab.active {
    background: var(--course-gradient);
    color: white;
}

/* Tab Panels */
.tab-panel {
    display: none;
    animation: fadeIn 0.5s ease;
}

.tab-panel.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Overview Section */
.overview-section {
    background: white;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.02);
    border: 1px solid #e2e8f0;
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 20px;
    color: #0f172a;
}

.section-title i {
    color: var(--course-primary);
    margin-right: 10px;
}

.course-description-full {
    color: #334155;
    line-height: 1.8;
    font-size: 1rem;
}

/* Curriculum Section */
.curriculum-section {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.02);
    border: 1px solid #e2e8f0;
}

.curriculum-header {
    padding: 20px 25px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.curriculum-stats {
    display: flex;
    align-items: center;
    gap: 20px;
    color: #475569;
    font-size: 0.9rem;
}

.curriculum-lesson {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 25px;
    border-bottom: 1px solid #e2e8f0;
    transition: var(--course-transition);
}

.curriculum-lesson:hover {
    background: #f8fafc;
}

.lesson-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.lesson-icon.preview { background: rgba(16, 185, 129, 0.1); color: #10b981; }
.lesson-icon.locked { background: rgba(100, 116, 139, 0.1); color: #64748b; }
.lesson-icon.free { background: rgba(139, 92, 246, 0.1); color: var(--course-primary); }

.lesson-content {
    flex: 1;
}

.lesson-title {
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 3px;
}

.lesson-meta {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 0.8rem;
    color: #64748b;
}

.lesson-badge {
    padding: 4px 10px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
}

.badge-preview { background: rgba(16, 185, 129, 0.1); color: #10b981; }
.badge-free { background: rgba(139, 92, 246, 0.1); color: var(--course-primary); }

/* Reviews Section */
.reviews-section {
    background: white;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.02);
    border: 1px solid #e2e8f0;
}

.reviews-summary {
    display: flex;
    align-items: center;
    gap: 40px;
    padding: 20px;
    background: #f8fafc;
    border-radius: 16px;
    margin-bottom: 30px;
}

.average-rating {
    text-align: center;
}

.average-rating .big-number {
    font-size: 3.5rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1;
}

.average-rating .stars {
    color: #fbbf24;
    font-size: 1.2rem;
    letter-spacing: 3px;
}

.review-form {
    background: #f8fafc;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 30px;
}

.star-rating-input {
    display: flex;
    gap: 8px;
    font-size: 2rem;
    margin: 10px 0;
}

.star-rating-input .star {
    cursor: pointer;
    color: #cbd5e1;
    transition: color 0.2s ease;
}

.star-rating-input .star.active,
.star-rating-input .star:hover {
    color: #fbbf24;
}

.review-card {
    padding: 20px 0;
    border-bottom: 1px solid #e2e8f0;
}

.review-card:last-child {
    border-bottom: none;
}

.review-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
}

.reviewer-avatar {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    background: var(--course-gradient);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
}

.reviewer-info h6 {
    font-weight: 600;
    margin-bottom: 2px;
    color: #0f172a;
}

.reviewer-info .date {
    font-size: 0.8rem;
    color: #64748b;
}

.review-rating {
    margin-left: auto;
    color: #fbbf24;
    letter-spacing: 2px;
}

.review-comment {
    color: #334155;
    line-height: 1.7;
    font-size: 0.95rem;
    margin-left: 57px;
}

/* Instructor Section */
.instructor-section {
    background: white;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.02);
    border: 1px solid #e2e8f0;
}

.instructor-profile {
    display: flex;
    gap: 30px;
    align-items: flex-start;
}

.instructor-avatar-large {
    width: 120px;
    height: 120px;
    border-radius: 30px;
    background: var(--course-gradient);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 2.5rem;
    flex-shrink: 0;
}

.instructor-details h3 {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 5px;
    color: #0f172a;
}

.instructor-title {
    color: var(--course-primary);
    font-weight: 600;
    margin-bottom: 15px;
}

.instructor-bio {
    color: #334155;
    line-height: 1.8;
}

.instructor-stats {
    display: flex;
    gap: 30px;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #e2e8f0;
}

.instructor-stat {
    text-align: center;
}

.instructor-stat .value {
    font-size: 1.3rem;
    font-weight: 700;
    color: #0f172a;
}

.instructor-stat .label {
    font-size: 0.8rem;
    color: #64748b;
}

/* Alert */
.alert-modern {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 15px 25px;
    border-radius: 12px;
    margin: 20px auto;
    max-width: 1200px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.alert-modern a {
    color: white;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}

/* Responsive */
@media (max-width: 1024px) {
    .course-hero-content {
        grid-template-columns: 1fr;
    }
    
    .enrollment-card {
        position: static;
        max-width: 400px;
        margin: 30px auto 0;
    }
    
    .course-title {
        font-size: 2.2rem;
    }
    
    .instructor-profile {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .reviews-summary {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }
}

@media (max-width: 768px) {
    .course-hero {
        padding: 40px 0;
    }
    
    .course-title {
        font-size: 1.8rem;
    }
    
    .course-stats {
        gap: 15px;
    }
    
    .course-tabs {
        flex-wrap: wrap;
    }
    
    .course-tab {
        flex: 1;
        text-align: center;
        padding: 10px 15px;
        font-size: 0.85rem;
    }
    
    .curriculum-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
}
</style>

<?php if (isset($_GET['enrolled'])): ?>
<div class="alert-modern container">
    <div><i class="fas fa-check-circle" style="margin-right: 10px;"></i> 🎉 Congratulations! You have successfully enrolled in this course!</div>
    <a href="learn.php?course=<?= $id ?>"><i class="fas fa-arrow-right"></i> Start Learning Now</a>
</div>
<?php endif; ?>

<!-- Course Hero Section -->
<div class="course-hero">
    <div class="container course-hero-content">
        <div>
            <div class="course-breadcrumb">
                <a href="index.php">Home</a>
                <i class="fas fa-chevron-right"></i>
                <a href="courses.php">Courses</a>
                <i class="fas fa-chevron-right"></i>
                <span><?= htmlspecialchars($course['category_name'] ?? 'Course') ?></span>
            </div>

            <div class="course-meta-top">
                <span class="course-category"><i class="fas fa-tag"></i> <?= htmlspecialchars($course['category_name'] ?? 'General') ?></span>
                <span class="course-level <?= $course['level'] ?>"><i class="fas fa-signal"></i> <?= ucfirst($course['level']) ?></span>
            </div>

            <h1 class="course-title"><?= htmlspecialchars($course['title']) ?></h1>
            <p class="course-description"><?= htmlspecialchars(substr($course['description'] ?? '', 0, 200)) ?>...</p>

            <div class="course-stats">
                <?php if ($course['avg_rating']): ?>
                <div class="course-rating">
                    <span class="stars"><?= str_repeat('★', floor($course['avg_rating'])) ?></span>
                    <span class="rating-value"><?= number_format($course['avg_rating'], 1) ?></span>
                    <span class="review-count">(<?= $course['review_count'] ?> reviews)</span>
                </div>
                <?php endif; ?>
                
                <div class="course-stat">
                    <i class="fas fa-users"></i>
                    <div>
                        <span><?= number_format($course['student_count']) ?></span>
                        <small>students</small>
                    </div>
                </div>
                
                <div class="course-stat">
                    <i class="fas fa-book-open"></i>
                    <div>
                        <span><?= $course['lesson_count'] ?></span>
                        <small>lessons</small>
                    </div>
                </div>
                
                <?php if ($total_minutes > 0): ?>
                <div class="course-stat">
                    <i class="fas fa-clock"></i>
                    <div>
                        <span><?= $hours ?><?= $minutes ? ":$minutes" : '' ?></span>
                        <small>hours</small>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="course-instructor">
                <div class="instructor-avatar">
                    <?= strtoupper(substr($course['instructor_name'], 0, 1)) ?>
                </div>
                <div class="instructor-info">
                    <div class="label">Course Instructor</div>
                    <div class="name"><?= htmlspecialchars($course['instructor_name']) ?></div>
                </div>
            </div>
        </div>

        <!-- Enrollment Card -->
        <div>
            <div class="enrollment-card">
                <div class="card-thumbnail">
                    <?php if ($course['thumbnail']): ?>
                    <img src="uploads/thumbnails/<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                    <?php else: ?>
                    <div class="card-thumbnail-placeholder">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-content">
                    <div class="price-tag">
                        <span class="price-amount"><?= $course['price'] > 0 ? '$' . number_format($course['price'], 2) : 'Free' ?></span>
                        <?php if ($course['price'] > 0): ?>
                        <span class="price-period">one-time payment</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($is_enrolled): ?>
                    <a href="learn.php?course=<?= $id ?>" class="btn-continue">
                        <i class="fas fa-play"></i> Continue Learning
                    </a>
                    <div style="text-align: center; color: #10b981; font-size: 0.9rem;">
                        <i class="fas fa-check-circle"></i> You are enrolled in this course
                    </div>
                    <?php elseif (isLoggedIn()): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="enroll">
                        <button type="submit" class="btn-enroll">
                            <i class="fas fa-graduation-cap"></i> Enroll Now
                            <?php if ($course['price'] > 0): ?>
                            <span style="opacity: 0.9;">- $<?= number_format($course['price'], 2) ?></span>
                            <?php endif; ?>
                        </button>
                    </form>
                    <?php else: ?>
                    <a href="login.php" class="btn-enroll">
                        <i class="fas fa-graduation-cap"></i> Enroll Now
                    </a>
                    <p style="text-align: center; font-size: 0.85rem; color: #64748b; margin-top: 10px;">
                        <a href="login.php" style="color: var(--course-primary);">Log in</a> or 
                        <a href="register.php" style="color: var(--course-primary);">Sign up</a> to enroll
                    </p>
                    <?php endif; ?>

                    <div class="card-features">
                        <div class="card-feature">
                            <i class="fas fa-infinity"></i>
                            <span>Full lifetime access</span>
                        </div>
                        <div class="card-feature">
                            <i class="fas fa-mobile-alt"></i>
                            <span>Access on mobile and desktop</span>
                        </div>
                        <div class="card-feature">
                            <i class="fas fa-certificate"></i>
                            <span>Certificate of completion</span>
                        </div>
                        <div class="card-feature">
                            <i class="fas fa-clock"></i>
                            <span><?= $hours ? $hours . ' hours' : '' ?> <?= $minutes ? $minutes . ' minutes' : '' ?> of content</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Course Content -->
<div class="container" style="padding: 50px 0 80px;">
    <!-- Tabs -->
    <div class="course-tabs">
        <button class="course-tab active" data-tab="overview">📋 Overview</button>
        <button class="course-tab" data-tab="curriculum">📚 Curriculum (<?= count($lessons) ?>)</button>
        <button class="course-tab" data-tab="reviews">⭐ Reviews (<?= $course['review_count'] ?>)</button>
        <button class="course-tab" data-tab="instructor">👨‍🏫 Instructor</button>
    </div>

    <!-- Overview Panel -->
    <div class="tab-panel active" id="panel-overview">
        <div class="overview-section">
            <h3 class="section-title"><i class="fas fa-info-circle"></i> About This Course</h3>
            <div class="course-description-full">
                <?= nl2br(htmlspecialchars($course['description'] ?? 'No description available.')) ?>
            </div>
        </div>
    </div>

    <!-- Curriculum Panel -->
    <div class="tab-panel" id="panel-curriculum">
        <div class="curriculum-section">
            <div class="curriculum-header">
                <h3 style="font-weight: 700; margin: 0;">Course Curriculum</h3>
                <div class="curriculum-stats">
                    <span><i class="fas fa-book-open"></i> <?= count($lessons) ?> lessons</span>
                    <?php if ($total_minutes > 0): ?>
                    <span><i class="fas fa-clock"></i> Total: <?= $hours ?>h <?= $minutes ?>m</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (empty($lessons)): ?>
            <div style="padding: 40px; text-align: center; color: #64748b;">
                <i class="fas fa-book-open" style="font-size: 3rem; opacity: 0.3; margin-bottom: 15px;"></i>
                <p>No lessons have been added to this course yet.</p>
            </div>
            <?php else: ?>
                <?php foreach ($lessons as $i => $lesson): ?>
                <div class="curriculum-lesson">
                    <div class="lesson-icon <?= $lesson['is_free'] ? 'free' : ($is_enrolled ? 'preview' : 'locked') ?>">
                        <i class="fas fa-<?= $lesson['video_url'] ? 'play-circle' : 'file-alt' ?>"></i>
                    </div>
                    <div class="lesson-content">
                        <div class="lesson-title"><?= htmlspecialchars($lesson['title']) ?></div>
                        <div class="lesson-meta">
                            <?php if ($lesson['duration_minutes']): ?>
                            <span><i class="fas fa-clock"></i> <?= $lesson['duration_minutes'] ?> min</span>
                            <?php endif; ?>
                            <?php if ($lesson['is_free']): ?>
                            <span class="lesson-badge badge-free">Free Preview</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($lesson['is_free']): ?>
                    <span class="lesson-badge badge-preview">Preview</span>
                    <?php elseif (!$is_enrolled): ?>
                    <i class="fas fa-lock" style="color: #94a3b8;"></i>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reviews Panel -->
    <div class="tab-panel" id="panel-reviews">
        <div class="reviews-section" id="reviews">
            <h3 class="section-title"><i class="fas fa-star"></i> Student Reviews</h3>

            <?php if ($course['avg_rating']): ?>
            <div class="reviews-summary">
                <div class="average-rating">
                    <div class="big-number"><?= number_format($course['avg_rating'], 1) ?></div>
                    <div class="stars"><?= str_repeat('★', floor($course['avg_rating'])) ?><?= str_repeat('☆', 5 - floor($course['avg_rating'])) ?></div>
                    <div style="color: #64748b;"><?= $course['review_count'] ?> reviews</div>
                </div>
                <div style="flex: 1;">
                    <?php 
                    $rating_distribution = [];
                    foreach ($reviews_list as $rev) {
                        $rating_distribution[$rev['rating']] = ($rating_distribution[$rev['rating']] ?? 0) + 1;
                    }
                    for ($i = 5; $i >= 1; $i--): 
                        $count = $rating_distribution[$i] ?? 0;
                        $percentage = $course['review_count'] > 0 ? ($count / $course['review_count'] * 100) : 0;
                    ?>
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                        <span style="width: 30px; font-size: 0.9rem;"><?= $i ?> ★</span>
                        <div style="flex: 1; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                            <div style="height: 100%; width: <?= $percentage ?>%; background: #fbbf24;"></div>
                        </div>
                        <span style="width: 40px; font-size: 0.8rem; color: #64748b;"><?= $count ?></span>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($is_enrolled && !$user_review): ?>
            <div class="review-form">
                <h5 style="margin-bottom: 20px; font-weight: 700;">Write a Review</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="review">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; margin-bottom: 10px; display: block;">Your Rating</label>
                        <div class="star-rating-input">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star" data-rating="<?= $i ?>">★</span>
                            <?php endfor; ?>
                            <input type="hidden" name="rating" id="rating-value" value="0">
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; margin-bottom: 10px; display: block;">Your Review</label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience with this course..." style="border-radius: 12px; border-color: #e2e8f0;"></textarea>
                    </div>

                    <button type="submit" class="btn-enroll" style="width: auto; padding: 12px 30px;">
                        <i class="fas fa-paper-plane"></i> Submit Review
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <?php if (empty($reviews_list)): ?>
            <div style="text-align: center; padding: 40px; color: #64748b;">
                <i class="fas fa-comments" style="font-size: 3rem; opacity: 0.3; margin-bottom: 15px;"></i>
                <p>No reviews yet. Be the first to share your experience!</p>
            </div>
            <?php else: ?>
                <?php foreach ($reviews_list as $rev): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="reviewer-avatar">
                            <?= strtoupper(substr($rev['user_name'], 0, 1)) ?>
                        </div>
                        <div class="reviewer-info">
                            <h6><?= htmlspecialchars($rev['user_name']) ?></h6>
                            <div class="date"><?= date('F d, Y', strtotime($rev['created_at'])) ?></div>
                        </div>
                        <div class="review-rating">
                            <?= str_repeat('★', $rev['rating']) ?><?= str_repeat('☆', 5 - $rev['rating']) ?>
                        </div>
                    </div>
                    <div class="review-comment">
                        <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Instructor Panel -->
    <div class="tab-panel" id="panel-instructor">
        <div class="instructor-section">
            <div class="instructor-profile">
                <div class="instructor-avatar-large">
                    <?= strtoupper(substr($course['instructor_name'], 0, 1)) ?>
                </div>
                <div class="instructor-details">
                    <h3><?= htmlspecialchars($course['instructor_name']) ?></h3>
                    <div class="instructor-title">Course Instructor & Subject Matter Expert</div>
                    <div class="instructor-bio">
                        <?= nl2br(htmlspecialchars($course['instructor_bio'] ?? 'Passionate educator dedicated to helping students succeed. With years of experience in the field, they bring real-world knowledge and practical insights to every lesson.')) ?>
                    </div>
                    
                    <div class="instructor-stats">
                        <div class="instructor-stat">
                            <div class="value"><?= number_format($course['student_count']) ?></div>
                            <div class="label">Students</div>
                        </div>
                        <div class="instructor-stat">
                            <div class="value"><?= $course['lesson_count'] ?></div>
                            <div class="label">Lessons</div>
                        </div>
                        <div class="instructor-stat">
                            <div class="value"><?= $course['review_count'] ?></div>
                            <div class="label">Reviews</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Tab switching
document.querySelectorAll('.course-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        // Update tabs
        document.querySelectorAll('.course-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        
        // Update panels
        const tabName = tab.dataset.tab;
        document.querySelectorAll('.tab-panel').forEach(panel => panel.classList.remove('active'));
        document.getElementById(`panel-${tabName}`).classList.add('active');
    });
});

// Star rating
document.querySelectorAll('.star-rating-input .star').forEach((star, index, stars) => {
    star.addEventListener('mouseover', () => {
        for (let i = 0; i <= index; i++) stars[i].style.color = '#fbbf24';
        for (let i = index + 1; i < stars.length; i++) stars[i].style.color = '#cbd5e1';
    });
    
    star.addEventListener('mouseout', () => {
        const currentRating = parseInt(document.getElementById('rating-value').value);
        for (let i = 0; i < stars.length; i++) {
            stars[i].style.color = i < currentRating ? '#fbbf24' : '#cbd5e1';
        }
    });
    
    star.addEventListener('click', () => {
        const rating = parseInt(star.dataset.rating);
        document.getElementById('rating-value').value = rating;
        for (let i = 0; i < stars.length; i++) {
            stars[i].style.color = i < rating ? '#fbbf24' : '#cbd5e1';
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>