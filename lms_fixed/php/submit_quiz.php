<?php
header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) { echo json_encode(['error' => 'Unauthorized']); exit; }
$uid = getCurrentUser()['id'];

$quiz_id = intval($_POST['quiz_id'] ?? 0);
$raw_answers = $_POST['answers'] ?? '{}';
$answers = json_decode($raw_answers, true);

if (!$quiz_id || !is_array($answers)) { echo json_encode(['error' => 'Invalid submission']); exit; }

// Get quiz
$quiz_q = $conn->prepare("SELECT * FROM quizzes WHERE id = ?");
$quiz_q->bind_param("i", $quiz_id);
$quiz_q->execute();
$quiz = $quiz_q->get_result()->fetch_assoc();
if (!$quiz) { echo json_encode(['error' => 'Quiz not found']); exit; }

// Get questions
$questions = $conn->query("SELECT * FROM quiz_questions WHERE quiz_id = $quiz_id")->fetch_all(MYSQLI_ASSOC);
$total = count($questions);
$score = 0;

foreach ($questions as $q) {
    $user_ans = $answers[$q['id']] ?? '';
    if (strtolower($user_ans) === strtolower($q['correct_answer'])) $score++;
}

$percent   = $total > 0 ? round($score / $total * 100) : 0;
$passed    = $percent >= $quiz['pass_percentage'];

// Save attempt
$ins = $conn->prepare("INSERT INTO quiz_attempts (user_id, quiz_id, score, total, passed) VALUES (?,?,?,?,?)");
$ins->bind_param("iiiii", $uid, $quiz_id, $score, $total, $passed ? 1 : 0);
$ins->execute();

echo json_encode([
    'success'          => true,
    'score'            => $score,
    'total'            => $total,
    'percent'          => $percent,
    'passed'           => $passed,
    'pass_percentage'  => $quiz['pass_percentage']
]);
?>
