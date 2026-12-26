<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    try {
        $attemptStmt = campusDb()->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip_address=:ip AND succeeded=0 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $attemptStmt->execute(['ip' => $ip]);
        if ((int)$attemptStmt->fetchColumn() >= 5) {
            $error = 'Too many unsuccessful login attempts. Please wait 15 minutes.';
        } else {
        $stmt = campusDb()->prepare(
            'SELECT u.id, u.name, u.email, u.password_hash, u.status
             FROM users u WHERE u.email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            $roleStmt = campusDb()->prepare(
                'SELECT r.slug FROM roles r
                 JOIN user_roles ur ON ur.role_id = r.id
                 WHERE ur.user_id = :id'
            );
            $roleStmt->execute(['id' => $user['id']]);
            $roles = array_column($roleStmt->fetchAll(), 'slug');

            session_regenerate_id(true);
            $success = campusDb()->prepare(
                'INSERT INTO login_attempts(ip_address,email,succeeded) VALUES(:ip,:email,1)'
            );
            $success->execute(['ip' => $ip, 'email' => $email]);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'roles' => $roles,
            ];
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        }
        $failed = campusDb()->prepare(
            'INSERT INTO login_attempts(ip_address,email,succeeded) VALUES(:ip,:email,0)'
        );
        $failed->execute(['ip' => $ip, 'email' => $email]);
        $error = 'The email or password is incorrect.';
        }
    } catch (PDOException $exception) {
        $error = 'Database connection failed. Please complete the XAMPP database setup.';
    }
}
$pageTitle = 'Sign in';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | CAMPUSOS</title>
    <meta name="description" content="Secure sign-in for the CAMPUSOS campus management system.">
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-visual">
            <div class="login-brand">
                <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="<?= htmlspecialchars(INSTITUTION_NAME) ?> logo">
            </div>
            <div class="login-visual-copy">
                <span class="eyebrow">Institutional ERP</span>
                <h1>Every campus operation.<br>One clear platform.</h1>
                <p>Manage academics, finance, staff and communication with confidence.</p>
            </div>
        </section>
        <section class="login-panel">
            <div class="login-card">
                <div class="login-mobile-brand">
                    <div class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></div>
                    <strong>CAMPUSOS</strong>
                </div>
                <h2>Welcome back</h2>
                <p class="login-subtitle">Sign in to your workspace</p>
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="post" class="login-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <label for="email">Email address</label>
                    <div class="input-wrap"><i class="fa-regular fa-envelope"></i><input id="email" name="email" type="email" required autocomplete="username" placeholder="name@college.edu.pk" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
                    <label for="password">Password</label>
                    <div class="input-wrap"><i class="fa-solid fa-lock"></i><input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password"></div>
                    <button class="btn btn-primary btn-block" type="submit">Sign in <i class="fa-solid fa-arrow-right"></i></button>
                </form>
                <div class="demo-note" style="text-align:left;margin-top:18px">
                    <strong>Demo accounts</strong> — password: <strong>Admin@123</strong>
                    <div style="display:grid;gap:5px;margin-top:8px">
                        <button type="button" class="text-btn" data-email="admin@campusos.local">Administrator</button>
                        <button type="button" class="text-btn" data-email="teacher@campusos.local">Teacher</button>
                        <button type="button" class="text-btn" data-email="accountant@campusos.local">Accountant</button>
                        <button type="button" class="text-btn" data-email="parent@campusos.local">Parent</button>
                        <button type="button" class="text-btn" data-email="student@campusos.local">Student</button>
                    </div>
                </div>
                <script>
                    document.querySelectorAll('[data-email]').forEach(button => {
                        button.addEventListener('click', () => {
                            document.getElementById('email').value = button.dataset.email;
                            document.getElementById('password').value = 'Admin@123';
                            document.getElementById('password').focus();
                        });
                    });
                </script>
            </div>
        </section>
    </main>
</body>
</html>
