<?php // api/mark_complete.php
require_once __DIR__ . '/../includes/config.php';
Auth::requireRole('learner');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eid = (int)($_POST['enrolment_id'] ?? 0);
    $enrolment = DB::row("SELECT * FROM enrolments WHERE id=? AND learner_id=? AND status='paid'", [$eid, Auth::user()['id']]);
    if ($enrolment && !$enrolment['completed_at']) {
        DB::execute("UPDATE enrolments SET completed_at=NOW() WHERE id=?", [$eid]);
        DB::insert("INSERT INTO notifications (user_id,type,title,message) VALUES (?,'enrolment','Course Completed!','You have completed the course. Please leave a review!')", [Auth::user()['id']]);
    }
}
header("Location: ".APP_URL."/pages/learner/enrolments.php");
exit;
