(() => {
    function initHeader() {
        const header = document.querySelector(".site-header");
        if (!header) return;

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
                if (y <= 8 || drawer.open || header.matches(":focus-within")) {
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
        opener.addEventListener("click", () => openDrawer(header, drawer, opener));
        drawer.querySelector("button").addEventListener("click", () => closeDrawer(drawer));
        drawer.addEventListener("click", (event) => {
            if (event.target === drawer || event.target.closest("a")) closeDrawer(drawer);
        });
        drawer.addEventListener("close", () => {
            opener.setAttribute("aria-expanded", "false");
            opener.focus({ preventScroll: true });
        });
    }

    function openDrawer(header, drawer, opener) {
        header.classList.remove("is-hidden");
        drawer.showModal();
        opener.setAttribute("aria-expanded", "true");
    }

    function closeDrawer(drawer) {
        drawer.close();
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