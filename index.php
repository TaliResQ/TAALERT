
<?php
session_start();

require_once __DIR__ . '/config/db.php';

// Ensure database connection exists
if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log('TaliResQ Test: Invalid database connection.');
    http_response_code(500);
    exit('Database connection is not configured correctly.');
}

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Please enter your username and password.';

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT
                    admin_user_id AS id,
                    username,
                    password_hash,
                    display_name,
                    role,
                    is_active,
                    user_id
                FROM public.admin_users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                ':username' => $username
            ]);

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $admin &&
                $admin['role'] === 'admin' &&
                $admin['is_active'] === true &&
                password_verify($password, $admin['password_hash'])
            ) {

                // Regenerate session ID after successful login
                session_regenerate_id(true);

                // Store administrator session
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_user_id'] = $admin['user_id'];
                $_SESSION['admin_name'] = $admin['display_name'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_role'] = $admin['role'];

                // Redirect to dashboard
                header('Location: admin/dashboard.php');
                exit;

            } else {

                $error = 'Invalid username or password.';

            }

        } catch (PDOException $e) {

            error_log('TaliResQ Test Admin Login Error: ' . $e->getMessage());

            $error = 'A database error occurred. Please try again.';

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | TaliResQ</title>

    <link rel="stylesheet" href="admin/assets/admin.css">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>

    <main class="login-page">

        <section class="login-card">

            <div class="brand">

                <img src="admin/assets/log.png" alt="TaliResQ Logo">

                <div class="brand-name">TaliResQ</div>

                <div class="brand-subtitle">
                    DISASTER RISK MONITORING SYSTEM
                </div>

            </div>

            <div class="divider"></div>

            <div class="welcome">

                <span class="admin-tag">ADMINISTRATOR PORTAL</span>

                <h1>Welcome Back</h1>

                <p>Sign in to access your admin dashboard.</p>

            </div>

            <?php if ($error): ?>

                <div class="login-error">
                    <i class="bi bi-exclamation-circle"></i>

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="" autocomplete="on">

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <div class="input-wrapper">

                        <i class="bi bi-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            autocomplete="username"
                            required>

                    </div>

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <div class="input-wrapper">

                        <i class="bi bi-lock"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Show password">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

                <button type="submit" class="login-button">

                    Sign In

                    <i class="bi bi-arrow-right"></i>

                </button>

            </form>

            <div class="login-footer">

                <i class="bi bi-shield-lock"></i>

                Authorized personnel only

            </div>

        </section>

    </main>

    <script>

        const togglePassword = document.getElementById('togglePassword');

        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function () {

            const isHidden = passwordInput.type === 'password';

            passwordInput.type = isHidden ? 'text' : 'password';

            this.innerHTML = isHidden
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';

            this.setAttribute(
                'aria-label',
                isHidden ? 'Hide password' : 'Show password'
            );

        });

    </script>

</body>

</html>
