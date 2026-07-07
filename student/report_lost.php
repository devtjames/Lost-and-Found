<?php
require __DIR__ . '/../includes/auth.php';
require_student();
require __DIR__ . '/../config/database.php';

$pageTitle = 'Report Lost Item';
$studentId = (int) $_SESSION['user_id'];
$errors = [];
$form = [
    'item_name' => '',
    'category' => '',
    'description' => '',
    'location' => '',
    'date_lost_or_found' => '',
    'proof_description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['item_name'] = trim($_POST['item_name'] ?? '');
    $form['category'] = trim($_POST['category'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['date_lost_or_found'] = trim($_POST['date_lost_or_found'] ?? '');
    $form['proof_description'] = trim($_POST['proof_description'] ?? '');
    $imageName = null;

    foreach ($form as $field => $value) {
        if ($value === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }

    $date = DateTime::createFromFormat('Y-m-d', $form['date_lost_or_found']);
    if (!$date || $date->format('Y-m-d') !== $form['date_lost_or_found']) {
        $errors[] = 'Enter a valid date lost.';
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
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
                $imageName = 'lost_' . $studentId . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
            }
        }
    }

    if (!$errors) {
        if ($imageName !== null) {
            $uploadDir = __DIR__ . '/../uploads/items/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                $errors[] = 'Unable to save uploaded image.';
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO items
                (user_id, item_type, item_name, category, description, image, location, date_lost_or_found, proof_description, status)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $studentId,
            'lost',
            $form['item_name'],
            $form['category'],
            $form['description'],
            $imageName,
            $form['location'],
            $form['date_lost_or_found'],
            $form['proof_description'],
            'pending',
        ]);

        header('Location: report_lost.php?submitted=1');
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
                <h1 class="h3 fw-bold mb-2">Report lost item</h1>
                <p class="text-muted mb-0">Provide clear details so the admin can review your report before it becomes public.</p>
            </div>

            <?php if (isset($_GET['submitted'])): ?>
                <div class="alert alert-success" role="alert">
                    Lost item report submitted successfully. It is waiting for admin approval and will not show publicly until approved.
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

            <form method="post" action="report_lost.php" enctype="multipart/form-data" novalidate>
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
                        <label for="location" class="form-label">Location lost</label>
                        <input type="text" class="form-control" id="location" name="location" value="<?= e($form['location']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="date_lost_or_found" class="form-label">Date lost</label>
                        <input type="date" class="form-control" id="date_lost_or_found" name="date_lost_or_found" value="<?= e($form['date_lost_or_found']); ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="proof_description" class="form-label">Proof description</label>
                        <textarea class="form-control" id="proof_description" name="proof_description" rows="3" required><?= e($form['proof_description']); ?></textarea>
                    </div>
                    <div class="col-12">
                        <label for="image" class="form-label">Image upload <span class="text-muted">(optional)</span></label>
                        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">Accepted formats: JPG, JPEG, PNG, WEBP. Maximum size: 2MB.</div>
                    </div>
                    <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                        <button type="submit" class="btn btn-success">Submit Lost Report</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
