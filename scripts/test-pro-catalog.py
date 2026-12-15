"""Exercise the deployment check without reading or writing production."""

import json
from pathlib import Path
import re
import shutil
import subprocess
from tempfile import TemporaryDirectory


ROOT = Path(__file__).resolve().parents[1]


def check(live, release, expected_code, *messages):
    result = subprocess.run(
        ["php", str(ROOT / "scripts/check-pro-catalog.php"), live, release],
        capture_output=True, text=True, check=False,
    )
    output = result.stdout + result.stderr
    assert result.returncode == expected_code, output
    for message in messages:
        assert message in output, output


with TemporaryDirectory() as directory:
    release = Path(directory)
    inc = release / "inc"
    inc.mkdir()
    for filename in ("original-font-catalog.json", "pro-library.php", "pro-workspace.php"):
        shutil.copyfile(ROOT / "inc" / filename, inc / filename)
    check(ROOT, release, 0, "Pro catalog check passed.")

    fonts_path = inc / "original-font-catalog.json"
    original_fonts = fonts_path.read_text(encoding="utf-8")
    fonts = json.loads(original_fonts)
    fonts.append({"slug": "future-family", "styles": [{"id": "style-1"}]})
    fonts_path.write_text(json.dumps(fonts), encoding="utf-8")
    check(ROOT, release, 0, "Pro catalog check passed.")

    fonts = [font for font in fonts if font["slug"] != "kreativ-geometric-sans"]
    fonts_path.write_text(json.dumps(fonts), encoding="utf-8")
    workspace_path = inc / "pro-workspace.php"
    original_workspace = workspace_path.read_text(encoding="utf-8")
    workspace_path.write_text(
        original_workspace.replace("'old-brush-strokes' => array(", "'replacement-pack' => array("),
        encoding="utf-8",
    )
    check(
        ROOT, release, 1, "Missing Pro font family: kreativ-geometric-sans.",
        "Missing Pro design asset pack: old-brush-strokes.",
    )

    fonts_path.write_text(original_fonts, encoding="utf-8")
    workspace_path.write_text(
        re.sub(
            r"('preview'\s*=>\s*array\(\s*'bytes'\s*=>\s*)\d+",
            r"\g<1>1", original_workspace, count=1,
        ),
        encoding="utf-8",
    )
    check(ROOT, release, 1, "Design asset pack points to different private files:")
    workspace_path.unlink()
    check(ROOT, release, 1, "Cannot read")

print("Pro catalog deployment checks passed.")
