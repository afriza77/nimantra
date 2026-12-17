<?php
if (!isset($page_title)) {
    $page_title = 'Ruang Editor — Nimantra Studio';
}
if (!isset($current_page)) {
    $current_page = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#384A38">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <title><?= htmlspecialchars($page_title) ?> — Nimantra Studio</title>

  <!-- Favicon Official Monogram -->
  <link rel="icon" type="image/png" href="../assets/img/logo_nimantra_baru.png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Base Admin & Editor Stylesheets -->
  <link rel="stylesheet" href="../admin/assets/css/admin.css?v=20261217a">
  <link rel="stylesheet" href="assets/css/editor.css?v=20261217a">
</head>
<body class="editor-body">
<div class="admin-wrapper editor-wrapper">
