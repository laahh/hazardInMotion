<aside class="sidebar-wrapper">
    <style>
      .sidebar-wrapper .sidebar-header .logo-icon { width:100%; display:flex; justify-content:center; align-items:center; }
      .sidebar-wrapper .sidebar-header .logo-img { height:70px; width:auto; }
      .sidebar-wrapper .sidebar-header .logo-img.logo-small { display:none; height:40px; width:auto; }
      @media screen and (min-width:1199px){
        body.toggled:not(.sidebar-hovered) .sidebar-wrapper .sidebar-header .logo-img.logo-large { display:none; }
        body.toggled:not(.sidebar-hovered) .sidebar-wrapper .sidebar-header .logo-img.logo-small { display:block; }
      }
      @media screen and (max-width:1199px){
        .toggled .sidebar-wrapper .sidebar-header .logo-img.logo-large { display:none; }
        .toggled .sidebar-wrapper .sidebar-header .logo-img.logo-small { display:block; }
      }
    </style>
    <div class="sidebar-header">
      <div class="logo-icon">
        <img src="{{ URL::asset('build/images/logo-removebg.png') }}" class="logo-img logo-large" alt="">
        <img src="{{ URL::asset('build/images/logo-berau.png') }}" class="logo-img logo-small" alt="">
      </div>
      <div class="sidebar-close">
        <span class="material-icons-outlined">close</span>
      </div>
    </div>
    <div class="sidebar-nav" data-simplebar="true">
        <!--navigation-->
        <ul class="metismenu" id="sidenav">

          <li class="menu-label">OASe · Mini CA</li>
          <li>
            <a href="{{ route('oase.dashboard') }}">
              <div class="parent-icon"><i class="material-icons-outlined">dashboard</i></div>
              <div class="menu-title">Overview</div>
            </a>
          </li>
          <li>
            <a href="{{ route('oase.events.index') }}">
              <div class="parent-icon"><i class="material-icons-outlined">event_note</i></div>
              <div class="menu-title">Event Planner</div>
            </a>
          </li>
          <li>
            <a href="{{ route('oase.execution.index') }}">
              <div class="parent-icon"><i class="material-icons-outlined">fact_check</i></div>
              <div class="menu-title">Execution Tracker</div>
            </a>
          </li>
          <li>
            <a href="{{ route('oase.findings.index') }}">
              <div class="parent-icon"><i class="material-icons-outlined">report_problem</i></div>
              <div class="menu-title">Findings & CAPA</div>
            </a>
          </li>
          <li>
            <a href="{{ route('oase.leaderboard') }}">
              <div class="parent-icon"><i class="material-icons-outlined">leaderboard</i></div>
              <div class="menu-title">Leaderboard</div>
            </a>
          </li>

          @auth
          @if(auth()->user()->hasRole('oase-super-admin'))
          <li class="menu-label">Governance</li>
          <li>
            <a href="{{ route('oase.access.index') }}">
              <div class="parent-icon"><i class="material-icons-outlined">admin_panel_settings</i></div>
              <div class="menu-title">User & Access</div>
            </a>
          </li>
          @endif
          @endauth

         </ul>
        <!--end navigation-->
    </div>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        if (!document.body.classList.contains('toggled')) {
          document.body.classList.add('toggled');
          if (window.innerWidth >= 1199) {
            var sidebarWrapper = document.querySelector('.sidebar-wrapper');
            if (sidebarWrapper) {
              sidebarWrapper.addEventListener('mouseenter', function() {
                document.body.classList.add('sidebar-hovered');
              });
              sidebarWrapper.addEventListener('mouseleave', function() {
                document.body.classList.remove('sidebar-hovered');
              });
            }
          }
        }
      });
    </script>
</aside>
