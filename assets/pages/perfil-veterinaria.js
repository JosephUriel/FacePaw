(() => {
    const logo = document.getElementById('clinic-logo');
    const preview = document.getElementById('clinic-preview');
    const previous = preview.src;
    let objectUrl;
    logo.addEventListener('change', () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        const file = logo.files[0];
        objectUrl = file && file.size <= 2097152 ? URL.createObjectURL(file) : null;
        preview.src = objectUrl || previous;
    });
    const form = logo.form;
    const lat = form.elements.latitud;
    const lng = form.elements.longitud;
    const status = document.getElementById('clinic-status');
    const gps = document.getElementById('clinic-gps');
    const fail = () => { status.textContent = status.dataset.denied; };
    if (!window.L) { gps.disabled = true; fail(); return; }
    const map = L.map('clinic-map', {scrollWheelZoom: false}).setView(petLocateMapCenter, 13);
    configurePetLocateMap(map);
    let pin;
    function place(point, center = false) {
        point = point.wrap();
        if (!pin) {
            pin = L.marker(point, {draggable:true}).addTo(map);
            pin.on('dragend', () => place(pin.getLatLng()));
        }
        pin.setLatLng(point);
        lat.value = point.lat.toFixed(6);
        lng.value = point.lng.toFixed(6);
        status.textContent = lat.value + ', ' + lng.value;
        if (center) map.setView(point, 17);
    }
    if (lat.value && lng.value && Math.abs(+lat.value)<=90 && Math.abs(+lng.value)<=180) {
        place(L.latLng(+lat.value, +lng.value), true);
    }
    map.on('click', e => place(e.latlng));
    gps.onclick = () => {
        if (!navigator.geolocation) return fail();
        navigator.geolocation.getCurrentPosition(
            p => place(L.latLng(p.coords.latitude, p.coords.longitude), true),
            fail, {enableHighAccuracy:true, timeout:10000}
        );
    };
})();
