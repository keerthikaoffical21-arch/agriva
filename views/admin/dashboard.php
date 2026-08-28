<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Admin Header Banner -->
  <div class="card" style="background: linear-gradient(135deg, #091511 0%, #0e5b42 100%); color: #ffffff; padding: 2.5rem; margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
    <div>
      <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #fbbf24; margin-bottom: 0.75rem;">
        SUPER ADMINISTRATOR COMMAND CENTER
      </span>
      <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem;">
        AGRIVA Executive Dashboard 🌾
      </h1>
      <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.95rem;">
        Platform Oversight • System Health • Financial Audit • Role Permissions
      </p>
    </div>
    <div style="display: flex; gap: 1rem;">
      <a href="/catalog" class="btn btn-outline" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.5);">Storefront</a>
      <button type="button" class="btn btn-accent" onclick="AgrivaApp.showToast('info', 'Database Backup', 'Full MySQL database dump generated.')">
        <i class="fa-solid fa-database"></i> Backup DB
      </button>
    </div>
  </div>

  <!-- Key Metrics Row -->
  <div class="grid grid-cols-3" style="margin-bottom: 2.5rem;">
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Gross Merchandise Value (GMV)</span>
        <span class="metric-value">₹<?= number_format($metrics['gmv'], 2) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #ecfdf5; color: var(--color-sprout-dark);">
        <i class="fa-solid fa-chart-line"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Platform Net Commission</span>
        <span class="metric-value">₹<?= number_format($metrics['platform_revenue'], 2) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #fef3c7; color: #b45309;">
        <i class="fa-solid fa-coins"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Total Orders</span>
        <span class="metric-value"><?= $metrics['orders_count'] ?></span>
      </div>
      <div class="metric-icon-wrap">
        <i class="fa-solid fa-box-open"></i>
      </div>
    </div>
  </div>

  <!-- Secondary Metrics Row -->
  <div class="grid grid-cols-3" style="margin-bottom: 3rem;">
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Partner Farmers</span>
        <span class="metric-value"><?= $metrics['farmers_count'] ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #ecfdf5; color: var(--color-primary);">
        <i class="fa-solid fa-tractor"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Delivery Partners</span>
        <span class="metric-value"><?= $metrics['partners_count'] ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #e0f2fe; color: #0284c7;">
        <i class="fa-solid fa-motorcycle"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Active Customers</span>
        <span class="metric-value"><?= $metrics['customers_count'] ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #f3e8ff; color: #7e22ce;">
        <i class="fa-solid fa-users"></i>
      </div>
    </div>
  </div>

  <!-- Tab Modules for Admin Controls -->
  <div class="grid grid-cols-2" style="gap: 2.5rem; margin-bottom: 3rem;">
    <!-- 1. System Platform Settings -->
    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-sliders" style="color: var(--color-primary);"></i>
        Platform Business Parameters
      </h3>

      <div style="display: flex; flex-direction: column; gap: 1rem;">
        <?php foreach ($settings as $set): ?>
          <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
            <div>
              <div style="font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($set['setting_key']) ?></div>
              <div style="font-size: 0.78rem; color: var(--color-text-muted);"><?= htmlspecialchars($set['description']) ?></div>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center;">
              <input type="text" id="setting-<?= htmlspecialchars($set['setting_key']) ?>" class="form-control" style="width: 140px; padding: 0.35rem 0.6rem; font-weight: 700;" value="<?= htmlspecialchars($set['setting_value']) ?>">
              <button class="btn btn-outline btn-sm" onclick="saveSetting('<?= htmlspecialchars($set['setting_key']) ?>')">Save</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- 2. User & Role Management -->
    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-users-gear" style="color: var(--color-accent);"></i>
        User Registry & Roles (<?= count($users) ?> Accounts)
      </h3>

      <div style="max-height: 420px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.75rem;">
        <?php foreach ($users as $u): ?>
          <div style="display: flex; justify-content: space-between; align-items: center; background: var(--color-surface-subtle); padding: 0.75rem 1rem; border-radius: var(--radius-md);">
            <div>
              <div style="font-weight: 700; font-size: 0.92rem;"><?= htmlspecialchars($u['full_name']) ?></div>
              <div style="font-size: 0.78rem; color: var(--color-text-muted);">
                <?= htmlspecialchars($u['email']) ?> • <span style="font-weight: 600; color: var(--color-primary);"><?= strtoupper($u['role_name']) ?></span>
              </div>
            </div>
            <div>
              <select class="form-control" style="width: auto; padding: 0.25rem 0.5rem; font-size: 0.8rem;" onchange="updateUserStatus(<?= $u['id'] ?>, this.value)">
                <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                <option value="pending_approval" <?= $u['status'] === 'pending_approval' ? 'selected' : '' ?>>Pending</option>
              </select>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- 3. System Audit Logs Section -->
  <div class="card">
    <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.6rem;">
      <i class="fa-solid fa-shield-halved" style="color: var(--color-success);"></i>
      Security & Financial Audit Trail
    </h3>

    <div class="data-table-wrap" style="max-height: 380px; overflow-y: auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Timestamp</th>
            <th>Action</th>
            <th>Entity</th>
            <th>User / Agent</th>
            <th>IP Address</th>
            <th>Audit Metadata</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($auditLogs as $log): ?>
            <tr>
              <td style="font-size: 0.8rem; color: var(--color-text-muted);"><?= date('d M Y, H:i:s', strtotime($log['created_at'])) ?></td>
              <td><span class="badge badge-primary"><?= htmlspecialchars($log['action_type']) ?></span></td>
              <td><?= htmlspecialchars($log['entity_name']) ?> #<?= $log['entity_id'] ?></td>
              <td>
                <strong><?= htmlspecialchars($log['user_name'] ?? 'System') ?></strong><br>
                <span style="font-size: 0.72rem; color: var(--color-text-muted);"><?= htmlspecialchars($log['user_email'] ?? '') ?></span>
              </td>
              <td style="font-family: monospace; font-size: 0.8rem;"><?= htmlspecialchars($log['ip_address']) ?></td>
              <td style="font-size: 0.78rem; font-family: monospace; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                <?= htmlspecialchars($log['details_json']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
async function saveSetting(key) {
  const val = document.getElementById(`setting-${key}`).value;
  try {
    const res = await fetch('/api/admin/setting', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `setting_key=${encodeURIComponent(key)}&setting_value=${encodeURIComponent(val)}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Setting Saved', data.message);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}

async function updateUserStatus(userId, status) {
  try {
    const res = await fetch('/api/admin/user-status', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `user_id=${userId}&status=${status}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Status Updated', data.message);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
