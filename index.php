<?php
require 'functions.php';
if (role()) {
    go(ROLES[role()][3]);
}
$title = 'Welcome';
require 'header.php';
?>
<h1>Course Review Management System</h1>
<p>Students rate the courses they have taken. Teachers read the feedback and improve their teaching.</p>
<div class="cards">
    <a class="card blue" href="login.php?role=student"><strong>Student</strong>Give a rating and a review</a>
    <a class="card green" href="login.php?role=teacher"><strong>Teacher</strong>Read the reviews of your courses</a>
    <a class="card amber" href="login.php?role=admin"><strong>Admin</strong>Manage courses, students and teachers</a>
</div>
<?php require 'footer.php' ?>
