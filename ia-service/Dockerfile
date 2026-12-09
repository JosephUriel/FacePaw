FROM python:3.12-slim-bookworm

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    HF_HOME=/opt/facepaw/cache \
    HF_HUB_DISABLE_XET=1

WORKDIR /opt/facepaw
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libgomp1 \
    && rm -rf /var/lib/apt/lists/* \
    && useradd --create-home --uid 1000 facepaw \
    && chown facepaw:facepaw /opt/facepaw

COPY requirements.txt ./
RUN python -m pip install --no-cache-dir torch --index-url https://download.pytorch.org/whl/cpu \
    && python -m pip install --no-cache-dir -r requirements.txt \
    && python -m pip check

COPY --chown=1000:1000 main.py identidad_mascotas.py instalar-identidad.py ./
USER 1000

ARG CLIP_MODEL=openai/clip-vit-base-patch32
ENV CLIP_MODEL=${CLIP_MODEL}
RUN python -c 'import os; from transformers import CLIPModel, CLIPProcessor; model = os.environ["CLIP_MODEL"]; CLIPModel.from_pretrained(model); CLIPProcessor.from_pretrained(model)' \
    && python instalar-identidad.py
ENV HF_HUB_OFFLINE=1

EXPOSE 7860
CMD ["sh", "-c", ": \"${MASCOTAS_AI_KEY:?Configura MASCOTAS_AI_KEY en el servidor}\"; exec python -m uvicorn main:app --host 0.0.0.0 --port \"${PORT:-7860}\""]
