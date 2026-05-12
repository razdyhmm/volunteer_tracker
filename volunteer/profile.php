<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$pageTitle = 'My Profile';
$msg = $_GET['msg'] ?? '';
$user = getCurrentUser();
$conn = getConnection();

// Get user account record
$acct = $conn->query("SELECT * FROM users WHERE id = " . $user['id'])->fetch_assoc();

// Get volunteer record
$vol = $conn->query("SELECT * FROM volunteers WHERE email = '" . $conn->real_escape_string($acct['email']) . "' LIMIT 1")->fetch_assoc();
$vol_id = $vol['volunteer_id'] ?? 0;

$conn->close();
include '../includes/volunteer_sidebar.php';
?>

<?php if ($msg === 'updated'):  echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Profile updated successfully!</div>'; endif; ?>
<?php if ($msg === 'pw_ok'):    echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Password changed successfully!</div>'; endif; ?>
<?php if ($msg === 'pw_error'): echo '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Current password is incorrect.</div>'; endif; ?>
<?php if ($msg === 'pw_match'): echo '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> New passwords do not match.</div>'; endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start;">

    <!-- LEFT: Profile Info -->
    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Avatar card -->
        <div class="card" style="text-align:center;padding:32px 24px;">
            <div style="width:80px;height:80px;background:var(--red);border-radius:50%;
                        display:flex;align-items:center;justify-content:center;
                        margin:0 auto 16px;font-size:32px;color:white;font-weight:700;
                        box-shadow:0 4px 16px rgba(200,16,46,0.3);">
                <?= strtoupper(substr($vol['first_name'], 0, 1)) ?>
            </div>
            <h2 style="font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gray-800);">
                <?= htmlspecialchars($vol['first_name'] . ' ' . $vol['last_name']) ?>
            </h2>
            <p class="text-muted" style="margin-top:4px;"><?= htmlspecialchars($vol['email']) ?></p>
            <span class="badge badge-volunteer" style="margin-top:10px;display:inline-flex;">
                <i class="fas fa-user" style="margin-right:5px;"></i> Volunteer
            </span>
            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--gray-200);
                        font-size:12px;color:var(--gray-500);">
                <i class="fas fa-calendar"></i>
                Member since <?= date('F d, Y', strtotime($vol['date_registered'])) ?>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-lock" style="color:var(--red);margin-right:7px;"></i>Change Password</span>
            </div>
            <div style="padding:20px 22px;">
                <form method="POST" action="../actions/profile_action.php">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="user_id" value="<?= $acct['id'] ?>">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required placeholder="••••••••" minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="••••••••" minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                        <i class="fas fa-key"></i> Update Password
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- RIGHT: Edit Info -->
    <div>
        <div class="card">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-user-pen" style="color:var(--red);margin-right:7px;"></i>Personal Information</span>
            </div>
            <div style="padding:20px 22px;">
                <form method="POST" action="../actions/profile_action.php">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="volunteer_id" value="<?= $vol_id ?>">
                    <input type="hidden" name="user_id" value="<?= $acct['id'] ?>">

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" required
                                   value="<?= htmlspecialchars($vol['first_name']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required
                                   value="<?= htmlspecialchars($vol['last_name']) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= htmlspecialchars($vol['email']) ?>">
                        <p style="font-size:11px;color:var(--gray-500);margin-top:5px;">
                            This is also your login email.
                        </p>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($vol['phone'] ?? '') ?>"
                               placeholder="09XXXXXXXXX">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Display Name</label>
                        <input type="text" name="display_name" class="form-control"
                               value="<?= htmlspecialchars($acct['name']) ?>">
                        <p style="font-size:11px;color:var(--gray-500);margin-top:5px;">
                            This is the name shown in the system.
                        </p>
                    </div>

                    <!-- Read-only info -->
                    <div style="background:var(--gray-100);border-radius:10px;padding:14px 16px;margin-bottom:18px;">
                        <p style="font-size:12px;font-weight:500;color:var(--gray-700);margin-bottom:8px;">
                            Account Info
                        </p>
                        <div style="display:flex;flex-direction:column;gap:6px;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;">
                                <span style="color:var(--gray-500);">Role</span>
                                <span class="badge badge-volunteer">Volunteer</span>
                            </div>
                            <div style="display:flex;justify-content:space-between;font-size:12px;">
                                <span style="color:var(--gray-500);">Registered</span>
                                <span style="color:var(--gray-700);"><?= date('M d, Y', strtotime($vol['date_registered'])) ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between;font-size:12px;">
                                <span style="color:var(--gray-500);">Account Created</span>
                                <span style="color:var(--gray-700);"><?= date('M d, Y', strtotime($acct['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                        <i class="fas fa-check"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<style>
.badge-volunteer { background: #EDE9FE; color: #5B21B6; }
</style>

<?php include '../includes/footer.php'; ?>