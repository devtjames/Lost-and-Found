<?php
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="home-hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <p class="text-uppercase fw-semibold text-success mb-2">Federal Polytechnic Offa</p>
                <h1 class="display-5 fw-bold mb-3">Lost and Found Portal</h1>
                <p class="lead text-muted mb-4">
                    Report lost items, submit found items, view approved listings, and request claims through the DSA office.
                </p>
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <a href="register.php" class="btn btn-success btn-lg">Create Student Account</a>
                    <a href="student/found_items.php" class="btn btn-outline-success btn-lg">View Found Items</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-media mb-3">
                    <img src="<?= e($relativeRoot); ?>assets/img/lost-found-hero.png" alt="Organized lost and found desk with student items" class="img-fluid">
                </div>
                <div class="hero-panel">
                    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
                        <div>
                            <p class="mb-1 fw-semibold">Office Workflow</p>
                            <p class="mb-0 text-muted small">Reports are reviewed before they become public.</p>
                        </div>
                        <span class="badge text-bg-success status-badge">Approved items only</span>
                    </div>
                    <div class="workflow-list">
                        <div class="workflow-step">
                            <span>1</span>
                            <p>Student reports a lost or found item.</p>
                        </div>
                        <div class="workflow-step">
                            <span>2</span>
                            <p>DSA admin reviews the report.</p>
                        </div>
                        <div class="workflow-step">
                            <span>3</span>
                            <p>Owners submit proof before collection.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container">
        <div class="row mb-4">
            <div class="col-lg-8">
                <h2 class="h3 fw-bold mb-2">What students can do</h2>
                <p class="text-muted mb-0">Use the portal to keep lost and found reports organized, visible, and properly approved.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card h-100">
                    <h3 class="h5 fw-bold">Report lost item</h3>
                    <p class="text-muted">Submit details, location, date, proof description, and an optional image.</p>
                    <a href="student/report_lost.php" class="btn btn-outline-success w-100">Report Lost</a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card h-100">
                    <h3 class="h5 fw-bold">Report found item</h3>
                    <p class="text-muted">Send found item details for physical submission to the DSA Office.</p>
                    <a href="student/report_found.php" class="btn btn-outline-success w-100">Report Found</a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card h-100">
                    <h3 class="h5 fw-bold">View found items</h3>
                    <p class="text-muted">Browse approved found items that have been reviewed by the admin office.</p>
                    <a href="student/found_items.php" class="btn btn-outline-success w-100">View Items</a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card h-100">
                    <h3 class="h5 fw-bold">Claim item</h3>
                    <p class="text-muted">Submit ownership proof so the office can review your request before pickup.</p>
                    <a href="student/found_items.php" class="btn btn-outline-success w-100">Start Claim</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
