#!/usr/bin/env python3
"""Generate placeholder PWA icons (CityU blue square + white 'E').

Run:  uv run --with pillow python3 gen_icons.py
Outputs icon-192.png, icon-512.png, icon-512-maskable.png next to this script.
Swap these for real branding later (same filenames).
"""
import os
from PIL import Image, ImageDraw, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))
BLUE = (0, 32, 91, 255)      # CityU blue #00205B
WHITE = (255, 255, 255, 255)

# Try to load a clean bold TTF; fall back to PIL's default.
FONT_PATHS = [
    "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
    "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf",
    "/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf",
]


def load_font(size):
    for p in FONT_PATHS:
        if os.path.exists(p):
            try:
                return ImageFont.truetype(p, size)
            except Exception:
                continue
    return ImageFont.load_default()


def draw_letter(img, size, padding_frac):
    """Draw a centered white 'E'. padding_frac shrinks content toward center
    (used for maskable safe-zone)."""
    d = ImageDraw.Draw(img)
    font_size = int(size * (0.58 * (1 - padding_frac)))
    font = load_font(font_size)
    text = "E"
    # Measure
    bbox = d.textbbox((0, 0), text, font=font)
    tw = bbox[2] - bbox[0]
    th = bbox[3] - bbox[1]
    # Center (compensate for textbbox origin offset)
    x = (size - tw) / 2 - bbox[0]
    y = (size - th) / 2 - bbox[1]
    d.text((x, y), text, font=font, fill=WHITE)


def make(size, rounded, maskable):
    img = Image.new("RGBA", (size, size), BLUE)
    if rounded and not maskable:
        # Rounded-corner square (transparent corners)
        mask = Image.new("L", (size, size), 0)
        md = ImageDraw.Draw(mask)
        r = int(size * 0.20)
        md.rounded_rectangle([0, 0, size - 1, size - 1], radius=r, fill=255)
        img.putalpha(mask)
    # Maskable: full-bleed blue bg, content pulled into central 80% safe zone.
    draw_letter(img, size, padding_frac=0.20 if maskable else 0.0)
    out = os.path.join(HERE, f"icon-{size}{ '-maskable' if maskable else ''}.png")
    img.save(out, "PNG")
    print(f"wrote {out} ({size}x{size}, rounded={rounded}, maskable={maskable})")


def main():
    make(192, rounded=True, maskable=False)
    make(512, rounded=True, maskable=False)
    make(512, rounded=False, maskable=True)


if __name__ == "__main__":
    main()
