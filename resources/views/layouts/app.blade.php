<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'TokoKita') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900">
        @php
            $authUser = Auth::user();
            $useSidebar = $authUser && ($authUser->isAdmin() || $authUser->isSeller());
        @endphp

        @if ($useSidebar)
            <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-gray-100 overflow-x-hidden">
                {{-- Overlay mobile sidebar --}}
                <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
                    class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden" style="display: none;"></div>

                {{-- Sidebar mobile drawer --}}
                <div x-show="sidebarOpen" x-transition:enter="transition ease-out duration-200 transform"
                    x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150 transform"
                    x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                    class="fixed inset-y-0 left-0 z-40 lg:hidden shadow-xl" style="display: none;">
                    <x-sidebar />
                </div>

                {{-- Sidebar desktop --}}
                <div class="hidden lg:flex lg:shrink-0 lg:sticky lg:top-0 lg:h-screen">
                    <x-sidebar />
                </div>

                {{-- Main shell --}}
                <div class="flex-1 flex flex-col min-w-0">
                    {{-- Topbar --}}
                    <header class="sticky top-0 z-20 h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" @click="sidebarOpen = true"
                                class="lg:hidden inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:bg-gray-100 focus:outline-none"
                                aria-label="Buka menu navigasi">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                            <span class="lg:hidden font-bold text-emerald-700 tracking-tight">TokoKita</span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">
                                {{ $authUser->role }}
                            </span>

                            <x-dropdown align="right" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-gray-700 rounded-md hover:bg-gray-100 focus:outline-none transition">
                                        <span class="truncate max-w-[140px] sm:max-w-none">{{ $authUser->name }}</span>
                                        <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>

                                <x-slot name="content">
                                    <x-dropdown-link :href="route('profile.edit')">
                                        {{ __('Profile') }}
                                    </x-dropdown-link>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <x-dropdown-link :href="route('logout')"
                                            onclick="event.preventDefault(); this.closest('form').submit();">
                                            {{ __('Log Out') }}
                                        </x-dropdown-link>
                                    </form>
                                </x-slot>
                            </x-dropdown>
                        </div>
                    </header>

                    {{-- Page Heading --}}
                    @if (isset($header))
                        <div class="bg-white border-b border-gray-200">
                            <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                                {{ $header }}
                            </div>
                        </div>
                    @endif

                    {{-- Flash Messages (warning/info global) --}}
                    @if (session('warning') || session('info'))
                        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
                            <x-flash-message />
                        </div>
                    @endif

                    {{-- Page Content --}}
                    <main class="flex-1 min-w-0">
                        {{ $slot }}
                    </main>

                    {{-- Footer --}}
                    <footer class="bg-white border-t border-gray-200 py-4 px-4 sm:px-6 lg:px-8 text-center sm:text-left text-xs text-gray-500">
                        &copy; {{ date('Y') }} <span class="font-semibold text-emerald-700">TokoKita</span> &mdash; Sistem E-Commerce UMKM.
                    </footer>
                </div>
            </div>
        @else
            <div class="min-h-screen flex flex-col bg-gray-100 overflow-x-hidden">
                @include('layouts.navigation')

                @if (isset($header))
                    <header class="bg-white border-b border-gray-200">
                        <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                @if (session('warning') || session('info'))
                    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
                        <x-flash-message />
                    </div>
                @endif

                <main class="flex-1 min-w-0">
                    {{ $slot }}
                </main>

                <footer class="bg-white border-t border-gray-200 py-4 px-4 sm:px-6 lg:px-8 text-center text-xs text-gray-500">
                    &copy; {{ date('Y') }} <span class="font-semibold text-emerald-700">TokoKita</span> &mdash; Sistem E-Commerce UMKM.
                </footer>
            </div>
        @endif
        @stack('scripts')
    </body>
</html>
