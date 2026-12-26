        </main>


        <!-- Dashboard Footer -->
        <footer class="dashboard-footer">

            <div class="dashboard-footer-copyright">

                &copy; <?= date('Y'); ?> Rentara.
                All rights reserved.

            </div>

            <div class="dashboard-footer-signature">

                <i class="bi bi-compass me-1"></i>

                Explore More, Worry Less.

            </div>

        </footer>


    </div>

</div>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

<!-- JavaScript Dashboard -->
<script>

    document.addEventListener('DOMContentLoaded', function () {

        const sidebar = document.getElementById(
            'dashboardSidebar'
        );

        const sidebarToggle = document.getElementById(
            'sidebarToggle'
        );

        const sidebarOverlay = document.getElementById(
            'sidebarOverlay'
        );

        const dashboardWrapper = document.querySelector(
            '.dashboard-wrapper'
        );

        if (
            !sidebar ||
            !sidebarToggle ||
            !sidebarOverlay ||
            !dashboardWrapper
        ) {
            return;
        }

        // Memeriksa ukuran layar
        const mobileScreen = window.matchMedia(
            '(max-width: 991.98px)'
        );

        // Menyesuaikan status tombol sidebar
        function updateSidebarStatus() {

            const isExpanded = mobileScreen.matches
                ? sidebar.classList.contains('show')
                : !dashboardWrapper.classList.contains(
                    'sidebar-collapsed'
                );

            sidebarToggle.setAttribute(
                'aria-expanded',
                String(isExpanded)
            );
        }

        // Menutup sidebar pada perangkat mobile
        function closeMobileSidebar() {

            sidebar.classList.remove('show');

            sidebarOverlay.classList.remove('show');

            updateSidebarStatus();
        }

        // Membuka atau menutup sidebar
        sidebarToggle.addEventListener(
            'click',
            function () {

                if (mobileScreen.matches) {

                    const isOpen = sidebar.classList.toggle(
                        'show'
                    );

                    sidebarOverlay.classList.toggle(
                        'show',
                        isOpen
                    );

                } else {

                    dashboardWrapper.classList.toggle(
                        'sidebar-collapsed'
                    );
                }

                updateSidebarStatus();
            }
        );

        // Menutup sidebar saat overlay diklik
        sidebarOverlay.addEventListener(
            'click',
            closeMobileSidebar
        );

        // Menutup sidebar mobile dengan tombol Escape
        document.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key === 'Escape' &&
                    mobileScreen.matches &&
                    sidebar.classList.contains('show')
                ) {

                    closeMobileSidebar();

                    sidebarToggle.focus();
                }
            }
        );

        // Menyesuaikan sidebar saat ukuran layar berubah
        mobileScreen.addEventListener(
            'change',
            function () {

                closeMobileSidebar();

                dashboardWrapper.classList.remove(
                    'sidebar-collapsed'
                );

                updateSidebarStatus();
            }
        );

        updateSidebarStatus();

    });

</script>

</body>

</html>
