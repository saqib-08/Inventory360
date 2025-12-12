<?php 
require_once 'auth_check.php';
require_once 'database.php';

// Check and add columns if they don't exist
$columns_to_add = [
    'first_name' => "VARCHAR(100) DEFAULT NULL",
    'last_name' => "VARCHAR(100) DEFAULT NULL",
    'phone' => "VARCHAR(50) DEFAULT NULL",
    'bio' => "TEXT DEFAULT NULL"
];

foreach ($columns_to_add as $column => $definition) {
    $check = $conn->query("SHOW COLUMNS FROM `login_auth` LIKE '$column'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE `login_auth` ADD COLUMN `$column` $definition");
    }
}

$message = '';
$messageType = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    $stmt = $conn->prepare("UPDATE `login_auth` SET `first_name`=?, `last_name`=?, `email`=?, `phone`=?, `bio`=? WHERE `id`=?");
    $stmt->bind_param('sssssi', $first_name, $last_name, $email, $phone, $bio, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $message = 'Profile updated successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error updating profile: ' . $stmt->error;
        $messageType = 'error';
    }
    $stmt->close();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($new_password !== $confirm_password) {
        $message = 'New passwords do not match!';
        $messageType = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters!';
        $messageType = 'error';
    } else {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM `login_auth` WHERE `id`=?");
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user && password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE `login_auth` SET `password`=? WHERE `id`=?");
            $stmt->bind_param('si', $hashed_password, $_SESSION['user_id']);
            if ($stmt->execute()) {
                $message = 'Password changed successfully!';
                $messageType = 'success';
            } else {
                $message = 'Error changing password!';
                $messageType = 'error';
            }
            $stmt->close();
        } else {
            $message = 'Current password is incorrect!';
            $messageType = 'error';
        }
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM `login_auth` WHERE `id`=?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Settings</h1>
                <p class="page-subtitle">Manage your account and system preferences</p>
            </div>
        </div>

        <div class="settings-layout">
            <!-- Settings Navigation -->
            <div class="settings-nav card">
                <a href="#profile" class="settings-nav-item active">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
                <a href="#security" class="settings-nav-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>Security</span>
                </a>
                <a href="#notifications" class="settings-nav-item">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="#appearance" class="settings-nav-item">
                    <i class="fas fa-palette"></i>
                    <span>Appearance</span>
                </a>
                <a href="#billing" class="settings-nav-item">
                    <i class="fas fa-credit-card"></i>
                    <span>Billing</span>
                </a>
                <a href="#integrations" class="settings-nav-item">
                    <i class="fas fa-plug"></i>
                    <span>Integrations</span>
                </a>
            </div>

            <!-- Settings Content -->
            <div class="settings-content">
                <!-- Profile Section -->
                <div class="card" id="profile">
                    <div class="card-header">
                        <h3 class="card-title">Profile Information</h3>
                        <?php if ($message && $messageType): ?>
                        <div class="alert alert-<?php echo $messageType; ?>" style="margin-top: 10px; padding: 10px 15px; border-radius: 8px; background: <?php echo $messageType === 'success' ? 'rgba(34, 197, 94, 0.15)' : 'rgba(239, 68, 68, 0.15)'; ?>; color: <?php echo $messageType === 'success' ? '#22c55e' : '#ef4444'; ?>; border: 1px solid <?php echo $messageType === 'success' ? 'rgba(34, 197, 94, 0.3)' : 'rgba(239, 68, 68, 0.3)'; ?>;">
                            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <span><?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?></span>
                            <button class="avatar-edit"><i class="fas fa-camera"></i></button>
                        </div>
                        <div class="profile-info">
                            <h2><?php echo htmlspecialchars($_SESSION['username']); ?></h2>
                            <p>Administrator</p>
                        </div>
                    </div>
                    <form class="settings-form" method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-input" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" placeholder="First name">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-input" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" placeholder="Last name">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" placeholder="Email">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Phone">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-input" rows="3" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-actions">
                            <button type="reset" class="btn btn-secondary">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>

                <!-- Security Section -->
                <div class="card" id="security">
                    <div class="card-header">
                        <h3 class="card-title">Security Settings</h3>
                    </div>
                    <div class="security-item">
                        <div class="security-info">
                            <h4>Change Password</h4>
                            <p>Update your password to keep your account secure</p>
                        </div>
                        <button class="btn btn-secondary" onclick="openPasswordModal()">Change Password</button>
                    </div>
                    <div class="security-item">
                        <div class="security-info">
                            <h4>Two-Factor Authentication</h4>
                            <p>Add an extra layer of security to your account</p>
                        </div>
                        <label class="toggle">
                            <input type="checkbox">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="security-item">
                        <div class="security-info">
                            <h4>Active Sessions</h4>
                            <p>Manage your active sessions on other devices</p>
                        </div>
                        <button class="btn btn-secondary">View Sessions</button>
                    </div>
                </div>
                
                <!-- Password Change Modal -->
                <div class="modal-overlay" id="passwordModal">
                    <div class="modal" style="max-width: 450px;">
                        <div class="modal-header">
                            <h2><i class="fas fa-lock"></i> Change Password</h2>
                            <button class="modal-close" onclick="closePasswordModal()">×</button>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="change_password" value="1">
                            <div class="form-group">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-input" required placeholder="Enter current password">
                            </div>
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-input" required placeholder="Enter new password (min 6 chars)" minlength="6">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-input" required placeholder="Confirm new password">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" onclick="closePasswordModal()">Cancel</button>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Notifications Section -->
                <div class="card" id="notifications">
                    <div class="card-header">
                        <h3 class="card-title">Notification Preferences</h3>
                    </div>
                    <div class="notification-item">
                        <div class="notification-info">
                            <h4>Email Notifications</h4>
                            <p>Receive email updates about your account activity</p>
                        </div>
                        <label class="toggle">
                            <input type="checkbox" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="notification-item">
                        <div class="notification-info">
                            <h4>Low Stock Alerts</h4>
                            <p>Get notified when inventory is running low</p>
                        </div>
                        <label class="toggle">
                            <input type="checkbox" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="notification-item">
                        <div class="notification-info">
                            <h4>Order Updates</h4>
                            <p>Receive notifications for new orders and status changes</p>
                        </div>
                        <label class="toggle">
                            <input type="checkbox" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="notification-item">
                        <div class="notification-info">
                            <h4>Marketing Emails</h4>
                            <p>Receive tips, updates, and promotional content</p>
                        </div>
                        <label class="toggle">
                            <input type="checkbox">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <!-- Appearance Section -->
                <div class="card" id="appearance">
                    <div class="card-header">
                        <h3 class="card-title">Appearance</h3>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Theme</label>
                        <div class="theme-options">
                            <label class="theme-option active">
                                <input type="radio" name="theme" value="light" checked>
                                <div class="theme-preview light">
                                    <i class="fas fa-sun"></i>
                                </div>
                                <span>Light</span>
                            </label>
                            <label class="theme-option">
                                <input type="radio" name="theme" value="dark">
                                <div class="theme-preview dark">
                                    <i class="fas fa-moon"></i>
                                </div>
                                <span>Dark</span>
                            </label>
                            <label class="theme-option">
                                <input type="radio" name="theme" value="auto">
                                <div class="theme-preview auto">
                                    <i class="fas fa-adjust"></i>
                                </div>
                                <span>Auto</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Accent Color</label>
                        <div class="color-options">
                            <button class="color-option active" style="background: #a3e635;"></button>
                            <button class="color-option" style="background: #3b82f6;"></button>
                            <button class="color-option" style="background: #8b5cf6;"></button>
                            <button class="color-option" style="background: #ec4899;"></button>
                            <button class="color-option" style="background: #f97316;"></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .settings-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 25px;
        }

        .settings-nav {
            padding: 16px;
            height: fit-content;
            position: sticky;
            top: 30px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            backdrop-filter: blur(10px);
        }

        .settings-nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            margin-bottom: 4px;
        }

        .settings-nav-item:hover {
            background: var(--bg-input);
            color: var(--text-primary);
        }

        .settings-nav-item.active {
            background: linear-gradient(135deg, #a3e635, #65a30d);
            color: var(--text-primary);
        }

        .settings-nav-item i {
            width: 20px;
        }

        .settings-content {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid var(--border-color);
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #a3e635, #65a30d);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .profile-avatar span {
            font-size: 36px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .avatar-edit {
            position: absolute;
            bottom: -8px;
            right: -8px;
            width: 36px;
            height: 36px;
            background: var(--bg-glass);
            border: 2px solid var(--border-color);
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            transition: all 0.3s;
        }

        .avatar-edit:hover {
            color: var(--text-primary);
            border-color: #a3e635;
        }

        .profile-info h2 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--text-primary);
        }

        .profile-info p {
            color: var(--text-muted);
            font-size: 14px;
        }

        .settings-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 10px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .security-item,
        .notification-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .security-item:last-child,
        .notification-item:last-child {
            border-bottom: none;
        }

        .security-info h4,
        .notification-info h4 {
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 4px;
            color: var(--text-primary);
        }

        .security-info p,
        .notification-info p {
            font-size: 13px;
            color: var(--text-muted);
        }

        /* Toggle Switch */
        .toggle {
            position: relative;
            width: 52px;
            height: 28px;
            cursor: pointer;
        }

        .toggle input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--bg-input);
            border-radius: 28px;
            transition: all 0.3s;
        }

        .toggle-slider:before {
            content: '';
            position: absolute;
            width: 22px;
            height: 22px;
            left: 3px;
            bottom: 3px;
            background: #fff;
            border-radius: 50%;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .toggle input:checked + .toggle-slider {
            background: #a3e635;
        }

        .toggle input:checked + .toggle-slider:before {
            transform: translateX(24px);
        }

        /* Theme Options */
        .theme-options {
            display: flex;
            gap: 16px;
        }

        .theme-option {
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .theme-option input {
            display: none;
        }

        .theme-preview {
            width: 80px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            border: 3px solid transparent;
            transition: all 0.3s;
        }

        .theme-preview.light {
            background: var(--bg-input);
            color: #d97706;
            border: 1px solid var(--border-color);
        }

        .theme-preview.dark {
            background: rgba(0,0,0,0.4);
            color: #facc15;
            border: 1px solid var(--border-color);
        }

        .theme-preview.auto {
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 50%, rgba(0,0,0,0.4) 50%);
            color: var(--text-muted);
            border: 1px solid var(--border-color);
        }

        .theme-option.active .theme-preview {
            border-color: #a3e635;
            border-width: 3px;
        }

        .theme-option span {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        /* Color Options */
        .color-options {
            display: flex;
            gap: 12px;
        }

        .color-option {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.3s;
        }

        .color-option:hover {
            transform: scale(1.1);
        }

        .color-option.active {
            border-color: var(--text-primary);
            box-shadow: 0 0 0 2px rgba(163, 230, 53, 0.5);
        }

        textarea.form-input {
            resize: vertical;
            min-height: 80px;
        }

        @media (max-width: 900px) {
            .settings-layout {
                grid-template-columns: 1fr;
            }
            .settings-nav {
                position: static;
            }
        }
    </style>

    <script>
        // Theme option selection
        document.querySelectorAll('.theme-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.theme-option').forEach(o => o.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Color option selection
        document.querySelectorAll('.color-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.color-option').forEach(o => o.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Settings nav smooth scroll
        document.querySelectorAll('.settings-nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
                document.querySelectorAll('.settings-nav-item').forEach(i => i.classList.remove('active'));
                this.classList.add('active');
            });
        });
        
        // Password Modal Functions
        function openPasswordModal() {
            document.getElementById('passwordModal').classList.add('active');
        }
        function closePasswordModal() {
            document.getElementById('passwordModal').classList.remove('active');
        }
        document.getElementById('passwordModal')?.addEventListener('click', function(e) {
            if (e.target === this) closePasswordModal();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
