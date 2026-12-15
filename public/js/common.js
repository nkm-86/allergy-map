(() => {
    function initHeader() {
        const header = document.querySelector(".site-header");
        if (!header || header.dataset.siteHeaderInitialized === "true") return;
        header.dataset.siteHeaderInitialized = "true";

        const drawer = document.querySelector(".site-drawer");
        const opener = header.querySelector(".site-menu-button");
        initScrollVisibility(header, drawer);
        initDrawerMenu(header, drawer, opener);

        const refreshNavigation = () => updateActiveNavigation(header.dataset.sitePage);
        refreshNavigation();
        window.addEventListener("hashchange", refreshNavigation);
        window.addEventListener("pageshow", refreshNavigation);
    }

    function initScrollVisibility(header, drawer) {
        let lastY = Math.max(0, window.scrollY);
        let distance = 0;
        let ticking = false;

        window.addEventListener("scroll", () => {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(() => {
                ticking = false;
                const y = Math.max(0, window.scrollY);
                const delta = y - lastY;
                lastY = y;
                if (y <= 8 || drawer.open || header.classList.contains("is-menu-open") || header.matches(":focus-within")) {
                    header.classList.remove("is-hidden");
                    distance = 0;
                    return;
                }
                if (delta === 0) return;
                distance = Math.sign(distance) === Math.sign(delta) ? distance + delta : delta;
                if (Math.abs(distance) < 16) return;
                header.classList.toggle("is-hidden", distance > 0 && y > header.offsetHeight);
                distance = 0;
            });
        }, { passive: true });
    }

    function initDrawerMenu(header, drawer, opener) {
        if (typeof drawer.showModal !== "function") return;
        opener.hidden = false;
        const closeButton = drawer.querySelector(".site-menu-button");
        let state = "closed";
        let closeTimer = 0;

        opener.addEventListener("click", toggleMenu);
        closeButton.addEventListener("click", closeMenu);
        drawer.addEventListener("click", (event) => {
            if (event.target === drawer || event.target.closest("a")) closeMenu();
        });
        drawer.addEventListener("cancel", (event) => {
            event.preventDefault();
            closeMenu();
        });
        drawer.addEventListener("close", () => {
            window.clearTimeout(closeTimer);
            state = "closed";
            drawer.removeAttribute("data-state");
            header.classList.remove("is-menu-open");
            opener.setAttribute("aria-expanded", "false");
            opener.setAttribute("aria-label", "メニューを開く");
            if (opener.isConnected) opener.focus({ preventScroll: true });
        });

        function openMenu() {
            window.clearTimeout(closeTimer);
            if (state === "open") return;

            header.classList.remove("is-hidden");
            header.classList.add("is-menu-open");
            if (!drawer.open) {
                drawer.dataset.state = "opening";
                drawer.showModal();
                // Establish the closed transform before transitioning into view.
                void drawer.querySelector(".site-drawer-panel").offsetWidth;
            }
            state = "open";
            drawer.dataset.state = "open";
            opener.setAttribute("aria-expanded", "true");
            opener.setAttribute("aria-label", "メニューを閉じる");
        }

        function closeMenu() {
            if (!drawer.open || state === "closing" || state === "closed") return;
            state = "closing";
            drawer.dataset.state = "closing";
            const delay = window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 250;
            closeTimer = window.setTimeout(() => {
                if (state === "closing" && drawer.open) drawer.close();
            }, delay);
        }

        function toggleMenu() {
            if (state === "closed" || state === "closing") openMenu();
            else closeMenu();
        }
    }

    function updateActiveNavigation(page) {
        const isSearch = page === "home" && ["#search", "#notice"].includes(window.location.hash);
        const active = isSearch ? "search" : page;
        document.querySelectorAll("[data-site-nav]").forEach((link) => {
            if (link.dataset.siteNav === active) {
                link.setAttribute("aria-current", isSearch ? "location" : "page");
            } else {
                link.removeAttribute("aria-current");
            }
        });
    }

    initHeader();
})();
