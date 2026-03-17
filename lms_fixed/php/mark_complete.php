<?php
header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) { echo json_encode(['error' => 'Unauthorized']); exit; }

$uid = getCurrentUser()['id'];
$lesson_id = intval($_POST['lesson_id'] ?? 0);

if (!$lesson_id) { echo json_encode(['error' => 'Invalid lesson']); exit; }

// Get course_id for this lesson
$lesson = $conn->prepare("SELECT l.*, c.id as course_id FROM lessons l JOIN courses c ON l.course_id = c.id WHERE l.id = ?");
$lesson->bind_param("i", $lesson_id);
$lesson->execute();
$lesson_data = $lesson->get_result()->fetch_assoc();
if (!$lesson_data) { echo json_encode(['error' => 'Lesson not found']); exit; }

$course_id = $lesson_data['course_id'];

// Verify enrollment
$enroll = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$enroll->bind_param("ii", $uid, $course_id);
$enroll->execute();
if ($enroll->get_result()->num_rows === 0) { echo json_encode(['error' => 'Not enrolled']); exit; }

// Mark complete
$ins = $conn->prepare("INSERT INTO lesson_progress (user_id, lesson_id, completed, completed_at) VALUES (?,?,1,NOW()) ON DUPLICATE KEY UPDATE completed=1, completed_at=NOW()");
$ins->bind_param("ii", $uid, $lesson_id);
$ins->execute();

// Calculate progress
$total = $conn->query("SELECT COUNT(*) FROM lessons WHERE course_id = $course_id")->fetch_row()[0];
$done  = $conn->query("SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON lp.lesson_id=l.id WHERE lp.user_id=$uid AND l.course_id=$course_id AND lp.completed=1")->fetch_row()[0];
$progress = $total > 0 ? round($done / $total * 100) : 0;

// Mark course complete if 100%
if ($progress === 100) {
    $comp = $conn->prepare("UPDATE enrollments SET completed_at = NOW() WHERE user_id=? AND course_id=? AND completed_at IS NULL");
    $comp->bind_param("ii", $uid, $course_id);
    $comp->execute();
}

echo json_encode(['success' => true, 'progress' => $progress, 'completed' => $done, 'total' => $total]);
?>
