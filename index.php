<?php
require 'functions.php';
if (role()) {
    go(ROLES[role()][3]);
}
$title = 'Welcome';
require 'header.php';
?>
<h1>Course Review Management System</h1>
<p>Students review the subjects they study and the teachers who teach them. Reviews never show a name.</p>
<div class="cards">
    <a class="card blue" href="login.php?role=student"><strong>Student</strong>Review your subjects and teachers</a>
    <a class="card green" href="login.php?role=teacher"><strong>Teacher</strong>See your ratings and reviews</a>
    <a class="card amber" href="login.php?role=admin"><strong>Admin</strong>Manage courses, students and teachers</a>
</div>
<?php require 'footer.php' ?>
