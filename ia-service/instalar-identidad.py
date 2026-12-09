"""Descarga y verifica los modelos opcionales de identidad para PetLocate."""
import hashlib
import json
import shutil
from urllib.request import urlopen
from uuid import uuid4

from identidad_mascotas import ARCHIVOS, DIRECTORIO


def sha256(ruta):
    firma = hashlib.sha256()
    with ruta.open("rb") as archivo:
        for bloque in iter(lambda: archivo.read(1024 * 1024), b""):
            firma.update(bloque)
    return firma.hexdigest()


DIRECTORIO.mkdir(exist_ok=True)
for nombre, (revision, carpeta) in ARCHIVOS.items():
    ruta = f"{carpeta}/model.onnx"
    with urlopen(f"https://huggingface.co/api/models/open-noodle/{nombre}/tree/{revision}/{carpeta}", timeout=25) as respuesta:
        archivo = next(f for f in json.load(respuesta) if f["path"] == ruta)
    destino = DIRECTORIO / (nombre + ".onnx")
    esperado = archivo["lfs"]["oid"]
    if destino.is_file() and sha256(destino) == esperado:
        print(f"{nombre} verificado", flush=True)
        continue
    temporal = destino.with_suffix(f".{uuid4().hex}.part")
    try:
        with urlopen(f"https://huggingface.co/open-noodle/{nombre}/resolve/{revision}/{ruta}", timeout=30) as respuesta, temporal.open("wb") as salida:
            shutil.copyfileobj(respuesta, salida, 1024 * 1024)
        if sha256(temporal) != esperado:
            raise RuntimeError(f"La verificación de {nombre} falló")
        temporal.replace(destino)
        print(f"{nombre} instalado", flush=True)
    finally:
        temporal.unlink(missing_ok=True)
