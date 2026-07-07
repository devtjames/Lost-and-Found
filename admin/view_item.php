<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
require __DIR__ . '/../config/database.php';

$itemId = (int) ($_GET['id'] ?? $_POST['item_id'] ?? 0);

if ($itemId <= 0) {
    header('Location: all_items.php?invalid=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_submitted') {
        $stmt = $pdo->prepare(
            'UPDATE items
             SET office_received_status = ?, status = ?
             WHERE id = ? AND item_type = ? AND status = ?'
        );
        $stmt->execute(['submitted', 'available_for_claim', $itemId, 'found', 'approved']);

        header('Location: view_item.php?id=' . $itemId . ($stmt->rowCount() > 0 ? '&submitted=1' : '&no_change=1'));
        exit;
    }

    if ($action === 'mark_claimed') {
        $stmt = $pdo->prepare(
            'UPDATE items
             SET status = ?
             WHERE id = ? AND item_type = ? AND status IN (?, ?)'
        );
        $stmt->execute(['claimed', $itemId, 'found', 'approved', 'available_for_claim']);

        header('Location: view_item.php?id=' . $itemId . ($stmt->rowCount() > 0 ? '&claimed=1' : '&no_change=1'));
        exit;
    }

    header('Location: view_item.php?id=' . $itemId . '&invalid_action=1');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT i.*, u.full_name, u.matric_no, u.department, u.email, u.phone
     FROM items i
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.id = ?
     LIMIT 1'
);
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: all_items.php?not_found=1');
    exit;
}

$pageTitle = 'View Item';
$statusClasses = [
    'pending' => 'text-bg-warning',
    'approved' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
    'available_for_claim' => 'text-bg-primary',
    'claimed' => 'text-bg-secondary',
];

$formatStatus = static function (string $status): string {
    return ucwords(str_replace('_', ' ', $status));
};

$formatDate = static function (?string $date): string {
    return $date ? date('M j, Y', strtotime($date)) : 'Not set';
};

$badgeClass = $statusClasses[$item['status']] ?? 'text-bg-secondary';
$canMarkSubmitted = $item['item_type'] === 'found'
    && $item['status'] === 'approved'
    && $item['office_received_status'] === 'not_submitted';
$canMarkClaimed = $item['item_type'] === 'found'
    && in_array($item['status'], ['approved', 'available_for_claim'], true);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1"><?= e($item['item_name']); ?></h1>
                <p class="text-muted mb-0">Full item details and management actions.</p>
            </div>
            <a href="all_items.php" class="btn btn-outline-secondary align-self-lg-start">Back to All Items</a>
        </div>

        <?php if (isset($_GET['submitted'])): ?>
            <div class="alert alert-success" role="alert">Found item marked as submitted to office and available for claim.</div>
        <?php elseif (isset($_GET['claimed'])): ?>
            <div class="alert alert-success" role="alert">Item marked as claimed after successful pickup.</div>
        <?php elseif (isset($_GET['no_change'])): ?>
            <div class="alert alert-warning" role="alert">No update was made. The item may already have that status or may not be eligible for the action.</div>
        <?php elseif (isset($_GET['invalid_action'])): ?>
            <div class="alert alert-danger" role="alert">Invalid item action.</div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="content-panel h-100">
                    <div class="admin-detail-image mb-3">
                        <?php if ($item['image']): ?>
                            <img src="../uploads/items/<?= e($item['image']); ?>" alt="<?= e($item['item_name']); ?>">
                        <?php else: ?>
                            <span>No image uploaded</span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge <?= e($badgeClass); ?> status-badge"><?= e($formatStatus($item['status'])); ?></span>
                        <span class="badge text-bg-light border status-badge"><?= e(ucfirst($item['item_type'])); ?></span>
                        <span class="badge text-bg-light border status-badge">Office: <?= e($formatStatus($item['office_received_status'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="content-panel mb-4">
                    <h2 class="h5 fw-bold mb-3">Item details</h2>
                    <dl class="item-meta item-meta-wide mb-0">
                        <dt>Category</dt>
                        <dd><?= e($item['category']); ?></dd>
                        <dt>Description</dt>
                        <dd><?= e($item['description']); ?></dd>
                        <dt>Location</dt>
                        <dd><?= e($item['location']); ?></dd>
                        <dt>Date <?= e($item['item_type'] === 'lost' ? 'lost' : 'found'); ?></dt>
                        <dd><?= e($formatDate($item['date_lost_or_found'])); ?></dd>
                        <?php if ($item['item_type'] === 'lost'): ?>
                            <dt>Proof description</dt>
                            <dd><?= e($item['proof_description'] ?: 'Not provided'); ?></dd>
                        <?php else: ?>
                            <dt>Pickup office</dt>
                            <dd><?= e($item['pickup_location'] ?: 'Not set'); ?></dd>
                        <?php endif; ?>
                        <dt>Submitted</dt>
                        <dd><?= e($formatDate($item['created_at'])); ?></dd>
                        <dt>Last updated</dt>
                        <dd><?= e($formatDate($item['updated_at'])); ?></dd>
                    </dl>
                </div>

                <div class="content-panel mb-4">
                    <h2 class="h5 fw-bold mb-3">Student details</h2>
                    <dl class="item-meta item-meta-wide mb-0">
                        <dt>Full name</dt>
                        <dd><?= e($item['full_name']); ?></dd>
                        <dt>Matric number</dt>
                        <dd><?= e($item['matric_no'] ?: 'Not provided'); ?></dd>
                        <dt>Department</dt>
                        <dd><?= e($item['department'] ?: 'Not provided'); ?></dd>
                        <dt>Email</dt>
                        <dd><?= e($item['email']); ?></dd>
                        <dt>Phone</dt>
                        <dd><?= e($item['phone'] ?: 'Not provided'); ?></dd>
                    </dl>
                </div>

                <div class="content-panel">
                    <h2 class="h5 fw-bold mb-3">Admin actions</h2>
                    <?php if ($item['item_type'] !== 'found'): ?>
                        <p class="text-muted mb-0">Office submission and pickup actions apply only to found items.</p>
                    <?php elseif ($item['status'] === 'claimed'): ?>
                        <p class="text-muted mb-0">This item has already been marked as claimed.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <form method="post" action="view_item.php" class="admin-action-form">
                                <input type="hidden" name="item_id" value="<?= e((string) $item['id']); ?>">
                                <input type="hidden" name="action" value="mark_submitted">
                                <button type="submit" class="btn btn-success w-100" <?= $canMarkSubmitted ? '' : 'disabled'; ?>>
                                    Mark Submitted to Office
                                </button>
                            </form>
                            <form method="post" action="view_item.php" class="admin-action-form">
                                <input type="hidden" name="item_id" value="<?= e((string) $item['id']); ?>">
                                <input type="hidden" name="action" value="mark_claimed">
                                <button type="submit" class="btn btn-outline-success w-100" <?= $canMarkClaimed ? '' : 'disabled'; ?>>
                                    Mark Claimed
                                </button>
                            </form>
                        </div>
                        <p class="form-text mt-2 mb-0">
                            Marking a found item as submitted sets it to available for claim. Mark claimed only after successful physical pickup.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
