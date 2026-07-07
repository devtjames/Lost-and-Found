<?php
require __DIR__ . '/../includes/auth.php';
require_student();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Student Dashboard';
$studentId = (int) $_SESSION['user_id'];

$countQuery = static function (PDO $pdo, string $sql, array $params) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
};

$summary = [
    'lost' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE user_id = ? AND item_type = ?', [$studentId, 'lost']),
    'found' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE user_id = ? AND item_type = ?', [$studentId, 'found']),
    'pending' => $countQuery($pdo, 'SELECT COUNT(*) FROM items WHERE user_id = ? AND status = ?', [$studentId, 'pending']),
    'claims' => $countQuery($pdo, 'SELECT COUNT(*) FROM claims WHERE user_id = ?', [$studentId]),
];

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Student Dashboard</h1>
                <p class="text-muted mb-0">Welcome, <?= e($_SESSION['full_name'] ?? 'Student'); ?>.</p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <a href="report_lost.php" class="btn btn-success">Report Lost Item</a>
                <a href="report_found.php" class="btn btn-outline-success">Report Found Item</a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">My lost reports</p>
                    <strong><?= e((string) $summary['lost']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">My found reports</p>
                    <strong><?= e((string) $summary['found']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">My pending reports</p>
                    <strong><?= e((string) $summary['pending']); ?></strong>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <p class="text-muted mb-1">My claim requests</p>
                    <strong><?= e((string) $summary['claims']); ?></strong>
                </div>
            </div>
        </div>

        <div class="content-panel mt-4">
            <h2 class="h5 fw-bold mb-2">Lost item approval notice</h2>
            <p class="text-muted mb-0">
                Lost item reports stay pending until the DSA admin reviews them. Pending reports are not shown publicly.
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
