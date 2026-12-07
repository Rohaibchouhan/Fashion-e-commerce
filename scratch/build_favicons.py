import os
import struct
from collections import deque
from PIL import Image

SRC = r"C:\Users\Weblinx\.gemini\antigravity\brain\f0bec0f9-8e3e-4c29-beb1-2f218e11eb1e\wearday_favicon_raw_1796043628308.jpg"
OUT_DIRS = [
    r"G:\Fashion e-commerce\public",
    r"G:\Fashion e-commerce\backend\public",
]
SCRATCH_PREVIEW = r"G:\Fashion e-commerce\scratch\favicon_transparent_512.png"

img = Image.open(SRC).convert("RGBA")
w, h = img.size
px = img.load()

# 1. Flood-fill from corners (0,0) to mark ONLY the exterior white background
visited = bytearray(w * h)
is_bg = bytearray(w * h)
q = deque()

for sx, sy in [(0, 0), (w - 1, 0), (0, h - 1), (w - 1, h - 1)]:
    idx = sy * w + sx
    if not visited[idx]:
        visited[idx] = 1
        q.append((sx, sy))

# Threshold: pixels close to white (R,G,B >= 235) connected to border are background
while q:
    x, y = q.popleft()
    r, g, b, a = px[x, y]
    if r >= 230 and g >= 230 and b >= 230:
        is_bg[y * w + x] = 1
        for nx, ny in ((x + 1, y), (x - 1, y), (x, y + 1), (x, y - 1)):
            if 0 <= nx < w and 0 <= ny < h:
                nidx = ny * w + nx
                if not visited[nidx]:
                    visited[nidx] = 1
                    q.append((nx, ny))

# 2. Apply smooth anti-aliased alpha for border pixels touching background
for y in range(h):
    for x in range(w):
        idx = y * w + x
        if is_bg[idx]:
            px[x, y] = (0, 0, 0, 0)
        else:
            # Check if adjacent to background for soft anti-aliasing (light gray edge pixels)
            r, g, b, a = px[x, y]
            lum = (r + g + b) / 3.0
            adj_bg = False
            for nx, ny in ((x + 1, y), (x - 1, y), (x, y + 1), (x, y - 1)):
                if 0 <= nx < w and 0 <= ny < h and is_bg[ny * w + nx]:
                    adj_bg = True
                    break
            if adj_bg and lum > 45:
                # Edge anti-aliased pixel transitioning between #141413 (~20) and #FFFFFF (255)
                alpha = int(max(0, min(255, round((255.0 - lum) / (255.0 - 20.0) * 255.0))))
                px[x, y] = (20, 20, 19, alpha)

# 3. Find tight bounding box of non-transparent pixels
bbox = img.getbbox()
print("Tight badge bbox:", bbox, "of", (w, h))
cropped = img.crop(bbox)
cw, ch = cropped.size
side = max(cw, ch)
# Add tiny 2% transparent breathing margin so edges never clip on subpixel scaling
pad = max(2, int(round(side * 0.02)))
canvas_size = side + pad * 2
square = Image.new("RGBA", (canvas_size, canvas_size), (0, 0, 0, 0))
square.paste(cropped, ((canvas_size - cw) // 2, (canvas_size - ch) // 2), cropped)

# Inspect key colors inside the W and green square for exact SVG replication
mid_x, mid_y = canvas_size // 2, canvas_size // 2
print("Center pixel RGBA (green square):", square.getpixel((mid_x, mid_y)))
print("Corner badge interior RGBA:", square.getpixel((canvas_size // 2, int(canvas_size * 0.12))))

# Save 512x512 preview in scratch
p512 = square.resize((512, 512), Image.Resampling.LANCZOS)
p512.save(SCRATCH_PREVIEW, format="PNG", optimize=True)

# 4. Export all required raster formats into both Next.js public/ and Laravel backend/public/
sizes = {
    "favicon-16x16.png": (16, 16),
    "favicon-32x32.png": (32, 32),
    "apple-touch-icon.png": (180, 180),
    "android-chrome-192x192.png": (192, 192),
    "android-chrome-512x512.png": (512, 512),
}

for out_dir in OUT_DIRS:
    os.makedirs(out_dir, exist_ok=True)
    for fname, sz in sizes.items():
        resized = square.resize(sz, Image.Resampling.LANCZOS)
        resized.save(os.path.join(out_dir, fname), format="PNG", optimize=True)

    # Multi-size favicon.ico (16x16 + 32x32)
    ico_path = os.path.join(out_dir, "favicon.ico")
    i16 = square.resize((16, 16), Image.Resampling.LANCZOS)
    i32 = square.resize((32, 32), Image.Resampling.LANCZOS)
    # Build standard PNG-compressed multi-icon ICO manually to guarantee exact 16x16 & 32x32 frames
    import io
    frames = []
    for im in (i16, i32):
        buf = io.BytesIO()
        im.save(buf, format="PNG", optimize=True)
        frames.append((im.width, im.height, buf.getvalue()))

    header = struct.pack("<HHH", 0, 1, len(frames))
    offset = 6 + 16 * len(frames)
    entries = b""
    payload = b""
    for fw, fh, data in frames:
        entries += struct.pack("<BBBBHHII", fw, fh, 0, 0, 1, 32, len(data), offset)
        payload += data
        offset += len(data)
    with open(ico_path, "wb") as f:
        f.write(header + entries + payload)

# Verify generated ICO directory entries
with open(os.path.join(OUT_DIRS[0], "favicon.ico"), "rb") as f:
    raw = f.read()
    reserved, img_type, count = struct.unpack("<HHH", raw[:6])
    print(f"favicon.ico verified: type={img_type}, frames={count}")
    for i in range(count):
        fw, fh, _, _, _, bpp, sz_bytes, _ = struct.unpack("<BBBBHHII", raw[6 + i * 16 : 22 + i * 16])
        print(f"  frame {i}: {fw}x{fh}, {bpp}bpp, {sz_bytes} bytes")
