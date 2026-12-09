import logging
from functools import lru_cache
from pathlib import Path

import numpy as np
from PIL import Image

MODELO = "open-noodle-pet-small-rfdetr-nano-v1"
DIRECTORIO = Path(__file__).resolve().parent / "models"
ARCHIVOS = {
    "rfdetr-nano": ("1618db5f22919339f4347d436da8c43afaf91926", "detection"),
    "pet-recognition-small": ("9dd4c915be29a81b116b3e30eb996c59d0e7ede0", "recognition"),
}
MEDIA = np.array([.485, .456, .406], dtype=np.float32)
DESVIACION = np.array([.229, .224, .225], dtype=np.float32)


@lru_cache(maxsize=1)
def sesiones():
    archivos = [DIRECTORIO / (nombre + ".onnx") for nombre in ARCHIVOS]
    if not all(archivo.is_file() for archivo in archivos):
        return None
    import onnxruntime

    opciones = onnxruntime.SessionOptions()
    opciones.intra_op_num_threads = 2
    opciones.inter_op_num_threads = 1
    return tuple(onnxruntime.InferenceSession(str(archivo), sess_options=opciones,
                                              providers=["CPUExecutionProvider"]) for archivo in archivos)


def tensor(imagen, dimension):
    pixeles = np.asarray(imagen.resize((dimension, dimension), Image.Resampling.BILINEAR), dtype=np.float32) / 255
    return ((pixeles - MEDIA) / DESVIACION).transpose(2, 0, 1)[None].copy()


def identificar(imagen):
    try:
        modelos = sesiones()
        if modelos is None:
            return None
        detector, reconocedor = modelos
        cajas, logits = detector.run(["dets", "labels"], {"input": tensor(imagen, 384)})
        probabilidades = 1 / (1 + np.exp(-np.clip(logits[0], -50, 50)))
        etiquetas = probabilidades.argmax(axis=1)
        filas = np.flatnonzero(np.isin(etiquetas, (17, 18)))
        if filas.size == 0:
            return None
        fila = max(filas, key=lambda i: probabilidades[i, etiquetas[i]])
        if probabilidades[fila, etiquetas[fila]] < .35:
            return None
        cx, cy, ancho, alto = cajas[0, fila]
        w, h = imagen.size
        x0, y0 = max(0, int((cx - .58 * ancho) * w)), max(0, int((cy - .58 * alto) * h))
        x1, y1 = min(w, int((cx + .58 * ancho) * w) + 1), min(h, int((cy + .58 * alto) * h) + 1)
        if x0 >= x1 or y0 >= y1:
            return None
        recorte = imagen.crop((x0, y0, x1, y1))
        vector = reconocedor.run(["embedding"], {"input": tensor(recorte, 224)})[0][0]
        return {"modelo": MODELO, "especie": "Gato" if etiquetas[fila] == 17 else "Perro", "embedding": vector.tolist()}
    except Exception:
        logging.getLogger(__name__).exception("No se pudo calcular la identidad de la mascota")
        return None
