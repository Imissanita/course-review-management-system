<?php
require 'functions.php';
if (form_sent()) {
    $_SESSION = [];
    session_regenerate_id(true);
    message('You are logged out.');
}
go('index.php');
