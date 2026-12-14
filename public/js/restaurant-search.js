(() => {
    const filters = document.querySelector(".search-filter-details");
    if (!filters) return;
    const mobile = matchMedia("(max-width: 760px)");
    const update = () => { filters.open = !mobile.matches; };
    update();
    mobile.addEventListener("change", update);
})();
