<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
require __DIR__ . '/../config/database.php';

$claimId = (int) ($_GET['id'] ?? $_POST['claim_id'] ?? 0);

if ($claimId <= 0) {
    header('Location: claim_requests.php?invalid=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $stmt = $pdo->prepare('UPDATE claims SET claim_status = ? WHERE id = ? AND claim_status = ?');
        $stmt->execute(['approved', $claimId, 'pending']);

        header('Location: view_claim.php?id=' . $claimId . ($stmt->rowCount() > 0 ? '&approved=1' : '&no_change=1'));
        exit;
    }

    if ($action === 'reject') {
        $adminNote = trim($_POST['admin_note'] ?? '');

        if ($adminNote === '') {
            header('Location: view_claim.php?id=' . $claimId . '&note_required=1');
            exit;
        }

        $stmt = $pdo->prepare('UPDATE claims SET claim_status = ?, admin_note = ? WHERE id = ? AND claim_status = ?');
        $stmt->execute(['rejected', $adminNote, $claimId, 'pending']);

        header('Location: view_claim.php?id=' . $claimId . ($stmt->rowCount() > 0 ? '&rejected=1' : '&no_change=1'));
        exit;
    }

    if ($action === 'mark_claimed') {
        try {
            $pdo->beginTransaction();

            $claimStmt = $pdo->prepare('SELECT item_id FROM claims WHERE id = ? AND claim_status = ? LIMIT 1');
            $claimStmt->execute([$claimId, 'approved']);
            $itemId = $claimStmt->fetchColumn();

            if (!$itemId) {
                $pdo->rollBack();
                header('Location: view_claim.php?id=' . $claimId . '&no_change=1');
                exit;
            }

            $updateClaim = $pdo->prepare('UPDATE claims SET claim_status = ? WHERE id = ? AND claim_status = ?');
            $updateClaim->execute(['claimed', $claimId, 'approved']);

            $updateItem = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
            $updateItem->execute(['claimed', $itemId]);

            $pdo->commit();

            header('Location: view_claim.php?id=' . $claimId . '&claimed=1');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            header('Location: view_claim.php?id=' . $claimId . '&error=1');
            exit;
        }
    }

    header('Location: view_claim.php?id=' . $claimId . '&invalid_action=1');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT c.id, c.proof_of_ownership, c.claim_status, c.admin_note, c.created_at, c.updated_at,
            i.id AS item_id, i.item_type, i.item_name, i.category, i.description, i.image, i.location,
            i.date_lost_or_found, i.pickup_location, i.office_received_status, i.status AS item_status,
            reporter.full_name AS reporter_name, reporter.matric_no AS reporter_matric_no,
            reporter.email AS reporter_email, reporter.phone AS reporter_phone,
            claimant.full_name AS claimant_name, claimant.matric_no AS claimant_matric_no,
            claimant.department AS claimant_department, claimant.email AS claimant_email, claimant.phone AS claimant_phone
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     INNER JOIN users reporter ON reporter.id = i.user_id
     INNER JOIN users claimant ON claimant.id = c.user_id
     WHERE c.id = ?
     LIMIT 1'
);
$stmt->execute([$claimId]);
$claim = $stmt->fetch();

if (!$claim) {
    header('Location: claim_requests.php?not_found=1');
    exit;
}

$pageTitle = 'View Claim';
$claimStatusClasses = [
    'pending' => 'text-bg-warning',
    'approved' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
    'claimed' => 'text-bg-secondary',
];
$itemStatusClasses = [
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

$claimBadgeClass = $claimStatusClasses[$claim['claim_status']] ?? 'text-bg-secondary';
$itemBadgeClass = $itemStatusClasses[$claim['item_status']] ?? 'text-bg-secondary';
$canReview = $claim['claim_status'] === 'pending';
$canMarkClaimed = $claim['claim_status'] === 'approved';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Claim for <?= e($claim['item_name']); ?></h1>
                <p class="text-muted mb-0">Review proof of ownership and manage claim status.</p>
            </div>
            <a href="claim_requests.php" class="btn btn-outline-secondary align-self-lg-start">Back to Claims</a>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="alert alert-success" role="alert">Claim approved successfully.</div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="alert alert-success" role="alert">Claim rejected with admin note.</div>
        <?php elseif (isset($_GET['claimed'])): ?>
            <div class="alert alert-success" role="alert">Claim marked as claimed and linked item status updated.</div>
        <?php elseif (isset($_GET['note_required'])): ?>
            <div class="alert alert-danger" role="alert">Admin note is required when rejecting a claim.</div>
        <?php elseif (isset($_GET['no_change'])): ?>
            <div class="alert alert-warning" role="alert">No update was made. The claim may already be reviewed or not eligible for this action.</div>
        <?php elseif (isset($_GET['invalid_action'])): ?>
            <div class="alert alert-danger" role="alert">Invalid claim action.</div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="alert alert-danger" role="alert">Unable to update claim. Please try again.</div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="content-panel h-100">
                    <div class="admin-detail-image mb-3">
                        <?php if ($claim['image']): ?>
                            <img src="../uploads/items/<?= e($claim['image']); ?>" alt="<?= e($claim['item_name']); ?>">
                        <?php else: ?>
                            <span>No image uploaded</span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge <?= e($claimBadgeClass); ?> status-badge">Claim: <?= e($formatStatus($claim['claim_status'])); ?></span>
                        <span class="badge <?= e($itemBadgeClass); ?> status-badge">Item: <?= e($formatStatus($claim['item_status'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="content-panel mb-4">
                    <h2 class="h5 fw-bold mb-3">Claim proof</h2>
                    <div class="claim-proof mb-3"><?= nl2br(e($claim['proof_of_ownership'])); ?></div>
                    <dl class="item-meta item-meta-wide mb-0">
                        <dt>Submitted</dt>
                        <dd><?= e($formatDate($claim['created_at'])); ?></dd>
                        <dt>Last updated</dt>
                        <dd><?= e($formatDate($claim['updated_at'])); ?></dd>
                        <dt>Admin note</dt>
                        <dd><?= e($claim['admin_note'] ?: 'No admin note yet.'); ?></dd>
                    </dl>
                </div>

                <div class="content-panel mb-4">
                    <h2 class="h5 fw-bold mb-3">Item details</h2>
                    <dl class="item-meta item-meta-wide mb-0">
                        <dt>Item name</dt>
                        <dd><?= e($claim['item_name']); ?></dd>
                        <dt>Category</dt>
                        <dd><?= e($claim['category']); ?></dd>
                        <dt>Description</dt>
                        <dd><?= e($claim['description']); ?></dd>
                        <dt>Location found</dt>
                        <dd><?= e($claim['location']); ?></dd>
                        <dt>Date found</dt>
                        <dd><?= e($formatDate($claim['date_lost_or_found'])); ?></dd>
                        <dt>Pickup office</dt>
                        <dd><?= e($claim['pickup_location'] ?: 'Not set'); ?></dd>
                        <dt>Office status</dt>
                        <dd><?= e($formatStatus($claim['office_received_status'])); ?></dd>
                    </dl>
                    <a href="view_item.php?id=<?= e((string) $claim['item_id']); ?>" class="btn btn-outline-success btn-sm mt-3">View Item</a>
                </div>

                <div class="content-panel mb-4">
                    <h2 class="h5 fw-bold mb-3">Claimant details</h2>
                    <dl class="item-meta item-meta-wide mb-0">
                        <dt>Full name</dt>
                        <dd><?= e($claim['claimant_name']); ?></dd>
                        <dt>Matric number</dt>
                        <dd><?= e($claim['claimant_matric_no'] ?: 'Not provided'); ?></dd>
                        <dt>Department</dt>
                        <dd><?= e($claim['claimant_department'] ?: 'Not provided'); ?></dd>
                        <dt>Email</dt>
                        <dd><?= e($claim['claimant_email']); ?></dd>
                        <dt>Phone</dt>
                        <dd><?= e($claim['claimant_phone'] ?: 'Not provided'); ?></dd>
                    </dl>
                </div>

                <div class="content-panel mb-4">
                    <h2 class="h5 fw-bold mb-3">Reporter details</h2>
                    <dl class="item-meta item-meta-wide mb-0">
                        <dt>Full name</dt>
                        <dd><?= e($claim['reporter_name']); ?></dd>
                        <dt>Matric number</dt>
                        <dd><?= e($claim['reporter_matric_no'] ?: 'Not provided'); ?></dd>
                        <dt>Email</dt>
                        <dd><?= e($claim['reporter_email']); ?></dd>
                        <dt>Phone</dt>
                        <dd><?= e($claim['reporter_phone'] ?: 'Not provided'); ?></dd>
                    </dl>
                </div>

                <div class="content-panel">
                    <h2 class="h5 fw-bold mb-3">Admin actions</h2>
                    <div class="d-flex flex-column flex-sm-row gap-2 mb-3">
                        <form method="post" action="view_claim.php" class="admin-action-form">
                            <input type="hidden" name="claim_id" value="<?= e((string) $claim['id']); ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-success w-100" <?= $canReview ? '' : 'disabled'; ?>>Approve Claim</button>
                        </form>
                        <form method="post" action="view_claim.php" class="admin-action-form">
                            <input type="hidden" name="claim_id" value="<?= e((string) $claim['id']); ?>">
                            <input type="hidden" name="action" value="mark_claimed">
                            <button type="submit" class="btn btn-outline-success w-100" <?= $canMarkClaimed ? '' : 'disabled'; ?>>Mark Claimed</button>
                        </form>
                    </div>

                    <form method="post" action="view_claim.php">
                        <input type="hidden" name="claim_id" value="<?= e((string) $claim['id']); ?>">
                        <input type="hidden" name="action" value="reject">
                        <div class="mb-3">
                            <label for="admin_note" class="form-label">Admin note for rejection</label>
                            <textarea class="form-control" id="admin_note" name="admin_note" rows="3" <?= $canReview ? '' : 'disabled'; ?>><?= e($claim['admin_note'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger" <?= $canReview ? '' : 'disabled'; ?>>Reject Claim</button>
                    </form>
                    <p class="form-text mt-2 mb-0">Approve valid proof first. Mark claimed only after the student has physically picked up the item.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
