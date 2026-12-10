(() => {
    const orbit = document.querySelector(".hero-orbit");
    const information = document.querySelector(".allergy-information");
    const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const turnButton = orbit.querySelector(".hero-turn-control");
    const orbitLinks = [...orbit.querySelectorAll("[data-orbit-item]")];
    const categories = [...information.querySelectorAll("[data-allergy-category]")];
    const lists = [...information.querySelectorAll("[data-allergy-list]")];
    const itemButtons = [...information.querySelectorAll("[data-allergy-item]")];
    const panels = [...information.querySelectorAll(".allergy-item-panel")];
    let pausedByUser = false;
    let orbitVisible = !("IntersectionObserver" in window);

    function updateRotation() {
        orbit.classList.toggle("is-rotating", orbitVisible && !pausedByUser && !motion.matches && !document.hidden);
        turnButton.hidden = motion.matches;
        turnButton.textContent = pausedByUser ? "回転を再開" : "回転を停止";
    }

    function setPaused(paused) {
        pausedByUser = paused;
        updateRotation();
    }

    function selectAllergen(code) {
        const panel = panels.find((item) => item.id === "allergen-" + code);
        if (!panel) return;
        const category = panel.dataset.category;
        panels.forEach((item) => { item.hidden = item !== panel; });
        lists.forEach((list) => { list.hidden = list.dataset.allergyList !== category; });
        categories.forEach((button) => {
            button.setAttribute("aria-pressed", button.dataset.allergyCategory === category);
        });
        itemButtons.forEach((button) => {
            button.setAttribute("aria-pressed", button.dataset.allergyItem === code);
        });
        orbitLinks.forEach((link) => {
            if (link.dataset.orbitItem === code) link.setAttribute("aria-current", "true");
            else link.removeAttribute("aria-current");
        });
    }

    function initInformation() {
        const directory = information.querySelector(".allergy-directory");
        const linkedItem = panels.find((item) => "#" + item.id === location.hash);
        selectAllergen(linkedItem ? linkedItem.id.slice("allergen-".length) : itemButtons[0].dataset.allergyItem);
        directory.querySelector("summary").hidden = true;
        directory.open = true;
        information.querySelector(".allergy-browser-controls").hidden = false;

        categories.forEach((button) => {
            button.addEventListener("click", () => {
                if (button.getAttribute("aria-pressed") === "true") return;
                const list = lists.find((item) => item.dataset.allergyList === button.dataset.allergyCategory);
                selectAllergen(list.querySelector("button").dataset.allergyItem);
            });
        });
        itemButtons.forEach((button) => {
            button.addEventListener("click", () => selectAllergen(button.dataset.allergyItem));
        });
    }

    function initOrbit() {
        orbitLinks.forEach((link) => {
            link.addEventListener("click", (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                setPaused(true);
                selectAllergen(link.dataset.orbitItem);
            });
        });

        if ("IntersectionObserver" in window) {
            const observer = new IntersectionObserver(([entry]) => {
                orbitVisible = entry.isIntersecting;
                updateRotation();
            });
            observer.observe(orbit.querySelector(".hero-orbit-stage"));
        }
        turnButton.addEventListener("click", () => setPaused(!pausedByUser));
        document.addEventListener("visibilitychange", updateRotation);
        motion.addEventListener("change", updateRotation);
        updateRotation();
    }

    initInformation();
    initOrbit();
})();
