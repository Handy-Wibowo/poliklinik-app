<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Poliklinik' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Instrument+Serif:ital@0;1&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    @vite(['resources/js/app.js','resources/css/app.css'])
</head>

<body>

    <div class="app-wrapper">

        {{-- SIDEBAR --}}
        <div id="appSidebar" class="sidebar-fixed">
            @include('components.partials.sidebar')
        </div>

        {{-- OVERLAY --}}
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        {{-- MAIN --}}
        <div class="main-content">

            @include('components.partials.header')

            <div class="main-scroll">

                @php
                    // Controller lama memakai `success`/`error`, sebagian memakai
                    // `message` + `type`. Keduanya diterima supaya tidak ada pesan
                    // yang hilang tanpa perlu mengubah controller tersebut.
                    $flashPesan = session('success') ?? session('message');
                    $flashTipe = session('success')
                        ? 'success'
                        : (session('error') ? 'error' : (session('type') ?? 'success'));
                    $flashError = session('error');
                @endphp

                @if($flashPesan)
                <div class="alert alert-{{ $flashTipe === 'error' ? 'error' : 'success' }} mb-4 rounded-xl shadow-sm">
                    <i class="fas {{ $flashTipe === 'error' ? 'fa-circle-xmark' : 'fa-check-circle' }}"></i>
                    <span>{{ $flashPesan }}</span>
                </div>
                @endif

                @if($flashError)
                <div class="alert alert-error mb-4 rounded-xl shadow-sm">
                    <i class="fas fa-circle-xmark"></i>
                    <span>{{ $flashError }}</span>
                </div>
                @endif

                {{ $slot }}

            </div>

            @include('components.partials.footer')

        </div>

    </div>

    <script>
        function toggleSidebar(){
            const sidebar=document.getElementById('appSidebar')
            const overlay=document.getElementById('sidebarOverlay')

            sidebar.classList.toggle('open')

            overlay.style.display=
            sidebar.classList.contains('open')
            ? 'block'
            : 'none'
        }

        function toggleFullscreen(){
            const icon=document.getElementById('fsIcon')

            if(!document.fullscreenElement){
                document.documentElement.requestFullscreen()
                icon.className='fas fa-compress'
            }
            else{
                document.exitFullscreen()
                icon.className='fas fa-expand'
            }
        }
    </script>

    @stack('scripts')

</body>

</html>
