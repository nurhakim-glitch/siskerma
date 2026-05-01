<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$user = currentUser();
$page = $page ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page ?: 'SISKERMA') ?> &mdash; SISKERMA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <h1><?= e($page) ?></h1>
            <div class="user-info">
                <span><strong><?= e($user['nama']) ?></strong> <small>(<?= e($user['role']) ?>)</small></span>
                <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
            </div>
        </header>
        <div class="content">
            <?php if ($msg = flash('success')): ?>
                <div class="alert alert-success"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = flash('error')): ?>
                <div class="alert alert-error"><?= e($msg) ?></div>
            <?php endif; ?>
