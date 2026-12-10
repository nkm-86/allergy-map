// Retain the reserved image area and placeholder if an image fails to load.
document.querySelectorAll('.restaurant-image img, .map-restaurant-image img').forEach(image => {
    const showPlaceholder = () => { image.hidden = true; };
    image.addEventListener('error', showPlaceholder);
    if (image.complete && image.naturalWidth === 0) showPlaceholder();
});

const pressedCards = new Map();
document.addEventListener('pointerdown', event => {
    if (event.pointerType !== 'touch') return;
    const card = event.target.closest('.restaurant-card, .map-restaurant-card, .related-card');
    if (!card) return;
    pressedCards.set(event.pointerId, card);
    card.classList.add('is-pressed');
}, { passive: true });

function releaseCard(event) {
    const card = pressedCards.get(event.pointerId);
    if (!card) return;
    pressedCards.delete(event.pointerId);
    const clear = () => {
        if (![...pressedCards.values()].includes(card)) card.classList.remove('is-pressed');
    };
    if (event.type === 'pointercancel') clear();
    else window.setTimeout(clear, 100);
}

document.addEventListener('pointerup', releaseCard, { passive: true });
document.addEventListener('pointercancel', releaseCard, { passive: true });
