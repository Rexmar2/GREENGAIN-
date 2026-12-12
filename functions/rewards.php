<?php
// Rewards and redemptions.
// The leaderboard ranks by points EARNED, so spending points never lowers a rank.
// Balance = points earned - points held by pending or approved requests.

function getPointsBalance($pdo, $userId)
{
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(disposal_points), 0) FROM disposals WHERE user_id = ? AND disposal_status = 'valid'");
    $stmt->execute([$userId]);
    $earned = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(redemption_points), 0) FROM redemptions WHERE user_id = ? AND redemption_status IN ('pending','approved')");
    $stmt->execute([$userId]);
    $spent = (int) $stmt->fetchColumn();

    return ['earned' => $earned, 'spent' => $spent, 'balance' => $earned - $spent];
}

function getRewards($pdo, $onlyActive = true)
{
    $sql = "SELECT * FROM rewards" . ($onlyActive ? " WHERE reward_active = 1" : "") . " ORDER BY reward_points ASC, reward_id ASC";
    return $pdo->query($sql)->fetchAll();
}

// Member asks for a reward. The points are held right away (status "pending").
function requestRedemption($pdo, $userId, $rewardId)
{
    try {
        $pdo->beginTransaction();

        // Lock the member row so two requests cannot spend the same points twice
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND user_role = 'user' FOR UPDATE");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            $pdo->rollBack();
            return [false, 'Member not found.'];
        }

        $stmt = $pdo->prepare("SELECT reward_name, reward_points FROM rewards WHERE reward_id = ? AND reward_active = 1");
        $stmt->execute([$rewardId]);
        $reward = $stmt->fetch();
        if (!$reward) {
            $pdo->rollBack();
            return [false, 'That reward is not available.'];
        }

        $balance = getPointsBalance($pdo, $userId)['balance'];
        if ($balance < $reward['reward_points']) {
            $pdo->rollBack();
            return [false, 'Not enough points. You need ' . ($reward['reward_points'] - $balance) . ' more.'];
        }

        $stmt = $pdo->prepare("INSERT INTO redemptions (user_id, reward_id, redemption_points) VALUES (?,?,?)");
        $stmt->execute([$userId, $rewardId, $reward['reward_points']]);
        $pdo->commit();

        return [true, 'Request sent for ' . $reward['reward_name'] . '. Show this to the manager to collect it.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Redeem error: ' . $e->getMessage());
        return [false, 'Could not save your request. Please try again.'];
    }
}

// Member cancels their own pending request (points come back).
function cancelRedemption($pdo, $userId, $redemptionId)
{
    $stmt = $pdo->prepare("
        UPDATE redemptions SET redemption_status = 'cancelled', redemption_handled_at = NOW()
        WHERE redemption_id = ? AND user_id = ? AND redemption_status = 'pending'
    ");
    $stmt->execute([$redemptionId, $userId]);
    return $stmt->rowCount() > 0;
}

// Manager approves (reward handed over) or rejects (points come back).
function handleRedemption($pdo, $redemptionId, $managerId, $approve)
{
    $stmt = $pdo->prepare("
        UPDATE redemptions
        SET redemption_status = ?, handled_by = ?, redemption_handled_at = NOW()
        WHERE redemption_id = ? AND redemption_status = 'pending'
    ");
    $stmt->execute([$approve ? 'approved' : 'rejected', $managerId, $redemptionId]);

    if ($stmt->rowCount() === 0) {
        return [false, 'Request not found or already handled.'];
    }
    return [true, $approve ? 'Approved. The reward was handed over.' : 'Rejected. The points went back to the member.'];
}

function addReward($pdo, $name, $description, $points)
{
    $name = trim($name);
    $description = trim($description);

    if ($name === '' || strlen($name) > 100) {
        return [false, 'Enter a reward name (up to 100 letters).'];
    }
    if (strlen($description) > 255) {
        return [false, 'Description is too long (up to 255 letters).'];
    }
    if ($points < 1 || $points > 100000) {
        return [false, 'Points must be between 1 and 100000.'];
    }

    $stmt = $pdo->prepare("INSERT INTO rewards (reward_name, reward_description, reward_points) VALUES (?,?,?)");
    $stmt->execute([$name, $description !== '' ? $description : null, $points]);
    return [true, 'Reward added.'];
}

function setRewardActive($pdo, $rewardId, $active)
{
    $stmt = $pdo->prepare("UPDATE rewards SET reward_active = ? WHERE reward_id = ?");
    $stmt->execute([$active ? 1 : 0, $rewardId]);
    return $stmt->rowCount() > 0;
}

// Colored badge for a request status
function statusBadge($status)
{
    $map = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'];
    return '<span class="badge text-bg-' . ($map[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
}