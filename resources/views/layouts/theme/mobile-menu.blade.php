<div class="mobile-menu md:hidden">
    <div class="mobile-menu-bar">
        <a href="{{ url('/') }}" class="flex mr-auto items-center">
            <img class="w-6" src="{{ asset('dist/images/logo.svg') }}" alt="Adlatere">
            <span class="text-white font-semibold ml-2 text-sm">ADLATERE</span>
        </a>
        <button type="button"
            id="mobile-menu-toggle"
            class="mobile-menu-toggle"
            aria-label="Abrir menú"
            aria-controls="app-sidebar"
            aria-expanded="false">
            <i data-feather="menu" class="w-7 h-7 text-white"></i>
        </button>
    </div>
</div>

<div id="mobile-menu-overlay" class="mobile-menu-overlay hidden"></div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('mobile-menu-toggle');
        const overlay = document.getElementById('mobile-menu-overlay');
        const sidebar = document.querySelector('.side-nav');

        if (!toggle || !overlay || !sidebar) {
            return;
        }

        sidebar.id = 'app-sidebar';

        const setOpen = function (open) {
            document.body.classList.toggle('mobile-menu-open', open);
            overlay.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        };

        toggle.addEventListener('click', function () {
            setOpen(!document.body.classList.contains('mobile-menu-open'));
        });

        overlay.addEventListener('click', function () {
            setOpen(false);
        });

        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (link.getAttribute('href') !== 'javascript:;') {
                    setOpen(false);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 768) {
                setOpen(false);
            }
        });
    });
</script>
