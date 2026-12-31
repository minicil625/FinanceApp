<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="light dark">
  <meta name="theme-color" content="#2563eb">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <link rel="manifest" href="/manifest.json">
  <link rel="icon" href="/icons/icon-192.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="/icons/icon-192.svg">
  <script>
    try {
      const savedScheme = localStorage.getItem('color-scheme');
      if (savedScheme === 'light' || savedScheme === 'dark') {
        document.querySelector('meta[name="color-scheme"]').content = savedScheme;
      }
    } catch (e) {}
  </script>
  <title>@yield('title', __('messages.app_name'))</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col antialiased">

  <!-- Top Navigation -->
  <header class="bg-[var(--surface)]/90 backdrop-blur-lg border-b border-[var(--border)] sticky top-0 z-50 pt-[env(safe-area-inset-top,0px)]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2.5 sm:py-3.5">
      <div class="flex justify-between items-center gap-2">

        <!-- Left: Logo + Desktop App Links -->
        <div class="flex items-center gap-4 lg:gap-6 min-w-0">
          <a href="{{ auth()->check() ? route('home') : route('welcome') }}" class="group flex items-center gap-2 shrink-0 rounded-lg">
            <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center shrink-0 transition-transform group-hover:scale-105">
              <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <span class="text-lg sm:text-xl font-semibold text-[var(--text)] group-hover:text-[var(--accent-blue)] transition-colors">
              {{ __('messages.app_name') }}
            </span>
          </a>

          @auth
            <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-1">
              <a href="{{ route('home') }}"
                 aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}"
                 class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'bg-blue-500/15 text-[var(--accent-blue)] font-semibold' : 'text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)]' }}">
                {{ __('messages.dashboard') }}
              </a>
              <a href="{{ route('expenses.index') }}"
                 aria-current="{{ request()->routeIs('expenses.index', 'expenses.edit') ? 'page' : 'false' }}"
                 class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('expenses.index', 'expenses.edit') ? 'bg-blue-500/15 text-[var(--accent-blue)] font-semibold' : 'text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)]' }}">
                {{ __('messages.my_expenses') }}
              </a>
              <a href="{{ route('wallets.index') }}"
                 aria-current="{{ request()->routeIs('wallets.*') ? 'page' : 'false' }}"
                 class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('wallets.*') ? 'bg-blue-500/15 text-[var(--accent-blue)] font-semibold' : 'text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)]' }}">
                {{ __('messages.nav_wallets') }}
              </a>
              <a href="{{ route('planning.index') }}"
                 aria-current="{{ request()->routeIs('planning.*') ? 'page' : 'false' }}"
                 class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('planning.*') ? 'bg-blue-500/15 text-[var(--accent-blue)] font-semibold' : 'text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)]' }}">
                {{ __('messages.nav_planning') }}
              </a>
              <a href="{{ route('expenses.create') }}"
                 aria-current="{{ request()->routeIs('expenses.create') ? 'page' : 'false' }}"
                 class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('expenses.create') ? 'bg-blue-600 text-white font-semibold' : 'text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)]' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>{{ __('messages.add_expense') }}</span>
              </a>
            </nav>
          @endauth
        </div>

        <!-- Right: Theme Toggle, Language Switcher, Auth -->
        <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">

          <!-- Light / Dark Theme Toggle -->
          <button type="button"
                  id="theme-toggle-btn"
                  class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] hover:opacity-85 transition-opacity">
            <span class="theme-icon-sun items-center justify-center">
              <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
              </svg>
              <span class="sr-only">{{ __('messages.switch_to_light') }}</span>
            </span>
            <span class="theme-icon-moon items-center justify-center">
              <svg class="w-5 h-5 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
              </svg>
              <span class="sr-only">{{ __('messages.switch_to_dark') }}</span>
            </span>
          </button>

          <!-- Language Switcher -->
          <div class="flex items-center gap-0.5 bg-[var(--surface-muted)] rounded-full p-0.5" role="group" aria-label="Language">
            <a href="/locale/en"
               class="inline-flex items-center justify-center px-2.5 sm:px-3 py-1 rounded-full text-xs font-semibold transition-colors {{ session('locale', 'en') == 'en' ? 'bg-[var(--surface)] text-[var(--accent-blue)] shadow-sm' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
              EN
            </a>
            <a href="/locale/id"
               class="inline-flex items-center justify-center px-2.5 sm:px-3 py-1 rounded-full text-xs font-semibold transition-colors {{ session('locale') == 'id' ? 'bg-[var(--surface)] text-[var(--accent-blue)] shadow-sm' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
              ID
            </a>
          </div>

          @auth
            <!-- Desktop Profile & Logout -->
            <div class="hidden md:flex items-center gap-2">
              <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2 hover:bg-[var(--surface-muted)] px-3 py-1.5 rounded-lg transition-colors">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-400 to-blue-500 rounded-full flex items-center justify-center shrink-0">
                  <span class="text-white text-sm font-semibold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                  </span>
                </div>
                <span class="text-sm font-medium text-[var(--text)] max-w-[120px] truncate">{{ auth()->user()->name }}</span>
              </a>

              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-3 py-2 text-sm font-medium text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)] rounded-lg transition-colors">
                  {{ __('messages.logout') }}
                </button>
              </form>
            </div>

            <!-- Mobile Account Menu Toggle -->
            <button type="button"
                    id="mobile-menu-btn"
                    aria-label="Account menu"
                    aria-expanded="false"
                    aria-controls="mobile-menu"
                    class="md:hidden inline-flex items-center justify-center w-9 h-9 hover:bg-[var(--surface-muted)] rounded-xl transition-colors">
              <div class="w-7 h-7 bg-gradient-to-br from-blue-400 to-blue-500 rounded-full flex items-center justify-center">
                <span class="text-white text-xs font-semibold">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
              </div>
            </button>
          @else
            <a href="{{ route('login') }}"
               class="inline-flex items-center justify-center px-4 sm:px-5 py-2 bg-blue-600 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-blue-700 transition-colors">
              {{ __('messages.login') }}
            </a>
          @endauth
        </div>
      </div>

      <!-- Mobile Account Dropdown -->
      @auth
        <div id="mobile-menu" class="hidden md:hidden mt-3 pb-1 border-t border-[var(--border)] pt-3 mobile-menu-enter">
          <div class="space-y-1.5">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 p-2.5 hover:bg-[var(--surface-muted)] rounded-xl transition-colors">
              <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-blue-500 rounded-full flex items-center justify-center shrink-0">
                <span class="text-white font-semibold">
                  {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>
              </div>
              <div class="flex-1 min-w-0">
                <p class="font-medium text-[var(--text)] truncate">{{ auth()->user()->name }}</p>
                <p class="text-xs text-[var(--text-muted)]">{{ __('messages.edit_profile') }}</p>
              </div>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
              @csrf
              <button type="submit" class="w-full text-left px-4 py-2.5 text-sm font-medium text-[var(--danger-text)] hover:bg-red-500/10 rounded-xl transition-colors">
                {{ __('messages.logout') }}
              </button>
            </form>
          </div>
        </div>
      @endauth
    </div>
  </header>

  <!-- Alert Messages -->
  <div id="flash-container" class="max-w-7xl w-full mx-auto px-4 sm:px-6 mt-4 empty:mt-0" aria-live="polite">
    @if(session('success'))
      <div id="success-alert" class="bg-emerald-500/15 border border-emerald-500/35 text-[var(--success-text)] px-4 sm:px-5 py-3 rounded-xl shadow-sm flex items-center gap-3 fade-in">
        <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
        </svg>
        <span class="font-medium flex-1 text-sm">{{ session('success') }}</span>
        <button type="button" onclick="dismissAlert('success-alert')" aria-label="{{ __('messages.close') }}" class="p-1 opacity-75 hover:opacity-100 shrink-0">
          <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    @endif

    @if(session('error'))
      <div id="error-alert" class="bg-red-500/15 border border-red-500/35 text-[var(--danger-text)] px-4 sm:px-5 py-3 rounded-xl shadow-sm flex items-center gap-3 fade-in">
        <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
        </svg>
        <span class="font-medium flex-1 text-sm">{{ session('error') }}</span>
        <button type="button" onclick="dismissAlert('error-alert')" aria-label="{{ __('messages.close') }}" class="p-1 opacity-75 hover:opacity-100 shrink-0">
          <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    @endif
  </div>

  <!-- Main Content -->
  <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-4 sm:py-6 md:py-8 fade-in">
    @yield('content')
  </main>

  <!-- Footer -->
  <footer class="py-8 px-4 sm:px-6 bg-[var(--sidebar)] border-t border-[var(--border)] mt-8 {{ auth()->check() ? 'pb-[calc(5.25rem+env(safe-area-inset-bottom,0px))] md:pb-8' : 'pb-[max(2rem,env(safe-area-inset-bottom,0px))]' }}">
    <div class="max-w-6xl mx-auto text-center">
      <div class="flex items-center justify-center gap-2 mb-3">
        <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center">
          <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
          </svg>
        </div>
        <span class="text-xl font-bold text-[var(--text)]">{{ __('messages.app_name') }}</span>
      </div>
      <p class="text-[var(--text-muted)] mb-2 text-sm">{{ __('messages.footer_tagline') }}</p>
      <p class="text-[var(--text-muted)] text-xs opacity-80">{{ __('messages.footer_copyright', ['year' => date('Y')]) }}</p>
    </div>
  </footer>

  <!-- Mobile Quick-Nav Bar (Logged-in pages only, concise 12px labels) -->
  @auth
    <nav aria-label="Mobile quick navigation"
         class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-[var(--surface)]/95 backdrop-blur-lg border-t border-[var(--border)] px-1.5 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom,0px))] pl-[max(0.375rem,env(safe-area-inset-left,0px))] pr-[max(0.375rem,env(safe-area-inset-right,0px))]">
      <div class="grid grid-cols-5 gap-1 max-w-md mx-auto">
        <a href="{{ route('home') }}"
           aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('home') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
          </svg>
          <span class="truncate max-w-full">{{ __('messages.nav_home') }}</span>
        </a>

        <a href="{{ route('expenses.index') }}"
           aria-current="{{ request()->routeIs('expenses.index', 'expenses.edit') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('expenses.index', 'expenses.edit') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
          </svg>
          <span class="truncate max-w-full">{{ __('messages.nav_expenses') }}</span>
        </a>

        <a href="{{ route('expenses.create') }}"
           aria-current="{{ request()->routeIs('expenses.create') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('expenses.create') ? 'bg-blue-600 text-white' : 'text-[var(--accent-blue)] bg-blue-500/10 hover:bg-blue-500/20' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
          </svg>
          <span class="truncate max-w-full">{{ __('messages.nav_add') }}</span>
        </a>

        <a href="{{ route('wallets.index') }}"
           aria-current="{{ request()->routeIs('wallets.*') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('wallets.*') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
          </svg>
          <span class="truncate max-w-full">{{ __('messages.nav_wallets') }}</span>
        </a>

        <a href="{{ route('planning.index') }}"
           aria-current="{{ request()->routeIs('planning.*') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('planning.*') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
          </svg>
          <span class="truncate max-w-full">{{ __('messages.nav_planning') }}</span>
        </a>
      </div>
    </nav>
  @endauth

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const mobileMenuBtn = document.getElementById('mobile-menu-btn');
      const mobileMenu = document.getElementById('mobile-menu');

      if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function() {
          const isHidden = mobileMenu.classList.toggle('hidden');
          mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
        });
      }

      const themeMeta = document.querySelector('meta[name="color-scheme"]');
      const themeBtn = document.getElementById('theme-toggle-btn');

      function getSystemScheme() {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      }

      function getRenderedScheme() {
        const content = themeMeta.content;
        if (content === 'dark' || content === 'light') return content;
        return getSystemScheme();
      }

      function applyScheme(value) {
        themeMeta.content = value === 'light' || value === 'dark' ? value : 'light dark';
        window.dispatchEvent(new CustomEvent('themechange', { detail: { scheme: getRenderedScheme() } }));
      }

      if (themeBtn && themeMeta) {
        themeBtn.addEventListener('click', function() {
          const target = getRenderedScheme() === 'dark' ? 'light' : 'dark';
          const system = getSystemScheme();
          try {
            if (target === system) {
              localStorage.removeItem('color-scheme');
              applyScheme('light dark');
            } else {
              localStorage.setItem('color-scheme', target);
              applyScheme(target);
            }
          } catch (e) {
            applyScheme(target);
          }
        });

        window.addEventListener('storage', function(e) {
          if (e.key === 'color-scheme') {
            applyScheme(e.newValue || 'light dark');
          }
        });
      }

      document.querySelectorAll('[data-rp-target]').forEach(function(input) {
        const target = document.getElementById(input.dataset.rpTarget);
        if (!target) return;
        const updateHint = function() {
          const raw = parseInt(input.value, 10);
          if (!isNaN(raw) && raw > 0) {
            target.textContent = 'Rp ' + raw.toLocaleString('id-ID');
            target.classList.remove('hidden');
          } else {
            target.textContent = '';
            target.classList.add('hidden');
          }
        };
        input.addEventListener('input', updateHint);
        updateHint();
      });

      document.querySelectorAll('[data-password-toggle]').forEach(function(btn) {
        const input = document.getElementById(btn.dataset.passwordToggle);
        if (!input) return;
        btn.addEventListener('click', function() {
          const showing = input.type === 'text';
          input.type = showing ? 'password' : 'text';
          btn.setAttribute('aria-pressed', String(!showing));
          btn.setAttribute('aria-label', showing ? btn.dataset.labelShow : btn.dataset.labelHide);
          const eyeOpen = btn.querySelector('[data-eye-open]');
          const eyeClosed = btn.querySelector('[data-eye-closed]');
          if (eyeOpen && eyeClosed) {
            eyeOpen.classList.toggle('hidden', !showing);
            eyeClosed.classList.toggle('hidden', showing);
          }
        });
      });

      if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = function(e, dialog) {
          const r = dialog.getBoundingClientRect();
          return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        document.querySelectorAll('dialog[closedby="any"]').forEach(function(dialog) {
          let pressedOutside = false;
          dialog.addEventListener('pointerdown', function(e) { pressedOutside = outside(e, dialog); });
          dialog.addEventListener('pointerup', function(e) { if (pressedOutside && outside(e, dialog)) dialog.close(); });
        });
      }

      ['success-alert', 'error-alert'].forEach(function(id) {
        if (document.getElementById(id)) {
          setTimeout(function() { dismissAlert(id); }, 3500);
        }
      });
    });

    function dismissAlert(alertId) {
      const alertEl = document.getElementById(alertId);
      if (alertEl) {
        alertEl.classList.add('alert-dismissing');
        setTimeout(function() { alertEl.remove(); }, 400);
      }
    }

    function showInlineToast(message, type) {
      const container = document.getElementById('flash-container');
      if (!container) return;
      const isErr = type === 'error';
      const el = document.createElement('div');
      el.className = (isErr
        ? 'bg-red-500/15 border-red-500/35 text-[var(--danger-text)]'
        : 'bg-emerald-500/15 border-emerald-500/35 text-[var(--success-text)]') +
        ' border px-4 py-3 rounded-xl shadow-sm flex items-center gap-3 fade-in';
      const span = document.createElement('span');
      span.className = 'font-medium flex-1 text-sm';
      span.textContent = message;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('aria-label', @json(__('messages.close')));
      btn.className = 'p-1 opacity-75 hover:opacity-100';
      btn.textContent = '✕';
      btn.onclick = function() { el.remove(); };
      el.appendChild(span);
      el.appendChild(btn);
      container.innerHTML = '';
      container.appendChild(el);
      setTimeout(function() { if (el.parentNode) el.remove(); }, 4000);
    }

    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js').catch(function() {});
      });
    }
  </script>
</body>
</html>