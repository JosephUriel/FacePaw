const zonaForm = document.getElementById('zona-ubicacion');
const zonaEstado = document.getElementById('zona-estado');

zonaForm.addEventListener('submit', event => {
    event.preventDefault();
    if (!navigator.geolocation || !window.isSecureContext) {
        zonaEstado.textContent = 'La ubicación requiere HTTPS o abrir PetLocate en localhost.';
        return;
    }

    const boton = zonaForm.querySelector('button');
    boton.disabled = true;
    zonaEstado.textContent = 'Buscando tu ubicación…';
    navigator.geolocation.getCurrentPosition(({ coords }) => {
        zonaForm.elements.latitud.value = coords.latitude.toFixed(3);
        zonaForm.elements.longitud.value = coords.longitude.toFixed(3);
        zonaForm.submit();
    }, error => {
        zonaEstado.textContent = error.code === error.PERMISSION_DENIED
            ? 'Permite el acceso a la ubicación en tu navegador e inténtalo otra vez.'
            : 'No pudimos obtener tu ubicación. Inténtalo otra vez.';
        boton.disabled = false;
    }, { timeout: 15000, maximumAge: 60000 });
});
