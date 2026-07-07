<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Claim Requests';

$stmt = $pdo->prepare(
    'SELECT c.id, c.claim_status, c.admin_note, c.created_at,
            i.item_name, i.category, i.location, i.pickup_location, i.status AS item_status,
            u.full_name, u.matric_no, u.email
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     INNER JOIN users u ON u.id = c.user_id
     ORDER BY c.created_at DESC'
);
$stmt->execute();
$claims = $stmt->fetchAll();

$statusClasses = [
    'pending' => 'text-bg-warning',
    'approved' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
    'claimed' => 'text-bg-secondary',
];

$formatStatus = static function (string $status): string {
    return ucwords(str_replace('_', ' ', $status));
};

$formatDate = static function (?string $date): string {
    return $date ? date('M j, Y', strtotime($date)) : 'Not set';
};

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Claim Requests</h1>
                <p class="text-muted mb-0">Review ownership claims submitted for found items.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary align-self-lg-start">Back to Dashboard</a>
        </div>

        <div class="content-panel">
            <?php if (!$claims): ?>
                <div class="text-center py-4">
                    <h2 class="h5 fw-bold">No claim requests</h2>
                    <p class="text-muted mb-0">Student claim requests will appear here for admin review.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Claimant</th>
                                <th scope="col">Claim status</th>
                                <th scope="col">Item status</th>
                                <th scope="col">Submitted</th>
                                <th scope="col" class="text-lg-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($claims as $claim): ?>
                                <?php $badgeClass = $statusClasses[$claim['claim_status']] ?? 'text-bg-secondary'; ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold"><?= e($claim['item_name']); ?></span>
                                        <div class="small text-muted">
                                            <?= e($claim['category']); ?> &middot;
                                            <?= e($claim['location']); ?> &middot;
                                            <?= e($claim['pickup_location'] ?: 'Office not set'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?= e($claim['full_name']); ?>
                                        <div class="small text-muted"><?= e($claim['matric_no'] ?: $claim['email']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?= e($badgeClass); ?> status-badge"><?= e($formatStatus($claim['claim_status'])); ?></span>
                                    </td>
                                    <td><?= e($formatStatus($claim['item_status'])); ?></td>
                                    <td><?= e($formatDate($claim['created_at'])); ?></td>
                                    <td class="text-lg-end">
                                        <a href="view_claim.php?id=<?= e((string) $claim['id']); ?>" class="btn btn-outline-success btn-sm">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
