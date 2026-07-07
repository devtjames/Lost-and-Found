<?php
require __DIR__ . '/../includes/auth.php';
require_student();
require __DIR__ . '/../config/database.php';

$pageTitle = 'My Reports';
$studentId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT id, item_type, item_name, category, location, date_lost_or_found, status, created_at
     FROM items
     WHERE user_id = ?
     ORDER BY created_at DESC'
);
$stmt->execute([$studentId]);
$reports = $stmt->fetchAll();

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

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">My Reports</h1>
                <p class="text-muted mb-0">All lost and found reports you have submitted.</p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <a href="report_lost.php" class="btn btn-success">Report Lost Item</a>
                <a href="report_found.php" class="btn btn-outline-success">Report Found Item</a>
            </div>
        </div>

        <div class="content-panel">
            <?php if (!$reports): ?>
                <div class="text-center py-4">
                    <h2 class="h5 fw-bold">No reports yet</h2>
                    <p class="text-muted mb-0">Your submitted lost and found reports will appear here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Item name</th>
                                <th scope="col">Type</th>
                                <th scope="col">Status</th>
                                <th scope="col">Date</th>
                                <th scope="col" class="text-lg-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <?php
                                $status = $report['status'];
                                $badgeClass = $statusClasses[$status] ?? 'text-bg-secondary';
                                $publicHref = $report['item_type'] === 'lost' ? 'lost_items.php' : 'found_items.php';
                                $canViewPublicly = in_array($status, ['approved', 'available_for_claim'], true);
                                ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold"><?= e($report['item_name']); ?></span>
                                        <div class="small text-muted"><?= e($report['category']); ?> &middot; <?= e($report['location']); ?></div>
                                    </td>
                                    <td><?= e(ucfirst($report['item_type'])); ?></td>
                                    <td>
                                        <span class="badge <?= e($badgeClass); ?> status-badge"><?= e($formatStatus($status)); ?></span>
                                    </td>
                                    <td><?= e($formatDate($report['date_lost_or_found'])); ?></td>
                                    <td class="text-lg-end">
                                        <?php if ($canViewPublicly): ?>
                                            <a href="<?= e($publicHref); ?>" class="btn btn-outline-success btn-sm">View Public List</a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" disabled><?= e($formatStatus($status)); ?></button>
                                        <?php endif; ?>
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
