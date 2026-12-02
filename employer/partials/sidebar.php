<aside id="sidebar">
  <!-- Brand -->
  <div class="flex flex-col items-center gap-2 px-5 py-4 border-b" style="border-color:rgba(255,255,255,0.15)">
    <div class="flex items-center gap-3">
      <img src="../../assets/SantaRosa_logo.png" alt="Santa Rosa Logo" class="h-10 w-10 object-contain">
      <img src="../../assets/PESO_logo.png" alt="PESO Logo" class="h-10 w-10 object-contain">
    </div>
    <span class="text-base font-semibold tracking-widest text-white">
      SanTrabaho
    </span>
  </div>

  <!-- Role badge -->
  <div class="px-5 pt-4 pb-2">
    <span class="text-xs font-semibold uppercase tracking-widest" style="color:rgba(255,255,255,0.5)">Employer Portal</span>
  </div>

  <!-- Nav -->
  <nav class="flex flex-col gap-1 px-3 flex-1">

    <a href="dashboard.php" class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      Dashboard
    </a>

    <a href="account-verification.php" class="nav-item <?= $activePage === 'account-verification' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
      Account Verification
    </a>

    <a href="post-job.php" class="nav-item <?= $activePage === 'post-job' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
      Post a Job
    </a>

    <a href="manage-jobs.php" class="nav-item <?= $activePage === 'manage-jobs' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
      Manage Jobs
    </a>

    <a href="applicants.php" class="nav-item <?= $activePage === 'applicants' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Applicants
    </a>

    <a href="my-profile.php" class="nav-item <?= $activePage === 'my-profile' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      My Profile
    </a>

    <a href="notifications.php" class="nav-item <?= $activePage === 'notifications' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Notifications    
    </a>
  </nav>

  <!-- Logout -->
  <div class="px-3 pb-5 pt-3 border-t" style="border-color:rgba(255,255,255,0.15)">
    <a href="logout.php" class="nav-item <?= $activePage === 'logout' ? 'active' : '' ?>">
      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Log Out
    </a>
  </div>
</aside>