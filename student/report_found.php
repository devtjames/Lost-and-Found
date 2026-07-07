<?php
require __DIR__ . '/../includes/auth.php';
require_student();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Report Found Item';
$studentId = (int) $_SESSION['user_id'];
$errors = [];
$pickupLocation = 'DSA Office';
$form = [
    'item_name' => '',
    'category' => '',
    'description' => '',
    'location' => '',
    'date_lost_or_found' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['item_name'] = trim($_POST['item_name'] ?? '');
    $form['category'] = trim($_POST['category'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['date_lost_or_found'] = trim($_POST['date_lost_or_found'] ?? '');
    $imageName = null;

    foreach ($form as $field => $value) {
        if ($value === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }

    $date = DateTime::createFromFormat('Y-m-d', $form['date_lost_or_found']);
    if (!$date || $date->format('Y-m-d') !== $form['date_lost_or_found']) {
        $errors[] = 'Enter a valid date found.';
    }

    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Image upload is required for found items.';
    } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Image upload failed. Please try again.';
    } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Image must not be larger than 2MB.';
    } else {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $originalName = $_FILES['image']['name'] ?? '';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mimeType = mime_content_type($_FILES['image']['tmp_name']);
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($extension, $allowedExtensions, true) || !in_array($mimeType, $allowedMimeTypes, true)) {
            $errors[] = 'Image must be a JPG, JPEG, PNG, or WEBP file.';
        } else {
            $imageName = 'found_' . $studentId . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
        }
    }

    if (!$errors) {
        $uploadDir = __DIR__ . '/../uploads/items/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
            $errors[] = 'Unable to save uploaded image.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO items
                (user_id, item_type, item_name, category, description, image, location, date_lost_or_found, pickup_location, office_received_status, status)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $studentId,
            'found',
            $form['item_name'],
            $form['category'],
            $form['description'],
            $imageName,
            $form['location'],
            $form['date_lost_or_found'],
            $pickupLocation,
            'not_submitted',
            'pending',
        ]);

        header('Location: report_found.php?submitted=1');
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>

<section class="page-section py-5">
    <div class="container">
        <div class="content-panel mx-auto report-form-panel">
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-2">Report found item</h1>
                <p class="text-muted mb-0">Submit found item details for admin review before the item appears publicly.</p>
            </div>

            <?php if (isset($_GET['submitted'])): ?>
                <div class="alert alert-success" role="alert">
                    Found item report submitted successfully. It is waiting for admin approval.
                    Please submit the found item physically to the DSA Office.
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="report_found.php" enctype="multipart/form-data" novalidate>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="item_name" class="form-label">Item name</label>
                        <input type="text" class="form-control" id="item_name" name="item_name" value="<?= e($form['item_name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label">Category</label>
                        <input type="text" class="form-control" id="category" name="category" value="<?= e($form['category']); ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" required><?= e($form['description']); ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="location" class="form-label">Location found</label>
                        <input type="text" class="form-control" id="location" name="location" value="<?= e($form['location']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="date_lost_or_found" class="form-label">Date found</label>
                        <input type="date" class="form-control" id="date_lost_or_found" name="date_lost_or_found" value="<?= e($form['date_lost_or_found']); ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="image" class="form-label">Image upload</label>
                        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                        <div class="form-text">Accepted formats: JPG, JPEG, PNG, WEBP. Maximum size: 2MB.</div>
                    </div>
                    <div class="col-12">
                        <label for="pickup_location" class="form-label">Pickup location</label>
                        <input type="text" class="form-control" id="pickup_location" value="<?= e($pickupLocation); ?>" readonly>
                        <div class="form-text">Found items must be submitted physically to the DSA Office.</div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info mb-0" role="alert">
                            After submitting this report, take the found item to the DSA Office for confirmation.
                        </div>
                    </div>
                    <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                        <button type="submit" class="btn btn-success">Submit Found Report</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
