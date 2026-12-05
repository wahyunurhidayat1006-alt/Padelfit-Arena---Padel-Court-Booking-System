<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PadelFit Arena | Premium Padel Experience</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    },
                    colors: {
                        appleGray: '#f5f5f7',
                        appleDark: '#1d1d1f'
                    }
                }
            }
        }
    </script>

    <style>
        html {
            scroll-behavior: smooth;
        }

        body {
            background-color: #f5f5f7;
            color: #1d1d1f;
        }

        .glass-nav {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
        }
    </style>
</head>

<body class="antialiased selection:bg-black selection:text-white">

    <!-- Navbar -->
    <nav class="fixed w-full top-0 z-50 glass-nav border-b border-gray-200/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">

                <!-- Logo -->
                <div class="text-xl font-semibold tracking-tight">
                    PadelFit Arena.
                </div>

                <!-- Menu tengah -->
                <div class="space-x-8 text-sm font-medium hidden md:flex">
                    <a href="#courts"
                       class="text-gray-600 hover:text-black transition">
                        Fasilitas
                    </a>

                    <a href="#pricing"
                       class="text-gray-600 hover:text-black transition">
                        Tarif & Promo
                    </a>

                    <a href="#location"
                       class="text-gray-600 hover:text-black transition">
                        Lokasi
                    </a>
                </div>

                <!-- Menu kanan -->
                <div class="flex items-center gap-3">

                    @auth

                        <!-- Dashboard umum -->
                        <a href="{{ route('dashboard') }}"
                           class="text-gray-600 font-medium hover:text-black transition">
                            Dashboard
                        </a>

                        <!-- Admin -->
                        @if(Auth::user()->isAdmin() || Auth::user()->isOwner())
                            <a href="{{ route('admin.dashboard') }}"
                               class="text-gray-600 font-medium hover:text-black transition">
                                Admin
                            </a>
                        @endif

                        <!-- Owner -->
                        @if(Auth::user()->isOwner())
                            <a href="{{ route('owner.dashboard') }}"
                               class="text-gray-600 font-medium hover:text-black transition">
                                Owner
                            </a>
                        @endif

                        <!-- Booking -->
                        <a href="{{ route('booking.index') }}"
                           class="bg-black text-white px-5 py-2 rounded-full text-sm font-medium hover:bg-gray-800 transition shadow-sm">
                            Booking
                        </a>

                        <!-- Logout -->
                        <form action="{{ route('logout') }}"
                              method="POST"
                              class="inline">
                            @csrf

                            <button
                                type="submit"
                                class="text-gray-600 font-medium hover:text-red-600 transition">
                                Keluar
                            </button>
                        </form>

                    @else

                        <!-- Belum login -->
                        <a href="{{ route('login') }}"
                           class="text-gray-600 font-medium hover:text-black transition">
                            Masuk
                        </a>

                        <a href="{{ route('booking.index') }}"
                           class="bg-black text-white px-5 py-2 rounded-full text-sm font-medium hover:bg-gray-800 transition shadow-sm">
                            Booking Sekarang
                        </a>

                    @endauth

                </div>

            </div>
        </div>
    </nav>

    <!-- Konten -->
    <main class="pt-16">
        @yield('content')
    </main>

        <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-20 py-12">
        <div class="max-w-7xl mx-auto px-4 text-center text-sm text-gray-500">
            &copy; 2026 PadelFit Arena Enterprise. Apple Developer Academy Portfolio.
        </div>
   </footer>

@stack('scripts')

</body>
</html>
