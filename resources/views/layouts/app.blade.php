<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" 
      x-data="{ 
        darkMode: localStorage.getItem('darkMode') !== 'false',
        sidebarOpen: true
      }" 
      :class="darkMode ? 'dark' : ''" 
      x-init="
        $watch('darkMode', val => localStorage.setItem('darkMode', val));
      ">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} - {{ config('app.name', 'Simple Akunting') }}</title>

    <!-- PWA -->
    <meta name="theme-color" content="#e86c25">
    <link rel="manifest" href="{{ global_asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ global_asset('images/logo_sa.png') }}">
    <link rel="icon" type="image/png" href="{{ global_asset('images/logo_sa.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Simple Akunting">


    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    <!-- Dark mode: prevent flash of light theme -->
    <script>
      if (localStorage.getItem('darkMode') !== 'false') {
        document.documentElement.classList.add('dark');
      }
    </script>

    <!-- Scripts (includes Alpine.js with Collapse plugin) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Light mode overrides */
        html:not(.dark) body { background-color: #f6f8f7; color: #1a2e22; }
        html:not(.dark) .bg-background-dark { background-color: #ffffff; }
        html:not(.dark) .bg-surface-dark { background-color: #f0f4f2; }
        html:not(.dark) .bg-surface-dark\/30 { background-color: rgba(240, 244, 242, 0.8); }
        html:not(.dark) .bg-surface-highlight { background-color: #e5ede8; }
        html:not(.dark) .border-border-dark { border-color: #d1e0d7; }
        html:not(.dark) .text-white { color: #1a2e22; }
        html:not(.dark) .text-text-muted { color: #5a7d68; }
        
        /* Dropdown option text fix */
        html:not(.dark) select option { background-color: #ffffff; color: #1a2e22; }
        html.dark select option { background-color: #1a2e22; color: #ffffff; }

        /* Print Styles - Corporate Aesthetic (SimpleAkunting v3-6 Standard) */
        @page {
            margin: 14mm 12mm;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Hide sidebar, navigation, controls, buttons, forms, scrollbars */
            aside,
            header button,
            header select,
            header input,
            header .relative,
            header .border-border-dark,
            form,
            .no-print,
            .mb-6.p-4.rounded-xl.border,
            .print\:hidden,
            div.fixed,
            button,
            select,
            input,
            .export-dropdown,
            [x-show="sidebarOpen"] {
                display: none !important;
            }
            
            body, main, html, .min-h-screen {
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #0f172a !important;
                font-size: 9.5pt !important;
                line-height: 1.4 !important;
                display: block !important;
                min-height: 0 !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            
            main {
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            
            header {
                background: transparent !important;
                border-bottom: 2px solid #0f172a !important;
                position: static !important;
                padding: 0 0 10px 0 !important;
                margin-bottom: 16px !important;
            }
            
            .p-4, .sm:p-8, .p-6, .p-8 {
                padding: 0 !important;
                margin: 0 !important;
            }
            
            .rounded-2xl, .rounded-xl, .border, .bg-surface-dark\/30, .bg-surface-highlight\/30, .bg-surface-dark {
                border-color: #e2e8f0 !important;
                background: transparent !important;
                box-shadow: none !important;
            }
            
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                margin-top: 10px !important;
                font-size: 9pt !important;
            }
            
            thead tr {
                background-color: #0f172a !important;
                color: #ffffff !important;
            }

            th {
                background-color: #0f172a !important;
                color: #ffffff !important;
                border: 1px solid #0f172a !important;
                padding: 7px 8px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                font-size: 8pt !important;
                letter-spacing: 0.3px !important;
            }
            
            td {
                color: #1e293b !important;
                border: 0.5pt solid #e2e8f0 !important;
                padding: 6px 8px !important;
            }

            tbody tr:nth-child(even) {
                background-color: #f8fafc !important;
            }
            
            tfoot tr td {
                background-color: #f1f5f9 !important;
                border-top: 1.5pt solid #0f172a !important;
                border-bottom: 1.5pt solid #0f172a !important;
                font-weight: 700 !important;
                color: #0f172a !important;
            }
            
            h1, h2, h3, h4, h5, h6 {
                color: #0f172a !important;
            }

            p, span {
                color: #1e293b !important;
            }
            
            /* Ensure multi-column grids display in a clean stacked format on A4 paper */
            .grid {
                display: block !important;
            }
            
            .grid > div {
                margin-bottom: 20px !important;
                page-break-inside: avoid !important;
            }
        }
    </style>
</head>
<body class="font-body antialiased bg-background-dark dark:bg-background-dark text-white min-h-screen">
    <div class="flex min-h-screen">

        {{-- ============================================ --}}
        {{-- DESKTOP SIDEBAR (lg+): in flex flow, sticky  --}}
        {{-- ============================================ --}}
        <aside class="hidden lg:block sticky top-0 h-screen flex-shrink-0 overflow-hidden border-r border-border-dark bg-background-dark"
               style="transition: width 0.3s ease;"
               :style="{ width: sidebarOpen ? '18rem' : '0px' }">
            <div style="width: 18rem;" class="h-full flex flex-col">
                @include('layouts.partials.sidebar-content')
            </div>
        </aside>

        {{-- ============================================ --}}
        {{-- MOBILE SIDEBAR (<lg): fixed overlay          --}}
        {{-- ============================================ --}}
        {{-- Backdrop --}}
        <div x-show="sidebarOpen" 
             @click="sidebarOpen = false"
             x-transition.opacity
             class="fixed inset-0 bg-black/50 z-40 lg:hidden" x-cloak></div>
        {{-- Sidebar drawer --}}
        <aside class="fixed inset-y-0 left-0 z-50 w-72 h-screen bg-background-dark border-r border-border-dark transition-transform duration-300 lg:hidden"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="w-72 h-full flex flex-col">
                @include('layouts.partials.sidebar-content')
            </div>
        </aside>

        {{-- ============================================ --}}
        {{-- MAIN CONTENT                                 --}}
        {{-- ============================================ --}}
        <main class="flex-1 min-w-0 min-h-screen overflow-x-hidden">
            @if(request()->routeIs('reports.*'))
                @php
                    $printCompany = auth()->user()?->company ?? \App\Models\Company::first();
                @endphp
                {{-- Kop Surat Resmi Korporasi (Print Only) --}}
                <div class="hidden print:block mb-4">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; padding-bottom: 10px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            @if(!empty($printCompany?->logo) && file_exists(public_path('storage/' . $printCompany->logo)))
                                <img src="{{ asset('storage/' . $printCompany->logo) }}" alt="{{ $printCompany->name }}" style="height: 54px; width: 54px; object-fit: contain; border-radius: 6px;">
                            @else
                                <div style="width: 50px; height: 50px; background-color: #0f172a; border: 2px solid #f59e0b; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #f59e0b; font-size: 18pt; font-weight: 800; flex-shrink: 0;">
                                    {{ strtoupper(substr($printCompany->name ?? 'S', 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <div style="font-size: 13.5pt; font-weight: 800; color: #0f172a; line-height: 1.2;">
                                    {{ $printCompany->name ?? 'Nama Perusahaan' }}
                                </div>
                                <div style="font-size: 8.5pt; color: #475569; line-height: 1.35; margin-top: 2px;">
                                    @if(!empty($printCompany?->address))
                                        {{ $printCompany->address }}<br>
                                    @endif
                                    @if(!empty($printCompany?->phone) || !empty($printCompany?->email))
                                        @if(!empty($printCompany?->phone))<strong>Telp:</strong> {{ $printCompany->phone }}@endif
                                        @if(!empty($printCompany?->phone) && !empty($printCompany?->email)) &bull; @endif
                                        @if(!empty($printCompany?->email))<strong>Email:</strong> {{ $printCompany->email }}@endif
                                        <br>
                                    @endif
                                    @if(!empty($printCompany?->npwp))
                                        <strong>NPWP:</strong> {{ $printCompany->npwp }}
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div style="text-align: right; flex-shrink: 0;">
                            <span style="display: inline-block; background-color: #0f172a; color: #f59e0b; font-size: 7.5pt; font-weight: 700; letter-spacing: 0.8px; padding: 3px 9px; border-radius: 4px; border: 1px solid #f59e0b; text-transform: uppercase;">
                                SAK-EP
                            </span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 5px;">
                                Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
                            </div>
                        </div>
                    </div>
                    <div style="border-top: 2px solid #0f172a; margin-bottom: 2px;"></div>
                    <div style="border-top: 1px solid #cbd5e1;"></div>
                </div>
            @endif

            <!-- Header with toggle -->
            <header class="sticky top-0 z-10 bg-background-dark/95 backdrop-blur border-b border-border-dark">
                <div class="px-4 sm:px-8 py-4">
                    <div class="flex items-center gap-4">
                        <!-- Sidebar Toggle (always visible) -->
                        <button @click="sidebarOpen = !sidebarOpen" 
                                class="text-white hover:text-primary transition flex-shrink-0"
                                :title="sidebarOpen ? 'Tutup Sidebar' : 'Buka Sidebar'">
                            <span class="material-symbols-outlined text-xl" x-text="sidebarOpen ? 'menu_open' : 'menu'"></span>
                        </button>
                        
                        @if(isset($header))
                        <div class="flex-1">
                            {{ $header }}
                        </div>
                        @endif
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div class="p-4 sm:p-8">
                {{ $slot }}
            </div>

            @if(request()->routeIs('reports.*'))
                {{-- Otorisasi Tanda Tangan Pejabat (Print Only) --}}
                <div class="hidden print:block mt-8 pt-4" style="page-break-inside: avoid;">
                    <div style="text-align: right; font-size: 9pt; color: #334155; margin-bottom: 14px;">
                        {{ \App\Helpers\ReportHelper::extractCity($printCompany->address ?? '') }},
                        {{ \App\Helpers\ReportHelper::formatDate(now(), 'd F Y') }}
                    </div>
                    <table style="width: 100%; border-collapse: collapse; border: none;">
                        <tr>
                            <td style="width: 50%; text-align: center; vertical-align: top; padding: 8px 16px; border: none !important;">
                                <div style="font-size: 9pt; color: #475569; margin-bottom: 2px;">Mengetahui,</div>
                                <div style="font-size: 9pt; font-weight: 700; color: #0f172a; margin-bottom: 48px;">
                                    {{ $printCompany->director_title ?? 'Direktur Utama' }}
                                </div>
                                <div style="border-bottom: 1px solid #0f172a; width: 65%; margin: 0 auto 4px auto;"></div>
                                <div style="font-size: 9.5pt; font-weight: 700; color: #0f172a;">
                                    {{ $printCompany->director_name ?? '(____________________)' }}
                                </div>
                            </td>
                            <td style="width: 50%; text-align: center; vertical-align: top; padding: 8px 16px; border: none !important;">
                                <div style="font-size: 9pt; color: #475569; margin-bottom: 2px;">Menyetujui,</div>
                                <div style="font-size: 9pt; font-weight: 700; color: #0f172a; margin-bottom: 48px;">
                                    {{ $printCompany->secretary_title ?? 'Kepala Keuangan' }}
                                </div>
                                <div style="border-bottom: 1px solid #0f172a; width: 65%; margin: 0 auto 4px auto;"></div>
                                <div style="font-size: 9.5pt; font-weight: 700; color: #0f172a;">
                                    {{ $printCompany->secretary_name ?? '(____________________)' }}
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            @endif
        </main>
    </div>

    <!-- Searchable Select Utility -->
    <script src="{{ asset('js/searchable-select.js') }}"></script>
    
    @stack('scripts')

    <!-- PWA Service Worker -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => console.log('PWA Service Worker registered', reg))
                    .catch(err => console.log('PWA Service Worker failed', err));
            });
        }
    </script>
</body>
</html>

