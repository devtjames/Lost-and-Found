<?php
$relativeRoot = $relativeRoot ?? '';
$userRole = $_SESSION['role'] ?? null;
$userName = $_SESSION['full_name'] ?? '';
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

$navLink = static function (string $href, string $label) use ($relativeRoot, $currentScript): void {
    $fullHref = $relativeRoot . $href;
    $isActive = str_ends_with($currentScript, '/' . $href) || str_ends_with($currentScript, $href);
    $activeClass = $isActive ? ' active' : '';
    $ariaCurrent = $isActive ? ' aria-current="page"' : '';

    echo '<li class="nav-item">';
    echo '<a class="nav-link' . $activeClass . '" href="' . e($fullHref) . '"' . $ariaCurrent . '>' . e($label) . '</a>';
    echo '</li>';
};
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e($relativeRoot); ?>index.php">Lost &amp; Found</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php $navLink('index.php', 'Home'); ?>

                <?php if ($userRole === 'admin'): ?>
                    <?php $navLink('admin/dashboard.php', 'Dashboard'); ?>
                    <?php $navLink('admin/pending_reports.php', 'Pending Reports'); ?>
                    <?php $navLink('admin/all_items.php', 'All Items'); ?>
                    <?php $navLink('admin/claim_requests.php', 'Claims'); ?>
                <?php elseif ($userRole === 'student'): ?>
                    <?php $navLink('student/dashboard.php', 'Dashboard'); ?>
                    <?php $navLink('student/report_lost.php', 'Report Lost'); ?>
                    <?php $navLink('student/report_found.php', 'Report Found'); ?>
                    <?php $navLink('student/lost_items.php', 'Lost Items'); ?>
                    <?php $navLink('student/found_items.php', 'Found Items'); ?>
                    <?php $navLink('student/my_reports.php', 'My Reports'); ?>
                    <?php $navLink('student/my_claims.php', 'My Claims'); ?>
                <?php else: ?>
                    <?php $navLink('student/lost_items.php', 'Lost Items'); ?>
                    <?php $navLink('student/found_items.php', 'Found Items'); ?>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-lg-center gap-2 flex-column flex-lg-row">
                <?php if ($userRole === 'admin' || $userRole === 'student'): ?>
                    <span class="navbar-text text-white-50 small">
                        <?= e($userRole === 'admin' ? 'Admin' : $userName); ?>
                    </span>
                    <a class="btn btn-outline-light btn-sm" href="<?= e($relativeRoot); ?>logout.php">Logout</a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="<?= e($relativeRoot); ?>login.php">Login</a>
                    <a class="btn btn-light btn-sm text-success fw-semibold" href="<?= e($relativeRoot); ?>register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
