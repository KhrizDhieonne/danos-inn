<?php
require_once __DIR__ . '/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dano's Inn</title>
  <link rel="stylesheet" href="/danos-inn/assets/css/style.css">
</head>
<body>
<header class="nav" role="navigation" aria-label="Primary">
  <svg width="24" height="24" viewBox="0 0 24 24" role="img" aria-label="Dano's Inn key emblem">
    <rect x="2" y="2" width="20" height="20" fill="#14532d"/>
    <circle cx="12" cy="12" r="4" fill="#ffffff"/>
  </svg>
  <strong>Dano's Inn</strong>
  <a href="/danos-inn/dashboard.php">Dashboard</a>
  <a href="/danos-inn/rooms/index.php">Rooms</a>
  <a href="/danos-inn/bookings/index.php">Bookings</a>
  <a href="/danos-inn/expenses/index.php">Expenses</a>
  <a href="/danos-inn/reports/eod_print.php">Reports</a>
  <a href="/danos-inn/logout.php">Sign Out</a>
</header>
<main class="wrap">