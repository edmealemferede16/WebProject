
<?php

// =====================================================
// ADMIN HEADER
// =====================================================

if (!isset($pageTitle)) {
    $pageTitle = 'Admin Panel';
}

if (!isset($pageDescription)) {
    $pageDescription = 'Manage your portfolio website.';
}

// =====================================================
// ADMIN INFORMATION
// =====================================================

$adminUsername = $_SESSION['admin_username']
    ?? $_SESSION['username']
    ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        | Admin Panel
    </title>

    <meta name="description"
          content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="/Edmealem-Portfolio/admin/admin-style.css">

</head>

<body>

<div class="admin-layout">
