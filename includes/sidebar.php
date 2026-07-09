<?php
declare(strict_types=1);

require_once __DIR__ . '/menu_config.php';

$activeRole = strtolower((string) ($currentUser['role'] ?? 'student'));
$activeRole = in_array($activeRole, ['admin', 'teacher', 'student'], true) ? $activeRole : 'student';
$GLOBALS['activeRole'] = $activeRole;
$menuGroups = $DASHBOARD_MENUS[$activeRole] ?? [];

function getSidebarLinkMap(): array
{
  $basePath = $GLOBALS['basePath'] ?? '';

  $linkMap = [
    'dashboard' => $basePath . 'index.php',
    'overview' => $basePath . 'admin/overview.php',
    'staff' => $basePath . 'admin/teachers.php',
    'all employees' => $basePath . 'admin/teachers.php',
    'employees' => $basePath . 'admin/teachers.php',
    'classes' => $basePath . 'admin/classes.php',
    'all classes' => $basePath . 'admin/classes.php',
    'sections management' => $basePath . 'admin/sections.php',
    'students' => $basePath . 'admin/all-students.php',
    'all students' => $basePath . 'admin/all-students.php',
    'admission' => $basePath . 'admin/student-admission.php',
    'attendance' => $basePath . 'teacher/mark-attendance.php',
    'mark attendance' => $basePath . 'teacher/mark-attendance.php',
    'add marks' => $basePath . 'teacher/add-marks.php',
    'result card' => $basePath . 'student/result-card.php',
    'my results' => $basePath . 'student/result-card.php',
    'fees' => $basePath . 'admin/generate-invoice.php',
    'generate invoice' => $basePath . 'admin/generate-invoice.php',
    'pending fees' => $basePath . 'student/dashboard.php',
    'online payment' => $basePath . 'student/dashboard.php',
  ];

  if (($GLOBALS['activeRole'] ?? '') === 'student') {
    $linkMap['dashboard'] = $basePath . 'student/dashboard.php';
    $linkMap['overview'] = $basePath . 'student/dashboard.php';
  }

  if (($GLOBALS['activeRole'] ?? '') === 'admin') {
    $linkMap['dashboard'] = $basePath . 'admin/overview.php';
  }

  return $linkMap;
}

function iconForCategory(string $title): string
{
  $key = strtolower(trim($title));
  $iconMap = [
    'dashboard' => 'fa-gauge-high',
    'quick actions' => 'fa-bolt',
    'notifications' => 'fa-bell',
    'settings' => 'fa-gear',
    'academic' => 'fa-book-open',
    'students' => 'fa-user-graduate',
    'employees' => 'fa-users-gear',
    'staff' => 'fa-users',
    'finance' => 'fa-wallet',
    'fees' => 'fa-money-bill-wave',
    'exams' => 'fa-file-signature',
    'exams & grades' => 'fa-clipboard-check',
    'reports' => 'fa-chart-line',
    'certificates' => 'fa-certificate',
    'transport' => 'fa-bus',
    'hostel' => 'fa-building',
    'classes' => 'fa-chalkboard-user',
    'my classes' => 'fa-school',
    'attendance' => 'fa-calendar-check',
    'assignments' => 'fa-book',
    'account' => 'fa-user-circle',
    'my classes ' => 'fa-school',
  ];

  return $iconMap[$key] ?? 'fa-folder-open';
}

function renderSidebarAccordion(array $groups, string $accordionId, string $prefix): void
{
  $linkMap = getSidebarLinkMap();

  echo '<div class="accordion sidebar-accordion" id="' . htmlspecialchars($accordionId) . '">';

  foreach ($groups as $index => $group) {
    $title = (string) ($group['title'] ?? 'Menu');
    $items = is_array($group['items'] ?? null) ? $group['items'] : [];
    $collapseId = $prefix . '-collapse-' . $index;
    $headingId = $prefix . '-heading-' . $index;
    $iconClass = iconForCategory($title);
    $isOpen = false; // All dropdowns start collapsed

    echo '<div class="accordion-item menu-group">';
    echo '<h2 class="accordion-header" id="' . htmlspecialchars($headingId) . '">';
    echo '<button class="accordion-button sidebar-accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#' . htmlspecialchars($collapseId) . '" aria-expanded="false" aria-controls="' . htmlspecialchars($collapseId) . '">';
    echo '<span class="d-inline-flex align-items-center gap-2">';
    echo '<i class="fa-solid ' . htmlspecialchars($iconClass) . ' sidebar-category-icon" aria-hidden="true"></i>';
    echo '<span>' . htmlspecialchars($title) . '</span>';
    echo '</span>';
    echo '<i class="fa-solid fa-chevron-down menu-chevron ms-auto" aria-hidden="true"></i>';
    echo '</button>';
    echo '</h2>';

    echo '<div id="' . htmlspecialchars($collapseId) . '" class="accordion-collapse collapse" aria-labelledby="' . htmlspecialchars($headingId) . '" data-bs-parent="#' . htmlspecialchars($accordionId) . '">';
    echo '<div class="accordion-body p-2">';
    echo '<ul class="nav nav-pills flex-column gap-1">';

    foreach ($items as $item) {
      $itemText = (string) $item;
      $href = $linkMap[strtolower($itemText)] ?? '#';
      echo '<li class="nav-item">';
      echo '<a class="nav-link" href="' . htmlspecialchars($href) . '">' . htmlspecialchars($itemText) . '</a>';
      echo '</li>';
    }

    echo '</ul>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
  }

  echo '</div>';
}
?>

<aside id="sidebar" class="layout-sidebar app-sidebar border-end bg-white d-none d-lg-flex flex-column" style="width: 250px; min-width: 250px;">
  <div class="p-3 border-bottom">
    <p class="small text-muted mb-1">Logged in as</p>
    <h6 class="mb-0 text-capitalize"><?= htmlspecialchars($activeRole) ?></h6>
  </div>
  <div class="p-3 sidebar-scroll">
    <?php renderSidebarAccordion($menuGroups, 'desktopSidebarAccordion', 'desktop-menu'); ?>
  </div>
</aside>

<div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title" id="sidebarOffcanvasLabel">Menu (<?= htmlspecialchars(ucfirst($activeRole)) ?>)</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body p-3">
    <?php renderSidebarAccordion($menuGroups, 'mobileSidebarAccordion', 'mobile-menu'); ?>
  </div>
</div>
