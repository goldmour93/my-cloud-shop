"""Build a fresh App Service web root from the PHP runtime and browser assets."""
from pathlib import Path
from shutil import copyfile

ROOT = Path(__file__).resolve().parents[1]


def build():
    output = ROOT / "dist"
    output.mkdir()  # Refuse to mix stale files into the deployment.
    for folder, destination, patterns in [
        ("public", output, ("*.php", "api/*.php", "assets/*.js", "assets/*.css", "google*.html")),
        ("app", output / "_app", ("**/*.php",)),
    ]:
        source = ROOT / folder
        for pattern in patterns:
            for path in source.glob(pattern):
                if path.resolve() != path or not path.is_file():
                    raise ValueError(f"Unexpected deployment input {path}")
                target = destination / path.relative_to(source)
                target.parent.mkdir(parents=True, exist_ok=True)
                copyfile(path, target)


if __name__ == "__main__":
    build()
