<?php
session_start();

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
    exit;
}

require __DIR__ . '/config/database.php';

$pageTitle = 'Register';
$errors = [];
$form = [
    'full_name' => '',
    'matric_no' => '',
    'department' => '',
    'email' => '',
    'phone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['matric_no'] = trim($_POST['matric_no'] ?? '');
    $form['department'] = trim($_POST['department'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($form['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }

    if ($form['matric_no'] === '') {
        $errors[] = 'Matric number is required.';
    }

    if ($form['department'] === '') {
        $errors[] = 'Department is required.';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($form['phone'] === '') {
        $errors[] = 'Phone number is required.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR matric_no = ? LIMIT 1');
        $stmt->execute([$form['email'], $form['matric_no']]);

        if ($stmt->fetch()) {
            $errors[] = 'Email address or matric number already exists.';
        }
    }

    if (!$errors) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, matric_no, department, email, phone, password, role, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $form['full_name'],
            $form['matric_no'],
            $form['department'],
            $form['email'],
            $form['phone'],
            $hashedPassword,
            'student',
            'active',
        ]);

        header('Location: login.php?registered=1');
        exit;
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="auth-section py-5">
    <div class="container">
        <div class="auth-card mx-auto">
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-2">Create student account</h1>
                <p class="text-muted mb-0">Register with your Federal Polytechnic Offa student details.</p>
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

            <form method="post" action="register.php" novalidate>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="full_name" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($form['full_name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="matric_no" class="form-label">Matric number</label>
                        <input type="text" class="form-control" id="matric_no" name="matric_no" value="<?= e($form['matric_no']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="department" class="form-label">Department</label>
                        <input type="text" class="form-control" id="department" name="department" value="<?= e($form['department']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($form['email']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?= e($form['phone']); ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success w-100">Register</button>
                    </div>
                </div>
            </form>

            <p class="text-center text-muted mt-4 mb-0">
                Already have an account? <a href="login.php">Login</a>
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
