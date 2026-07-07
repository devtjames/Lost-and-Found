<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Pending Reports';
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($itemId > 0 && $action === 'approve') {
        $stmt = $pdo->prepare(
            "UPDATE items
             SET status = CASE WHEN item_type = 'found' THEN 'available_for_claim' ELSE 'approved' END,
                 office_received_status = CASE WHEN item_type = 'found' THEN 'submitted' ELSE office_received_status END
             WHERE id = ? AND status = ?"
        );
        $stmt->execute([$itemId, 'pending']);

        if ($stmt->rowCount() > 0) {
            header('Location: pending_reports.php?approved=1');
            exit;
        }

        header('Location: pending_reports.php?not_found=1');
        exit;
    }

    if ($itemId > 0 && $action === 'reject') {
        $stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute(['rejected', $itemId, 'pending']);

        if ($stmt->rowCount() > 0) {
            header('Location: pending_reports.php?rejected=1');
            exit;
        }

        header('Location: pending_reports.php?not_found=1');
        exit;
    }

    header('Location: pending_reports.php?invalid=1');
    exit;
}

if (isset($_GET['approved'])) {
    $message = 'Report approved successfully. Found items are marked submitted to DSA and ready for claim.';
} elseif (isset($_GET['rejected'])) {
    $message = 'Report rejected successfully.';
} elseif (isset($_GET['not_found'])) {
    $message = 'The report was already reviewed or could not be found.';
    $messageType = 'warning';
} elseif (isset($_GET['invalid'])) {
    $message = 'Invalid report action.';
    $messageType = 'danger';
}

$stmt = $pdo->prepare(
    'SELECT i.id, i.item_type, i.item_name, i.category, i.description, i.image, i.location,
            i.date_lost_or_found, i.proof_description, i.pickup_location, i.office_received_status,
            i.status, i.created_at, u.full_name, u.matric_no, u.email, u.phone
     FROM items i
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.status = ?
     ORDER BY i.created_at ASC'
);
$stmt->execute(['pending']);
$reports = $stmt->fetchAll();

$formatDate = static function (?string $date): string {
    return $date ? date('M j, Y', strtotime($date)) : 'Not set';
};

$formatStatus = static function (string $status): string {
    return ucwords(str_replace('_', ' ', $status));
};

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Pending Reports</h1>
                <p class="text-muted mb-0">Approve or reject submitted lost and found reports.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary align-self-lg-start">Back to Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= e($messageType); ?>" role="alert"><?= e($message); ?></div>
        <?php endif; ?>

        <?php if (!$reports): ?>
            <div class="content-panel text-center py-4">
                <h2 class="h5 fw-bold">No pending reports</h2>
                <p class="text-muted mb-0">New lost and found reports will appear here for review.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($reports as $report): ?>
                    <div class="col-lg-6">
                        <article class="content-panel h-100">
                            <div class="d-flex flex-column flex-sm-row gap-3">
                                <div class="admin-report-thumb">
                                    <?php if ($report['image']): ?>
                                        <img src="../uploads/items/<?= e($report['image']); ?>" alt="<?= e($report['item_name']); ?>">
                                    <?php else: ?>
                                        <span>No image</span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                        <h2 class="h5 fw-bold mb-0"><?= e($report['item_name']); ?></h2>
                                        <span class="badge text-bg-warning status-badge">Pending</span>
                                    </div>
                                    <p class="text-muted small mb-2">
                                        <?= e(ucfirst($report['item_type'])); ?> &middot;
                                        <?= e($report['category']); ?> &middot;
                                        <?= e($formatDate($report['date_lost_or_found'])); ?>
                                    </p>
                                    <p><?= e($report['description']); ?></p>
                                    <dl class="item-meta mb-3">
                                        <dt>Location</dt>
                                        <dd><?= e($report['location']); ?></dd>
                                        <dt>Student</dt>
                                        <dd><?= e($report['full_name']); ?><?= $report['matric_no'] ? ' (' . e($report['matric_no']) . ')' : ''; ?></dd>
                                        <dt>Email</dt>
                                        <dd><?= e($report['email']); ?></dd>
                                        <dt>Phone</dt>
                                        <dd><?= e($report['phone'] ?: 'Not provided'); ?></dd>
                                        <?php if ($report['item_type'] === 'lost'): ?>
                                            <dt>Proof</dt>
                                            <dd><?= e($report['proof_description'] ?: 'Not provided'); ?></dd>
                                        <?php else: ?>
                                            <dt>Pickup office</dt>
                                            <dd><?= e($report['pickup_location'] ?: 'Not set'); ?></dd>
                                            <dt>Office status</dt>
                                            <dd><?= e($formatStatus($report['office_received_status'])); ?></dd>
                                        <?php endif; ?>
                                    </dl>
                                    <div class="d-flex flex-column flex-sm-row gap-2">
                                        <form method="post" action="pending_reports.php" class="admin-action-form">
                                            <input type="hidden" name="item_id" value="<?= e((string) $report['id']); ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success w-100">Approve</button>
                                        </form>
                                        <form method="post" action="pending_reports.php" class="admin-action-form">
                                            <input type="hidden" name="item_id" value="<?= e((string) $report['id']); ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-outline-danger w-100">Reject</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
