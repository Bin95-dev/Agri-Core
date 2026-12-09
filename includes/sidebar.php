<?php
// sidebar.php
?>
<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <button class="toggle-sidebar d-none d-lg-block" id="toggleSidebar">
    <i class="bi bi-chevron-left"></i>
  </button>

  <!-- Logo + System Title -->
  <div class="sidebar-header">
    <img src="../assets/images/logo-white.png" alt="logo" class="sidebar-logo">
    <div class="sidebar-title"></div>
  </div>

  <!-- User Info Section -->
  <!-- <div class="user-info">
    <div class="user-avatar">
      <i class="bi bi-person-fill"></i>
    </div>
    <div class="user-details">
      <div class="user-name">John Doe</div>
      <div class="user-role">Administrator</div>
    </div>
    <span class="status-indicator status-online"></span>
  </div> -->

  <!-- Search Bar -->
  <!-- <div class="sidebar-search">
    <div class="search-container">
      <i class="bi bi-search search-icon"></i>
      <input type="text" class="search-input" placeholder="Search...">
    </div>
  </div> -->

  <!-- Navigation -->
  <div class="sidebar-nav">
    <?php if ($role === 'admin' || $role === 'user'): ?>
      <div class="nav-item">
        <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
          <span class="nav-icon"><i class="bi bi-speedometer2"></i></span>
          <span class="nav-text">Dashboard</span>
          <span class="nav-link-tooltip">Dashboard</span>
        </a>
      </div>
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
      <!-- Documents Submenu -->
      <div class="nav-item">
        <a class="nav-link" data-bs-toggle="collapse" href="#docsMenu" role="button" aria-expanded="false" aria-controls="docsMenu">
          <span class="nav-icon"><i class="bi bi-folder"></i></span>
          <span class="nav-text">Documents</span>
          <span class="toggle-icon ms-auto"><i class="bi bi-chevron-down"></i></span>
          <span class="nav-link-tooltip">Documents</span>
        </a>
        <div class="submenu collapse <?php echo in_array(basename($_SERVER['PHP_SELF']), ['documents.php', 'upload_document.php']) ? 'show' : ''; ?>" id="docsMenu">
          <a href="documents.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'documents.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><i class="bi bi-file-earmark-text"></i></span>
            <span class="nav-text">Document List</span>
            <span class="nav-link-tooltip">Document List</span>
          </a>
          <a href="upload_document.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'upload_document.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><i class="bi bi-upload"></i></span>
            <span class="nav-text">Upload Document</span>
            <span class="nav-link-tooltip">Upload Document</span>
          </a>
        </div>
      </div>

      <!-- FCA Submenu -->
      <div class="nav-item">
        <a class="nav-link" data-bs-toggle="collapse" href="#fcaMenu" role="button" aria-expanded="false" aria-controls="fcaMenu">
          <span class="nav-icon"><i class="bi bi-diagram-3"></i></span>
          <span class="nav-text">FCA Management</span>
          <span class="toggle-icon ms-auto"><i class="bi bi-chevron-down"></i></span>
          <span class="nav-link-tooltip">FCA Management</span>
        </a>
        <div class="submenu collapse <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_cooperative.php', 'cooperatives.php', 'register.php']) ? 'show' : ''; ?>" id="fcaMenu">
          <a href="add_cooperative.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'add_cooperative.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><i class="bi bi-plus-circle"></i></span>
            <span class="nav-text">Add FCA</span>
            <span class="nav-link-tooltip">Add FCA</span>
          </a>
          <a href="cooperatives.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cooperatives.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><i class="bi bi-people"></i></span>
            <span class="nav-text">FCA List</span>
            <span class="nav-link-tooltip">FCA List</span>
          </a>
          <a href="register.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><i class="bi bi-person-plus"></i></span>
            <span class="nav-text">Create Account</span>
            <span class="nav-link-tooltip">Create Account</span>
          </a>
        </div>
      </div>

      <div class="nav-item">
        <a href="farmers.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'farmers.php' ? 'active' : ''; ?>">
          <span class="nav-icon"><i class="bi bi-search"></i></span>
          <span class="nav-text">Search farmers and fishers</span>
          <span class="nav-link-tooltip">Search farmers and fishers</span>
        </a>
      </div>

      <div class="nav-item">
        <a href="ar.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'ar.php' ? 'active' : ''; ?>">
          <span class="nav-icon"><i class="bi bi-clipboard-data"></i></span>
          <span class="nav-text">Acknowledgement Receipt</span>
          <span class="nav-link-tooltip">Acknowledgement Receipt</span>
        </a>
      </div>

      <div class="nav-item">
        <a href="distribution.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'distribution.php' ? 'active' : ''; ?>">
          <span class="nav-icon"><i class="bi bi-distribute-vertical"></i></span>
          <span class="nav-text">Distribution</span>
          <span class="nav-link-tooltip">Distribution</span>
        </a>
      </div>

      <!-- Intervention Monitoring System -->
      <div class="nav-item">
        <a class="nav-link" data-bs-toggle="collapse" href="#imMenu" role="button" aria-expanded="false" aria-controls="imMenu">
          <span class="nav-icon"><i class="bi bi-hdd-network-fill"></i></span>
          <span class="nav-text">Intervention Monitoring</span>
          <span class="toggle-icon ms-auto"><i class="bi bi-chevron-down"></i></span>
          <span class="nav-link-tooltip">Intervention Monitoring</span>
        </a>
        <div class="submenu collapse" id="imMenu">
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-flower3"></i></span>
            <span class="nav-text">Rice</span>
            <span class="nav-link-tooltip">Rice</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-flower2"></i></span>
            <span class="nav-text">Corn/Cassava</span>
            <span class="nav-link-tooltip">Corn/Cassava</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-flower1"></i></span>
            <span class="nav-text">HVCDP</span>
            <span class="nav-link-tooltip">HVCDP</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-feather"></i></span>
            <span class="nav-text">Livestock</span>
            <span class="nav-link-tooltip">Livestock</span>
          </a>
        </div>
      </div>

      <!-- Stock Management -->
      <div class="nav-item">
        <a class="nav-link" data-bs-toggle="collapse" href="#stMenu" role="button" aria-expanded="false" aria-controls="stMenu">
          <span class="nav-icon"><i class="bi bi-building-fill"></i></span>
          <span class="nav-text">Stock</span>
          <span class="toggle-icon ms-auto"><i class="bi bi-chevron-down"></i></span>
          <span class="nav-link-tooltip">Stock</span>
        </a>
        <div class="submenu collapse" id="stMenu">
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-flower3"></i></span>
            <span class="nav-text">Agricultural inputs</span>
            <span class="nav-link-tooltip">Agricultural inputs</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-card-checklist"></i></span>
            <span class="nav-text">List of Distributed</span>
            <span class="nav-link-tooltip">List of Distributed</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-hdd-stack-fill"></i></span>
            <span class="nav-text">Stock Management</span>
            <span class="nav-link-tooltip">Stock Management</span>
          </a>
        </div>
      </div>

      <!-- Libraries Submenu -->
      <div class="nav-item">
        <a class="nav-link" data-bs-toggle="collapse" href="#libMenu" role="button" aria-expanded="false" aria-controls="libMenu">
          <span class="nav-icon"><i class="bi bi-database-fill-gear"></i></span>
          <span class="nav-text">Libraries</span>
          <span class="toggle-icon ms-auto"><i class="bi bi-chevron-down"></i></span>
          <span class="nav-link-tooltip">Libraries</span>
        </a>
        <div class="submenu collapse" id="libMenu">
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-cash"></i></span>
            <span class="nav-text">Source of Fund</span>
            <span class="nav-link-tooltip">Source of Fund</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-app-indicator"></i></span>
            <span class="nav-text">Indicator</span>
            <span class="nav-link-tooltip">Indicator</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-cassette-fill"></i></span>
            <span class="nav-text">Program</span>
            <span class="nav-link-tooltip">Program</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-diagram-2"></i></span>
            <span class="nav-text">Item</span>
            <span class="nav-link-tooltip">Item</span>
          </a>
          <a href="" class="nav-link">
            <span class="nav-icon"><i class="bi bi-geo-alt"></i></span>
            <span class="nav-text">PSGC</span>
            <span class="nav-link-tooltip">PSGC</span>
          </a>
        </div>
      </div>

      <div class="nav-item">
        <a href="user_management.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'user_management.php' ? 'active' : ''; ?>">
          <span class="nav-icon"><i class="bi bi-people"></i></span>
          <span class="nav-text">User Management</span>
          <span class="nav-link-tooltip">User Management</span>
        </a>
      </div>
    <?php endif; ?>

    <div class="nav-item">
      <a href="logout.php" class="nav-link">
        <span class="nav-icon"><i class="bi bi-box-arrow-right"></i></span>
        <span class="nav-text">Logout</span>
        <span class="nav-link-tooltip">Logout</span>
      </a>
    </div>
  </div>

  <!-- Sidebar Footer -->
  <div class="sidebar-footer">
    <button id="darkModeToggle" class="btn btn-sm btn-outline-light w-100 mb-2">
      <i class="bi bi-moon"></i> <span class="sidebar-text">Dark Mode</span>
    </button>
    <small class="d-block">&copy; 2023 MAFAR</small>
    <small class="text-light-50">v1.0.0</small>
  </div>
</div>