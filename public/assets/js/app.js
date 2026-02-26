(function () {
    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        var sidebar = document.querySelector('[data-sidebar]');
        var overlay = document.querySelector('[data-sidebar-overlay]');
        var openBtn = document.querySelector('[data-sidebar-open]');
        var closeBtn = document.querySelector('[data-sidebar-close]');

        if (sidebar && overlay) {
            var openSidebar = function () {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.documentElement.classList.add('overflow-hidden');
                document.body.classList.add('overflow-hidden');
                if (openBtn) {
                    openBtn.setAttribute('aria-expanded', 'true');
                }
            };

            var closeSidebar = function () {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.documentElement.classList.remove('overflow-hidden');
                document.body.classList.remove('overflow-hidden');
                if (openBtn) {
                    openBtn.setAttribute('aria-expanded', 'false');
                }
            };

            if (openBtn) {
                openBtn.addEventListener('click', function () {
                    openSidebar();
                });
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    closeSidebar();
                });
            }

            overlay.addEventListener('click', function () {
                closeSidebar();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 1024) {
                    overlay.classList.add('hidden');
                    sidebar.classList.remove('-translate-x-full');
                    document.documentElement.classList.remove('overflow-hidden');
                    document.body.classList.remove('overflow-hidden');
                } else {
                    if (!overlay.classList.contains('hidden')) {
                        document.documentElement.classList.add('overflow-hidden');
                        document.body.classList.add('overflow-hidden');
                    }
                }
            });
        }
    });
})();
