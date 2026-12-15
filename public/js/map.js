(() => {
    'use strict';
    const workspace = document.querySelector('.map-workspace');
    const canvas = document.getElementById('restaurant-map');
    const search = workspace.querySelector('.map-search-section');
    const sheet = workspace.querySelector('.map-restaurant-list');
    const sheetHeading = workspace.querySelector('.map-sheet-heading');
    const listBody = document.getElementById('map-list-body');
    const selected = document.getElementById('map-selected');
    const selectedContent = selected.querySelector('.map-selected-content');
    const message = document.getElementById('map-message');
    const less = document.getElementById('map-sheet-less');
    const more = document.getElementById('map-sheet-more');
    const cards = [...listBody.querySelectorAll('.map-restaurant-card')];
    const mobile = matchMedia('(max-width: 760px)');
    const motion = () => !matchMedia('(prefers-reduced-motion: reduce)').matches;
    const states = ['collapsed', 'normal', 'expanded'];
    const markers = new Map();
    const center = [34.704, 135.5];
    let map;
    let currentMarker;
    let activeCard;
    let selectionOrigin;

    function position(card) {
        const { latitude, longitude } = card.dataset;
        if (!latitude?.trim() || !longitude?.trim()) return null;
        const lat = Number(latitude), lng = Number(longitude);
        return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lat, lng] : null;
    }

    function showMessage(text = '') {
        message.textContent = text;
        message.hidden = !text;
    }

    function setSheet(state) {
        sheet.dataset.sheet = state;
        listBody.hidden = state === 'collapsed';
        less.hidden = state === 'collapsed' || (!mobile.matches && state === 'expanded');
        more.hidden = mobile.matches ? state === 'expanded' : state !== 'collapsed';
        more.textContent = state === 'collapsed' ? '一覧を開く' : '展開';
        more.setAttribute('aria-expanded', String(state !== 'collapsed'));
        less.textContent = mobile.matches ? '縮小' : '一覧を閉じる';
        if (document.activeElement === less && less.hidden) more.focus();
        if (document.activeElement === more && more.hidden) less.focus();
        map?.invalidateSize({ pan: false });
    }

    function stepSheet(direction) {
        if (!mobile.matches) {
            setSheet(direction < 0 ? 'collapsed' : 'normal');
            return;
        }
        const next = states.indexOf(sheet.dataset.sheet) + direction;
        if (states[next]) setSheet(states[next]);
    }

    function configureSheet() {
        if (mobile.matches) sheetHeading.after(selected);
        else workspace.append(selected);
        setSheet(mobile.matches && !activeCard ? 'collapsed' : 'normal');
    }

    function visiblePadding() {
        const top = mobile.matches ? search.offsetTop + search.offsetHeight + 20 : 36;
        const bottom = mobile.matches ? sheet.offsetHeight + 40 : 40;
        const left = mobile.matches ? 28 : search.offsetLeft + search.offsetWidth + 28;
        return { topLeft: [left, top], bottomRight: [36, bottom] };
    }

    function focusPosition(point, zoom) {
        const { topLeft, bottomRight } = visiblePadding();
        const delta = L.point(topLeft).subtract(L.point(bottomRight)).divideBy(2);
        const target = map.unproject(map.project(point, zoom).subtract(delta), zoom);
        map.setView(target, zoom, { animate: motion() });
    }

    function markSelection(card) {
        const activeMarker = markers.get(card);
        cards.forEach(item => {
            item.classList.toggle('is-selected', item === card);
            item.querySelector('.show-on-map').setAttribute('aria-pressed', String(item === card));
        });
        for (const marker of new Set(markers.values())) {
            const isActive = marker === activeMarker;
            const element = marker.getElement();
            element?.classList.toggle('is-active', isActive);
            const number = element?.querySelector(':scope > span');
            if (number) number.textContent = isActive ? card.querySelector('.card-number').textContent : marker.options.restaurantNumber;
            marker.setZIndexOffset(isActive ? 1000 : 0);
        }
    }

    function selectCard(card, origin, fromMarker = false) {
        activeCard = card;
        selectionOrigin = origin;
        markSelection(card);
        if (sheet.dataset.sheet === 'collapsed') setSheet('normal');
        const cardCopy = card.cloneNode(true);
        cardCopy.classList.remove('is-selected');
        cardCopy.classList.replace('map-restaurant-card', 'map-selected-card');
        cardCopy.querySelector('.show-on-map').remove();
        const image = cardCopy.querySelector('img');
        if (image) {
            image.loading = 'eager';
            image.addEventListener('error', () => { image.hidden = true; }, { once: true });
        }
        cardCopy.querySelector('.card-actions a').textContent = '店舗詳細を見る';
        selectedContent.replaceChildren(cardCopy);
        selected.hidden = false;

        const marker = markers.get(card);
        if (marker) {
            const zoom = Math.max(map.getZoom(), 17);
            focusPosition(marker.getLatLng(), zoom);
            // Use the final sheet height when the panel has just expanded.
        } else {
            const note = document.createElement('p');
            note.className = 'map-selected-note';
            note.textContent = '店舗の位置は未登録です。住所をご確認ください。';
            selectedContent.append(note);
        }
        if (fromMarker) {
            const offset = card.getBoundingClientRect().top - listBody.getBoundingClientRect().top;
            listBody.scrollTo({ top: listBody.scrollTop + offset - 4, behavior: motion() ? 'smooth' : 'auto' });
        }
    }

    function clearSelection() {
        if (!activeCard) return;
        activeCard = null;
        markSelection(null);
        selected.hidden = true;
        selectedContent.replaceChildren();
    }

    function fitAll(animate = motion()) {
        map.closePopup();
        const points = [...new Set(markers.values())].map(marker => marker.getLatLng());
        const { topLeft, bottomRight } = visiblePadding();
        if (points.length) {
            map.fitBounds(L.latLngBounds(points), { paddingTopLeft: topLeft, paddingBottomRight: bottomRight, maxZoom: 16, animate });
        } else {
            focusPosition(L.latLng(center), 15);
        }
    }

    function buildMarkers(layer) {
        const groups = new Map();
        cards.forEach(card => {
            const point = position(card);
            if (!point) return;
            const key = point.join(',');
            if (!groups.has(key)) groups.set(key, { point, cards: [] });
            groups.get(key).cards.push(card);
        });
        const nameFor = card => card.querySelector('h3').textContent.trim();
        const numberFor = card => Number(card.querySelector('.card-number').textContent.trim());
        groups.forEach(group => {
            const first = group.cards[0];
            const multiple = group.cards.length > 1;
            const title = multiple ? `同じ場所に${group.cards.length}店舗。一覧を開く` : `${numberFor(first)}. ${nameFor(first)}`;
            const badge = multiple ? `<b class="marker-count">${group.cards.length}店</b>` : '';
            const icon = L.divIcon({ className: 'restaurant-marker', html: `<span>${numberFor(first)}</span>${badge}`, iconSize: [42, 42], iconAnchor: [21, 21] });
            const marker = L.marker(group.point, { icon, title, alt: title, keyboard: true, restaurantNumber: numberFor(first) }).addTo(layer);
            const tooltip = document.createElement('span');
            tooltip.textContent = multiple ? `${group.cards.length}店舗` : nameFor(first);
            marker.bindTooltip(tooltip, { direction: 'top', offset: [0, -22] });
            if (multiple) {
                const list = document.createElement('div');
                list.className = 'map-location-list';
                const heading = document.createElement('strong');
                heading.textContent = 'この場所の店舗';
                list.append(heading);
                group.cards.forEach(card => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'map-action';
                    button.textContent = `${numberFor(card)}. ${nameFor(card)}`;
                    button.addEventListener('click', () => {
                        map.closePopup();
                        selectCard(card, marker.getElement(), true);
                    });
                    list.append(button);
                });
                marker.bindPopup(list, { autoPanPaddingTopLeft: L.point(45, 42) });
                marker.on('popupopen', () => list.querySelector('button')?.focus());
                marker.on('popupclose', () => {
                    if (list.contains(document.activeElement) || document.activeElement === document.body) marker.getElement()?.focus({ preventScroll: true });
                });
            } else {
                marker.on('click', () => selectCard(first, marker.getElement(), true));
            }
            group.cards.forEach(card => markers.set(card, marker));
        });
    }

    function setupSheetDrag() {
        let press;
        sheetHeading.addEventListener('pointerdown', event => {
            if (!mobile.matches || !event.isPrimary || event.button !== 0 || event.target.closest('button')) return;
            event.preventDefault();
            press = { id: event.pointerId, y: event.clientY };
            sheetHeading.setPointerCapture(event.pointerId);
        });
        sheetHeading.addEventListener('pointerup', event => {
            if (press?.id !== event.pointerId) return;
            const delta = event.clientY - press.y;
            press = null;
            if (Math.abs(delta) >= 28) stepSheet(delta < 0 ? 1 : -1);
        });
        sheetHeading.addEventListener('pointercancel', () => { press = null; });
    }

    const fallback = canvas.querySelector('.map-fallback');
    if (!window.L) {
        fallback.textContent = '地図を読み込めませんでした。店舗情報は一覧からご覧いただけます。';
        return;
    }

    workspace.classList.add('map-enhanced');
    canvas.replaceChildren();
    map = L.map(canvas, { scrollWheelZoom: false, zoomControl: false }).setView(center, 15);
    configureSheet();
    setupSheetDrag();
    sheet.addEventListener('transitionend', event => {
        if (event.target !== sheet || event.propertyName !== 'height' || !mobile.matches || sheet.dataset.sheet === 'expanded') return;
        const marker = markers.get(activeCard);
        if (marker) focusPosition(marker.getLatLng(), map.getZoom());
    });
    workspace.querySelector('.map-sheet-actions').hidden = false;
    workspace.querySelector('.map-controls').hidden = false;
    less.addEventListener('click', () => stepSheet(-1));
    more.addEventListener('click', () => stepSheet(1));
    mobile.addEventListener('change', () => { configureSheet(); fitAll(false); });
    selected.querySelector('button').addEventListener('click', () => {
        clearSelection();
        selectionOrigin?.focus({ preventScroll: true });
    });
    cards.forEach(card => {
        const button = card.querySelector('.show-on-map');
        button.hidden = false;
        button.setAttribute('aria-pressed', 'false');
        if (!position(card)) button.textContent = '住所を確認';
        button.addEventListener('click', () => selectCard(card, button));
    });

    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    let hasTiles = false;
    const emptyMessage = cards.length ? '店舗の位置は未登録です。一覧から住所をご確認ください。' : '条件に一致する店舗がありません。';
    tiles.on('tileload', () => {
        if (!hasTiles && message.dataset.tileError === 'true') showMessage(markers.size ? '' : emptyMessage);
        hasTiles = true;
    });
    tiles.on('tileerror', () => {
        if (!hasTiles) {
            message.dataset.tileError = 'true';
            showMessage('地図背景を読み込めません。店舗情報は一覧からご確認ください。');
        }
    });
    buildMarkers(L.layerGroup().addTo(map));
    if (!markers.size) showMessage(emptyMessage);

    document.getElementById('map-zoom-in').addEventListener('click', () => map.zoomIn());
    document.getElementById('map-zoom-out').addEventListener('click', () => map.zoomOut());
    const showAll = document.getElementById('show-all');
    showAll.disabled = !markers.size;
    showAll.addEventListener('click', () => { clearSelection(); fitAll(); });
    const locate = document.getElementById('map-locate');
    locate.addEventListener('click', () => {
        if (!navigator.geolocation) {
            showMessage('この環境では現在地を取得できません。');
            return;
        }
        locate.disabled = true;
        showMessage('現在地を取得しています。');
        map.locate({ timeout: 8000 });
    });
    map.on('locationfound', event => {
        locate.disabled = false;
        currentMarker?.remove();
        currentMarker = L.circleMarker(event.latlng, { radius: 7, color: '#fff', weight: 2, fillColor: '#2362a0', fillOpacity: 1 })
            .bindTooltip('現在地').addTo(map);
        focusPosition(event.latlng, 16);
        showMessage();
    });
    map.on('locationerror', () => {
        locate.disabled = false;
        showMessage('現在地を取得できませんでした。位置情報の許可をご確認ください。');
    });

    const updateSize = () => {
        workspace.style.setProperty('--search-panel-height', search.offsetHeight + 'px');
        workspace.style.setProperty('--sheet-heading-height', sheetHeading.offsetHeight + 2 + 'px');
        map.invalidateSize({ pan: false });
    };
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(updateSize);
        observer.observe(search);
        observer.observe(sheetHeading);
        observer.observe(canvas);
    }
    updateSize();
    fitAll(false);
})();
