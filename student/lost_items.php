<?php
require __DIR__ . '/../config/database.php';

$pageTitle = 'Lost Items';
$filters = [
    'item_name' => trim($_GET['item_name'] ?? ''),
    'category' => trim($_GET['category'] ?? ''),
    'location' => trim($_GET['location'] ?? ''),
];

$where = ['item_type = ?', 'status = ?'];
$params = ['lost', 'approved'];

foreach ($filters as $field => $value) {
    if ($value !== '') {
        $where[] = $field . ' LIKE ?';
        $params[] = '%' . $value . '%';
    }
}

$stmt = $pdo->prepare(
    'SELECT item_name, category, description, image, location, date_lost_or_found, proof_description, status
     FROM items
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY date_lost_or_found DESC, created_at DESC'
);
$stmt->execute($params);
$items = $stmt->fetchAll();

$formatDate = static function (?string $date): string {
    return $date ? date('M j, Y', strtotime($date)) : 'Not set';
};

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1">Approved Lost Items</h1>
            <p class="text-muted mb-0">Only admin-approved lost item reports are shown here.</p>
        </div>

        <div class="content-panel mb-4">
            <form method="get" action="lost_items.php" class="row g-3">
                <div class="col-md-4">
                    <label for="item_name" class="form-label">Item name</label>
                    <input type="text" class="form-control" id="item_name" name="item_name" value="<?= e($filters['item_name']); ?>">
                </div>
                <div class="col-md-4">
                    <label for="category" class="form-label">Category</label>
                    <input type="text" class="form-control" id="category" name="category" value="<?= e($filters['category']); ?>">
                </div>
                <div class="col-md-4">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control" id="location" name="location" value="<?= e($filters['location']); ?>">
                </div>
                <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-success">Search</button>
                    <a href="lost_items.php" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>

        <?php if (!$items): ?>
            <div class="content-panel text-center py-4">
                <h2 class="h5 fw-bold">No approved lost items found</h2>
                <p class="text-muted mb-0">Try a different search or check back after admin approvals.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($items as $item): ?>
                    <div class="col-md-6 col-xl-4">
                        <article class="item-card h-100">
                            <div class="item-card-image">
                                <?php if ($item['image']): ?>
                                    <img src="../uploads/items/<?= e($item['image']); ?>" alt="<?= e($item['item_name']); ?>">
                                <?php else: ?>
                                    <span>No image</span>
                                <?php endif; ?>
                            </div>
                            <div class="item-card-body">
                                <div class="d-flex justify-content-between gap-2 mb-2">
                                    <h2 class="h5 fw-bold mb-0"><?= e($item['item_name']); ?></h2>
                                    <span class="badge text-bg-success status-badge">Approved</span>
                                </div>
                                <p class="text-muted small mb-2"><?= e($item['category']); ?> &middot; <?= e($formatDate($item['date_lost_or_found'])); ?></p>
                                <p><?= e($item['description']); ?></p>
                                <dl class="item-meta mb-0">
                                    <dt>Location lost</dt>
                                    <dd><?= e($item['location']); ?></dd>
                                    <dt>Proof clue</dt>
                                    <dd><?= e($item['proof_description'] ?: 'Not provided'); ?></dd>
                                </dl>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
