(() => {
    const information = document.querySelector(".allergy-information");
    const itemButtons = [...information.querySelectorAll("[data-allergy-item]")];
    const panels = [...information.querySelectorAll(".allergy-item-panel")];
    function selectAllergen(code) {
        const panel = panels.find((item) => item.id === "allergen-" + code);
        if (!panel) return;
        panels.forEach((item) => { item.hidden = item !== panel; });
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
