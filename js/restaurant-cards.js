// Retain the reserved image area and placeholder if an image fails to load.
document.querySelectorAll('.restaurant-image img, .map-restaurant-image img').forEach(image => {
    const showPlaceholder = () => { image.hidden = true; };
    image.addEventListener('error', showPlaceholder);
    if (image.complete && image.naturalWidth === 0) showPlaceholder();
});
