<?php
$page_title = 'Notification Settings';
require_once 'includes/header.php';
requireRole('admin');

$settings = getNotificationSettings();
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid security token. Please try again.';
    } else {
        $newValues = [
            'email_notifications' => isset($_POST['email_notifications']) ? 'enabled' : 'disabled',
            'in_app_notifications' => isset($_POST['in_app_notifications']) ? 'enabled' : 'disabled',
            'browser_notifications' => isset($_POST['browser_notifications']) ? 'enabled' : 'disabled',
            'notification_sound' => isset($_POST['notification_sound']) ? 'enabled' : 'disabled',
            'security_alerts' => isset($_POST['security_alerts']) ? 'enabled' : 'disabled',
        ];

        $daily = $_POST['daily_reports'] ?? 'disabled';
        $newValues['daily_reports'] = in_array($daily, ['daily', 'weekly', 'disabled']) ? $daily : 'disabled';

        $oldValues = $settings;

        try {
            $stmt = $pdo->prepare("UPDATE notification_settings SET email_notifications = ?, in_app_notifications = ?, browser_notifications = ?, notification_sound = ?, daily_reports = ?, security_alerts = ?, updated_by = ?, updated_at = NOW() WHERE id = 1");
            $stmt->execute([
                $newValues['email_notifications'],
                $newValues['in_app_notifications'],
                $newValues['browser_notifications'],
                $newValues['notification_sound'],
                $newValues['daily_reports'],
                $newValues['security_alerts'],
                $_SESSION['admin_id'],
            ]);

            logSettingsChange($pdo, $_SESSION['admin_id'], $_SESSION['admin_name'], $oldValues, $newValues);

            $settings = $newValues;
            $successMessage = 'Notification settings saved successfully.';
        } catch (PDOException $e) {
            $errorMessage = 'Database error. Please try again.';
            error_log("Notification settings update error: " . $e->getMessage());
        }
    }
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Notification Settings</h4>
        <p class="text-muted mb-0">Configure how and when notifications are delivered throughout the system.</p>
    </div>
</div>

<?php if (!empty($successMessage)): ?>
    <div class="alert alert-success alert-dismissible fade show animate-fade-in" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($successMessage); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errorMessage)): ?>
    <div class="alert alert-danger alert-dismissible fade show animate-fade-in" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($errorMessage); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST">
    <?php echo csrfField(); ?>

    <div class="row g-4">
        <!-- Email Notifications -->
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="settings-icon bg-primary-subtle rounded p-2">
                                    <i class="fas fa-envelope text-primary fs-5"></i>
                                </div>
                                <h5 class="mb-0">Email Notifications</h5>
                            </div>
                            <p class="text-muted small mb-2">Enable or disable all email notifications sent by the system, including visitor arrival alerts, host notifications, password resets, and approval requests.</p>
                            <span class="badge <?php echo $settings['email_notifications'] === 'enabled' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $settings['email_notifications'] === 'enabled' ? 'Enabled' : 'Disabled'; ?></span>
                        </div>
                        <div class="form-check form-switch ms-3 mt-1">
                            <input type="checkbox" class="form-check-input" id="email_notifications" name="email_notifications" value="enabled" <?php echo $settings['email_notifications'] === 'enabled' ? 'checked' : ''; ?>>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- In-App Notifications -->
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="settings-icon bg-info-subtle rounded p-2">
                                    <i class="fas fa-bell text-info fs-5"></i>
                                </div>
                                <h5 class="mb-0">In-App Notifications</h5>
                            </div>
                            <p class="text-muted small mb-2">Show or hide the notification bell, badge counts, and dropdown inside the dashboard. Audit logging continues regardless.</p>
                            <span class="badge <?php echo $settings['in_app_notifications'] === 'enabled' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $settings['in_app_notifications'] === 'enabled' ? 'Enabled' : 'Disabled'; ?></span>
                        </div>
                        <div class="form-check form-switch ms-3 mt-1">
                            <input type="checkbox" class="form-check-input" id="in_app_notifications" name="in_app_notifications" value="enabled" <?php echo $settings['in_app_notifications'] === 'enabled' ? 'checked' : ''; ?>>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Browser Notifications -->
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="settings-icon bg-warning-subtle rounded p-2">
                                    <i class="fas fa-globe text-warning fs-5"></i>
                                </div>
                                <h5 class="mb-0">Browser Notifications</h5>
                            </div>
                            <p class="text-muted small mb-2">Show push notifications from the browser when new events occur, even when the dashboard tab is in the background. Requires browser permission.</p>
                            <span class="badge <?php echo $settings['browser_notifications'] === 'enabled' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $settings['browser_notifications'] === 'enabled' ? 'Enabled' : 'Disabled'; ?></span>
                        </div>
                        <div class="form-check form-switch ms-3 mt-1">
                            <input type="checkbox" class="form-check-input" id="browser_notifications" name="browser_notifications" value="enabled" <?php echo $settings['browser_notifications'] === 'enabled' ? 'checked' : ''; ?>>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notification Sound -->
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="settings-icon bg-success-subtle rounded p-2">
                                    <i class="fas fa-volume-up text-success fs-5"></i>
                                </div>
                                <h5 class="mb-0">Notification Sound</h5>
                            </div>
                            <p class="text-muted small mb-2">Play a short audible tone whenever a new notification arrives. The sound plays once per notification batch using your browser's audio.</p>
                            <span class="badge <?php echo $settings['notification_sound'] === 'enabled' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $settings['notification_sound'] === 'enabled' ? 'Enabled' : 'Disabled'; ?></span>
                        </div>
                        <div class="form-check form-switch ms-3 mt-1">
                            <input type="checkbox" class="form-check-input" id="notification_sound" name="notification_sound" value="enabled" <?php echo $settings['notification_sound'] === 'enabled' ? 'checked' : ''; ?>>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Report Emails -->
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="settings-icon bg-secondary-subtle rounded p-2">
                                    <i class="fas fa-chart-bar text-secondary fs-5"></i>
                                </div>
                                <h5 class="mb-0">Daily Report Emails</h5>
                            </div>
                            <p class="text-muted small mb-2">Automatically email a visitor summary to administrators. Includes counts for total visitors, check-ins, check-outs, visitors still inside, and most visited department.</p>
                            <div class="mt-2">
                                <select class="form-select form-select-sm" id="daily_reports" name="daily_reports" style="width: auto; display: inline-block;">
                                    <option value="disabled" <?php echo $settings['daily_reports'] === 'disabled' ? 'selected' : ''; ?>>Disabled</option>
                                    <option value="daily" <?php echo $settings['daily_reports'] === 'daily' ? 'selected' : ''; ?>>Daily</option>
                                    <option value="weekly" <?php echo $settings['daily_reports'] === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                                </select>
                                <span class="badge <?php echo $settings['daily_reports'] !== 'disabled' ? 'bg-success' : 'bg-secondary'; ?> ms-2"><?php echo $settings['daily_reports'] !== 'disabled' ? ucfirst($settings['daily_reports']) : 'Disabled'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Security Alerts -->
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="settings-icon bg-danger-subtle rounded p-2">
                                    <i class="fas fa-shield-alt text-danger fs-5"></i>
                                </div>
                                <h5 class="mb-0">Security Alerts</h5>
                            </div>
                            <p class="text-muted small mb-2">Receive notifications for security-related events such as failed login attempts, account lockouts, administrator account creation, password changes, role changes, and settings modifications.</p>
                            <span class="badge <?php echo $settings['security_alerts'] === 'enabled' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $settings['security_alerts'] === 'enabled' ? 'Enabled' : 'Disabled'; ?></span>
                        </div>
                        <div class="form-check form-switch ms-3 mt-1">
                            <input type="checkbox" class="form-check-input" id="security_alerts" name="security_alerts" value="enabled" <?php echo $settings['security_alerts'] === 'enabled' ? 'checked' : ''; ?>>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-save me-2"></i>Save Settings
        </button>
    </div>
</form>

<style>
.settings-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.bg-primary-subtle { background: rgba(13, 110, 253, 0.1); }
.bg-info-subtle { background: rgba(13, 202, 240, 0.1); }
.bg-warning-subtle { background: rgba(255, 193, 7, 0.1); }
.bg-success-subtle { background: rgba(25, 135, 84, 0.1); }
.bg-secondary-subtle { background: rgba(108, 117, 125, 0.1); }
.bg-danger-subtle { background: rgba(220, 53, 69, 0.1); }
.form-switch .form-check-input {
    width: 3em;
    height: 1.5em;
    cursor: pointer;
}
.card { transition: box-shadow 0.2s; }
.card:hover { box-shadow: 0 0.25rem 1rem rgba(0,0,0,0.1) !important; }
</style>

<?php require_once 'includes/footer.php'; ?>
