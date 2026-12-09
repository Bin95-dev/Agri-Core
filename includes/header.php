<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

// Session variables with defaults
$role = $_SESSION['role'] ?? 'user';
$username = $_SESSION['username'] ?? 'User';
$firstName = $_SESSION['first_name'] ?? 'Unknown';
$lastName = $_SESSION['last_name'] ?? 'User';

// Current page for active-link detection (without .php extension)
$current_page = str_replace('.php', '', basename($_SERVER['PHP_SELF']));
$script_dir = basename(dirname($_SERVER['PHP_SELF']));
if ($current_page === 'index') {
  // source/ and program/ are folders with their own index.php
  $current_page = in_array($script_dir, ['source', 'program'], true) ? $script_dir : 'dashboard';
}

// Page title for the tab and breadcrumb (pages can set $pageTitle before including this file)
$headerTitle = $pageTitle ?? ucwords(str_replace('_', ' ', $current_page));
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
$roleLabel = str_replace('_', ' ', ucfirst($role));

// Render one sidebar link
$navLink = function ($href, $icon, $label, $pages = []) use ($current_page) {
  $active = in_array($current_page, (array) $pages, true) ? ' active' : '';
  echo '<a href="' . htmlspecialchars($href) . '" class="nav-link' . $active . '" data-label="' . htmlspecialchars($label) . '">'
    . '<span class="nav-icon"><i class="bi ' . $icon . '"></i></span>'
    . '<span class="nav-text">' . htmlspecialchars($label) . '</span></a>';
};

// Render a collapsible group; it opens by itself when one of its pages is active
$navGroup = function ($id, $icon, $label, array $children) use ($current_page, $navLink) {
  $open = false;
  foreach ($children as $c) {
    if (in_array($current_page, (array) ($c[3] ?? []), true)) {
      $open = true;
    }
  }
  echo '<div class="nav-item">';
  echo '<a class="nav-link nav-group' . ($open ? ' has-active' : '') . '" data-bs-toggle="collapse" href="#' . $id . '" role="button" '
    . 'aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="' . $id . '" data-label="' . htmlspecialchars($label) . '">'
    . '<span class="nav-icon"><i class="bi ' . $icon . '"></i></span>'
    . '<span class="nav-text">' . htmlspecialchars($label) . '</span>'
    . '<span class="toggle-icon"><i class="bi bi-chevron-down"></i></span></a>';
  echo '<div class="submenu collapse' . ($open ? ' show' : '') . '" id="' . $id . '">';
  foreach ($children as $c) {
    $navLink($c[0], $c[1], $c[2], $c[3] ?? []);
  }
  echo '</div></div>';
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($headerTitle) ?> | Agri-DBMS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --sb-bg: #06732a;
      --sb-bg-hover: rgba(255, 255, 255, .08);
      --sb-bg-active: rgba(255, 255, 255, .14);
      --sb-text: rgba(255, 255, 255, .78);
      --sb-text-strong: #ffffff;
      --sb-border: rgba(255, 255, 255, .1);
      --sb-accent: #7bd3a8;
      --sb-width: 268px;
      --sb-width-collapsed: 72px;
      --page-bg: #f4f6f8;
      --surface: #ffffff;
      --border: #e3e8ee;
      --text: #1a2433;
      --muted: #6b7788;
      --primary: #088e2d;
      --danger: #c8372d;
      --speed: .22s;
    }

    * {
      box-sizing: border-box;
    }

    body {
      display: flex;
      min-height: 100vh;
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
      background: var(--page-bg);
      color: var(--text);
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }

    /* ---------- Sidebar ---------- */
    .sidebar {
      position: fixed;
      inset: 0 auto 0 0;
      width: var(--sb-width);
      background: var(--sb-bg);
      color: var(--sb-text-strong);
      display: flex;
      flex-direction: column;
      z-index: 1040;
      transition: width var(--speed) ease, transform var(--speed) ease;
      overflow: hidden;
    }

    .sidebar-header {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      min-height: 76px;
      padding: 16px;
      border-bottom: 1px solid var(--sb-border);
    }

    .sidebar-logo {
      display: block;
      max-width: 150px;
      max-height: 44px;
      width: auto;
      height: auto;
      object-fit: contain;
    }

    .brand-mark {
      display: none;
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: rgba(255, 255, 255, .14);
      color: #fff;
      font-weight: 700;
      font-size: .95rem;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .user-info {
      display: flex;
      align-items: center;
      gap: 12px;
      margin: 14px 12px 6px;
      padding: 10px 12px;
      border-radius: 12px;
      background: var(--sb-bg-hover);
    }

    .user-avatar {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      background: rgba(255, 255, 255, .18);
      display: grid;
      place-items: center;
      font-weight: 600;
      font-size: .85rem;
      flex-shrink: 0;
    }

    .user-details {
      min-width: 0;
      flex: 1;
    }

    .user-name {
      font-weight: 600;
      font-size: .9rem;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .user-role {
      font-size: .76rem;
      color: var(--sb-text);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .status-indicator {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--sb-accent);
      box-shadow: 0 0 0 3px rgba(123, 211, 168, .25);
      flex-shrink: 0;
    }

    .sidebar-nav {
      flex: 1;
      padding: 10px 12px;
      overflow-y: auto;
      overflow-x: hidden;
    }

    .nav-item {
      margin-bottom: 2px;
    }

    .nav-link {
      position: relative;
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 12px;
      border-radius: 10px;
      color: var(--sb-text);
      font-size: .9rem;
      font-weight: 500;
      text-decoration: none;
      transition: background var(--speed), color var(--speed);
    }

    .nav-link:hover {
      background: var(--sb-bg-hover);
      color: var(--sb-text-strong);
    }

    .nav-link.active {
      background: var(--sb-bg-active);
      color: var(--sb-text-strong);
      font-weight: 600;
    }

    .nav-link.active::before {
      content: "";
      position: absolute;
      left: -12px;
      top: 8px;
      bottom: 8px;
      width: 3px;
      border-radius: 0 3px 3px 0;
      background: var(--sb-accent);
    }

    .nav-group.has-active {
      color: var(--sb-text-strong);
    }

    .nav-link:focus-visible,
    .menu-btn:focus-visible {
      outline: 2px solid var(--sb-accent);
      outline-offset: 2px;
    }

    .nav-icon {
      width: 22px;
      display: grid;
      place-items: center;
      font-size: 1.05rem;
      flex-shrink: 0;
    }

    .nav-text {
      flex: 1;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .toggle-icon {
      font-size: .72rem;
      transition: transform var(--speed);
    }

    .nav-group[aria-expanded="true"] .toggle-icon {
      transform: rotate(180deg);
    }

    .submenu {
      margin: 2px 0 4px 22px;
      padding-left: 10px;
      border-left: 1px solid var(--sb-border);
    }

    .submenu .nav-link {
      padding: 8px 10px;
      font-size: .86rem;
      gap: 10px;
    }

    .submenu .nav-link.active::before {
      left: -11px;
      top: 6px;
      bottom: 6px;
    }

    .nav-link.logout:hover {
      background: rgba(200, 55, 45, .25);
    }

    .sidebar-footer {
      padding: 12px;
      border-top: 1px solid var(--sb-border);
      font-size: .76rem;
      color: var(--sb-text);
      text-align: center;
    }

    .sidebar-footer .btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      border-radius: 8px;
      font-size: .82rem;
      margin-bottom: 8px;
    }

    .sidebar::-webkit-scrollbar,
    .sidebar-nav::-webkit-scrollbar {
      width: 6px;
    }

    .sidebar-nav::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .18);
      border-radius: 3px;
    }

    /* Collapsed (desktop) */
    body.sb-collapsed .sidebar {
      width: var(--sb-width-collapsed);
    }

    body.sb-collapsed .content {
      margin-left: var(--sb-width-collapsed);
    }

    body.sb-collapsed .nav-text,
    body.sb-collapsed .toggle-icon,
    body.sb-collapsed .user-details,
    body.sb-collapsed .status-indicator,
    body.sb-collapsed .sidebar-text,
    body.sb-collapsed .sidebar-footer small,
    body.sb-collapsed .sidebar-logo,
    body.sb-collapsed .submenu {
      display: none;
    }

    body.sb-collapsed .brand-mark {
      display: flex;
    }

    body.sb-collapsed .nav-link {
      justify-content: center;
      padding: 11px 0;
    }

    body.sb-collapsed .nav-link.active::before {
      left: -12px;
    }

    body.sb-collapsed .user-info {
      justify-content: center;
      padding: 8px 0;
      background: transparent;
    }

    /* Tooltip for the collapsed rail */
    .nav-tip {
      position: fixed;
      transform: translateY(-50%);
      background: #1a2433;
      color: #fff;
      padding: 6px 10px;
      border-radius: 6px;
      font-size: .8rem;
      white-space: nowrap;
      z-index: 2000;
      pointer-events: none;
      opacity: 0;
      transition: opacity .12s;
    }

    .nav-tip.show {
      opacity: 1;
    }

    /* ---------- Content ---------- */
    .content {
      flex: 1;
      min-width: 0;
      margin-left: var(--sb-width);
      min-height: 100vh;
      transition: margin-left var(--speed) ease;
    }

    .topbar {
      position: sticky;
      top: 0;
      z-index: 1030;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      height: 60px;
      padding: 0 20px;
      background: rgba(255, 255, 255, .92);
      backdrop-filter: blur(8px);
      border-bottom: 1px solid var(--border);
    }

    .topbar-left,
    .topbar-right {
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 0;
    }

    .menu-btn {
      width: 38px;
      height: 38px;
      display: grid;
      place-items: center;
      border: 1px solid var(--border);
      border-radius: 10px;
      background: #fff;
      color: var(--text);
      font-size: 1.15rem;
      cursor: pointer;
    }

    .menu-btn:hover {
      background: #f4f6f8;
    }

    .crumbs {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: .9rem;
      color: var(--muted);
      white-space: nowrap;
      overflow: hidden;
    }

    .crumbs strong {
      color: var(--text);
      font-weight: 600;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .topbar-chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border: 1px solid var(--border);
      border-radius: 999px;
      background: #fff;
      font-size: .8rem;
      color: var(--text);
      white-space: nowrap;
    }

    .topbar-chip i {
      color: var(--primary);
    }

    .main-content {
      padding: 12px 16px;
    }

    .sb-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(16, 24, 40, .5);
      z-index: 1035;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 992px) {
      .sidebar {
        transform: translateX(-100%);
        width: var(--sb-width);
      }

      body.sb-open .sidebar {
        transform: translateX(0);
        box-shadow: 0 0 40px rgba(0, 0, 0, .3);
      }

      body.sb-open .sb-overlay {
        display: block;
      }

      .content,
      body.sb-collapsed .content {
        margin-left: 0;
      }

      .topbar {
        padding: 0 14px;
      }

      .topbar-chip.hide-sm {
        display: none;
      }
    }

    /* ---------- Dark mode ---------- */
    body.dark-mode {
      --page-bg: #121615;
      --surface: #1b211f;
      --border: #2a3330;
      --text: #e6ece9;
      --muted: #94a19b;
      background: var(--page-bg);
      color: var(--text);
    }

    body.dark-mode .content {
      background: var(--page-bg);
    }

    body.dark-mode .sidebar {
      background: #0a2a20;
    }

    body.dark-mode .topbar {
      background: rgba(27, 33, 31, .92);
    }

    body.dark-mode .menu-btn,
    body.dark-mode .topbar-chip {
      background: var(--surface);
      color: var(--text);
    }

    @media (prefers-reduced-motion: reduce) {
      * {
        transition: none !important;
      }
    }
  </style>
</head>

<body>
  <script>
    // Apply saved layout and theme before first paint to avoid a flash
    try {
      if (localStorage.getItem('sidebarCollapsed') === '1' && window.innerWidth > 992) document.body.classList.add('sb-collapsed');
      if (localStorage.getItem('darkMode') === 'enabled') document.body.classList.add('dark-mode');
    } catch (e) { }
  </script>

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-header">
      <img src="<?php echo rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/../assets/images/logo-white.png'; ?>" alt="Logo"
        class="sidebar-logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
      <div class="brand-mark" aria-hidden="true">AG</div>
    </div>

    <div class="user-info">
      <div class="user-avatar"><?= htmlspecialchars($initials ?: 'U') ?></div>
      <div class="user-details">
        <div class="user-name"><?= htmlspecialchars($firstName . ' ' . $lastName) ?></div>
        <div class="user-role"><?= htmlspecialchars($roleLabel) ?></div>
      </div>
      <span class="status-indicator" title="Signed in"></span>
    </div>

    <nav class="sidebar-nav">
      <?php if ($role === 'admin' || $role === 'user'): ?>
        <div class="nav-item">
          <?php $navLink('dashboard', 'bi-speedometer2', 'Dashboard', ['dashboard', 'home']); ?>
        </div>
      <?php endif; ?>

      <?php if ($role === 'admin' || $role === 'FCA_Admin'): ?>
        <?php $navGroup('docsMenu', 'bi-folder', 'Documents', [
          ['documents', 'bi-file-earmark-text', 'Document List', ['documents']],
          ['submit_document', 'bi-upload', 'Submit Document', ['submit_document']],
        ]); ?>
      <?php endif; ?>

      <?php if ($role === 'admin' || $role === 'FCA_Admin' || $role === 'FCA_User'): ?>
        <?php $navGroup('fcaMenu', 'bi-diagram-3', 'FCA Management', [
          ['add_cooperative', 'bi-plus-circle', 'Add FCA', ['add_cooperative']],
          ['cooperatives', 'bi-people', 'FCA List', ['cooperatives']],
        ]); ?>
      <?php endif; ?>

      <?php if ($role === 'admin' || $role === 'Agri'): ?>
        <div class="nav-item">
          <?php $navLink('farmers', 'bi-search', 'Search farmers and fishers', ['farmers']); ?>
        </div>
      <?php endif; ?>

      <?php if ($role === 'admin' || $role === 'Agri' || $role === 'FOD'): ?>
        <div class="nav-item">
          <?php $navLink('ar', 'bi-clipboard-data', 'Acknowledgement Receipt', ['ar', 'add_acknowledgement']); ?>
        </div>
      <?php endif; ?>

      <?php if ($role === 'admin' || $role === 'Agri'): ?>
        <div class="nav-item">
          <?php $navLink('distribution', 'bi-distribute-vertical', 'Distribution', ['distribution']); ?>
        </div>

        <?php $navGroup('imMenu', 'bi-award-fill', 'Accomplishment', [
          ['distributions_list', 'bi-flower3', 'Distributed', ['distributions_list']],
          ['ar_list', 'bi-flower2', 'AR List', ['ar_list', 'edit_ar', 'edit_acknowledgement', 'view_acknowledgement', 'print_acknowledgement']],
        ]); ?>
      <?php endif; ?>

      <?php if ($role === 'admin'): ?>
        <?php $navGroup('stMenu', 'bi-building-fill', 'Stock', [
          ['stock_list', 'bi-hdd-stack-fill', 'Stock Management', ['stock_list']],
        ]); ?>

        <?php $navGroup('libMenu', 'bi-database-fill-gear', 'Libraries', [
          ['source/', 'bi-cash', 'Source of Fund', ['source']],
          ['indicator', 'bi-app-indicator', 'Indicator', ['indicator']],
          ['program/', 'bi-cassette-fill', 'Program', ['program']],
          ['psgc.php', 'bi-geo-alt', 'PSGC', ['psgc']],
        ]); ?>

        <div class="nav-item">
          <?php $navLink('user_management', 'bi-people', 'User Management', ['user_management']); ?>
        </div>

        <div class="nav-item">
          <?php $navLink('import', 'bi-box-arrow-in-down', 'Import Data', ['import']); ?>
        </div>
      <?php endif; ?>

      <div class="nav-item">
        <a href="logout" class="nav-link logout" data-label="Logout">
          <span class="nav-icon"><i class="bi bi-box-arrow-right"></i></span>
          <span class="nav-text">Logout</span>
        </a>
      </div>
    </nav>

    <div class="sidebar-footer">
      <button id="darkModeToggle" class="btn btn-sm btn-outline-light w-100" type="button">
        <i class="bi bi-moon"></i> <span class="sidebar-text">Dark mode</span>
      </button>
      <small class="d-block">&copy; <?= date('Y') ?> MAFAR &middot; v1.0.0</small>
    </div>
  </aside>

  <div class="sb-overlay" id="sbOverlay"></div>

  <!-- Content -->
  <div class="content" id="content">
    <header class="topbar">
      <div class="topbar-left">
        <button class="menu-btn" id="menuToggle" type="button" aria-label="Toggle navigation">
          <i class="bi bi-list"></i>
        </button>
        <nav class="crumbs" aria-label="Breadcrumb">
          <span>AgriCore</span>
          <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
          <strong><?= htmlspecialchars($headerTitle) ?></strong>
        </nav>
      </div>
      <div class="topbar-right">
        <span class="topbar-chip hide-sm"><i class="bi bi-calendar3"></i> <?= date('M j, Y') ?></span>
        <span class="topbar-chip"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($roleLabel) ?></span>
      </div>
    </header>

    <div class="main-content">
      <!-- Page content continues here, inside .content > .main-content -->

      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
      <script>
        (function () {
          const body = document.body;
          const sidebar = document.getElementById('sidebar');
          const isDesktop = () => window.matchMedia('(min-width: 993px)').matches;

          function setCollapsed(state) {
            body.classList.toggle('sb-collapsed', state);
            try { localStorage.setItem('sidebarCollapsed', state ? '1' : '0'); } catch (e) { }
          }

          // One menu button: collapse on desktop, slide in on mobile
          document.getElementById('menuToggle').addEventListener('click', function () {
            if (isDesktop()) setCollapsed(!body.classList.contains('sb-collapsed'));
            else body.classList.toggle('sb-open');
          });
          document.getElementById('sbOverlay').addEventListener('click', () => body.classList.remove('sb-open'));
          document.addEventListener('keydown', e => { if (e.key === 'Escape') body.classList.remove('sb-open'); });

          // Opening a group while collapsed expands the sidebar first
          document.querySelectorAll('.sidebar [data-bs-toggle="collapse"]').forEach(link => {
            link.addEventListener('click', () => {
              if (isDesktop() && body.classList.contains('sb-collapsed')) setCollapsed(false);
            });
          });

          // Tooltip for the collapsed rail
          const tip = document.createElement('div');
          tip.className = 'nav-tip';
          document.body.appendChild(tip);
          sidebar.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('mouseenter', () => {
              if (!(isDesktop() && body.classList.contains('sb-collapsed'))) return;
              const r = link.getBoundingClientRect();
              tip.textContent = link.dataset.label || '';
              tip.style.top = (r.top + r.height / 2) + 'px';
              tip.style.left = (r.right + 10) + 'px';
              tip.classList.add('show');
            });
            link.addEventListener('mouseleave', () => tip.classList.remove('show'));
          });

          // Dark mode
          const darkBtn = document.getElementById('darkModeToggle');
          function paintDarkBtn() {
            darkBtn.innerHTML = body.classList.contains('dark-mode')
              ? '<i class="bi bi-sun"></i> <span class="sidebar-text">Light mode</span>'
              : '<i class="bi bi-moon"></i> <span class="sidebar-text">Dark mode</span>';
          }
          paintDarkBtn();
          darkBtn.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            try { localStorage.setItem('darkMode', body.classList.contains('dark-mode') ? 'enabled' : 'disabled'); } catch (e) { }
            paintDarkBtn();
          });
        })();
      </script>