<?php
// Login page (from IT34B index.php, with the bugs fixed)
require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    redirect('/app/' . $_SESSION['user_role'] . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        logActivity($pdo, null, $login, 'login', 'failed');
        $error = 'Please enter your username/email and password.';
    } else {
        $result = loginUser($pdo, $login, $password);

        if ($result === true) {
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'login', 'success');
            redirect('/app/' . $_SESSION['user_role'] . '/index.php');
        } elseif ($result === 'active_session') {
            $error = 'This account is already signed in on another device.';
            logActivity($pdo, null, $login, 'login_blocked_active_session', 'failed');
        } else {
            $error = 'Invalid login credentials.';
            logActivity($pdo, null, $login, 'login', 'failed');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | GreenGain</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="card login-card p-4">
        <div class="text-center mb-3">
            <h3 class="mb-0 text-success fw-bold">&#9851; GreenGain</h3>
            <small class="text-muted">Recycle. Earn points. Climb the leaderboard.</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-warning py-2">You were signed out because of inactivity.</div>
        <?php endif; ?>
        <?php
        $urlErrors = [
            'oauth'   => 'Google sign-in failed. Please try again.',
            'session' => 'This account is already signed in on another device.',
            'config'  => 'Google sign-in is not set up yet (run composer install and create .env).',
        ];
        if (isset($urlErrors[$_GET['error'] ?? ''])): ?>
            <div class="alert alert-danger py-2"><?= e($urlErrors[$_GET['error']]) ?></div>
        <?php endif; ?>
        
 <form method="POST">
            <?= csrfField() ?>
            <label class="form-label">Username or email</label>
            <input type="text" name="login" class="form-control mb-2" required>
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control mb-3" required>
            <button type="submit" class="btn btn-gg w-100">Sign In</button>
        </form>


        <hr>
        <a href="<?= BASE_URL ?>/auth/google-redirect.php" class="btn btn-google w-100">
            <span class="g-mark">G</span> Sign in with Google
        </a>
        <div class="text-center mt-3 small"><a href="<?= BASE_URL ?>/leaderboard.php">View leaderboard</a></div>
    </div>
</div>
</body>
</html> 