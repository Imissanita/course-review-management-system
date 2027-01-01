<?php
require_once __DIR__ . '/config.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// For each role: table, id column, login column and first page
const ROLES = [
    'admin'   => ['admin', 'admin_id', 'username', 'dashboard.php'],
    'teacher' => ['teacher', 't_id', 'email', 'teacher.php'],
    'student' => ['student', 's_id', 'email', 'student.php'],
];

// Run a query. Values are always sent separately from the SQL.
function query($sql, $values = [])
{
    static $db = null;
    if ($db === null) {
        try {
            $db = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('The database is not connected. Start MySQL, import database.sql and check config.php.');
        }
    }
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

// Make text safe to show on a page
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES);
}

function go($page)
{
    header('Location: ' . $page);
    exit;
}

// A message that is shown once on the next page
function message($text, $type = 'success')
{
    $_SESSION['message'] = [$text, $type];
}

function role()
{
    return $_SESSION['role'] ?? null;
}

function user_id()
{
    return $_SESSION['user_id'] ?? null;
}

// Only let the given roles open a page
function allow(...$roles)
{
    if (!role()) {
        go('index.php');
    }
    if (!in_array(role(), $roles, true)) {
        http_response_code(403);
        exit('You cannot open this page.');
    }
}

// Hidden form field that proves the form came from this site
function form_token()
{
    $_SESSION['token'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

// True when a form was sent from this site
function form_sent()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!hash_equals($_SESSION['token'] ?? '', (string) ($_POST['token'] ?? ''))) {
        http_response_code(400);
        exit('The form is too old. Go back, reload the page and try again.');
    }
    return true;
}

function post($name)
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Can the logged in person open this course?
function can_open_course($c_id)
{
    if (role() === 'admin') {
        return true;
    }
    [$table, $column] = role() === 'student' ? ['course_student', 's_id'] : ['course_teacher', 't_id'];
    return (bool) query("SELECT 1 FROM $table WHERE c_id = ? AND $column = ?", [$c_id, user_id()])->fetch();
}

// Reviews show only the month, so nobody can guess who wrote one on which day
function month($date)
{
    return date('F Y', strtotime($date));
}

function stars($rating)
{
    return $rating === null ? 'No rating' : '★ ' . number_format($rating, 1);
}
