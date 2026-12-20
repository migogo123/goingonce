<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Token CSRF, lido pelo JavaScript nos pedidos AJAX às rotas /api/... --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'GoingOnce'))</title>

        <!-- Styles -->
        @stack('styles')

        <!-- Scripts -->
        <script src="{{ asset('js/unread.js') }}" defer></script>  
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            /* Long words (names, titles, descriptions) wrap instead of overflowing the page */
            body { overflow-wrap: anywhere; }
            table { overflow-wrap: normal; } /* table cells keep whole words */
        </style>
        @stack('scripts')
    </head>
    <body>
        <header class="sticky top-0 z-10 bg-white border-b-2 border-black">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3 px-4 sm:px-8 py-3">

                {{-- Logo --}}
                <a href="{{ route('home.index') }}" class="font-bold text-2xl shrink-0">GoingOnce</a>

                {{-- Pesquisa: GET para /search?q=... --}}
                <form method="GET" action="{{ route('search') }}" role="search" class="order-last flex w-full xl:order-none xl:w-auto xl:flex-1 xl:max-w-xl">
                    <input type="search" name="q" value="{{ request('q') }}"
                           placeholder="Search auctions" aria-label="Search auctions"
                           class="flex-1 min-w-0 border-2 border-black border-r-0 px-3 py-2 focus:outline-none focus:bg-gray-50">
                    <button type="submit" class="border-2 border-black px-4 font-bold hover:bg-black hover:text-white">
                        Search
                    </button>
                </form>

                <nav class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2 ml-auto">
                    {{-- Administrador autenticado (guard 'admin') --}}
                    @auth('admin')
                        <a href="{{ route('admin.dashboard') }}" class="font-bold hover:underline">Dashboard</a>
                        <span class="max-w-40 truncate text-gray-600" title="{{ Auth::guard('admin')->user()->name }}">{{ Auth::guard('admin')->user()->name }}</span>
                    @endauth

                    {{-- User autenticado (guard 'web') --}}
                    @auth('web')
                        @can('create', App\Models\Auction::class)
                            <x-button :href="route('auctions.create')" class="whitespace-nowrap">Create Auction</x-button>
                        @endcan

                        <a href="{{ route('watchlist.index') }}" class="font-semibold hover:underline">Watchlist</a>

                        <a href="{{ route('notifications.index') }}" aria-label="Notifications" class="relative p-1 hover:text-indigo-700">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            <span id="unread" data-url="{{route('api.notifications.countUnread')}}">{{Auth::guard('web')->user()->unreadNotificationsCount()}}</span>
                        </a>

                        <a href="{{ route('users.show', Auth::guard('web')->user()) }}" class="max-w-40 truncate font-bold hover:underline" title="{{ Auth::guard('web')->user()->name }}">
                            {{ Auth::guard('web')->user()->name }}
                        </a>
                    @endauth

                    {{-- Logout é POST com CSRF, para outros sites não poderem fazer logout ao utilizador --}}
                    @if (Auth::guard('web')->check() || Auth::guard('admin')->check())
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-gray-600 hover:text-black">Logout</button>
                        </form>
                    @endif

                    {{-- Sem sessão em nenhum dos guards (@guest sozinho só verifica o guard 'web') --}}
                    @guest('web')
                        @guest('admin')
                            <a href="{{ route('login') }}" class="font-bold hover:underline">Login</a>
                            <x-button :href="route('register')">Register</x-button>
                        @endguest
                    @endguest
                </nav>
            </div>
        </header>

        <main id="content ">
            {{-- Mensagem flash definida num redirect (ex.: ->withSuccess('...')) --}}
            @if (session('success'))
                <p class="mx-4 sm:mx-8 mt-4 border-2 border-green-800 bg-green-50 px-4 py-3 font-semibold text-green-800" role="status">{{ session('success') }}</p>
            @endif

            {{-- Erros de validação (páginas com erros por campo definem @section('inline_errors') para esconder esta lista) --}}
            @if ($errors->any() && !View::hasSection('inline_errors'))
                <ul class="mx-4 sm:mx-8 mt-4 border-2 border-red-600 bg-red-50 px-4 py-3 text-red-600" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            @yield('content')
        </main>

        <footer class= "flex flex-col items-center gap-1 border-t border-black bg-white text-xl align-center">
            {{-- Links to the static pages, on every page --}}
            <nav aria-label="Footer">
                <ul class="flex flex-wrap justify-center gap-x-6">
                    <li><a href="{{ route('about') }}" class="underline">About Us</a></li>
                    <li><a href="{{ route('features') }}" class="underline">Main Features</a></li>
                    <li><a href="{{ route('faq') }}" class="underline">FAQ</a></li>
                    <li><a href="{{ route('contacts') }}" class="underline">Contact Us</a></li>
                    <li><a href="{{ route('terms') }}" class="underline">Terms of Service</a></li>
                </ul>
            </nav>
            <p>&copy; {{ date('Y') }} GoingOnce · LBAW 2026/27 · lbaw2663</p>
        </footer>
    </body>
</html>