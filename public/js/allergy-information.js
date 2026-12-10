(() => {
    const information = document.querySelector(".allergy-information");
    const categories = [...information.querySelectorAll("[data-allergy-category]")];
    const lists = [...information.querySelectorAll("[data-allergy-list]")];
    const itemButtons = [...information.querySelectorAll("[data-allergy-item]")];
    const panels = [...information.querySelectorAll(".allergy-item-panel")];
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

    initInformation();
    window.addEventListener("hashchange", () => {
        if (location.hash.startsWith("#allergen-")) {
            selectAllergen(location.hash.slice("#allergen-".length));
        }
    });
})();
