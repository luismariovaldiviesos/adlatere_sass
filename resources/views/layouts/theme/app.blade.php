<!DOCTYPE html>

<html lang="es" class="light">
    <!-- BEGIN: Head -->
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link href="{{ asset('dist/images/logo.svg')}}" rel="shortcut icon">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Sistema FAstFooD">
        <meta name="keywords" content="ventas,sistema,web,envio,comida,restaurante,ordenes,express,pantalla,táctil">
        <meta name="author" content="khipu.com">
        <title>{{ $title ?? 'Adlatere SaaS' }}</title>
        <meta name="referrer" content="strict-origin-when-cross-origin">
        <!-- BEGIN: CSS Assets-->
        <link rel="stylesheet" href="{{ asset('dist/css/app.css')}}" />
        <link rel="stylesheet" href="{{ asset('css/all.css')}}" />
        <link rel="stylesheet" href="{{ asset('css/snackbar.min.css')}}" />
        <link rel="stylesheet" href="{{ asset('css/snackbar.min.css')}}" />

        <link rel="stylesheet" href="{{ asset('css/mc-calendar.min.css')}}" />
        <script src="{{ asset('js/mc-calendar.min.js') }}"></script>

        <link rel="stylesheet" href="{{ asset('css/apexcharts.css') }}" />
        <script src="{{ asset('js/apexcharts.js') }}"></script>

        {{-- estilos personalizados  --}}
        <style>
            .image-fit>img{
                object-fit: containt !important;
            }

            nav p {
                display: none !important;
            }

            .mobile-menu-toggle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 42px;
                height: 42px;
                margin-left: auto;
                border: 0;
                border-radius: 10px;
                background: rgba(255,255,255,.12);
                cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }

            .mobile-menu-toggle:active {
                transform: scale(.96);
            }

            .mobile-menu-overlay {
                position: fixed;
                inset: 0;
                z-index: 10010;
                background: rgba(8, 20, 48, .62);
                -webkit-backdrop-filter: blur(2px);
                backdrop-filter: blur(2px);
            }

            .mobile-menu-overlay.hidden {
                display: none !important;
            }

            .mobile-menu-open {
                overflow: hidden;
            }

            @media (max-width: 767px) {
                html,
                body.main {
                    max-width: 100%;
                    overflow-x: hidden;
                }

                body.main {
                    padding-top: .5rem;
                    padding-bottom: .5rem;
                }

                .content {
                    border-radius: 0;
                    padding-left: .75rem;
                    padding-right: .75rem;
                    padding-bottom: 4rem;
                    min-height: calc(100vh - 1rem);
                }

                .top-bar {
                    height: 58px;
                    padding-left: 0;
                    padding-right: 0;
                }

                .top-bar .breadcrumb {
                    min-width: 0;
                }

                .top-bar .empresa-info span {
                    display: block;
                    max-width: 52vw;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                .top-bar .dropdown-menu {
                    right: 0;
                    left: auto;
                    max-width: calc(100vw - 1.5rem);
                }

                .mobile-menu {
                    margin: -.5rem -.75rem 1rem;
                }

                .mobile-menu .mobile-menu-bar {
                    height: 60px;
                    padding-left: .75rem;
                    padding-right: .75rem;
                }

                /*
                 * El sidebar existente se reutiliza como menú lateral móvil.
                 * No se duplica el menú ni sus componentes Livewire.
                 */
                .side-nav {
                    display: block !important;
                    position: fixed;
                    top: 0;
                    left: 0;
                    bottom: 0;
                    z-index: 10020;
                    width: min(86vw, 330px);
                    height: 100vh;
                    max-height: 100vh;
                    padding: 1rem .75rem 2rem;
                    overflow-x: hidden;
                    overflow-y: auto;
                    background: linear-gradient(180deg, #1c3faa, #16337f);
                    box-shadow: 18px 0 45px rgba(4, 13, 35, .35);
                    transform: translateX(-105%);
                    transition: transform .25s ease;
                }

                .mobile-menu-open .side-nav {
                    transform: translateX(0);
                }

                .side-nav > a.intro-x {
                    padding-left: .5rem;
                    padding-top: 0;
                }

                .side-nav .side-nav__devider {
                    margin: 12px 0;
                }

                .side-nav .side-menu__group-title {
                    padding-left: .5rem;
                    color: #cbdcff;
                    font-size: 10px;
                }

                .side-nav .side-menu {
                    height: auto;
                    min-height: 46px;
                    margin: 2px 0;
                    padding: 10px 12px;
                    border-radius: 9px;
                }

                .side-nav .side-menu__title {
                    margin-left: 10px;
                    font-size: 13px;
                }

                .side-nav .side-menu__sub-icon {
                    margin-right: 4px;
                }

                .side-nav .side-menu__sub-icon svg {
                    width: 16px;
                    height: 16px;
                }

                .side-nav ul {
                    margin-left: 0;
                    margin-right: 0;
                }

                .content .box,
                .content .intro-y.box {
                    border-radius: 12px;
                }

                .content .table {
                    font-size: 12px;
                }

                .content .table > thead > tr > th,
                .content .table > tbody > tr > td {
                    padding: .55rem .45rem;
                }

                .content .overflow-x-auto,
                .content .table-responsive {
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                }

                .content .modal-dialog {
                    max-width: calc(100vw - 1rem);
                    margin: .5rem auto;
                }

                .content .modal-content {
                    border-radius: 12px;
                }

                .content .dropdown-menu {
                    max-width: calc(100vw - 1.5rem);
                }

                .content .document-editor {
                    height: auto !important;
                    min-height: 55vh;
                }

                .content #editor-actividad-hoja,
                .content #editor-consulta-hoja,
                .content #editor-tarea-hoja {
                    width: 100% !important;
                    min-width: 0 !important;
                    min-height: 50vh !important;
                    padding: 1rem !important;
                }

                .content .ql-toolbar.ql-snow {
                    white-space: normal;
                    padding: 6px !important;
                }

                .content .ql-toolbar.ql-snow .ql-formats {
                    margin-right: 5px;
                }

                .content .ql-toolbar.ql-snow button {
                    margin: 1px;
                }
            }

            @media (min-width: 768px) and (max-width: 1279px) {
                .content {
                    padding-left: 1.25rem;
                    padding-right: 1.25rem;
                }
            }
        </style>

        <!-- END: CSS Assets-->

        <!-- para livewire ---------------------------->

        <livewire:styles />

        <!-- para livewire ---------------------------->

        <!-- para livewire ---------------------------->
    
    <!-- Google Analytics -->
    @if(env('GOOGLE_ANALYTICS_ID'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ env('GOOGLE_ANALYTICS_ID') }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ env('GOOGLE_ANALYTICS_ID') }}');
    </script>
    @endif
    <!-- End Google Analytics -->

    </head>
    <!-- END: Head -->
    <body class="main">
            <!-- BEGIN: Mobile Menu -->

                @include('layouts.theme.mobile-menu')
            <!-- END: Mobile Menu -->
            <div class="flex">

            <!-- BEGIN: Side Menu -->
                @include('layouts.theme.sidebar')
            <!-- END: Side Menu -->

            <!-- BEGIN: Content -->
            <div class="content">
                <!-- BEGIN: Top Bar -->
                @include('layouts.theme.topbar')
                <!-- END: Top Bar -->
    {{-- ********************slot nos permite desplegar cafda uno de los componentes en la seccion content --}}
                {{ $slot }}
    {{-- **********************slot nos permite desplegar cafda uno de los componentes en la seccion content --}}
            </div>

            <!-- END: Content -->
        </div>

        <!-- BEGIN: Dark Mode Switcher-->
        {{-- <div data-url="side-menu-dark-dashboard-overview-1.html" class="dark-mode-switcher cursor-pointer shadow-md fixed bottom-0 right-0 box dark:bg-dark-2 border rounded-full w-40 h-12 flex items-center justify-center z-50 mb-10 mr-10">
            <div class="mr-4 text-gray-700 dark:text-gray-300">Dark Mode</div>
            <div class="dark-mode-switcher__toggle border"></div>
        </div> --}}
        <!-- END: Dark Mode Switcher-->
        <script>
            window.livewire_app_url = "{{ request()->root() }}";
        </script>
        <livewire:scripts />
        <script>
            if (window.Livewire && window.Livewire.onPageExpired) {
                window.Livewire.onPageExpired(function () {
                    window.location.reload();
                });
            }
        </script>
        <!-- BEGIN: JS Assets-->
            @include('layouts.theme.footer')
        <!-- END: JS Assets-->


         <!-- para livewire ---------------------------->



         <!-- para livewire ---------------------------->




      

       
    </body>
</html>
