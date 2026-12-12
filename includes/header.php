<?php
// Shared page top. Set $pageTitle and (optionally) $activeNav before including.
$pageTitle = $pageTitle ?? 'GreenGain';
$activeNav = $activeNav ?? '';
$role = $_SESSION['user_role'] ?? null;
$home = $role ? BASE_URL . '/app/' . $role . '/index.php' : BASE_URL . '/index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | GreenGain</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg gg-nav navbar-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= e($home) ?>">&#9851; GreenGain</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ggNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="ggNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $activeNav === 'leaderboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/leaderboard.php">Leaderboard</a></li>
                <?php if ($role === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link <?= $activeNav === 'admin' ? 'active' : '' ?>" href="<?= BASE_URL ?>/app/admin/index.php">Admin</a></li>
                <?php endif; ?>
              <?php if ($role === 'manager'): ?>
    <li class="nav-item"><a class="nav-link <?= $activeNav === 'manager' ? 'active' : '' ?>" href="<?= BASE_URL ?>/app/manager/index.php">Record Waste</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeNav === 'redemptions' ? 'active' : '' ?>" href="<?= BASE_URL ?>/app/manager/redemptions.php">Redemptions</a></li>
<?php endif; ?>
<?php if ($role === 'user'): ?>
    <li class="nav-item"><a class="nav-link <?= $activeNav === 'user' ? 'active' : '' ?>" href="<?= BASE_URL ?>/app/user/index.php">My Points</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeNav === 'rewards' ? 'active' : '' ?>" href="<?= BASE_URL ?>/app/user/rewards.php">Rewards</a></li>
<?php endif; ?>

            </ul>
            <ul class="navbar-nav">
                <?php if ($role): ?>
                    <li class="nav-item d-flex align-items-center me-3">
                        <?php if (!empty($_SESSION['user_avatar'])): ?>
                            <img src="<?= e($_SESSION['user_avatar']) ?>" alt="" width="28" height="28" class="rounded-circle me-2" referrerpolicy="no-referrer">
                        <?php endif; ?>
                        <span class="navbar-text py-0"><?= e($_SESSION['user_username']) ?> (<?= e($role) ?>)</span>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/signout.php">Sign Out</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Sign In</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="container pb-5">
<?php showFlash(); ?>
