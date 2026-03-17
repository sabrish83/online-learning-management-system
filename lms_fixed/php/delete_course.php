<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireLogin();
if (!isInstructor()) { header('Location: ../dashboard.php'); exit; }

$id  = intval($_GET['id'] ?? 0);
$uid = getCurrentUser()['id'];

if ($id) {
    // Admins can delete any, instructors only their own
    if (isAdmin()) {
        $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        $stmt = $conn->prepare("DELETE FROM courses WHERE id = ? AND instructor_id = ?");
        $stmt->bind_param("ii", $id, $uid);
    }
    $stmt->execute();
}

$redirect = isAdmin() ? '../admin.php?tab=courses' : '../instructor.php';
header("Location: $redirect");
exit;
?>
