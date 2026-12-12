<?php
// Manager page: approve or reject reward requests, and manage the rewards list.
require '../../config/config.php';
require_once __DIR__ . '/../../functions/rewards.php';

requireRole('manager');

$section = $_GET['section'] ?? 'requests';
$action  = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $me = (int) $_SESSION['user_id'];

    if ($section === 'requests' && ($action === 'approve' || $action === 'reject')) {
        $id = (int) ($_POST['id'] ?? 0);
        [$ok, $message] = handleRedemption($pdo, $id, $me, $action === 'approve');
        logActivity($pdo, $me, $_SESSION['user_email'], $action . '_redemption_' . $id, $ok ? 'success' : 'failed');
        flash($message, $ok ? 'success' : 'warning');
        redirect('/app/manager/redemptions.php?section=requests');
    }

    if ($section === 'rewards' && $action === 'add') {
        [$ok, $message] = addReward($pdo, $_POST['name'] ?? '', $_POST['description'] ?? '', (int) ($_POST['points'] ?? 0));
        logActivity($pdo, $me, $_SESSION['user_email'], 'add_reward', $ok ? 'success' : 'failed');
        flash($message, $ok ? 'success' : 'danger');
        redirect('/app/manager/redemptions.php?section=rewards');
    }

    if ($section === 'rewards' && $action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $on = ($_POST['active'] ?? '0') === '1';
        $ok = setRewardActive($pdo, $id, $on);
        logActivity($pdo, $me, $_SESSION['user_email'], ($on ? 'show' : 'hide') . '_reward_' . $id, $ok ? 'success' : 'failed');
        flash($ok ? ($on ? 'Reward is now visible to members.' : 'Reward is now hidden.') : 'Reward not found.', $ok ? 'success' : 'warning');
        redirect('/app/manager/redemptions.php?section=rewards');
    }
}

$pending = $history = $rewards = [];

if ($section === 'requests') {
    $pending = $pdo->query("
        SELECT r.redemption_id, r.redemption_points, r.redemption_created_at,
               u.user_fullname, u.user_username, w.reward_name
        FROM redemptions r
        INNER JOIN users u ON u.user_id = r.user_id
        INNER JOIN rewards w ON w.reward_id = r.reward_id
        WHERE r.redemption_status = 'pending'
        ORDER BY r.redemption_id ASC
    ")->fetchAll();

    $history = $pdo->query("
        SELECT r.redemption_points, r.redemption_status, r.redemption_created_at, r.redemption_handled_at,
               u.user_fullname, u.user_username, w.reward_name, m.user_username AS handler
        FROM redemptions r
        INNER JOIN users u ON u.user_id = r.user_id
        INNER JOIN rewards w ON w.reward_id = r.reward_id
        LEFT JOIN users m ON m.user_id = r.handled_by
        WHERE r.redemption_status <> 'pending'
        ORDER BY r.redemption_id DESC
        LIMIT 50
    ")->fetchAll();
} else {
    $rewards = getRewards($pdo, false);
}

$pageTitle = 'Redemptions';
$activeNav = 'redemptions';
require '../../includes/header.php';
?>
<h2 class="mb-3">Reward Requests</h2>
<ul class="nav nav-pills mb-4">
    <li class="nav-item"><a class="nav-link <?= $section === 'requests' ? 'active bg-success' : 'text-success' ?>" href="?section=requests">Requests<?= $section === 'requests' && $pending ? ' (' . count($pending) . ')' : '' ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $section === 'rewards' ? 'active bg-success' : 'text-success' ?>" href="?section=rewards">Rewards List</a></li>
</ul>

<?php if ($section === 'requests'): ?>
    <h5 class="mb-3">Waiting for approval</h5>
    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Member</th><th>Reward</th><th class="text-end">Points</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?= e($p['redemption_created_at']) ?></td>
                        <td><?= e($p['user_fullname']) ?> <small>(@<?= e($p['user_username']) ?>)</small></td>
                        <td><?= e($p['reward_name']) ?></td>
                        <td class="text-end"><?= number_format($p['redemption_points']) ?></td>
                        <td class="d-flex gap-2 justify-content-end">
                            <form method="POST" action="?section=requests&action=approve" onsubmit="return confirm('Approve? Only do this when the reward is handed over.');">
                                <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['redemption_id'] ?>">
                                <button class="btn btn-sm btn-gg">Approve</button>
                            </form>
                            <form method="POST" action="?section=requests&action=reject" onsubmit="return confirm('Reject this request? The points go back to the member.');">
                                <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['redemption_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$pending): ?><tr><td colspan="5" class="text-center text-muted py-4">No requests waiting.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <h5 class="mb-3">Handled requests</h5>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Requested</th><th>Member</th><th>Reward</th><th class="text-end">Points</th><th>Status</th><th>Handled by</th><th>Handled</th></tr></thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><?= e($h['redemption_created_at']) ?></td>
                        <td><?= e($h['user_fullname']) ?> <small>(@<?= e($h['user_username']) ?>)</small></td>
                        <td><?= e($h['reward_name']) ?></td>
                        <td class="text-end"><?= number_format($h['redemption_points']) ?></td>
                        <td><?= statusBadge($h['redemption_status']) ?></td>
                        <td><?= e($h['handler'] ?? '-') ?></td>
                        <td><?= e($h['redemption_handled_at'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$history): ?><tr><td colspan="7" class="text-center text-muted py-4">Nothing yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card p-4">
                <h5>Add a reward</h5>
                <form method="POST" action="?section=rewards&action=add">
                    <?= csrfField() ?>
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control mb-2" maxlength="100" required>
                    <label class="form-label">Description <small class="text-muted">(optional)</small></label>
                    <input type="text" name="description" class="form-control mb-2" maxlength="255">
                    <label class="form-label">Points needed</label>
                    <input type="number" name="points" class="form-control mb-3" min="1" max="100000" required>
                    <button class="btn btn-gg">Add Reward</button>
                </form>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Reward</th><th class="text-end">Points</th><th>Shown</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($rewards as $w): ?>
                            <tr class="<?= $w['reward_active'] ? '' : 'text-muted' ?>">
                                <td><?= e($w['reward_name']) ?><br><small class="text-muted"><?= e($w['reward_description'] ?? '') ?></small></td>
                                <td class="text-end"><?= number_format($w['reward_points']) ?></td>
                                <td><?= $w['reward_active'] ? 'Yes' : 'Hidden' ?></td>
                                <td class="text-end">
                                    <form method="POST" action="?section=rewards&action=toggle">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $w['reward_id'] ?>">
                                        <input type="hidden" name="active" value="<?= $w['reward_active'] ? '0' : '1' ?>">
                                        <button class="btn btn-sm btn-outline-secondary"><?= $w['reward_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$rewards): ?><tr><td colspan="4" class="text-center text-muted py-4">No rewards yet. Add one on the left.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require '../../includes/footer.php'; ?>