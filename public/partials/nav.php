<?php $active = $active ?? ''; ?>
<nav class="brandbar" style="background-color: #0e3f75;">
  <div class="nav-wrapper container" style="display: flex; align-items: center; justify-content: space-between;">
    <a href="dashboard.php" class="brand-logo" style="display: flex; align-items: center;">
      <img src="../FESTECH-LOGO.png" alt="FESTECH" style="height: 40px; padding-right: 12px;">
    </a>
    <ul class="right" style="display: flex; gap: 20px; list-style: none; margin: 0;">
  <li class="<?= $active==='projects' ? 'active' : '' ?>">
    <a href="projects_list.php" style="color: white; text-decoration: none;">Projects</a>
  </li>
  <li class="<?= $active==='new' ? 'active' : '' ?>">
    <a href="projects_new.php" style="color: white; text-decoration: none;">New</a>
  </li>

  <?php if (current_user()['role'] === 'ADMIN'): ?>
    <li class="<?= $active==='admin' ? 'active' : '' ?>">
      <a href="admin.php" style="color: white; text-decoration: none;">Admin</a>
    </li>
  <?php endif; ?>

  <li>
    <a href="logout.php" style="color: white; text-decoration: none;">Logout</a>
  </li>
</ul>
<?php if (current_user()['role'] === 'ADMIN'): ?>
  <li class="<?= $active==='admin' ? 'active' : '' ?>">
    <a href="admin.php" style="color: white; text-decoration: none;">Admin</a>
  </li>
<?php endif; ?>
  </div>
</nav>


