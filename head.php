<?php
// partials/head.php — shared <head> + sidebar
// Usage: include 'partials/head.php'; with $pageTitle and $activePage set
if (!defined('IN_APP')) { header('Location: ../index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Aura Campus') ?> — Aura Campus</title>
  <link rel="stylesheet" href="style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✦</text></svg>">
</head>
<body>
<div id="toast-container"></div>

<div class="app-shell">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo">
      <div class="logo-icon">✦</div>
      <div class="logo-text">Aura <span>Campus</span></div>
    </div>

    <div class="nav-section">
      <div class="nav-label">Main</div>
      <a href="dashboard.php" class="nav-link <?= ($activePage==='dashboard') ? 'active' : '' ?>">
        <span class="nav-icon">⊞</span> Dashboard
      </a>
      <a href="pay.php" class="nav-link <?= ($activePage==='pay') ? 'active' : '' ?>">
        <span class="nav-icon">↗</span> Pay Vendor
      </a>
      <a href="split.php" class="nav-link <?= ($activePage==='split') ? 'active' : '' ?>">
        <span class="nav-icon">⇌</span> Split Bill
      </a>
      <a href="requests.php" class="nav-link <?= ($activePage==='requests') ? 'active' : '' ?>">
        <span class="nav-icon">🔔</span> Requests
        <?php
        $db = getDB();
        $pending = $db->prepare('SELECT COUNT(*) FROM payment_requests WHERE to_user_id = ? AND status = "pending"');
        $pending->execute([$user['id']]);
        $cnt = $pending->fetchColumn();
        if ($cnt > 0) echo '<span class="nav-badge">' . $cnt . '</span>';
        ?>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-label">Business</div>
      <a href="vendor.php" class="nav-link <?= ($activePage==='vendor') ? 'active' : '' ?>">
        <span class="nav-icon">🏪</span> Vendor Mode
      </a>
      <a href="history.php" class="nav-link <?= ($activePage==='history') ? 'active' : '' ?>">
        <span class="nav-icon">📋</span> History
      </a>
    </div>

    <div class="sidebar-footer">
      <div class="user-chip">
        <div class="avatar" style="background: <?= htmlspecialchars($user['avatar_color']) ?>">
          <?= strtoupper(substr($user['full_name'], 0, 1)) . strtoupper(substr(strrchr($user['full_name'], ' ') ?: '_', 1, 1)) ?>
        </div>
        <div class="user-chip-info">
          <div class="user-chip-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></div>
          <div class="user-chip-role"><?= $user['matric_number'] ?? ucfirst($user['role']) ?></div>
        </div>
        <a href="logout.php" style="color:var(--text3); font-size:1.1rem; text-decoration:none;" title="Logout">⎋</a>
      </div>
    </div>
  </aside>

  <!-- Main -->
  <main class="main-content">