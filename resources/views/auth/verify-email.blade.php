@extends('layouts.app')
@section('title', __('messages.verify_email_title'))

@section('content')

<div class="max-w-md mx-auto my-8">
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-6 sm:p-8 text-center space-y-5">
        <div class="w-14 h-14 bg-blue-500/15 text-[var(--accent-blue)] rounded-2xl flex items-center justify-center mx-auto">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
            </svg>
        </div>

        <div>
            <h1 class="text-2xl font-bold text-[var(--text)]">{{ __('messages.verify_email_title') }}</h1>
            <p class="text-sm text-[var(--text-muted)] mt-2">{{ __('messages.verify_email_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white text-sm font-semibold transition-colors shadow-md">
                {{ __('messages.resend_verification') }}
            </button>
        </form>

        <a href="{{ route('home') }}" class="inline-block text-sm font-semibold text-[var(--accent-blue)] hover:underline">
            {{ __('messages.back_to_home') }}
        </a>
    </div>
</div>

@endsection
