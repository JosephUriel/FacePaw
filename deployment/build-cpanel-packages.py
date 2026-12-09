"""Build upload-safe cPanel archives without local photos, secrets, or venvs."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1]
OUT = Path(__file__).resolve().parent / "packages"


def add_tree(archive: ZipFile, folder: str, suffixes: set[str] | None = None) -> None:
    base = ROOT / folder
    for path in sorted(base.rglob("*")):
        if not path.is_file():
            continue
        if any(part in {".venv", "__pycache__", ".git"} for part in path.parts):
            continue
        if path.name in {"service.log", "service-error.log"}:
            continue
        if suffixes is not None and path.suffix.lower() not in suffixes and path.name != ".htaccess":
            continue
        archive.write(path, path.relative_to(ROOT).as_posix())


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)

    web_zip = OUT / "petlocate-cpanel-web.zip"
    with ZipFile(web_zip, "w", ZIP_DEFLATED) as archive:
        for path in sorted(ROOT.glob("*.php")):
            if path.name not in {"config.php"}:
                archive.write(path, path.name)
        archive.write(ROOT / ".htaccess", ".htaccess")
        for folder in ("app", "api", "assets", "partials"):
            suffixes = {".php"} if folder in {"app", "api", "partials"} else None
            add_tree(archive, folder, suffixes)
        uploads_protection = ROOT / "uploads" / "mascotas" / ".htaccess"
        archive.write(uploads_protection, "uploads/mascotas/.htaccess")

    ai_zip = OUT / "petlocate-cpanel-ai.zip"
    with ZipFile(ai_zip, "w", ZIP_DEFLATED) as archive:
        for name in ("main.py", "identidad_mascotas.py", "instalar-identidad.py", "passenger_wsgi.py", "requirements.txt", ".htaccess"):
            path = ROOT / "ia-service" / name
            archive.write(path, path.name)

    print(web_zip)
    print(ai_zip)
    print(ROOT / "deployment" / "schema-cpanel.sql")


if __name__ == "__main__":
    main()
