<?php
$host = 'localhost';
$user = 'adminweb@staging.abcsoft.co.th';
$pass = 'gVbrq2xx44Lp22P';
$dbname = 'staging';

$conn = new mysqli($host, $user, $pass, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
  die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

?>