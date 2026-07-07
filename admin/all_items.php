<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
require __DIR__ . '/../config/database.php';

$pageTitle = 'All Items';
$allowedTypes = ['lost', 'found'];
$allowedStatuses = ['pending', 'approved', 'rejected', 'available_for_claim', 'claimed'];
$filters = [
    'item_type' => trim($_GET['item_type'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
];

$where = [];
$params = [];

if (in_array($filters['item_type'], $allowedTypes, true)) {
    $where[] = 'i.item_type = ?';
    $params[] = $filters['item_type'];
}

if (in_array($filters['status'], $allowedStatuses, true)) {
    $where[] = 'i.status = ?';
    $params[] = $filters['status'];
}

$sql = 'SELECT i.id, i.item_type, i.item_name, i.category, i.location, i.date_lost_or_found,
               i.office_received_status, i.status, i.created_at, u.full_name
        FROM items i
        INNER JOIN users u ON u.id = i.user_id';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY i.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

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
                <h1 class="h3 fw-bold mb-1">All Items</h1>
                <p class="text-muted mb-0">Review every lost and found report in the system.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary align-self-lg-start">Back to Dashboard</a>
        </div>

        <div class="content-panel mb-4">
            <form method="get" action="all_items.php" class="row g-3">
                <div class="col-md-5">
                    <label for="item_type" class="form-label">Item type</label>
                    <select class="form-select" id="item_type" name="item_type">
                        <option value="">All types</option>
                        <?php foreach ($allowedTypes as $type): ?>
                            <option value="<?= e($type); ?>" <?= $filters['item_type'] === $type ? 'selected' : ''; ?>>
                                <?= e(ucfirst($type)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All statuses</option>
                        <?php foreach ($allowedStatuses as $status): ?>
                            <option value="<?= e($status); ?>" <?= $filters['status'] === $status ? 'selected' : ''; ?>>
                                <?= e($formatStatus($status)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-success w-100">Filter</button>
                </div>
                <div class="col-12">
                    <a href="all_items.php" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
                </div>
            </form>
        </div>

        <div class="content-panel">
            <?php if (!$items): ?>
                <div class="text-center py-4">
                    <h2 class="h5 fw-bold">No items found</h2>
                    <p class="text-muted mb-0">Try a different filter or wait for new reports.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Type</th>
                                <th scope="col">Status</th>
                                <th scope="col">Office</th>
                                <th scope="col">Date</th>
                                <th scope="col" class="text-lg-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php $badgeClass = $statusClasses[$item['status']] ?? 'text-bg-secondary'; ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold"><?= e($item['item_name']); ?></span>
                                        <div class="small text-muted">
                                            <?= e($item['category']); ?> &middot;
                                            <?= e($item['location']); ?> &middot;
                                            <?= e($item['full_name']); ?>
                                        </div>
                                    </td>
                                    <td><?= e(ucfirst($item['item_type'])); ?></td>
                                    <td><span class="badge <?= e($badgeClass); ?> status-badge"><?= e($formatStatus($item['status'])); ?></span></td>
                                    <td><?= e($formatStatus($item['office_received_status'])); ?></td>
                                    <td><?= e($formatDate($item['date_lost_or_found'])); ?></td>
                                    <td class="text-lg-end">
                                        <a href="view_item.php?id=<?= e((string) $item['id']); ?>" class="btn btn-outline-success btn-sm">View</a>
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
