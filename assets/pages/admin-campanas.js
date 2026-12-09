if (window.L) {
    const venues = document.getElementById('campaign-venues');
    const template = document.getElementById('campaign-venue-template');
    const heading = document.getElementById('campaign-map-heading');
    const useCenter = document.getElementById('campaign-use-center');
    const map = L.map('campaign-map', { scrollWheelZoom: false }).setView(petLocateMapCenter, 13);
    configurePetLocateMap(map);

    const marker = L.marker(petLocateMapCenter, { draggable: true });
    let active;
    let nextIndex = venues.children.length;

    function showCoordinates(row) {
        const lat = row.querySelector('[data-venue-lat]').value;
        const lng = row.querySelector('[data-venue-lng]').value;
        row.querySelector('[data-venue-coordinates]').textContent = lat && lng
            ? `${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`
            : 'Ubicación pendiente';
    }

    function refreshVenues() {
        Array.from(venues.children).forEach((row, index) => {
            row.querySelector('[data-venue-number]').textContent = index + 1;
            row.querySelector('[data-select-venue]').setAttribute('aria-pressed', String(row === active));
            row.querySelector('[data-remove-venue]').disabled = venues.children.length === 1;
            showCoordinates(row);
        });
        const number = active.querySelector('[data-venue-number]').textContent;
        heading.textContent = `Ubicación de la sede ${number}`;
    }

    function selectVenue(row) {
        active = row;
        const lat = row.querySelector('[data-venue-lat]').value;
        const lng = row.querySelector('[data-venue-lng]').value;
        if (lat && lng && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng)) &&
            Math.abs(Number(lat)) <= 90 && Math.abs(Number(lng)) <= 180) {
            const point = [Number(lat), Number(lng)];
            marker.setLatLng(point).addTo(map);
            map.setView(point, 16);
        } else {
            marker.remove();
        }
        refreshVenues();
    }

    function setPoint({ lat, lng }) {
        active.querySelector('[data-venue-lat]').value = lat.toFixed(7);
        active.querySelector('[data-venue-lng]').value = lng.toFixed(7);
        marker.setLatLng([lat, lng]).addTo(map);
        showCoordinates(active);
    }

    document.getElementById('campaign-add-venue').addEventListener('click', () => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[name]').forEach(input => {
            input.name = input.name.replace('__index__', String(nextIndex));
        });
        nextIndex++;
        venues.append(row);
        selectVenue(row);
        row.querySelector('input').focus();
    });

    venues.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = button.closest('[data-venue]');
        if (button.hasAttribute('data-select-venue')) {
            selectVenue(row);
            heading.focus();
        } else if (button.hasAttribute('data-remove-venue') && venues.children.length > 1) {
            const nextRow = row.nextElementSibling ?? row.previousElementSibling;
            row.remove();
            if (row === active) selectVenue(nextRow);
            else refreshVenues();
            nextRow.querySelector('[data-select-venue]').focus();
        }
    });

    map.on('click', event => setPoint(event.latlng.wrap()));
    marker.on('dragend', () => setPoint(marker.getLatLng().wrap()));
    useCenter.addEventListener('click', () => setPoint(map.getCenter().wrap()));
    useCenter.disabled = false;
    selectVenue(venues.firstElementChild);
}
