<?php
$page_title = 'My Courses';
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/header.php';

$uid = getCurrentUser()['id'];

$stmt = $conn->prepare("SELECT c.*, u.name as instructor_name, e.enrolled_at,
    (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
    (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.user_id = ? AND lp.lesson_id IN (SELECT id FROM lessons WHERE course_id = c.id) AND lp.completed=1) as completed_lessons
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN users u ON c.instructor_id = u.id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC");
$stmt->bind_param("ii", $uid, $uid);
$stmt->execute();
$my_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap');

:root {
    --mycourses-primary: #4f46e5;
    --mycourses-primary-dark: #4338ca;
    --mycourses-primary-light: #818cf8;
    --mycourses-secondary: #06b6d4;
    --mycourses-accent: #8b5cf6;
    --mycourses-success: #10b981;
    --mycourses-warning: #f59e0b;
    --mycourses-danger: #ef4444;
    --mycourses-dark: #0f172a;
    --mycourses-darker: #020617;
    --mycourses-light: #f8fafc;
    --mycourses-border: #e2e8f0;
    --mycourses-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

/* Hero Section */
.mycourses-hero {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    padding: 60px 0 40px;
    margin-bottom: 40px;
    border-radius: 0 0 40px 40px;
    color: white;
    position: relative;
    overflow: hidden;
}

.mycourses-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
    animation: rotate 40s linear infinite;
}

.mycourses-hero::after {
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
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
}

.hero-text h1 {
    font-family: 'Syne', sans-serif;
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 10px;
    color: white;
}

.hero-text p {
    font-size: 1.1rem;
    color: rgba(255,255,255,0.8);
    display: flex;
    align-items: center;
    gap: 10px;
}

.hero-text p i {
    color: var(--mycourses-warning);
}

.hero-stats {
    display: flex;
    align-items: center;
    gap: 30px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    padding: 20px 35px;
    border-radius: 60px;
    border: 1px solid rgba(255,255,255,0.2);
}

.stat-item {
    text-align: center;
}

.stat-value {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 2rem;
    font-weight: 700;
    color: white;
    line-height: 1;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.8rem;
    color: rgba(255,255,255,0.7);
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Empty State */
.empty-state-container {
    max-width: 600px;
    margin: 0 auto;
    text-align: center;
    padding: 80px 40px;
    background: white;
    border-radius: 40px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.05);
    border: 1px solid var(--mycourses-border);
}

.empty-illustration {
    font-size: 6rem;
    margin-bottom: 30px;
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
}

.empty-state-container h3 {
    font-family: 'Syne', sans-serif;
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--mycourses-dark);
    margin-bottom: 15px;
}

.empty-state-container p {
    color: #6b7280;
    font-size: 1.1rem;
    margin-bottom: 35px;
}

.btn-browse {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 16px 40px;
    background: linear-gradient(135deg, var(--mycourses-primary), var(--mycourses-accent));
    color: white;
    text-decoration: none;
    border-radius: 60px;
    font-weight: 700;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
}

.btn-browse:hover {
    transform: translateY(-3px);
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.4);
}

.btn-browse i {
    transition: transform 0.3s ease;
}

.btn-browse:hover i {
    transform: translateX(5px);
}

/* Course Grid */
.courses-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    margin-top: 30px;
}

/* Course Card */
.course-card-premium {
    background: white;
    border-radius: 30px;
    overflow: hidden;
    border: 1px solid var(--mycourses-border);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    box-shadow: 0 20px 40px rgba(0,0,0,0.02);
}

.course-card-premium:hover {
    transform: translateY(-10px) scale(1.02);
    box-shadow: 0 40px 80px rgba(79, 70, 229, 0.15);
    border-color: var(--mycourses-primary);
}

.course-card-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--mycourses-primary), var(--mycourses-accent), var(--mycourses-secondary));
    transform: scaleX(0);
    transition: transform 0.4s ease;
    z-index: 2;
}

.course-card-premium:hover::before {
    transform: scaleX(1);
}

/* Thumbnail */
.course-thumb-premium {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.course-thumb-premium img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.course-card-premium:hover .course-thumb-premium img {
    transform: scale(1.1);
}

.course-thumb-placeholder-premium {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, var(--mycourses-primary), var(--mycourses-accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 4rem;
    transition: all 0.4s ease;
}

.course-card-premium:hover .course-thumb-placeholder-premium {
    transform: scale(1.1);
    filter: brightness(1.1);
}

/* Overlay Badges */
.course-overlay {
    position: absolute;
    top: 15px;
    right: 15px;
    display: flex;
    gap: 8px;
    z-index: 2;
}

.status-badge {
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    backdrop-filter: blur(10px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.status-badge.in-progress {
    background: rgba(245, 158, 11, 0.9);
    color: white;
}

.status-badge.completed {
    background: rgba(16, 185, 129, 0.9);
    color: white;
}

/* Content */
.course-content-premium {
    padding: 25px;
}

.course-meta-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
}

.enrolled-date {
    font-size: 0.75rem;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 5px;
}

.enrolled-date i {
    color: var(--mycourses-primary);
}

.instructor-mini {
    font-size: 0.75rem;
    color: var(--mycourses-primary);
    font-weight: 600;
    background: rgba(79, 70, 229, 0.1);
    padding: 4px 12px;
    border-radius: 50px;
}

.course-title-premium {
    font-family: 'Syne', sans-serif;
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 12px;
    line-height: 1.4;
    color: var(--mycourses-dark);
    text-decoration: none;
    display: block;
    transition: all 0.3s ease;
}

.course-title-premium:hover {
    color: var(--mycourses-primary);
}

.course-description {
    font-size: 0.9rem;
    color: #6b7280;
    margin-bottom: 20px;
    line-height: 1.6;
}

/* Progress Section */
.progress-section {
    margin: 20px 0;
}

.progress-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.progress-label {
    font-size: 0.8rem;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 5px;
}

.progress-label i {
    color: var(--mycourses-primary);
}

.progress-percentage {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--mycourses-primary);
}

.progress-bar-container {
    height: 8px;
    background: #f1f5f9;
    border-radius: 50px;
    overflow: hidden;
    position: relative;
}

.progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--mycourses-primary), var(--mycourses-accent));
    border-radius: 50px;
    transition: width 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
}

.progress-bar-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* Lesson Stats */
.lesson-stats {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 15px 0;
    border-top: 1px solid var(--mycourses-border);
    border-bottom: 1px solid var(--mycourses-border);
    margin: 15px 0;
}

.stat-item-small {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
    color: #4b5563;
}

.stat-item-small i {
    color: var(--mycourses-primary);
    font-size: 1rem;
}

.stat-item-small strong {
    color: var(--mycourses-dark);
    margin-left: 3px;
}

/* Footer */
.course-footer-premium {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 20px;
}

.btn-continue {
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--mycourses-primary), var(--mycourses-accent));
    color: white;
    text-decoration: none;
    border-radius: 60px;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    box-shadow: 0 10px 25px rgba(79, 70, 229, 0.2);
}

.btn-continue:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
}

.btn-continue i {
    transition: transform 0.3s ease;
}

.btn-continue:hover i {
    transform: translateX(5px);
}

.btn-review {
    padding: 12px 24px;
    background: white;
    color: var(--mycourses-primary);
    text-decoration: none;
    border-radius: 60px;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    border: 2px solid var(--mycourses-primary);
}

.btn-review:hover {
    background: var(--mycourses-primary);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.2);
}

.enrolled-date-footer {
    font-size: 0.8rem;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 5px;
}

.enrolled-date-footer i {
    color: var(--mycourses-success);
}

/* Completed Badge */
.completed-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-radius: 60px;
    color: var(--mycourses-success);
    font-weight: 700;
    font-size: 0.85rem;
    margin-top: 10px;
}

.completed-badge i {
    font-size: 1rem;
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

.course-card-premium {
    animation: fadeInUp 0.6s ease forwards;
    opacity: 0;
}

.course-card-premium:nth-child(1) { animation-delay: 0.1s; }
.course-card-premium:nth-child(2) { animation-delay: 0.15s; }
.course-card-premium:nth-child(3) { animation-delay: 0.2s; }
.course-card-premium:nth-child(4) { animation-delay: 0.25s; }
.course-card-premium:nth-child(5) { animation-delay: 0.3s; }
.course-card-premium:nth-child(6) { animation-delay: 0.35s; }

/* Responsive */
@media (max-width: 1200px) {
    .courses-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .hero-content {
        flex-direction: column;
        text-align: center;
    }
    
    .hero-stats {
        width: 100%;
        justify-content: center;
    }
    
    .courses-grid {
        grid-template-columns: 1fr;
    }
    
    .hero-text h1 {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .hero-stats {
        flex-direction: column;
        gap: 15px;
    }
    
    .course-footer-premium {
        flex-direction: column;
        gap: 15px;
    }
    
    .btn-continue, .btn-review {
        width: 100%;
        justify-content: center;
    }
}
</style>

<!-- Hero Section -->
<div class="mycourses-hero">
    <div class="container hero-content">
        <div class="hero-text">
            <h1>My Learning</h1>
            <p>
                <i class="fas fa-book-open"></i>
                <?= count($my_courses) ?> course<?= count($my_courses) !== 1 ? 's' : '' ?> enrolled
            </p>
        </div>
        <div class="hero-stats">
            <div class="stat-item">
                <div class="stat-value"><?= count($my_courses) ?></div>
                <div class="stat-label">Enrolled</div>
            </div>
            <div class="stat-item">
                <?php 
                $in_progress = count(array_filter($my_courses, function($c) {
                    $progress = $c['total_lessons'] > 0 ? ($c['completed_lessons'] / $c['total_lessons']) * 100 : 0;
                    return $progress > 0 && $progress < 100;
                }));
                ?>
                <div class="stat-value"><?= $in_progress ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-item">
                <?php 
                $completed = count(array_filter($my_courses, function($c) {
                    $progress = $c['total_lessons'] > 0 ? ($c['completed_lessons'] / $c['total_lessons']) * 100 : 0;
                    return $progress === 100;
                }));
                ?>
                <div class="stat-value"><?= $completed ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 0 0 80px">
    <?php if (empty($my_courses)): ?>
    <!-- Empty State with Animation -->
    <div class="empty-state-container">
        <div class="empty-illustration">📚</div>
        <h3>Your Learning Journey Starts Here</h3>
        <p>You haven't enrolled in any courses yet. Explore our catalog and find the perfect course to begin your learning adventure.</p>
        <a href="courses.php" class="btn-browse">
            <span>Browse Courses</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    <?php else: ?>
    <!-- Course Grid -->
    <div class="courses-grid">
        <?php foreach ($my_courses as $course): 
            $progress = $course['total_lessons'] > 0 ? round(($course['completed_lessons'] / $course['total_lessons']) * 100) : 0;
            $is_completed = $progress === 100;
            $is_started = $progress > 0 && $progress < 100;
        ?>
        <div class="course-card-premium">
            <!-- Thumbnail -->
            <a href="learn.php?course=<?= $course['id'] ?>">
                <div class="course-thumb-premium">
                    <?php if ($course['thumbnail']): ?>
                    <img src="uploads/thumbnails/<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                    <?php else: ?>
                    <div class="course-thumb-placeholder-premium">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Status Overlay -->
                    <div class="course-overlay">
                        <?php if ($is_completed): ?>
                        <span class="status-badge completed">
                            <i class="fas fa-check-circle"></i> Completed
                        </span>
                        <?php elseif ($is_started): ?>
                        <span class="status-badge in-progress">
                            <i class="fas fa-spinner"></i> In Progress
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>

            <!-- Content -->
            <div class="course-content-premium">
                <div class="course-meta-top">
                    <span class="enrolled-date">
                        <i class="far fa-calendar-alt"></i>
                        Since <?= date('M Y', strtotime($course['enrolled_at'])) ?>
                    </span>
                    <span class="instructor-mini">
                        <i class="fas fa-user-tie"></i>
                        <?= htmlspecialchars(explode(' ', $course['instructor_name'])[0]) ?>
                    </span>
                </div>

                <a href="learn.php?course=<?= $course['id'] ?>" class="course-title-premium">
                    <?= htmlspecialchars($course['title']) ?>
                </a>

                <div class="course-description">
                    <?= htmlspecialchars(substr($course['description'] ?? 'No description available.', 0, 100)) ?>...
                </div>

                <!-- Progress Section -->
                <div class="progress-section">
                    <div class="progress-header">
                        <span class="progress-label">
                            <i class="fas fa-tasks"></i> Course Progress
                        </span>
                        <span class="progress-percentage"><?= $progress ?>%</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" style="width: <?= $progress ?>%"></div>
                    </div>
                </div>

                <!-- Lesson Stats -->
                <div class="lesson-stats">
                    <div class="stat-item-small">
                        <i class="fas fa-video"></i>
                        <span><strong><?= $course['total_lessons'] ?></strong> lessons</span>
                    </div>
                    <div class="stat-item-small">
                        <i class="fas fa-check-circle" style="color: var(--mycourses-success);"></i>
                        <span><strong><?= $course['completed_lessons'] ?></strong> completed</span>
                    </div>
                </div>

                <?php if ($is_completed): ?>
                <!-- Completed Badge -->
                <div class="completed-badge">
                    <i class="fas fa-certificate"></i>
                    <span>Course Completed! 🎉</span>
                </div>
                <?php endif; ?>

                <!-- Footer -->
                <div class="course-footer-premium">
                    <?php if ($is_completed): ?>
                    <a href="learn.php?course=<?= $course['id'] ?>" class="btn-review">
                        <i class="fas fa-redo-alt"></i> Review Course
                    </a>
                    <?php else: ?>
                    <a href="learn.php?course=<?= $course['id'] ?>" class="btn-continue">
                        <span><?= $progress === 0 ? 'Start Learning' : 'Continue Learning' ?></span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <?php endif; ?>
                    
                    <span class="enrolled-date-footer">
                        <i class="fas fa-clock"></i>
                        <?= $progress ?>% done
                    </span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Optional: Add smooth scroll behavior -->
<style>
    html {
        scroll-behavior: smooth;
    }
</style>

<?php require_once 'includes/footer.php'; ?>