<aside id="sidebar">
  <!-- Brand -->
  <div class="flex flex-col items-center gap-2 px-5 py-4 border-b"
       style="border-color:rgba(255,255,255,0.15)">
    <div class="flex items-center gap-3">
      <img src="../../assets/SantaRosa_logo.png"
           alt="Santa Rosa Logo"
           class="h-10 w-10 object-contain">

      <img src="../../assets/PESO_logo.png"
           alt="PESO Logo"
           class="h-10 w-10 object-contain">
    </div>

    <span class="text-base font-semibold tracking-widest text-white">
      SanTrabaho
    </span>
  </div>

  <!-- Role badge -->
  <div class="px-5 pt-4 pb-2">
    <span class="text-xs font-semibold uppercase tracking-widest"
          style="color:rgba(255,255,255,0.5)">
      PESO Staff Portal
    </span>
  </div>

  <!-- Nav -->
  <nav class="flex flex-col gap-1 px-3 flex-1">

    <?php
      $isSuperAdmin     = $_SESSION['admin_role'] === 'super_admin';
      $module           = $_SESSION['admin_assigned_module'] ?? null;
      $canVerification  = $isSuperAdmin || $module === 'verification';
      $canJobApproval   = $isSuperAdmin || $module === 'job_approval';
      $canReferrals     = $isSuperAdmin || $module === 'referrals';
      $canAnnouncements = $isSuperAdmin || $module === 'general';
      $canJobseekers    = $isSuperAdmin || in_array($module, ['referrals', 'general']);
      $canEmployers     = $isSuperAdmin || $module === 'general';
      $canUsersMenu     = $canJobseekers || $canEmployers;
    ?>

    <!-- Dashboard -->
    <a href="dashboard.php"
       class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="7" height="7" rx="1"/>
      </svg>
      Dashboard
    </a>

    <?php if ($canVerification): ?>
    <!-- Employer Verification -->
    <a href="employer-verification.php"
       class="nav-item <?= $activePage === 'employer-verification' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
        <rect x="9" y="3" width="6" height="4" rx="1"/>
        <path d="M9 12h6M9 16h4"/>
      </svg>
      Verify Employers
    </a>
    <?php endif; ?>


    <?php if ($canJobApproval): ?>
    <!-- Job Approval -->
    <a href="job-approval.php"
       class="nav-item <?= $activePage === 'job-approval' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M9 11l3 3L22 4"/>
        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
      </svg>
      Job Approval
    </a>
    <?php endif; ?>


    <?php if ($canUsersMenu): ?>
    <!-- User Management -->
    <div class="flex flex-col">

      <button type="button"
              onclick="toggleUserManagement()"
              class="nav-item w-full justify-between">
        
        <span class="flex items-center gap-3">
          <svg fill="none"
               stroke="currentColor"
               stroke-width="1.8"
               viewBox="0 0 24 24">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>

          Users
        </span>

        <svg id="userManagementArrow"
             class="w-4 h-4 transition-transform <?= in_array($activePage, ['manage-jobseekers', 'manage-employers', 'peso-staff']) ? 'rotate-180' : '' ?>"
             fill="none"
             stroke="currentColor"
             stroke-width="2"
             viewBox="0 0 24 24">
          <path d="M6 9l6 6 6-6"/>
        </svg>
      </button>

      <!-- Dropdown Items -->
      <div id="userManagementMenu"
     class="<?= in_array($activePage, ['manage-jobseekers', 'manage-employers', 'peso-staff']) ? 'flex' : 'hidden' ?> flex-col gap-1 mt-1 ml-4">

        <?php if ($canJobseekers): ?>
        <a href="manage-jobseekers.php"
           class="nav-item <?= $activePage === 'manage-jobseekers' ? 'active' : '' ?>">
          <span class="ml-2 mr-1 text-xs opacity-60">•</span>
          <svg fill="none"
               stroke="currentColor"
               stroke-width="1.8"
               viewBox="0 0 24 24">
            <circle cx="9" cy="7" r="4"/>
            <path d="M3 21v-2a6 6 0 0 1 12 0v2"/>
          </svg>
          Jobseekers
        </a>
        <?php endif; ?>

        <?php if ($canEmployers): ?>
        <a href="manage-employers.php"
           class="nav-item <?= $activePage === 'manage-employers' ? 'active' : '' ?>">
          <span class="ml-2 mr-1 text-xs opacity-60">•</span>
          <svg fill="none"
               stroke="currentColor"
               stroke-width="1.8"
               viewBox="0 0 24 24">
            <path d="M3 21h18"/>
            <path d="M5 21V7l7-4 7 4v14"/>
            <path d="M9 21v-4h6v4"/>
          </svg>
          Employers
        </a>
        <?php endif; ?>

        <?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
        <a href="peso-staff.php"
           class="nav-item <?= $activePage === 'peso-staff' ? 'active' : '' ?>">
          <span class="ml-2 mr-1 text-xs opacity-60">•</span>
          <svg fill="none"
               stroke="currentColor"
               stroke-width="1.8"
               viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 21a8 8 0 0 1 16 0"/>
          </svg>
          PESO Staff
        </a>
        <?php endif; ?>

      </div>
    </div>
    <?php endif; ?>


    <a href="my-profile.php"
       class="nav-item <?= $activePage === 'my-profile' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="4"/>
        <path d="M4 21a8 8 0 0 1 16 0"/>
      </svg>
      My Profile
    </a>

    <?php if ($canReferrals): ?>
    <!-- Referrals -->
    <a href="referrals.php"
       class="nav-item <?= $activePage === 'referrals' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M10 13a5 5 0 0 0 7.07.07l2-2a5 5 0 0 0-7.07-7.07l-1.14 1.14"/>
        <path d="M14 11a5 5 0 0 0-7.07-.07l-2 2A5 5 0 0 0 7 20l1.14-1.14"/>
      </svg>
      Referrals
    </a>
    <?php endif; ?>

	<?php if ($canReferrals): ?>
    <!-- Skills -->
    <a href="skills.php"
       class="nav-item">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
        <line x1="7" y1="7" x2="7.01" y2="7"/>
      </svg>
      Skills
    </a>
    <?php endif; ?>

    <?php if ($canAnnouncements): ?>
    <a href="announcements.php"
        class="nav-item <?= $activePage === 'announcements' ? 'active' : '' ?>">
        <svg fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24">
        <path d="M3 21h18"/>
        <path d="M5 21V7l7-4 7 4v14"/>
        <path d="M9 21v-4h6v4"/>
        </svg>
        Announcements
    </a>
    <?php endif; ?>

    <a href="notifications.php"
       class="nav-item <?= $activePage === 'notifications' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
      </svg>
      Notifications
    </a>

	<?php if ($isSuperAdmin): ?>
    <!-- Audit Log -->
    <a href="audit-log.php"
       class="nav-item <?= $activePage === 'audit-log' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
        <rect x="9" y="3" width="6" height="4" rx="1"/>
        <path d="M9 12h6M9 16h6"/>
      </svg>
      Audit Log
    </a>
    <?php endif; ?>

  </nav>

  <!-- Logout -->
  <div class="px-3 pb-5 pt-3 border-t"
       style="border-color:rgba(255,255,255,0.15)">

    <a href="logout.php"
       class="nav-item <?= $activePage === 'logout' ? 'active' : '' ?>">
      <svg fill="none"
           stroke="currentColor"
           stroke-width="1.8"
           viewBox="0 0 24 24">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Log Out
    </a>

  </div>
</aside>