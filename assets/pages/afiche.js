const afiche = document.getElementById('afiche');
const datos = afiche.dataset;
const estado = document.getElementById('afiche-estado');
const descargar = document.getElementById('afiche-descargar');
const imprimir = document.getElementById('afiche-imprimir');
const compartir = document.getElementById('afiche-compartir');
const whatsapp = document.getElementById('afiche-whatsapp');
const archivo = 'facepaw-reporte-' + datos.id + '.png';
const enlace = new URL(datos.enlace, location.origin);

function cargarImagen(src) {
    return new Promise((resolve, reject) => {
        const imagen = new Image();
        imagen.onload = () => resolve(imagen);
        imagen.onerror = reject;
        imagen.src = src;
    });
}

function dibujarAfiche(foto, pin, tupoint) {
    const ctx = afiche.getContext('2d');
    const color = datos.tipo === 'perdida' ? '#af2037' : '#126851';
    const texto = '#142b43';
    const ancho = afiche.width;
    const alto = afiche.height;

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, ancho, alto);

    ctx.textAlign = 'center';
    ctx.fillStyle = '#081b32';
    ctx.font = 'italic 900 65px system-ui, sans-serif';
    const marcaX = 424;
    const marcaAncho = Math.min(ctx.measureText('FacePaw').width, 280);
    ctx.fillText('FacePaw', marcaX, 72, 280);
    ctx.drawImage(pin, marcaX + marcaAncho / 2 + 10, 25, 33, 33);
    ctx.fillStyle = '#176884';
    ctx.font = '750 18px system-ui, sans-serif';
    ctx.fillText('CONECTA | COMPARTE | AMA', 445, 100, 310);
    ctx.drawImage(tupoint, 52, 172, 408, 140, 659, 28, 210, 72);
    ctx.fillStyle = '#d8e2dc';
    ctx.fillRect(627, 35, 2, 58);

    ctx.fillStyle = color;
    ctx.fillRect(0, 124, ancho, 174);
    ctx.fillStyle = '#ffffff';
    ctx.textAlign = 'center';
    ctx.font = '800 76px system-ui, sans-serif';
    ctx.fillText(datos.estado.toLocaleUpperCase('es'), ancho / 2, 222, ancho - 120);
    ctx.font = '600 34px system-ui, sans-serif';
    ctx.fillText('REPORTE ' + datos.id, ancho / 2, 272, ancho - 120);

    ctx.fillStyle = texto;
    ctx.font = '800 68px system-ui, sans-serif';
    ctx.fillText(datos.nombre, ancho / 2, 387, ancho - 120);

    const marco = { x: 60, y: 429, ancho: ancho - 120, alto: 705 };
    ctx.fillStyle = '#eef3f7';
    ctx.fillRect(marco.x, marco.y, marco.ancho, marco.alto);
    const escala = Math.min(marco.ancho / foto.naturalWidth, marco.alto / foto.naturalHeight);
    const fotoAncho = foto.naturalWidth * escala;
    const fotoAlto = foto.naturalHeight * escala;
    ctx.drawImage(foto, marco.x + (marco.ancho - fotoAncho) / 2,
        marco.y + (marco.alto - fotoAlto) / 2, fotoAncho, fotoAlto);

    ctx.textAlign = 'left';
    ctx.fillStyle = color;
    ctx.font = '700 38px system-ui, sans-serif';
    ctx.fillText('FECHA DEL EVENTO', 60, 1230);
    ctx.fillText('ZONA O REFERENCIA', 60, 1403);
    ctx.fillStyle = texto;
    ctx.font = '700 62px system-ui, sans-serif';
    ctx.fillText(datos.fecha, 60, 1302);

    const palabras = datos.zona.split(/\s+/);
    let lineas;
    for (let tamano = 46; tamano >= 24; tamano -= 2) {
        ctx.font = '600 ' + tamano + 'px system-ui, sans-serif';
        lineas = [palabras[0]];
        for (const palabra of palabras.slice(1)) {
            const ultima = lineas.length - 1;
            const siguiente = lineas[ultima] + ' ' + palabra;
            if (ctx.measureText(siguiente).width <= 700) {
                lineas[ultima] = siguiente;
            } else {
                lineas.push(palabra);
            }
        }
        if (lineas.length <= 6) break;
    }
    lineas.forEach((linea, indice) => ctx.fillText(linea, 60, 1470 + 46 * indice, 700));

    const qr = qrcode(0, 'M');
    qr.addData(enlace.href);
    qr.make();
    const modulos = qr.getModuleCount();
    const celda = Math.floor(350 / (modulos + 8));
    const lado = (modulos + 8) * celda;
    const xQr = 995 - Math.floor(lado / 2) + 4 * celda;
    const yQr = 1202 + 4 * celda;
    ctx.fillStyle = '#000000';
    for (let fila = 0; fila < modulos; fila++) {
        for (let columna = 0; columna < modulos; columna++) {
            if (qr.isDark(fila, columna)) {
                ctx.fillRect(xQr + columna * celda, yQr + fila * celda, celda, celda);
            }
        }
    }
    ctx.fillStyle = texto;
    ctx.textAlign = 'center';
    ctx.font = '700 26px system-ui, sans-serif';
    ctx.fillText('Escanea para abrir el reporte', 995, 1582, 365);
    ctx.fillStyle = color;
    ctx.fillRect(0, alto - 17, ancho, 17);
}

async function iniciarAfiche() {
    try {
        const [foto, pin, tupoint] = await Promise.all([
            cargarImagen(datos.foto).catch(() => cargarImagen(datos.fallback)),
            cargarImagen(datos.logoPin),
            cargarImagen(datos.logoTupoint),
        ]);
        dibujarAfiche(foto, pin, tupoint);
        const png = await new Promise(resolve => afiche.toBlob(resolve, 'image/png'));
        if (!png) throw new Error('PNG no disponible');

        afiche.hidden = false;
        descargar.disabled = false;
        descargar.onclick = () => {
            const link = document.createElement('a');
            link.href = URL.createObjectURL(png);
            link.download = archivo;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 60000);
        };
        imprimir.disabled = false;
        imprimir.onclick = () => window.print();

        const titulo = datos.estado + ' · ' + datos.nombre;
        whatsapp.href = 'https://wa.me/?text=' + encodeURIComponent(titulo + '\n' + enlace.href);
        whatsapp.hidden = false;
        const file = new File([png], archivo, { type: 'image/png' });
        const opciones = { title: titulo, text: enlace.href, files: [file] };
        if (navigator.share && navigator.canShare?.({ files: [file] })) {
            compartir.hidden = false;
            compartir.onclick = async () => {
                try {
                    await navigator.share(opciones);
                } catch (error) {
                    if (error.name !== 'AbortError') estado.textContent = 'Descarga el PNG para compartirlo.';
                }
            };
        }

        estado.textContent = /^(localhost|127\.|192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.|\[::1\])/.test(enlace.hostname)
            ? 'Este QR abre el reporte desde la red local.'
            : '';
    } catch {
        estado.textContent = 'No pudimos generar el afiche. Recarga la página para intentarlo de nuevo.';
    }
}

iniciarAfiche();
