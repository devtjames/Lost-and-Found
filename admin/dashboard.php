<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Admin Dashboard';

$countQuery = static function (PDO $pdo, string $sql, array $params = []): int {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
};

$summary = [
    'pending_reports' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE status = ?', ['pending']),
    'approved_items' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE status = ?', ['approved']),
    'submitted_found_items' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE item_type = ? AND office_received_status = ?', ['found', 'submitted']),
    'pending_claims' => $countQuery($pdo, 'SELECT COUNT(*) FROM claims WHERE claim_status = ?', ['pending']),
    'claimed_items' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE status = ?', ['claimed']),
];

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Admin Dashboard</h1>
                <p class="text-muted mb-0">Review reports and monitor lost and found activity.</p>
            </div>
            <a href="pending_reports.php" class="btn btn-success align-self-lg-start">Review Pending Reports</a>
        </div>

        <div class="row g-4">
            <div class="col-sm-6 col-xl">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">Pending reports</p>
                    <strong><?= e((string) $summary['pending_reports']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">Approved items</p>
                    <strong><?= e((string) $summary['approved_items']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">Found items submitted to office</p>
                    <strong><?= e((string) $summary['submitted_found_items']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">Pending claims</p>
                    <strong><?= e((string) $summary['pending_claims']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">Claimed items</p>
                    <strong><?= e((string) $summary['claimed_items']); ?></strong>
                </div>
            </div>
        </div>

        <div class="content-panel mt-4">
            <h2 class="h5 fw-bold mb-2">Approval workflow</h2>
            <p class="text-muted mb-0">
                Pending lost and found reports must be approved before they appear on public listings. Rejected reports stay visible only to the reporting student and admin.
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
