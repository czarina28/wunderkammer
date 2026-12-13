from PIL import Image, ImageDraw
from pathlib import Path

OUT = Path.home() / "wunderkammer-preview"
OUT.mkdir(exist_ok=True)

# Crop coordinates based on the 380px-wide contact sheet.
# left, top, right, bottom, corner radius

crops = {
    "astronomical-clock-mockup": (17, 13, 363, 237, 22),
    "endurance":                 (5, 5, 375, 246, 30),
    "harrison-h4":               (3, 3, 377, 245, 28),
    "hintze-hall":               (15, 12, 365, 240, 13),
    "hungarian-parliament":      (3, 7, 377, 231, 14),
    "john-snow-cholera-map":      (11, 8, 369, 240, 23),
    "paris-catacombs":           (17, 19, 363, 234, 15),
    "prime-meridian":            (6, 6, 375, 245, 19),
    "rosetta-stone":             (9, 13, 370, 237, 15),
    "muenchner-kindl":           (23, 23, 357, 229, 10),
}

for name, (l, t, r, b, radius) in crops.items():
    source = Path(name + ".jpg") if name != "muenchner-kindl" else Path("assets/muenchner-kindl-source.webp")
    im = Image.open(source).convert("RGBA")
    scale = im.width / 380

    crop = tuple(round(v * scale) for v in (l, t, r, b))
    im = im.crop(crop)

    mask = Image.new("L", im.size, 0)
    draw = ImageDraw.Draw(mask)

    draw.rounded_rectangle(
        (0, 0, im.width - 1, im.height - 1),
        radius=round(radius * scale),
        fill=255
    )

    im.putalpha(mask)

    im.thumbnail((1350, 900), Image.Resampling.LANCZOS)

    canvas = Image.new("RGBA", (1500, 1000), (0, 0, 0, 0))
    x = (1500 - im.width) // 2
    y = (1000 - im.height) // 2

    canvas.alpha_composite(im, (x, y))
    canvas.save(OUT / (name + ".webp"), lossless=True)

    print("Created:", name + ".webp")

# Generate preview on actual website background

sheet = Image.new("RGB", (1200, 300 * ((len(crops) + 2) // 3)), "#f8f6f0")
draw = ImageDraw.Draw(sheet)

for i, name in enumerate(crops):
    im = Image.open(OUT / (name + ".webp"))
    im.thumbnail((380, 260))

    x = (i % 3) * 400 + 10
    y = (i // 3) * 300 + 10

    sheet.paste(im, (x, y), im)
    draw.text((x, y + 265), name, fill="#292e28")

sheet.save(OUT / "preview.jpg", quality=95)
