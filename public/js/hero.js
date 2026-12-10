(() => {
    const opening = document.querySelector(".hero-opening[data-play]");
    const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    if (!opening || motion.matches || location.hash || typeof opening.showModal !== "function") return;

    const closeOpening = () => {
        if (opening.open) opening.close();
    };

    opening.showModal();
    const timer = window.setTimeout(closeOpening, 1600);
    opening.querySelector("button").addEventListener("click", closeOpening);
    const onMotionChange = (event) => {
        if (event.matches) closeOpening();
    };
    motion.addEventListener("change", onMotionChange);
    opening.addEventListener("close", () => {
        window.clearTimeout(timer);
        motion.removeEventListener("change", onMotionChange);
    }, { once: true });
})();