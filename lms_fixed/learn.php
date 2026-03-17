<?php
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$course_id  = intval($_GET['course'] ?? 0);
$lesson_id  = intval($_GET['lesson'] ?? 0);
$uid = getCurrentUser()['id'];

// Verify enrollment
$enroll = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$enroll->bind_param("ii", $uid, $course_id);
$enroll->execute();
if ($enroll->get_result()->num_rows === 0) {
    header("Location: course.php?id=$course_id");
    exit;
}

// Get course
$course_q = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$course_q->bind_param("i", $course_id);
$course_q->execute();
$course = $course_q->get_result()->fetch_assoc();
if (!$course) { header('Location: dashboard.php'); exit; }

// Get lessons
$lessons = $conn->query("SELECT * FROM lessons WHERE course_id = $course_id ORDER BY position ASC, id ASC")->fetch_all(MYSQLI_ASSOC);

// Select current lesson
if (!$lesson_id && !empty($lessons)) $lesson_id = $lessons[0]['id'];
$current_lesson = null;
foreach ($lessons as $l) { if ($l['id'] === $lesson_id) { $current_lesson = $l; break; } }

// Progress
$completed_ids = [];
if (!empty($lessons)) {
    $lids = implode(',', array_column($lessons, 'id'));
    $prog = $conn->query("SELECT lesson_id FROM lesson_progress WHERE user_id = $uid AND lesson_id IN ($lids) AND completed=1");
    while ($row = $prog->fetch_assoc()) $completed_ids[] = $row['lesson_id'];
}
$progress_pct = count($lessons) > 0 ? round(count($completed_ids) / count($lessons) * 100) : 0;

// Find next lesson
$next_lesson = null;
$found = false;
foreach ($lessons as $l) {
    if ($found) { $next_lesson = $l; break; }
    if ($l['id'] === $lesson_id) $found = true;
}

$page_title = ($current_lesson['title'] ?? 'Lesson') . ' - ' . $course['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> — LearnHub</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&display=swap');

        :root {
            --learn-primary: #4f46e5;
            --learn-primary-dark: #4338ca;
            --learn-primary-light: #818cf8;
            --learn-secondary: #06b6d4;
            --learn-accent: #8b5cf6;
            --learn-success: #10b981;
            --learn-warning: #f59e0b;
            --learn-danger: #ef4444;
            --learn-dark: #0f172a;
            --learn-darker: #020617;
            --learn-light: #f8fafc;
            --learn-border: #e2e8f0;
            --learn-sidebar-width: 320px;
            --learn-header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: var(--learn-dark);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow: hidden;
        }

        /* Modern Header */
        .learn-header-modern {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            height: var(--learn-header-height);
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .header-left-modern {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .back-link-modern {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .back-link-modern:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateX(-5px);
        }

        .course-title-modern {
            color: white;
            font-weight: 600;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.1);
            padding: 6px 18px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .progress-container-modern {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .progress-text-modern {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .progress-text-modern i {
            color: var(--learn-success);
        }

        .progress-bar-wrapper-modern {
            width: 200px;
            height: 8px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50px;
            overflow: hidden;
            position: relative;
        }

        .progress-bar-fill-modern {
            height: 100%;
            background: linear-gradient(90deg, var(--learn-success), #34d399);
            border-radius: 50px;
            transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .progress-bar-fill-modern::after {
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

        /* Main Layout */
        .lesson-layout-modern {
            display: flex;
            height: calc(100vh - var(--learn-header-height));
            overflow: hidden;
        }

        /* Sidebar Modern */
        .lesson-sidebar-modern {
            width: var(--learn-sidebar-width);
            background: #f8fafc;
            border-right: 1px solid var(--learn-border);
            overflow-y: auto;
            padding: 25px;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.02);
        }

        .sidebar-header-modern {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--learn-border);
        }

        .sidebar-header-modern h5 {
            font-family: 'Syne', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--learn-dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-header-modern h5 i {
            color: var(--learn-primary);
        }

        .progress-stats-modern {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.85rem;
        }

        .progress-stats-modern span {
            color: #6b7280;
            font-weight: 500;
        }

        .progress-stats-modern strong {
            color: var(--learn-primary);
            font-weight: 700;
        }

        /* Lesson Items */
        .lessons-list-modern {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .lesson-item-modern {
            display: flex;
            align-items: center;
            padding: 15px 18px;
            background: white;
            border: 1px solid var(--learn-border);
            border-radius: 16px;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .lesson-item-modern::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(135deg, var(--learn-primary), var(--learn-accent));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .lesson-item-modern:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.1);
            border-color: var(--learn-primary);
        }

        .lesson-item-modern:hover::before {
            opacity: 1;
        }

        .lesson-item-modern.active {
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.05), rgba(139, 92, 246, 0.05));
            border-color: var(--learn-primary);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.1);
        }

        .lesson-item-modern.active::before {
            opacity: 1;
        }

        .lesson-item-modern.completed {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.05), rgba(5, 150, 105, 0.05));
            border-color: var(--learn-success);
        }

        .lesson-number-modern {
            width: 30px;
            height: 30px;
            background: #f1f5f9;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748b;
            margin-right: 12px;
            transition: all 0.3s ease;
        }

        .lesson-item-modern.active .lesson-number-modern {
            background: var(--learn-primary);
            color: white;
        }

        .lesson-item-modern.completed .lesson-number-modern {
            background: var(--learn-success);
            color: white;
        }

        .lesson-icon-modern {
            margin-right: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .lesson-title-modern {
            flex: 1;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--learn-dark);
            margin-right: 10px;
            line-height: 1.4;
        }

        .lesson-duration-modern {
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 500;
            padding: 3px 8px;
            background: #f1f5f9;
            border-radius: 50px;
            white-space: nowrap;
        }

        .lesson-item-modern.completed .lesson-duration-modern {
            background: rgba(16, 185, 129, 0.1);
            color: var(--learn-success);
        }

        /* Main Content Area */
        .lesson-content-modern {
            flex: 1;
            overflow-y: auto;
            padding: 40px;
            background: #ffffff;
        }

        .content-container-modern {
            max-width: 900px;
            margin: 0 auto;
        }

        .lesson-header-modern {
            margin-bottom: 30px;
        }

        .lesson-title-large-modern {
            font-family: 'Syne', sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--learn-dark);
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .lesson-meta-modern {
            display: flex;
            align-items: center;
            gap: 20px;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .lesson-meta-modern i {
            color: var(--learn-primary);
        }

        /* Video Container */
        .video-container-modern {
            position: relative;
            padding-bottom: 56.25%; /* 16:9 */
            height: 0;
            overflow: hidden;
            border-radius: 24px;
            margin-bottom: 35px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.15);
        }

        .video-container-modern iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Lesson Content */
        .lesson-text-modern {
            color: #374151;
            font-size: 1rem;
            line-height: 1.8;
            margin-bottom: 40px;
        }

        .lesson-text-modern p {
            margin-bottom: 20px;
        }

        /* Action Bar */
        .action-bar-modern {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 50px;
            padding-top: 30px;
            border-top: 2px solid var(--learn-border);
            flex-wrap: wrap;
            gap: 15px;
        }

        .left-actions-modern {
            display: flex;
            gap: 12px;
        }

        .right-actions-modern {
            display: flex;
            gap: 12px;
        }

        .btn-modern {
            padding: 12px 24px;
            border-radius: 60px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
            color: var(--learn-dark);
            border: 1px solid var(--learn-border);
        }

        .btn-modern i {
            font-size: 0.9rem;
        }

        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .btn-success-modern {
            background: linear-gradient(135deg, var(--learn-success), #059669);
            color: white;
            border: none;
        }

        .btn-success-modern:hover {
            background: linear-gradient(135deg, #059669, #047857);
            box-shadow: 0 15px 30px rgba(16, 185, 129, 0.3);
        }

        .btn-primary-modern {
            background: linear-gradient(135deg, var(--learn-primary), var(--learn-accent));
            color: white;
            border: none;
        }

        .btn-primary-modern:hover {
            background: linear-gradient(135deg, #4338ca, #7c3aed);
            box-shadow: 0 15px 30px rgba(79, 70, 229, 0.3);
        }

        .btn-completed-modern {
            background: var(--learn-success);
            color: white;
            border: none;
            cursor: default;
            opacity: 0.8;
        }

        .btn-completed-modern:hover {
            transform: none;
            box-shadow: none;
        }

        /* Empty State */
        .empty-state-modern {
            text-align: center;
            padding: 80px 20px;
            max-width: 500px;
            margin: 0 auto;
        }

        .empty-emoji-modern {
            font-size: 5rem;
            margin-bottom: 25px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .empty-state-modern h3 {
            font-family: 'Syne', sans-serif;
            font-size: 2rem;
            margin-bottom: 15px;
            color: var(--learn-dark);
        }

        .empty-state-modern p {
            color: #6b7280;
            font-size: 1rem;
        }

        /* Custom Scrollbar */
        .lesson-sidebar-modern::-webkit-scrollbar {
            width: 8px;
        }

        .lesson-sidebar-modern::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .lesson-sidebar-modern::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 50px;
        }

        .lesson-sidebar-modern::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .lesson-content-modern::-webkit-scrollbar {
            width: 8px;
        }

        .lesson-content-modern::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .lesson-content-modern::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 50px;
        }

        .lesson-content-modern::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .lesson-layout-modern {
                flex-direction: column;
                height: auto;
                min-height: calc(100vh - var(--learn-header-height));
            }
            
            .lesson-sidebar-modern {
                width: 100%;
                max-height: 300px;
            }
            
            .lesson-title-large-modern {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .learn-header-modern {
                height: auto;
                padding: 15px;
                flex-direction: column;
                gap: 10px;
            }
            
            .progress-container-modern {
                width: 100%;
                flex-direction: column;
                align-items: flex-start;
            }
            
            .progress-bar-wrapper-modern {
                width: 100%;
            }
            
            .action-bar-modern {
                flex-direction: column;
                align-items: stretch;
            }
            
            .left-actions-modern,
            .right-actions-modern {
                justify-content: center;
            }
            
            .lesson-title-large-modern {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
<!-- Modern Header -->
<header class="learn-header-modern">
    <div class="header-left-modern">
        <a href="dashboard.php" class="back-link-modern">
            <i class="fas fa-arrow-left"></i> Dashboard
        </a>
        <span class="course-title-modern">
            <i class="fas fa-book-open" style="margin-right: 8px;"></i><?= htmlspecialchars($course['title']) ?>
        </span>
    </div>
    
    <div class="progress-container-modern">
        <span class="progress-text-modern">
            <i class="fas fa-circle-check"></i> Progress
        </span>
        <div class="progress-bar-wrapper-modern">
            <div id="course-progress-bar" class="progress-bar-fill-modern" style="width: <?= $progress_pct ?>%"></div>
        </div>
        <span class="progress-text-modern" id="progress-label">
            <?= $progress_pct ?>% complete
        </span>
    </div>
</header>

<!-- Main Layout Modern -->
<div class="lesson-layout-modern">
    <!-- Sidebar Modern -->
    <div class="lesson-sidebar-modern">
        <div class="sidebar-header-modern">
            <h5>
                <i class="fas fa-list-ul"></i> Course Content
            </h5>
            <div class="progress-stats-modern">
                <span>Lessons completed</span>
                <strong><?= count($completed_ids) ?>/<?= count($lessons) ?></strong>
            </div>
        </div>
        
        <div class="lessons-list-modern">
            <?php foreach ($lessons as $i => $lesson): ?>
            <?php $is_completed = in_array($lesson['id'], $completed_ids); ?>
            <a href="learn.php?course=<?= $course_id ?>&lesson=<?= $lesson['id'] ?>" class="lesson-item-modern <?= $lesson['id'] === $lesson_id ? 'active' : '' ?> <?= $is_completed ? 'completed' : '' ?>">
                <span class="lesson-number-modern"><?= $i+1 ?></span>
                <i class="fas <?= $is_completed ? 'fa-circle-check' : ($lesson['video_url'] ? 'fa-play-circle' : 'fa-file-lines') ?> lesson-icon-modern" style="color: <?= $is_completed ? 'var(--learn-success)' : ($lesson['id'] === $lesson_id ? 'var(--learn-primary)' : '#94a3b8') ?>"></i>
                <span class="lesson-title-modern"><?= htmlspecialchars($lesson['title']) ?></span>
                <?php if ($lesson['duration_minutes']): ?>
                <span class="lesson-duration-modern"><?= $lesson['duration_minutes'] ?> min</span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Main Content Modern -->
    <div class="lesson-content-modern">
        <?php if ($current_lesson): ?>
        <div class="content-container-modern">
            <div class="lesson-header-modern">
                <h1 class="lesson-title-large-modern"><?= htmlspecialchars($current_lesson['title']) ?></h1>
                <div class="lesson-meta-modern">
                    <?php if ($current_lesson['duration_minutes']): ?>
                    <span><i class="far fa-clock"></i> <?= $current_lesson['duration_minutes'] ?> minutes</span>
                    <?php endif; ?>
                    <?php if ($current_lesson['is_free']): ?>
                    <span><i class="fas fa-gift"></i> Free Preview</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($current_lesson['video_url']): ?>
            <div class="video-container-modern">
                <?php
                $vid = $current_lesson['video_url'];
                // Convert YouTube watch URL to embed
                if (preg_match('/youtube\.com\/watch\?v=([^&]+)/', $vid, $m)) {
                    $vid = "https://www.youtube.com/embed/{$m[1]}";
                } elseif (preg_match('/youtu\.be\/([^?]+)/', $vid, $m)) {
                    $vid = "https://www.youtube.com/embed/{$m[1]}";
                } elseif (preg_match('/vimeo\.com\/(\d+)/', $vid, $m)) {
                    $vid = "https://player.vimeo.com/video/{$m[1]}";
                }
                ?>
                <iframe src="<?= htmlspecialchars($vid) ?>" frameborder="0" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
            </div>
            <?php endif; ?>

            <?php if ($current_lesson['content']): ?>
            <div class="lesson-text-modern">
                <?= nl2br(htmlspecialchars($current_lesson['content'])) ?>
            </div>
            <?php endif; ?>

            <!-- Action Bar Modern -->
            <div class="action-bar-modern">
                <div class="left-actions-modern">
                    <?php if (!in_array($lesson_id, $completed_ids)): ?>
                    <button id="complete-btn" onclick="markComplete(<?= $lesson_id ?>)" class="btn-modern btn-success-modern">
                        <i class="fas fa-check-circle"></i> Mark as Complete
                    </button>
                    <?php else: ?>
                    <span class="btn-modern btn-completed-modern">
                        <i class="fas fa-check-circle"></i> Completed
                    </span>
                    <?php endif; ?>
                </div>
                
                <div class="right-actions-modern">
                    <?php if ($next_lesson): ?>
                    <a href="learn.php?course=<?= $course_id ?>&lesson=<?= $next_lesson['id'] ?>" class="btn-modern btn-primary-modern">
                        Next Lesson <i class="fas fa-arrow-right"></i>
                    </a>
                    <?php else: ?>
                    <a href="dashboard.php" class="btn-modern btn-primary-modern">
                        <i class="fas fa-flag-checkered"></i> Finish Course
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state-modern">
            <div class="empty-emoji-modern">📖</div>
            <h3>No lesson selected</h3>
            <p>Select a lesson from the sidebar to begin your learning journey.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="js/main.js"></script>
<script>
// Enhanced mark complete function
function markComplete(lessonId) {
    fetch('ajax/mark_complete.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'lesson_id=' + lessonId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update button
            const completeBtn = document.getElementById('complete-btn');
            if (completeBtn) {
                completeBtn.outerHTML = '<span class="btn-modern btn-completed-modern"><i class="fas fa-check-circle"></i> Completed</span>';
            }
            
            // Update progress bar
            const progressBar = document.getElementById('course-progress-bar');
            const progressLabel = document.getElementById('progress-label');
            
            if (progressBar && progressLabel) {
                progressBar.style.width = data.progress + '%';
                progressLabel.innerHTML = data.progress + '% complete';
            }
            
            // Update lesson item in sidebar
            const lessonItem = document.querySelector(`.lesson-item-modern[data-lesson="${lessonId}"]`);
            if (lessonItem) {
                lessonItem.classList.add('completed');
                const icon = lessonItem.querySelector('.lesson-icon-modern');
                if (icon) {
                    icon.className = 'fas fa-circle-check lesson-icon-modern';
                    icon.style.color = 'var(--learn-success)';
                }
            }
            
            // Update progress stats
            const progressStats = document.querySelector('.progress-stats-modern strong');
            if (progressStats && data.completed_count !== undefined) {
                progressStats.textContent = data.completed_count + '/' + data.total_lessons;
            }
            
            // Show success message (optional)
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.innerHTML = '<i class="fas fa-check-circle"></i> Lesson completed! Great job!';
            toast.style.cssText = `
                position: fixed;
                bottom: 30px;
                right: 30px;
                background: linear-gradient(135deg, var(--learn-success), #059669);
                color: white;
                padding: 15px 25px;
                border-radius: 60px;
                font-weight: 600;
                box-shadow: 0 20px 40px rgba(16, 185, 129, 0.3);
                z-index: 9999;
                animation: slideIn 0.3s ease;
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Spacebar to mark complete (if not completed)
    if (e.code === 'Space' && !e.repeat) {
        e.preventDefault();
        const completeBtn = document.getElementById('complete-btn');
        if (completeBtn) {
            const lessonId = <?= $lesson_id ?>;
            markComplete(lessonId);
        }
    }
    
    // Right arrow for next lesson
    if (e.code === 'ArrowRight' && !e.repeat) {
        const nextBtn = document.querySelector('.btn-primary-modern');
        if (nextBtn && nextBtn.getAttribute('href')) {
            window.location.href = nextBtn.getAttribute('href');
        }
    }
});

// Add animation for page load
document.addEventListener('DOMContentLoaded', function() {
    const content = document.querySelector('.lesson-content-modern');
    if (content) {
        content.style.opacity = '0';
        content.style.transform = 'translateY(20px)';
        setTimeout(() => {
            content.style.transition = 'all 0.5s ease';
            content.style.opacity = '1';
            content.style.transform = 'translateY(0)';
        }, 100);
    }
});
</script>
</body>
</html>