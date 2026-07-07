<?php
require __DIR__ . '/../includes/auth.php';
require_student();
require __DIR__ . '/../config/database.php';

$pageTitle = 'My Claims';
$studentId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT c.id, c.proof_of_ownership, c.claim_status, c.admin_note, c.created_at, c.updated_at,
            i.item_name, i.category, i.location, i.pickup_location
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC'
);
$stmt->execute([$studentId]);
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
                <h1 class="h3 fw-bold mb-1">My Claim Requests</h1>
                <p class="text-muted mb-0">Track the review status of your submitted ownership claims.</p>
            </div>
            <a href="claim_item.php" class="btn btn-success align-self-lg-start">Submit Claim</a>
        </div>

        <?php if (isset($_GET['submitted'])): ?>
            <div class="alert alert-success" role="alert">
                Claim request submitted successfully. It is waiting for admin review.
            </div>
        <?php endif; ?>

        <div class="content-panel">
            <?php if (!$claims): ?>
                <div class="text-center py-4">
                    <h2 class="h5 fw-bold">No claim requests yet</h2>
                    <p class="text-muted mb-0">When you submit a claim for a found item, it will appear here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Status</th>
                                <th scope="col">Admin note</th>
                                <th scope="col">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($claims as $claim): ?>
                                <?php
                                $status = $claim['claim_status'];
                                $badgeClass = $statusClasses[$status] ?? 'text-bg-secondary';
                                ?>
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
                                        <span class="badge <?= e($badgeClass); ?> status-badge"><?= e($formatStatus($status)); ?></span>
                                    </td>
                                    <td><?= e($claim['admin_note'] ?: 'No admin note yet.'); ?></td>
                                    <td><?= e($formatDate($claim['created_at'])); ?></td>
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
