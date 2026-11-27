(() => {
    'use strict';
    const cards = [...document.querySelectorAll('.map-restaurant-card')];
    const canvas = document.getElementById('restaurant-map');
    const selected = document.getElementById('map-selected');
    let map;
    let layer;
    const markers = new Map();
    const motion = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function position(card) {
        if (!card.dataset.latitude || !card.dataset.longitude) return null;
        const lat = Number(card.dataset.latitude), lng = Number(card.dataset.longitude);
        return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat)<=90 && Math.abs(lng)<=180 ? [lat,lng] : null;
    }
    function selectCard(card, fromMarker = false) {
        cards.forEach(item => {
            const active = item === card;
            item.classList.toggle('is-selected', active);
            item.querySelector('.show-on-map')?.setAttribute('aria-pressed', String(active));
        });
        const activeMarker = markers.get(card);
        new Set(markers.values()).forEach(marker => {
            marker.getElement()?.classList.toggle('is-active', marker === activeMarker);
            marker.setZIndexOffset(marker === activeMarker ? 1000 : 0);
        });
        selected.replaceChildren();
        const title = document.createElement('strong');
        title.textContent = `${card.querySelector('.card-number').textContent.trim()}. ${card.querySelector('h4').textContent.trim()}`;
        const address = document.createElement('p');
        address.textContent = card.dataset.address || card.querySelector('.card-address')?.textContent;
        const link = card.querySelector('.card-actions a').cloneNode(true);
        selected.append(title, address, link);
        const marker = activeMarker;
        if (marker) {
            map.setView(marker.getLatLng(), Math.max(map.getZoom(), 17), { animate: motion });
            marker.openTooltip();
            const coordinates = document.createElement('p');
            coordinates.className = 'map-coordinates';
            const point = marker.getLatLng();
            coordinates.textContent = `店舗・施設の登録位置：緯度 ${point.lat.toFixed(6)} / 経度 ${point.lng.toFixed(6)}`;
            selected.append(coordinates);
        } else {
            const note = document.createElement('p');
            note.textContent = position(card) ? '地図を利用できません。店舗詳細で住所をご確認ください。' : 'この店舗の地図位置は未登録です。店舗詳細をご確認ください。';
            selected.append(note);
        }
        if (fromMarker) card.scrollIntoView({ behavior: motion ? 'smooth' : 'auto', block: 'nearest' });
        else if (window.innerWidth <= 640) canvas.scrollIntoView({ behavior: motion ? 'smooth' : 'auto', block: 'center' });
    }
    cards.forEach(card => {
        const button = card.querySelector('.show-on-map');
        if (!position(card)) {
            // Keep the address accessible without suggesting there is a pin.
            button.replaceChildren(document.createTextNode('住所を確認（位置未登録）'));
            card.classList.add('position-missing');
        }
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => selectCard(card));
    });
    function fitAll() {
        if (!map) return;
        map.closePopup();
        const points = [...markers.values()].map(marker => marker.getLatLng());
        if (points.length) map.fitBounds(L.latLngBounds(points), { padding: [45, 45], maxZoom: 16, animate: motion });
        else map.setView([34.704, 135.5], 15);
    }
    function refreshMarkers() {
        if (!map) return;
        layer.clearLayers();
        markers.clear();
        const groups = new Map();
        cards.filter(card => !card.hidden).forEach(card => {
            const point = position(card);
            if (!point) return;
            const key = point.join(',');
            if (!groups.has(key)) groups.set(key, { point, cards: [] });
            groups.get(key).cards.push(card);
        });
        groups.forEach(group => {
            const first = group.cards[0];
            const number = Number(first.querySelector('.card-number').textContent.trim());
            const name = first.querySelector('h4').textContent.trim();
            const multiple = group.cards.length > 1;
            const title = multiple ? `同じ場所に${group.cards.length}店舗。選択して一覧を開く` : `${number}. ${name}`;
            const icon = L.divIcon({ className: 'restaurant-marker', html: `<span>${number}</span>${multiple ? `<b class="marker-count">${group.cards.length}店</b>` : ''}`, iconSize: [42, 48], iconAnchor: [21, 48] });
            const marker = L.marker(group.point, { icon, title, alt: title, keyboard: true }).addTo(layer);
            const label = document.createElement('span');
            label.textContent = multiple ? `${group.cards.length}店舗（クリックで選択）` : name;
            marker.bindTooltip(label, { direction: 'top', offset: [0, -46] });
            if (multiple) {
                const list = document.createElement('div');
                list.className = 'map-location-list';
                const heading = document.createElement('strong');
                heading.textContent = 'この場所の店舗';
                list.append(heading);
                group.cards.forEach(card => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = `${card.querySelector('.card-number').textContent.trim()}. ${card.querySelector('h4').textContent.trim()}`;
                    button.addEventListener('click', () => { map.closePopup(); selectCard(card, true); });
                    list.append(button);
                });
                marker.bindPopup(list);
            } else marker.on('click', () => selectCard(first, true));
            group.cards.forEach(card => markers.set(card, marker));
        });
        fitAll();
    }
    const visible = cards.filter(card => !card.hidden);
    const located = visible.filter(card => position(card)).length;
    document.getElementById('map-summary').textContent = `地図表示 ${located}件 ／ 位置未登録 ${visible.length - located}件`;
    const emptyOverlay = document.getElementById('map-empty-overlay');
    if (!located) {
        emptyOverlay.hidden = false;
        emptyOverlay.textContent = visible.length ? '店舗の位置は登録準備中です。背景は梅田周辺の地図です。一覧の「住所を確認」から店舗情報をご覧ください。' : '条件に合う店舗がありません。検索条件を変更してください。';
    }
    document.getElementById('show-all').disabled = !located;
    if (window.L) {
        canvas.replaceChildren();
        map = L.map(canvas, { scrollWheelZoom: false, zoomControl: false }).setView([34.704, 135.5], 15);
        L.control.zoom({ position: 'bottomright' }).addTo(map);
        const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
        let hasTiles = false;
        tiles.on('tileload', () => { hasTiles = true; });
        tiles.on('tileerror', () => {
            if (!hasTiles) document.querySelector('.map-location-note').textContent = '地図背景を読み込めません。ネットワーク接続をご確認ください。座標登録済みの店舗のみ表示します。';
        });
        layer = L.layerGroup().addTo(map);
        refreshMarkers();
        new ResizeObserver(() => map.invalidateSize()).observe(canvas);
    } else {
        canvas.querySelector('.map-fallback').textContent = '地図を読み込めませんでした。ネットワーク接続をご確認ください。店舗情報は一覧からご覧いただけます。';
        document.getElementById('show-all').disabled = true;
    }
    document.getElementById('show-all').addEventListener('click', fitAll);
})();
