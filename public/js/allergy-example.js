(() => {
    const example = document.querySelector(".allergy-example");
    if (!example || !("IntersectionObserver" in window)) return;
    const motion = matchMedia("(prefers-reduced-motion: reduce)");
    if (motion.matches) return;

    const observer = new IntersectionObserver(([entry]) => {
        if (entry.intersectionRatio < 0.3) return;
        observer.disconnect();
        example.classList.remove("is-pending");
        example.classList.add("is-playing");
    }, { threshold: 0.3 });

    function observeExample() {
        observer.observe(example);
    }

    motion.addEventListener("change", () => {
        window.removeEventListener("scroll", observeExample);
        observer.disconnect();
        example.classList.remove("is-pending", "is-playing");
    }, { once: true });

    example.classList.add("is-pending");
    window.addEventListener("scroll", observeExample, { once: true, passive: true });
})();
