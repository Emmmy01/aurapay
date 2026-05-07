<?php // partials/foot.php ?>
  </main><!-- end main-content -->
</div><!-- end app-shell -->

<!-- Mobile Bottom Nav -->
<nav class="mobile-nav">
  <div class="mobile-nav-items">
    <a href="dashboard.php" class="mobile-nav-item <?= ($activePage==='dashboard') ? 'active' : '' ?>">
      <span class="nav-icon">⊞</span>Home
    </a>
    <a href="pay.php" class="mobile-nav-item <?= ($activePage==='pay') ? 'active' : '' ?>">
      <span class="nav-icon">↗</span>Pay
    </a>
    <a href="split.php" class="mobile-nav-item <?= ($activePage==='split') ? 'active' : '' ?>">
      <span class="nav-icon">⇌</span>Split
    </a>
    <a href="requests.php" class="mobile-nav-item <?= ($activePage==='requests') ? 'active' : '' ?>">
      <span class="nav-icon">🔔</span>Requests
    </a>
    <a href="profile.php" class="mobile-nav-item <?= ($activePage==='vendor') ? 'active' : '' ?>">
      <span class="nav-icon">👤</span>profile
    </a>
      
   
  </div>
</nav>

<script src="assets/app.js"></script>
</body>
</html>