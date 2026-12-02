<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SanTrabaho — <?= $pageTitle ?? 'Jobseeker Portal' ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet"/>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    * { font-family: 'DM Sans', sans-serif; }
    .brand-font { font-family: 'DM Serif Display', serif; }

    :root {
      --red:     #C0392B;
      --red-dk:  #96281B;
      --red-lt:  #FADBD8;
      --gray-bg: #F5F5F4;
      --border:  #E2E2E0;
      --text:    #1A1A18;
      --muted:   #6B6B68;
      --sidebar-w: 220px;
    }

    body { background: var(--gray-bg); }

    /* ── SIDEBAR ── */
    #sidebar {
      width: var(--sidebar-w);
      min-height: 100vh;
      background: var(--red-dk);
      border-right: none;
      display: flex;
      flex-direction: column;
      position: fixed;
      top: 0; left: 0; bottom: 0;
      z-index: 40;
      transition: transform 0.3s ease;
      transform: translateX(0);
    }
    #sidebar.collapsed {
      transform: translateX(-100%);
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 16px;
      border-radius: 8px;
      font-size: 0.875rem;
      font-weight: 500;
      color: rgba(255,255,255,0.75);
      cursor: pointer;
      transition: background 0.15s, color 0.15s;
      text-decoration: none;
      border: none;
      background: transparent;
      width: 100%;
      text-align: left;
    }
    .nav-item:hover { background: rgba(255,255,255,0.1); color: #fff; }
    .nav-item.active { background: #F1C40F; color: #1A1A18; }
    .nav-item svg { width: 17px; height: 17px; flex-shrink: 0; }

    /* ── TOPBAR ── */
    #topbar {
      position: fixed;
      top: 0; right: 0;
      left: var(--sidebar-w);
      height: 56px;
      background: #fff;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 24px;
      z-index: 30;
      transition: left 0.3s ease;
    }
    #topbar.expanded { left: 0; }

    /* ── MAIN ── */
    #mainContent {
      margin-left: var(--sidebar-w);
      margin-top: 56px;
      padding: 28px;
      min-height: calc(100vh - 56px);
      transition: margin-left 0.3s ease;
    }
    #mainContent.expanded { margin-left: 0; }

    /* ── OVERLAY (mobile) ── */
    #overlay {
      display: none;
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.3);
      z-index: 35;
    }
    #overlay.show { display: block; }

    /* ── MOBILE: reset offsets so topbar & main go full width ── */
    @media (max-width: 768px) {
      #sidebar {
        transform: translateX(-100%); /* Hidden by default on mobile */
      }
      #sidebar.mobile-open {
        transform: translateX(0); /* Visible when hamburger is clicked */
      }
      #topbar {
        left: 0 !important;
      }
      #mainContent {
        margin-left: 0 !important;
      }
    }

    /* ── NOTIF DOT ── */
    .notif-dot {
      width: 8px; height: 8px;
      background: var(--red);
      border-radius: 50%;
      position: absolute;
      top: 2px; right: 2px;
    }

    /* ── STAT CARDS ── */
    .stat-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 18px;
    }
    .stat-icon {
      width: 36px; height: 36px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* ── CHART CARDS ── */
    .chart-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 20px;
    }

    /* ── TABLE CARD ── */
    .table-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      overflow: hidden;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.85rem;
    }
    thead tr {
      border-bottom: 1px solid var(--border);
    }
    th {
      padding: 10px 20px;
      text-align: left;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.04em;
      white-space: nowrap;
    }
    td {
      padding: 12px 20px;
      color: var(--text);
      border-bottom: 1px solid var(--border);
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background: var(--gray-bg); }

    /* ── BADGES ── */
    .badge {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 600;
    }
    .badge-yellow { background: #FEF9E7; color: #B7950B; }
    .badge-green  { background: #D5F5E3; color: #1E8449; }
    .badge-red    { background: var(--red-lt); color: var(--red); }
    .badge-gray   { background: #EAEDED; color: #566573; }

    .badge-gray   { background: #EAEDED; color: #566573; }

    /* ── PROFILE PAGE ── */
    .pr-label {
      display: block;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--muted);
      margin-bottom: 5px;
    }
    .pr-field {
      width: 100%;
      padding: 0.6rem 0.85rem;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: 0.875rem;
      color: var(--text);
      background: #fff;
      outline: none;
      font-family: 'DM Sans', sans-serif;
      transition: border-color 0.2s, background 0.2s;
    }
    .pr-field:disabled { background: var(--gray-bg); color: var(--muted); cursor: default; }
    .pr-field:not(:disabled):focus { border-color: var(--red); }
    .pr-select {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236B6B68' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 0.8rem center;
      padding-right: 2rem;
    }
    .pr-btn {
      padding: 5px 14px;
      font-size: 0.78rem;
      font-weight: 600;
      border-radius: 7px;
      border: 1.5px solid var(--border);
      background: #fff;
      color: var(--text);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.15s;
    }
    .pr-btn:hover { background: var(--gray-bg); }
    .pr-btn-primary {
      padding: 0.6rem 1.4rem;
      background: var(--red);
      color: #fff;
      font-weight: 600;
      font-size: 0.875rem;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.2s;
    }
    .pr-btn-primary:hover { background: var(--red-dk); }
    .pr-btn-ghost {
      padding: 0.6rem 1.4rem;
      background: transparent;
      color: var(--muted);
      font-weight: 500;
      font-size: 0.875rem;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.2s;
    }
    .pr-btn-ghost:hover { background: var(--gray-bg); }

    /* ── NOTIFICATIONS PAGE ── */
    .nt-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px 18px;
      transition: background 0.15s;
    }
    .nt-card:hover { background: var(--gray-bg); }
    .nt-card.unread { border-left: 3px solid var(--red); background: #FDFAF9; }
    .nt-card.unread:hover { background: #FAF5F4; }
    .nt-card.hidden { display: none; }
    .nt-icon-wrap {
      width: 34px; height: 34px;
      border-radius: 8px;
      background: var(--gray-bg);
      border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
    .nt-unread-dot {
      width: 7px; height: 7px;
      background: var(--red);
      border-radius: 50%;
      flex-shrink: 0;
      margin-top: 4px;
    }
    .nt-action-link {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--red);
      background: none;
      border: none;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      padding: 0;
      transition: opacity 0.15s;
    }
    .nt-action-link:hover { opacity: 0.7; }
    .nt-tab {
      padding: 6px 14px;
      font-size: 0.82rem;
      font-weight: 500;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      background: #fff;
      color: var(--muted);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: all 0.15s;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .nt-tab:hover { background: var(--gray-bg); }
    .nt-tab.active { background: var(--red); color: #fff; border-color: var(--red); }
    .nt-tab.active .nt-count { background: rgba(255,255,255,0.25); color: #fff; }
    .nt-count {
      font-size: 0.72rem;
      font-weight: 600;
      background: var(--gray-bg);
      color: var(--muted);
      padding: 1px 7px;
      border-radius: 20px;
    }
    .nt-btn-ghost {
      padding: 6px 14px;
      font-size: 0.78rem;
      font-weight: 600;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      background: #fff;
      color: var(--muted);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.15s;
    }
    .nt-btn-ghost:hover { background: var(--gray-bg); }
    .hidden { display: none !important; }

    /* ── MANAGE JOBS PAGE ── */
    .mj-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 18px 20px;
      transition: box-shadow 0.15s;
    }
    .mj-card:hover { box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .mj-card.hidden { display: none; }
    .mj-actions { display:flex; gap:6px; }
    .mj-btn-ghost {
      padding: 5px 12px;
      font-size: 0.78rem;
      font-weight: 500;
      border-radius: 7px;
      border: 1.5px solid var(--border);
      background: transparent;
      color: var(--text);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.15s;
    }
    .mj-btn-ghost:hover { background: var(--gray-bg); }
    .mj-btn-close {
      padding: 5px 12px;
      font-size: 0.78rem;
      font-weight: 500;
      border-radius: 7px;
      border: 1.5px solid var(--red-lt);
      background: transparent;
      color: var(--red);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.15s;
    }
    .mj-btn-close:hover { background: var(--red-lt); }
    .mj-tab {
      padding: 6px 14px;
      font-size: 0.82rem;
      font-weight: 500;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      background: #fff;
      color: var(--muted);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: all 0.15s;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .mj-tab:hover { background: var(--gray-bg); }
    .mj-tab.active { background: var(--red); color: #fff; border-color: var(--red); }
    .mj-tab.active .mj-count { background: rgba(255,255,255,0.25); color: #fff; }
    .mj-count {
      font-size: 0.72rem;
      font-weight: 600;
      background: var(--gray-bg);
      color: var(--muted);
      padding: 1px 7px;
      border-radius: 20px;
    }
    .mj-modal-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.4);
    z-index: 100;
    align-items: center;
    justify-content: center;
  }
  .mj-modal-overlay.open { display: flex; }
  .mj-modal {
    background: #fff;
    border-radius: 14px;
    padding: 28px;
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    margin: 16px;
  }
  .mj-modal-field {
    width: 100%;
    padding: 0.6rem 0.85rem;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-size: 0.875rem;
    color: var(--text);
    background: #fff;
    outline: none;
    font-family: 'DM Sans', sans-serif;
    transition: border-color 0.2s;
  }
  .mj-modal-field:focus { border-color: var(--red); }
  .mj-modal-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236B6B68' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.8rem center;
    padding-right: 2rem;
  }
  .mj-modal-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 5px;
  }



  .modal-overlay {
    position: fixed; top:0; left:0; width:100%; height:100%;
    background: rgba(0,0,0,0.45);
    z-index: 1000;
    align-items: center; justify-content: center;
  }
  .modal-box {
    background: #fff;
    border-radius: 14px;
    padding: 24px;
    width: 90%;
    max-height: 85vh;
    overflow-y: auto;
  }

    /* ── POST JOB PAGE ── */
    .pj-field {
      width: 100%;
      padding: 0.6rem 0.85rem;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: 0.875rem;
      color: var(--text);
      background: #fff;
      outline: none;
      font-family: 'DM Sans', sans-serif;
      transition: border-color 0.2s;
    }
    .pj-field:focus { border-color: var(--red); }
    textarea.pj-field { resize: vertical; }
    .pj-select {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236B6B68' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 0.8rem center;
      padding-right: 2rem;
    }
    .pj-btn-primary {
      padding: 0.65rem 1.4rem;
      background: var(--red);
      color: #fff;
      font-weight: 600;
      font-size: 0.875rem;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.2s;
    }
    .pj-btn-primary:hover { background: var(--red-dk); }
    .pj-btn-ghost {
      padding: 0.65rem 1.4rem;
      background: transparent;
      color: var(--muted);
      font-weight: 500;
      font-size: 0.875rem;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: background 0.2s;
    }
    .pj-btn-ghost:hover { background: var(--gray-bg); }

    .av-doc-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 20px;
      transition: box-shadow 0.15s;
    }
    .av-doc-card:hover { box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .av-doc-icon {
      width: 42px; height: 42px;
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
    .av-required {
      font-size: 0.7rem;
      font-weight: 600;
      background: var(--red-lt);
      color: var(--red);
      padding: 2px 8px;
      border-radius: 20px;
    }
    .av-optional {
      font-size: 0.7rem;
      font-weight: 600;
      background: #F2F3F4;
      color: var(--muted);
      padding: 2px 8px;
      border-radius: 20px;
    }
    .av-dropzone {
      border: 1.5px dashed var(--border);
      border-radius: 10px;
      padding: 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: border-color 0.2s, background 0.2s;
      background: var(--gray-bg);
    }
    .av-dropzone:hover { border-color: var(--red); background: #fff; }
    .av-dropzone.dragover { border-color: var(--red); background: var(--red-lt); }
    .av-file-preview {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-top: 10px;
      padding: 10px 14px;
      background: #EAFAF1;
      border: 1px solid #A9DFBF;
      border-radius: 8px;
    }
    .av-file-preview.hidden { display: none; }
    .av-error {
      margin-top: 8px;
      padding: 8px 12px;
      background: var(--red-lt);
      border: 1px solid #F1948A;
      border-radius: 8px;
      font-size: 0.78rem;
      color: var(--red);
      font-weight: 500;
    }
    .av-error.hidden { display: none; }
  </style>
  <script>
    // ── Sidebar toggle ──
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const topbar  = document.getElementById('topbar');
      const main    = document.getElementById('mainContent');
      const overlay = document.getElementById('overlay');
      const isMobile = window.innerWidth <= 768;

      if (isMobile) {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('show');
      } else {
        sidebar.classList.toggle('collapsed');
        topbar.classList.toggle('expanded');
        main.classList.toggle('expanded');
      }
    }
    
    function toggleUserManagement() {
      const menu = document.getElementById('userManagementMenu');
      const arrow = document.getElementById('userManagementArrow');

      menu.classList.toggle('hidden');
      menu.classList.toggle('flex');

      arrow.classList.toggle('rotate-180');
    }
  </script>
</head>