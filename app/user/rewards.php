<?php
// Member page: see the points balance, redeem rewards, follow requests.
require '../../config/config.php';
require_once __DIR__ . '/../../functions/rewards.php';

requireRole('user');

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_GET['action'] ?? '';

    if ($action === 'redeem') {
        [$ok, $message] = requestRedemption($pdo, $userId, (int) ($_POST['reward_id'] ?? 0));
        logActivity($pdo, $userId, $_SESSION['user_email'], 'redeem_request', $ok ? 'success' : 'failed');
        flash($message, $ok ? 'success' : 'danger');
    } elseif ($action === 'cancel') {
        $ok = cancelRedemption($pdo, $userId, (int) ($_POST['id'] ?? 0));
        logActivity($pdo, $userId, $_SESSION['user_email'], 'redeem_cancel', $ok ? 'success' : 'failed');
        flash($ok ? 'Request cancelled. Your points are back.' : 'Request not found or already handled.', $ok ? 'success' : 'warning');
    }
    redirect('/app/user/rewards.php');
}

$points  = getPointsBalance($pdo, $userId);
$rewards = getRewards($pdo, true);

$stmt = $pdo->prepare("
    SELECT r.redemption_id, r.redemption_points, r.redemption_status, r.redemption_created_at, w.reward_name
    FROM redemptions r
    INNER JOIN rewards w ON w.reward_id = r.reward_id
    WHERE r.user_id = ?
    ORDER BY r.redemption_id DESC
    LIMIT 50
");
$stmt->execute([$userId]);
$requests = $stmt->fetchAll();

$pageTitle = 'Rewards';
$activeNav = 'rewards';
require '../../includes/header.php';
?>
<h2 class="mb-1">Rewards</h2>
<p class="text-muted">Spend your points on rewards. Your leaderboard rank does not go down when you spend points.</p>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4"><div class="card stat-card p-3"><div class="stat-label">Points Balance</div><div class="stat-value"><?= number_format($points['balance']) ?></div></div></div>
    <div class="col-6 col-md-4"><div class="card stat-card p-3"><div class="stat-label">Total Earned</div><div class="stat-value"><?= number_format($points['earned']) ?></div></div></div>
    <div class="col-6 col-md-4"><div class="card stat-card p-3"><div class="stat-label">Used or Held</div><div class="stat-value"><?= number_format($points['spent']) ?></div></div></div>
</div>

<h5 class="mb-3">Available rewards</h5>
<div class="row g-3 mb-4">
    <?php foreach ($rewards as $w): $need = $w['reward_points'] - $points['balance']; ?>
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card p-3 h-100">
                <h6 class="mb-1"><?= e($w['reward_name']) ?></h6>
                <p class="text-muted small mb-2"><?= e($w['reward_description'] ?? '') ?></p>
                <div class="fw-bold mb-3"><?= number_format($w['reward_points']) ?> points</div>
                <form method="POST" action="?action=redeem" class="mt-auto" onsubmit="return confirm('Redeem <?= e(addslashes($w['reward_name'])) ?> for <?= (int) $w['reward_points'] ?> points?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="reward_id" value="<?= (int) $w['reward_id'] ?>">
                    <?php if ($need > 0): ?>
                        <button class="btn btn-outline-secondary w-100" disabled>Need <?= number_format($need) ?> more points</button>
                    <?php else: ?>
                        <button class="btn btn-gg w-100">Redeem</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$rewards): ?><div class="col-12"><p class="text-muted">No rewards are available yet.</p></div><?php endif; ?>
</div>

<h5 class="mb-3">My requests</h5>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Reward</th><th class="text-end">Points</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= e($r['redemption_created_at']) ?></td>
                    <td><?= e($r['reward_name']) ?></td>
                    <td class="text-end"><?= number_format($r['redemption_points']) ?></td>
                    <td><?= statusBadge($r['redemption_status']) ?></td>
                    <td class="text-end">
                        <?php if ($r['redemption_status'] === 'pending'): ?>
                            <form method="POST" action="?action=cancel" onsubmit="return confirm('Cancel this request?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['redemption_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?><tr><td colspan="5" class="text-center text-muted py-4">No requests yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require '../../includes/footer.php'; ?>