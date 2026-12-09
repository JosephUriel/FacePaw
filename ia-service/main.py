"""Servicio opcional FastAPI + CLIP. Ejecutar fuera del hosting PHP compartido.
Instalación: pip install fastapi uvicorn pillow torch transformers
El modelo se descarga en el primer inicio; úsalo en un VPS/servicio de IA protegido.
"""
from io import BytesIO
import os
from fastapi import FastAPI, UploadFile, File, Header, HTTPException
from PIL import Image
import torch
from transformers import CLIPModel, CLIPProcessor
from identidad_mascotas import identificar

API_KEY = os.getenv("MASCOTAS_AI_KEY", "")
MODEL_NAME = os.getenv("CLIP_MODEL", "openai/clip-vit-base-patch32")
app = FastAPI(title="PetLocate AI")
device = "cuda" if torch.cuda.is_available() else "cpu"
model = CLIPModel.from_pretrained(MODEL_NAME).to(device).eval()
processor = CLIPProcessor.from_pretrained(MODEL_NAME)
SPECIES_PROMPTS = {
    "Perro": ["a photo of a dog", "a close-up photo of a dog", "a photo of a puppy"],
    "Gato": ["a photo of a cat", "a close-up photo of a cat", "a photo of a kitten"],
    "Otro": ["a photo of a rabbit", "a photo of a bird", "a photo of a rodent",
             "a photo of another animal", "a photo without a pet"],
}

async def get_image(file: UploadFile):
    raw = await file.read()
    if len(raw) > 8 * 1024 * 1024:
        raise HTTPException(413, "Máximo 8 MB")
    try:
        im = Image.open(BytesIO(raw)).convert("RGB")
        im.thumbnail((1024, 1024))
        return im
    except Exception:
        raise HTTPException(422, "Archivo no es una imagen válida")

def guard(authorization: str | None):
    if API_KEY and authorization != f"Bearer {API_KEY}":
        raise HTTPException(401, "No autorizado")

def color_from_pixels(image: Image.Image):
    thumb = image.copy()
    thumb.thumbnail((96, 96))
    counts = {"Blanco": 0, "Negro": 0, "Gris": 0, "Marrón": 0, "Canela": 0, "Crema": 0, "Mixto": 0}
    total = 0
    for r, g, b in thumb.getdata():
        total += 1
        mx, mn = max(r, g, b), min(r, g, b)
        sat = 0 if mx == 0 else (mx - mn) / mx
        light = (mx + mn) / 2
        if light >= 218 and sat < 0.24:
            counts["Blanco"] += 1
        elif light <= 58:
            counts["Negro"] += 1
        elif sat < 0.16:
            counts["Gris"] += 1
        elif r > 150 and g > 125 and b > 85 and sat < 0.33:
            counts["Crema"] += 1
        elif r > 128 and g > 88 and b < 115:
            counts["Canela"] += 1
        elif r > 72 and 38 < g < 125 and b < 95:
            counts["Marrón"] += 1
        else:
            counts["Mixto"] += 1
    if total == 0:
        return "", 0.0
    light_ratio = (counts["Blanco"] + counts["Crema"]) / total
    if counts["Blanco"] / total >= 0.30 or (light_ratio >= 0.46 and counts["Marrón"] / total < 0.22):
        label = "Blanco" if counts["Blanco"] >= counts["Crema"] else "Crema"
        return label, min(0.96, max(0.46, light_ratio))
    label, amount = max(counts.items(), key=lambda item: item[1])
    return label, min(0.96, max(0.46, amount / total))

@app.get('/health')
def health(): return {"ok": True, "model": MODEL_NAME}

@app.post('/embedding')
async def embedding(file: UploadFile = File(...), authorization: str | None = Header(default=None),
                    clasificar: bool = False, identificar_mascota: bool = False):
    guard(authorization)
    image = await get_image(file)
    species = None
    with torch.no_grad():
        if clasificar:
            prompts = [prompt for examples in SPECIES_PROMPTS.values() for prompt in examples]
            inputs = processor(text=prompts, images=image, padding=True, return_tensors="pt").to(device)
            output = model(**inputs)
            image_features = output.image_embeds
            scores = output.logits_per_image[0].split([len(examples) for examples in SPECIES_PROMPTS.values()])
            # Compare the dog and cat prompt averages with the strongest alternative.
            probabilities = torch.stack([scores[0].mean(), scores[1].mean(), scores[2].max()]).softmax(dim=0)
            winner = int(probabilities.argmax().item())
            species = {"valor": list(SPECIES_PROMPTS)[winner], "confianza": float(probabilities[winner].item())}
        else:
            inputs = processor(images=image, return_tensors="pt").to(device)
            features = model.get_image_features(**inputs)
            # Transformers has returned both tensors and structured outputs here.
            if isinstance(features, torch.Tensor):
                image_features = features
            else:
                image_features = getattr(features, "image_embeds", None)
                if image_features is None:
                    image_features = getattr(features, "pooler_output", None)
        if image_features is None:
            raise HTTPException(500, "No se pudo obtener el vector visual de CLIP")
        vector = image_features[0]
        vector = vector / vector.norm(p=2)
    values = vector.cpu().tolist()
    if len(values) != 512: raise HTTPException(500, "Dimensión inesperada del modelo")
    result = {"embedding": values, "dim": len(values), "model": MODEL_NAME}
    if species is not None:
        result["especie"] = species
    if identificar_mascota:
        result["identidad"] = identificar(image)
    return result

@app.post('/atributos')
async def atributos(file: UploadFile = File(...), authorization: str | None = Header(default=None)):
    """Atributos por zero-shot CLIP. Son etiquetas aproximadas, no un detector entrenado.
    Confianza normalizada de forma simple; calibrar/validar antes de producción.
    """
    guard(authorization)
    image = await get_image(file)
    choices = {
      "especie": ["Perro", "Gato", "Otro"],
      "color": ["Negro", "Blanco", "Marrón", "Gris", "Canela", "Crema", "Mixto"],
      "patron": ["liso", "manchas", "rayado", "bicolor"],
      "pelo": ["corto", "medio", "largo", "sin pelo"],
      "orejas": ["erguidas", "caídas", "semicaídas", "redondeadas"]
    }
    result = {}
    for key, labels in choices.items():
        if key == "especie":
            prompts_by_label = {
                "Perro": ["a photo of a dog", "a picture of a dog", "a close-up photo of a dog", "a photo of a dog standing outside"],
                "Gato": ["a photo of a cat", "a picture of a cat", "a close-up photo of a cat", "a photo of a cat standing outside"],
                "Otro": ["a photo of another pet", "a picture of another animal", "a close-up photo of another pet", "a photo of a rabbit or other pet"]
            }
        elif key == "color":
            descriptions = {
                "Negro": "black", "Blanco": "white", "Marrón": "brown",
                "Gris": "gray", "Canela": "tan", "Crema": "cream-colored",
                "Mixto": "multi-colored"
            }
            subject = {"Perro": "dog", "Gato": "cat"}.get(result.get("especie", {}).get("valor"), "pet")
            prompts_by_label = {
                label: [
                    f"a photo of a {subject} with {descriptions[label]} fur",
                    f"a photo of a {subject} with a {descriptions[label]} coat",
                    f"a close-up photo of a {subject} with {descriptions[label]} fur"
                ] for label in labels
            }
        elif key == "patron":
            species = result.get("especie", {}).get("valor", "")
            coat_color = result.get("color", {}).get("valor", "")
            subject = {"Perro": "small dog", "Gato": "cat"}.get(species, "pet")
            color_word = {
                "Negro": "black", "Blanco": "white", "Marrón": "brown",
                "Gris": "gray", "Canela": "tan", "Crema": "cream-colored"
            }.get(coat_color, "")
            if color_word:
                if coat_color == "Canela" and species == "Perro":
                    prompts_by_label = {
                        "liso": ["a photo of a tan dog with a uniform coat"],
                        "manchas": ["a photo of a tan dog with spots on its coat"],
                        "rayado": ["a photo of a tan dog with a striped coat"],
                        "bicolor": ["a photo of a tan dog with a lighter chest and paws"]
                    }
                else:
                    solid = f"a photo of a {subject} with uniformly {color_word} fur"
                    spots = f"a photo of a {subject} with {color_word} fur and distinct spots"
                    striped = f"a photo of a {subject} with {color_word} fur and stripes"
                    if coat_color == "Blanco":
                        two_tone = f"a photo of a {subject} with white fur and large patches of a second color"
                    elif coat_color in ("Negro", "Marrón"):
                        two_tone = f"a photo of a {subject} with {color_word} fur and lighter markings on its chest and paws"
                    else:
                        two_tone = f"a photo of a {subject} with {color_word} fur and a second color on its coat"
                    prompts_by_label = {
                        "liso": [solid], "manchas": [spots],
                        "rayado": [striped], "bicolor": [two_tone]
                    }
            else:
                descriptions = {"liso": "a uniform coat color", "manchas": "spots in its fur", "rayado": "striped fur", "bicolor": "two distinct fur colors"}
                prompts_by_label = {label: [f"a photo of a {subject} with {descriptions[label]}"] for label in labels}
        elif key == "pelo":
            descriptions = {"corto": "short fur", "medio": "medium-length fur", "largo": "long fur", "sin pelo": "no fur"}
            prompts_by_label = {label: [f"a photo of a pet with {descriptions[label]}"] for label in labels}
        else:
            descriptions = {"erguidas": "upright ears", "caídas": "floppy ears", "semicaídas": "semi-floppy ears", "redondeadas": "round ears"}
            prompts_by_label = {label: [f"a photo of a pet with {descriptions[label]}"] for label in labels}
        prompts = [prompt for label in labels for prompt in prompts_by_label[label]]
        inputs = processor(text=prompts, images=image, return_tensors="pt", padding=True).to(device)
        with torch.no_grad():
            raw_logits = model(**inputs).logits_per_image[0]
            prompt_counts = [len(prompts_by_label[label]) for label in labels]
            logits = torch.stack([
                raw_logits[sum(prompt_counts[:i]):sum(prompt_counts[:i + 1])].mean()
                for i in range(len(labels))
            ]).softmax(dim=0)
        idx = int(logits.argmax().item())
        # La probabilidad softmax es relativa al conjunto de opciones; no es una confianza calibrada.
        confidence = float(logits[idx].item())
        # CLIP softmax es relativo a estas opciones, no una confianza calibrada.
        # Devolvemos la mejor sugerencia para que la persona la confirme en el formulario.
        result[key] = {"valor": labels[idx] if confidence >= 0.20 else "", "confianza": confidence}
    result["colores_dominantes"] = []
    return result
