<header id="topbar">
  <div class="flex items-center gap-3">
    <!-- Hamburger (Always visible, especially on mobile) -->
    <button onclick="toggleSidebar()" class="p-1.5 rounded-lg hover:bg-gray-100 transition lg:hidden">
      <svg class="w-6 h-6" style="color:var(--text)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
    <!-- Optional: Desktop collapse button (if you want to keep the desktop toggle) -->
    <button onclick="toggleSidebar()" class="hidden lg:block p-1.5 rounded-lg hover:bg-gray-100 transition">
      <svg class="w-5 h-5" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
  </div>

  <div class="flex items-center gap-3">
    <!-- Notif bell -->
    <a href="notifications.php" class="relative p-1.5 rounded-lg hover:bg-gray-100 transition">
      <svg class="w-5 h-5" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
      </svg>
    </a>
    <!-- Avatar -->
    <a href="my-profile.php" class="flex items-center gap-2" style="text-decoration:none">
      <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold" style="background:var(--red)"><?= strtoupper(substr($_SESSION['jobseeker_fname'] ?? 'J', 0, 1) . substr($_SESSION['jobseeker_lname'] ?? 'S', 0, 1)) ?></div>
      <div class="hidden sm:block">
        <p class="text-xs font-semibold leading-none" style="color:var(--text)"><?= htmlspecialchars(($_SESSION['jobseeker_fname'] ?? '') . ' ' . ($_SESSION['jobseeker_lname'] ?? '')) ?></p>
        <p class="text-xs" style="color:var(--muted)">Jobseeker</p>
      </div>
    </a>
  </div>
</header>