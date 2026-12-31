@extends('layouts.app')
@section('title', __('messages.app_name'))

@section('content')

@php
    $features = [
        ['idx' => 1, 'grad' => 'from-blue-500 to-blue-600',   'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['idx' => 2, 'grad' => 'from-green-500 to-green-600', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['idx' => 3, 'grad' => 'from-purple-500 to-purple-600', 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
        ['idx' => 4, 'grad' => 'from-orange-500 to-orange-600', 'icon' => 'M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13'],
        ['idx' => 5, 'grad' => 'from-pink-500 to-pink-600',   'icon' => 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z'],
        ['idx' => 6, 'grad' => 'from-cyan-500 to-cyan-600',   'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
    ];
@endphp

<div class="space-y-14 sm:space-y-20">

    <!-- Hero Section -->
    <section class="pt-2 sm:pt-6">
        <div class="max-w-6xl mx-auto">
            <div class="grid lg:grid-cols-2 gap-10 items-center">

                <!-- Left Content -->
                <div class="space-y-6">
                    <div class="inline-block px-3.5 py-1.5 bg-blue-500/15 text-blue-500 rounded-full text-xs sm:text-sm font-medium">
                        ✨ {{ __('messages.welcome_badge') }}
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-bold text-[var(--text)] leading-tight">
                        {{ __('messages.hero_title_part1') }}
                        <span class="bg-gradient-to-r from-blue-500 to-blue-600 bg-clip-text text-transparent">
                            {{ __('messages.hero_title_part2') }}
                        </span>
                    </h1>

                    <p class="text-base sm:text-lg text-[var(--text-muted)] leading-relaxed">
                        {{ __('messages.hero_description') }}
                    </p>

                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700 shadow-md transition-colors">
                            <span>{{ __('messages.start_tracking') }}</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                            </svg>
                        </a>

                        <a href="#features"
                           class="inline-flex items-center px-6 py-3.5 bg-[var(--surface)] text-[var(--text)] font-semibold rounded-xl border border-[var(--border)] hover:bg-[var(--surface-muted)] transition-colors">
                            {{ __('messages.learn_more') }}
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="flex flex-wrap gap-6 sm:gap-8 pt-6 border-t border-[var(--border)]">
                        <div>
                            <div class="text-2xl sm:text-3xl font-bold text-[var(--text)]">10K+</div>
                            <div class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.stat_active_users') }}</div>
                        </div>
                        <div>
                            <div class="text-2xl sm:text-3xl font-bold text-[var(--text)]">$2M+</div>
                            <div class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.stat_expenses_tracked') }}</div>
                        </div>
                        <div>
                            <div class="text-2xl sm:text-3xl font-bold text-[var(--text)]">4.9★</div>
                            <div class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.stat_user_rating') }}</div>
                        </div>
                    </div>
                </div>

                <!-- Right Visual -->
                <div class="relative">
                    <div class="bg-[var(--surface)] rounded-2xl shadow-xl p-6 sm:p-7 border border-[var(--border)] space-y-5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base sm:text-lg font-semibold text-[var(--text)]">{{ __('messages.monthly_overview') }}</h3>
                            <span class="px-2.5 py-1 bg-emerald-500/15 text-emerald-500 rounded-full text-xs font-semibold">
                                +12.5%
                            </span>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3.5 bg-[var(--bg)] rounded-xl border border-[var(--border)]">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-500/15 rounded-lg flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-[var(--text)]">{{ __('messages.category_shopping') }}</div>
                                        <div class="text-xs text-[var(--text-muted)]">12 {{ __('messages.transactions') }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-semibold text-[var(--text)]">$450</div>
                                    <div class="text-xs text-[var(--text-muted)]">30%</div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between p-3.5 bg-[var(--bg)] rounded-xl border border-[var(--border)]">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-green-500/15 rounded-lg flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-[var(--text)]">{{ __('messages.category_food') }}</div>
                                        <div class="text-xs text-[var(--text-muted)]">24 {{ __('messages.transactions') }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-semibold text-[var(--text)]">$320</div>
                                    <div class="text-xs text-[var(--text-muted)]">21%</div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between p-3.5 bg-[var(--bg)] rounded-xl border border-[var(--border)]">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-purple-500/15 rounded-lg flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-[var(--text)]">{{ __('messages.category_housing') }}</div>
                                        <div class="text-xs text-[var(--text-muted)]">3 {{ __('messages.transactions') }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-semibold text-[var(--text)]">$1,200</div>
                                    <div class="text-xs text-[var(--text-muted)]">49%</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Badge (stacked on narrow screens to prevent horizontal overflow) -->
                    <div class="mt-3 sm:mt-0 sm:absolute sm:-top-4 sm:-right-3 bg-gradient-to-br from-blue-500 to-blue-600 text-white px-4 py-2 rounded-xl shadow-lg inline-block">
                        <div class="text-xs font-medium text-blue-100">{{ __('messages.total_saved') }}</div>
                        <div class="text-lg font-bold">$1,250</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="max-w-6xl mx-auto space-y-8">
        <div class="text-center">
            <div class="inline-block px-3.5 py-1.5 bg-blue-500/15 text-blue-500 rounded-full text-xs sm:text-sm font-medium mb-3">
                🚀 {{ __('messages.powerful_features') }}
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-[var(--text)] mb-2">{{ __('messages.features_title') }}</h2>
            <p class="text-sm sm:text-base text-[var(--text-muted)]">{{ __('messages.features_subtitle') }}</p>
        </div>

        <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-4 sm:gap-6">
            @foreach($features as $feat)
                <div class="bg-[var(--surface)] rounded-2xl p-6 border border-[var(--border)]">
                    <div class="w-12 h-12 bg-gradient-to-br {{ $feat['grad'] }} rounded-xl flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $feat['icon'] }}"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-[var(--text)] mb-2">{{ __('messages.feature' . $feat['idx'] . '_title') }}</h3>
                    <p class="text-sm text-[var(--text-muted)] leading-relaxed">{{ __('messages.feature' . $feat['idx'] . '_description') }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="max-w-6xl mx-auto space-y-8">
        <div class="text-center">
            <div class="inline-block px-3.5 py-1.5 bg-blue-500/15 text-blue-500 rounded-full text-xs sm:text-sm font-medium mb-3">
                📋 {{ __('messages.simple_process') }}
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-[var(--text)] mb-2">{{ __('messages.how_it_works_title') }}</h2>
            <p class="text-sm sm:text-base text-[var(--text-muted)]">{{ __('messages.how_it_works_subtitle') }}</p>
        </div>

        <div class="grid md:grid-cols-3 gap-4 sm:gap-6">
            @foreach([1, 2, 3] as $step)
                <div class="bg-[var(--surface)] rounded-2xl p-6 border border-[var(--border)]">
                    <div class="w-11 h-11 bg-blue-600 text-white rounded-full flex items-center justify-center text-lg font-bold mb-4">
                        {{ $step }}
                    </div>
                    <h3 class="text-lg font-semibold text-[var(--text)] mb-2">{{ __('messages.step' . $step . '_title') }}</h3>
                    <p class="text-sm text-[var(--text-muted)]">{{ __('messages.step' . $step . '_description') }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- CTA Section -->
    <section class="max-w-4xl mx-auto">
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-3xl p-8 sm:p-10 text-center text-white shadow-xl">
            <h2 class="text-2xl sm:text-3xl font-bold mb-3">{{ __('messages.cta_title') }}</h2>
            <p class="text-sm sm:text-base text-blue-100 mb-6 max-w-2xl mx-auto">
                {{ __('messages.cta_description') }}
            </p>
            <div class="flex flex-wrap gap-3 justify-center">
                <a href="{{ route('register') }}"
                   class="px-6 py-3 bg-white text-blue-600 font-semibold rounded-xl hover:bg-blue-50 shadow-md transition-colors">
                    {{ __('messages.cta_start_free') }}
                </a>
                <a href="{{ route('login') }}"
                   class="px-6 py-3 bg-blue-800 text-white font-semibold rounded-xl hover:bg-blue-900 transition-colors">
                    {{ __('messages.cta_sign_in') }}
                </a>
            </div>
            <p class="text-xs text-blue-200 mt-5">{{ __('messages.cta_note') }}</p>
        </div>
    </section>

</div>
@endsection