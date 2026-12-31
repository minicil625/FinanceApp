<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="light dark">
  <script>
    try {
      const savedScheme = localStorage.getItem('color-scheme');
      if (savedScheme === 'light' || savedScheme === 'dark') {
        document.querySelector('meta[name="color-scheme"]').content = savedScheme;
      }
    } catch (e) {}
  </script>
  <title>@yield('title', __('messages.app_name'))</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    :root {
      color-scheme: light dark;
      --target-size: 32px;

      /* Semantic surface & WCAG AA+ contrast tokens (light defaults) */
      --bg: #f8fafc;
      --surface: #ffffff;
      --surface-muted: #f1f5f9;
      --sidebar: #f8fafc;
      --border: #e2e8f0;
      --text: #0f172a;
      --text-muted: #475569;
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --accent-blue: #2563eb;
      --accent-purple: #7c3aed;
      --success-text: #047857;
      --danger-text: #dc2626;
      --warning-text: #b45309;
      --cat-purple: #7e22ce;
      --cat-green: #15803d;
      --cat-orange: #c2410c;
      --cat-pink: #be185d;
    }

    @supports (color: light-dark(white, black)) {
      :root {
        --bg: light-dark(#f8fafc, #0b1120);
        --surface: light-dark(#ffffff, #111827);
        --surface-muted: light-dark(#f1f5f9, #1e293b);
        --sidebar: light-dark(#f8fafc, #0f172a);
        --border: light-dark(#e2e8f0, #1f2937);
        --text: light-dark(#0f172a, #f8fafc);
        --text-muted: light-dark(#475569, #94a3b8);
        --primary: light-dark(#2563eb, #3b82f6);
        --primary-hover: light-dark(#1d4ed8, #2563eb);
        --accent-blue: light-dark(#2563eb, #60a5fa);
        --accent-purple: light-dark(#7c3aed, #c084fc);
        --success-text: light-dark(#047857, #34d399);
        --danger-text: light-dark(#dc2626, #f87171);
        --warning-text: light-dark(#b45309, #fbbf24);
        --cat-purple: light-dark(#7e22ce, #c084fc);
        --cat-green: light-dark(#15803d, #4ade80);
        --cat-orange: light-dark(#c2410c, #fb923c);
        --cat-pink: light-dark(#be185d, #f472b6);
      }
    }

    :root:has(> head > meta[name="color-scheme"][content="dark"]) {
      color-scheme: dark;
    }
    :root:has(> head > meta[name="color-scheme"][content="light"]) {
      color-scheme: light;
    }

    /* Fallback token overrides for browsers without light-dark() */
    @supports not (color: light-dark(white, black)) {
      @media (prefers-color-scheme: dark) {
        :root:has(> head > meta[name="color-scheme"][content="light dark"]) {
          --bg: #0b1120;
          --surface: #111827;
          --surface-muted: #1e293b;
          --sidebar: #0f172a;
          --border: #1f2937;
          --text: #f8fafc;
          --text-muted: #94a3b8;
          --primary: #3b82f6;
          --primary-hover: #2563eb;
          --accent-blue: #60a5fa;
          --accent-purple: #c084fc;
          --success-text: #34d399;
          --danger-text: #f87171;
          --warning-text: #fbbf24;
          --cat-purple: #c084fc;
          --cat-green: #4ade80;
          --cat-orange: #fb923c;
          --cat-pink: #f472b6;
        }
      }
      :root:has(> head > meta[name="color-scheme"][content="dark"]) {
        --bg: #0b1120;
        --surface: #111827;
        --surface-muted: #1e293b;
        --sidebar: #0f172a;
        --border: #1f2937;
        --text: #f8fafc;
        --text-muted: #94a3b8;
        --primary: #3b82f6;
        --primary-hover: #2563eb;
        --accent-blue: #60a5fa;
        --accent-purple: #c084fc;
        --success-text: #34d399;
        --danger-text: #f87171;
        --warning-text: #fbbf24;
        --cat-purple: #c084fc;
        --cat-green: #4ade80;
        --cat-orange: #fb923c;
        --cat-pink: #f472b6;
      }
    }

    @media (pointer: coarse) {
      :root {
        --target-size: 44px;
      }
    }

    html {
      scroll-behavior: smooth;
      scroll-padding-top: 5rem;
      scroll-padding-bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));
    }

    body {
      font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
      background-color: var(--bg);
      color: var(--text);
      overflow-wrap: break-word;
    }

    h1, h2, h3 {
      text-wrap: balance;
    }

    p, li {
      text-wrap: pretty;
    }

    :where(button, select, input:not([type="checkbox"], [type="radio"], [type="range"]), nav a) {
      min-block-size: var(--target-size);
    }

    /* High-contrast keyboard focus outline */
    :where(a, button, summary, [tabindex]):focus-visible {
      outline: 2px solid var(--accent-blue);
      outline-offset: 2px;
    }

    /* Theme toggle icon branching (no JS needed to stay synced with OS scheme) */
    .theme-icon-sun {
      display: none;
    }
    .theme-icon-moon {
      display: inline-flex;
    }
    :root:has(> head > meta[name="color-scheme"][content="dark"]) .theme-icon-sun {
      display: inline-flex;
    }
    :root:has(> head > meta[name="color-scheme"][content="dark"]) .theme-icon-moon {
      display: none;
    }
    @media (prefers-color-scheme: dark) {
      :root:has(> head > meta[name="color-scheme"][content="light dark"]) .theme-icon-sun {
        display: inline-flex;
      }
      :root:has(> head > meta[name="color-scheme"][content="light dark"]) .theme-icon-moon {
        display: none;
      }
    }

    /* Animations */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .fade-in {
      animation: fadeIn 0.28s ease-out;
    }

    @keyframes slideOut {
      from { opacity: 1; transform: translateX(0); }
      to { opacity: 0; transform: translateX(100%); }
    }
    .alert-dismissing {
      animation: slideOut 0.4s ease-out forwards;
    }

    @keyframes slideDown {
      from { opacity: 0; transform: translateY(-8px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .mobile-menu-enter {
      animation: slideDown 0.18s ease-out;
    }

    @media (prefers-reduced-motion: reduce) {
      html {
        scroll-behavior: auto;
      }
      .fade-in,
      .alert-dismissing,
      .mobile-menu-enter {
        animation: none !important;
      }
      * {
        transition-duration: 0.01ms !important;
      }
    }

    /* Native modal dialog scroll containment */
    dialog:modal {
      overscroll-behavior: contain;
    }
    dialog::backdrop {
      background: rgba(15, 23, 42, 0.55);
      backdrop-filter: blur(2px);
      overflow: hidden;
      overscroll-behavior: contain;
    }

    /* Form input consistency across themes */
    .app-input {
      background-color: var(--bg);
      color: var(--text);
      border: 1px solid var(--border);
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .app-input:focus {
      outline: none;
      border-color: var(--accent-blue);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent-blue) 20%, transparent);
    }
    .app-input[aria-invalid="true"] {
      border-color: var(--danger-text);
    }
  </style>
</head>
<body class="min-h-screen flex flex-col antialiased">

  <!-- Top Navigation -->
  <header class="bg-[var(--surface)]/90 backdrop-blur-lg border-b border-[var(--border)] sticky top-0 z-50 pt-[env(safe-area-inset-top,0px)]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2.5 sm:py-3.5">
      <div class="flex justify-between items-center gap-2">

        <!-- Left: Logo + Desktop App Links -->
        <div class="flex items-center gap-4 lg:gap-6 min-w-0">
          <a href="{{ session('user_name') ? route('home') : route('welcome') }}" class="group flex items-center gap-2 shrink-0 rounded-lg">
            <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center shrink-0 transition-transform group-hover:scale-105">
              <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <span class="text-lg sm:text-xl font-semibold text-[var(--text)] group-hover:text-[var(--accent-blue)] transition-colors">
              {{ __('messages.app_name') }}
            </span>
          </a>

          @if(session('user_name'))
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
              <a href="{{ route('expenses.create') }}"
                 aria-current="{{ request()->routeIs('expenses.create') ? 'page' : 'false' }}"
                 class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('expenses.create') ? 'bg-blue-600 text-white font-semibold' : 'text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)]' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>{{ __('messages.add_expense') }}</span>
              </a>
            </nav>
          @endif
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

          @if(session('user_name'))
            <!-- Desktop Profile & Logout -->
            <div class="hidden md:flex items-center gap-2">
              <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2 hover:bg-[var(--surface-muted)] px-3 py-1.5 rounded-lg transition-colors">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-400 to-blue-500 rounded-full flex items-center justify-center shrink-0">
                  <span class="text-white text-sm font-semibold">
                    {{ strtoupper(substr(session('user_name'), 0, 1)) }}
                  </span>
                </div>
                <span class="text-sm font-medium text-[var(--text)] max-w-[120px] truncate">{{ session('user_name') }}</span>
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
                <span class="text-white text-xs font-semibold">{{ strtoupper(substr(session('user_name'), 0, 1)) }}</span>
              </div>
            </button>
          @else
            <a href="{{ route('login') }}"
               class="inline-flex items-center justify-center px-4 sm:px-5 py-2 bg-blue-600 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-blue-700 transition-colors">
              {{ __('messages.login') }}
            </a>
          @endif
        </div>
      </div>

      <!-- Mobile Account Dropdown -->
      @if(session('user_name'))
        <div id="mobile-menu" class="hidden md:hidden mt-3 pb-1 border-t border-[var(--border)] pt-3 mobile-menu-enter">
          <div class="space-y-1.5">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 p-2.5 hover:bg-[var(--surface-muted)] rounded-xl transition-colors">
              <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-blue-500 rounded-full flex items-center justify-center shrink-0">
                <span class="text-white font-semibold">
                  {{ strtoupper(substr(session('user_name'), 0, 1)) }}
                </span>
              </div>
              <div class="flex-1 min-w-0">
                <p class="font-medium text-[var(--text)] truncate">{{ session('user_name') }}</p>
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
      @endif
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
  <footer class="py-8 px-4 sm:px-6 bg-[var(--sidebar)] border-t border-[var(--border)] mt-8 {{ session('user_name') ? 'pb-[calc(5.25rem+env(safe-area-inset-bottom,0px))] md:pb-8' : 'pb-[max(2rem,env(safe-area-inset-bottom,0px))]' }}">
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
  @if(session('user_name'))
    <nav aria-label="Mobile quick navigation"
         class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-[var(--surface)]/95 backdrop-blur-lg border-t border-[var(--border)] px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom,0px))] pl-[max(0.5rem,env(safe-area-inset-left,0px))] pr-[max(0.5rem,env(safe-area-inset-right,0px))]">
      <div class="grid grid-cols-4 gap-1 max-w-md mx-auto">
        <a href="{{ route('home') }}"
           aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('home') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
          </svg>
          <span>{{ __('messages.nav_home') }}</span>
        </a>

        <a href="{{ route('expenses.index') }}"
           aria-current="{{ request()->routeIs('expenses.index', 'expenses.edit') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('expenses.index', 'expenses.edit') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
          </svg>
          <span>{{ __('messages.nav_expenses') }}</span>
        </a>

        <a href="{{ route('expenses.create') }}"
           aria-current="{{ request()->routeIs('expenses.create') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('expenses.create') ? 'bg-blue-600 text-white' : 'text-[var(--accent-blue)] bg-blue-500/10 hover:bg-blue-500/20' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
          </svg>
          <span>{{ __('messages.nav_add') }}</span>
        </a>

        <a href="{{ route('profile.edit') }}"
           aria-current="{{ request()->routeIs('profile.*') ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-xs font-medium transition-colors {{ request()->routeIs('profile.*') ? 'text-[var(--accent-blue)] font-semibold bg-blue-500/10' : 'text-[var(--text-muted)] hover:text-[var(--text)]' }}">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
          </svg>
          <span>{{ __('messages.nav_profile') }}</span>
        </a>
      </div>
    </nav>
  @endif

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Mobile account menu toggle
      const mobileMenuBtn = document.getElementById('mobile-menu-btn');
      const mobileMenu = document.getElementById('mobile-menu');

      if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function() {
          const isHidden = mobileMenu.classList.toggle('hidden');
          mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
        });
      }

      // Two-state color-scheme toggle (System default <-> Opposite override)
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

      // Live Rupiah formatting helper for any input with data-rp-target="<hintId>"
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

      // Accessible show/hide password toggles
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

      // Fallback light-dismiss for <dialog closedby="any">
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

      // Auto-dismiss flash alerts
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
  </script>
</body>
</html>