<?php
require __DIR__ . '/../includes/auth.php';
require_student();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Claim Item';
$studentId = (int) $_SESSION['user_id'];
$errors = [];
$selectedItemId = (int) ($_GET['item_id'] ?? $_POST['item_id'] ?? 0);
$proofOfOwnership = trim($_POST['proof_of_ownership'] ?? '');

$itemsStmt = $pdo->prepare(
    'SELECT id, item_name, category, location, date_lost_or_found, pickup_location, status
     FROM items
     WHERE item_type = ? AND status IN (?, ?)
     ORDER BY date_lost_or_found DESC, created_at DESC'
);
$itemsStmt->execute(['found', 'approved', 'available_for_claim']);
$eligibleItems = $itemsStmt->fetchAll();

$selectedItem = null;
foreach ($eligibleItems as $item) {
    if ((int) $item['id'] === $selectedItemId) {
        $selectedItem = $item;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($selectedItemId <= 0 || !$selectedItem) {
        $errors[] = 'Select an approved found item to claim.';
    }

    if ($proofOfOwnership === '') {
        $errors[] = 'Proof of ownership is required.';
    } elseif (strlen($proofOfOwnership) < 10) {
        $errors[] = 'Proof of ownership must be at least 10 characters.';
    }

    if (!$errors) {
        $duplicateStmt = $pdo->prepare(
            'SELECT id
             FROM claims
             WHERE item_id = ? AND user_id = ? AND claim_status IN (?, ?, ?)
             LIMIT 1'
        );
        $duplicateStmt->execute([$selectedItemId, $studentId, 'pending', 'approved', 'claimed']);

        if ($duplicateStmt->fetch()) {
            $errors[] = 'You already have an active claim request for this item.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO claims (item_id, user_id, proof_of_ownership, claim_status)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $selectedItemId,
            $studentId,
            $proofOfOwnership,
            'pending',
        ]);

        header('Location: my_claims.php?submitted=1');
        exit;
    }
}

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
        <div class="content-panel mx-auto report-form-panel">
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-2">Submit claim request</h1>
                <p class="text-muted mb-0">Select an approved found item and provide clear proof that you own it.</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!$eligibleItems): ?>
                <div class="alert alert-info mb-0" role="alert">
                    No approved found items are available for claim right now.
                </div>
            <?php else: ?>
                <form method="post" action="claim_item.php" novalidate>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="item_id" class="form-label">Found item</label>
                            <select class="form-select" id="item_id" name="item_id" required>
                                <option value="">Select item</option>
                                <?php foreach ($eligibleItems as $item): ?>
                                    <option value="<?= e((string) $item['id']); ?>" <?= (int) $item['id'] === $selectedItemId ? 'selected' : ''; ?>>
                                        <?= e($item['item_name']); ?> - <?= e($item['category']); ?> - <?= e($item['location']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($selectedItem): ?>
                            <div class="col-12">
                                <div class="claim-preview">
                                    <p class="fw-semibold mb-1"><?= e($selectedItem['item_name']); ?></p>
                                    <p class="text-muted small mb-0">
                                        <?= e($selectedItem['category']); ?> &middot;
                                        <?= e($selectedItem['location']); ?> &middot;
                                        <?= e($formatDate($selectedItem['date_lost_or_found'])); ?> &middot;
                                        <?= e($formatStatus($selectedItem['status'])); ?>
                                    </p>
                                    <p class="text-muted small mb-0">Pickup office: <?= e($selectedItem['pickup_location'] ?: 'Not set'); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label for="proof_of_ownership" class="form-label">Proof of ownership</label>
                            <textarea class="form-control" id="proof_of_ownership" name="proof_of_ownership" rows="5" required><?= e($proofOfOwnership); ?></textarea>
                            <div class="form-text">Examples: unique mark, receipt, picture evidence, accurate description, or student ID evidence.</div>
                        </div>
                        <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                            <button type="submit" class="btn btn-success">Submit Claim</button>
                            <a href="found_items.php" class="btn btn-outline-secondary">Back to Found Items</a>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
