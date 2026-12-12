<?php
session_start();

// ========================================
// AUTHENTICATION
// ========================================

// if (!isset($_SESSION['admin_id'])) {
//     header("Location: ../index.php");
//     exit;
// }

require_once __DIR__ . '/../config/db.php';

$current_page = 'profile.php';
$admin_id = (int) $_SESSION['admin_id'];

$success = '';
$error = '';

// ========================================
// CSRF TOKEN
// ========================================

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['profile_csrf'];

// ========================================
// FETCH ADMIN PROFILE
// ========================================

try {
    $stmt = $pdo->prepare("
        SELECT
            id,
            username,
            display_name,
            password_hash,
            role,
            is_active,
            user_id
        FROM public.admin_users
        WHERE id = :admin_id
        LIMIT 1
    ");

    $stmt->execute([
        'admin_id' => $admin_id
    ]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        unset(
            $_SESSION['admin_id'],
            $_SESSION['admin_user_id'],
            $_SESSION['admin_name'],
            $_SESSION['admin_username'],
            $_SESSION['admin_role']
        );

        session_regenerate_id(true);

        header("Location: ../index.php");
        exit;
    }

    if (!$admin['is_active']) {
        session_unset();
        session_destroy();

        header("Location: ../index.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    die("Unable to retrieve administrator profile.");
}

// ========================================
// FETCH LINKED EMAIL
// ========================================

$admin_email = '';

if (!empty($admin['user_id'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT email
            FROM public.users
            WHERE id = :user_id
            LIMIT 1
        ");

        $stmt->execute([
            'user_id' => $admin['user_id']
        ]);

        $admin_email = $stmt->fetchColumn() ?: '';
    } catch (PDOException $e) {
        error_log("Profile email fetch error: " . $e->getMessage());
    }
}

// ========================================
// PROCESS FORMS
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)
    ) {
        $error = "Invalid request. Please refresh the page.";
    }

    // ========================================
    // UPDATE PROFILE
    // ========================================

    elseif (isset($_POST['update_profile'])) {

        $display_name = trim($_POST['display_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($display_name === '') {
            $error = "Full name is required.";
        } elseif (strlen($display_name) > 150) {
            $error = "Full name must not exceed 150 characters.";
        } elseif (
            !empty($admin['user_id']) &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $error = "Please enter a valid email address.";
        } else {

            try {
                $pdo->beginTransaction();

                // Update administrator display name
                $stmt = $pdo->prepare("
                    UPDATE public.admin_users
                    SET display_name = :display_name
                    WHERE id = :admin_id
                ");

                $stmt->execute([
                    'display_name' => $display_name,
                    'admin_id' => $admin_id
                ]);

                // Update linked user email, if available
                if (!empty($admin['user_id'])) {

                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM public.users
                        WHERE id = :user_id
                        LIMIT 1
                    ");

                    $stmt->execute([
                        'user_id' => $admin['user_id']
                    ]);

                    $linked_user = $stmt->fetchColumn();

                    if (!$linked_user) {
                        throw new RuntimeException(
                            "Your linked user account could not be found. Your email was not changed."
                        );
                    }

                    // Check duplicate email
                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM public.users
                        WHERE LOWER(email) = LOWER(:email)
                        AND id <> :user_id
                        LIMIT 1
                    ");

                    $stmt->execute([
                        'email' => $email,
                        'user_id' => $admin['user_id']
                    ]);

                    if ($stmt->fetch()) {
                        throw new RuntimeException(
                            "This email address is already in use."
                        );
                    }

                    // Update email
                    $stmt = $pdo->prepare("
                        UPDATE public.users
                        SET email = :email
                        WHERE id = :user_id
                    ");

                    $stmt->execute([
                        'email' => $email,
                        'user_id' => $admin['user_id']
                    ]);
                }

                $pdo->commit();

                $_SESSION['admin_name'] = $display_name;

                $admin['display_name'] = $display_name;
                $admin_email = $email;

                $success = "Profile information updated successfully.";
            } catch (RuntimeException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $e->getMessage();
            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log("Profile update error: " . $e->getMessage());

                $error = "Unable to update profile. Please try again.";
            }
        }
    }

    // ========================================
    // CHANGE PASSWORD
    // ========================================

    elseif (isset($_POST['change_password'])) {

        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (
            $current_password === '' ||
            $new_password === '' ||
            $confirm_password === ''
        ) {
            $error = "Please complete all password fields.";
        } elseif (!password_verify(
            $current_password,
            $admin['password_hash']
        )) {
            $error = "Your current password is incorrect.";
        } elseif (strlen($new_password) < 8) {
            $error = "New password must contain at least 8 characters.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (password_verify(
            $new_password,
            $admin['password_hash']
        )) {
            $error = "Your new password must be different from your current password.";
        } else {

            try {
                $new_hash = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare("
                    UPDATE public.admin_users
                    SET password_hash = :password_hash
                    WHERE id = :admin_id
                ");

                $stmt->execute([
                    'password_hash' => $new_hash,
                    'admin_id' => $admin_id
                ]);

                $admin['password_hash'] = $new_hash;

                $success = "Password changed successfully.";
            } catch (PDOException $e) {

                error_log("Password update error: " . $e->getMessage());

                $error = "Unable to change password. Please try again.";
            }
        }
    }
}

// ========================================
// DISPLAY VALUES
// ========================================

$admin_name = $admin['display_name'] ?: 'Administrator';
$admin_username = $admin['username'];
$admin_role = $admin['role'];

$initial = strtoupper(substr($admin_name, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | TaliResQ Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/style.css?v=20261114i">
    <link rel="stylesheet" href="assets/profile.css">
    <link rel="icon" type="image/png" href="assets/log.png">
</head>

<body>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container-fluid p-4">

            <!-- PAGE HEADER -->
            <div class="mb-4">
                <h3 class="fw-bold mb-1">My Profile</h3>
                <p class="text-muted mb-0">
                    Manage your administrator account and security settings.
                </p>
            </div>

            <!-- SUCCESS MESSAGE -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- ERROR MESSAGE -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="profile-layout">

                <!-- PROFILE SUMMARY -->
                <section class="profile-sidebar-card">

                    <div class="profile-avatar">
                        <?= htmlspecialchars($initial) ?>
                    </div>

                    <h5 class="profile-display-name">
                        <?= htmlspecialchars($admin_name) ?>
                    </h5>

                    <p class="profile-username">
                        @<?= htmlspecialchars($admin_username) ?>
                    </p>

                    <span class="profile-role">
                        <i class="bi bi-shield-check me-1"></i>
                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $admin_role))) ?>
                    </span>

                    <div class="profile-card-divider"></div>

                    <div class="profile-detail">
                        <span>Account ID</span>
                        <strong><?= htmlspecialchars((string) $admin['id']) ?></strong>
                    </div>

                    <div class="profile-detail">
                        <span>Username</span>
                        <strong><?= htmlspecialchars($admin_username) ?></strong>
                    </div>

                    <div class="profile-detail">
                        <span>Account Role</span>
                        <strong>
                            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $admin_role))) ?>
                        </strong>
                    </div>

                </section>

                <!-- PROFILE FORMS -->
                <section class="profile-content">

                    <!-- PERSONAL INFORMATION -->
                    <div class="profile-section-card">

                        <div class="profile-section-header">
                            <div class="profile-section-icon">
                                <i class="bi bi-person-lines-fill"></i>
                            </div>

                            <div>
                                <h5>Personal Information</h5>
                                <p>Update your administrator profile details.</p>
                            </div>
                        </div>

                        <hr>

                        <form method="POST" action="profile.php">

                            <input type="hidden" name="csrf_token"
                                value="<?= htmlspecialchars($csrf_token) ?>">

                            <div class="mb-3">
                                <label for="display_name" class="form-label">Full Name</label>
                                <input
                                    type="text"
                                    id="display_name"
                                    name="display_name"
                                    class="form-control"
                                    value="<?= htmlspecialchars($admin_name) ?>"
                                    maxlength="150"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    value="<?= htmlspecialchars($admin_email) ?>"
                                    <?= empty($admin['user_id']) ? 'disabled' : '' ?>
                                    <?= !empty($admin['user_id']) ? 'required' : '' ?>>

                                <?php if (empty($admin['user_id'])): ?>
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle me-1"></i>
                                        No linked user account. Email editing is unavailable.
                                    </small>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input
                                    type="text"
                                    id="username"
                                    class="form-control"
                                    value="<?= htmlspecialchars($admin_username) ?>"
                                    disabled>

                                <small class="text-muted">
                                    Your login username cannot be changed here.
                                </small>
                            </div>

                            <div class="profile-form-footer">
                                <button type="submit" name="update_profile"
                                    class="btn profile-save-btn">
                                    <i class="bi bi-check2-circle me-1"></i>
                                    Save Changes
                                </button>
                            </div>

                        </form>
                    </div>

                    <!-- CHANGE PASSWORD -->
                    <div class="profile-section-card">

                        <div class="profile-section-header">
                            <div class="profile-section-icon">
                                <i class="bi bi-shield-lock"></i>
                            </div>

                            <div>
                                <h5>Change Password</h5>
                                <p>Keep your administrator account secure.</p>
                            </div>
                        </div>

                        <hr>

                        <form method="POST" action="profile.php">

                            <input type="hidden" name="csrf_token"
                                value="<?= htmlspecialchars($csrf_token) ?>">

                            <div class="mb-3">
                                <label for="current_password" class="form-label">
                                    Current Password
                                </label>
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="form-control"
                                    placeholder="Enter current password"
                                    autocomplete="current-password"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">
                                    New Password
                                </label>
                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    class="form-control"
                                    placeholder="Enter new password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required>

                                <small class="text-muted">
                                    Minimum of 8 characters.
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">
                                    Confirm New Password
                                </label>
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    class="form-control"
                                    placeholder="Confirm new password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required>
                            </div>

                            <div class="profile-form-footer">
                                <button type="submit" name="change_password"
                                    class="btn profile-save-btn">
                                    <i class="bi bi-lock-fill me-1"></i>
                                    Update Password
                                </button>
                            </div>

                        </form>
                    </div>

                </section>

            </div>
        </div>
    </main>

    <!-- BOOTSTRAP JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
