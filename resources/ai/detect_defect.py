"""Run a local YOLOX ONNX model exported with decoded outputs."""
import argparse
import json
import warnings

import numpy as np
from PIL import Image, ImageOps


def pick_boxes(predictions, width, height, scale, threshold):
    scores = predictions[:, 4:5] * predictions[:, 5:]
    classes = np.argmax(scores, axis=1)
    best = scores[np.arange(len(scores)), classes]
    candidates = np.flatnonzero(np.isfinite(predictions).all(axis=1) & (best >= threshold))
    candidates = candidates[np.argsort(-best[candidates])[:300]]
    boxes = []

    for index in candidates:
        cx, cy, w, h = predictions[index, :4]
        x1, x2 = np.clip([(cx - w / 2) / (scale * width), (cx + w / 2) / (scale * width)], 0, 1)
        y1, y2 = np.clip([(cy - h / 2) / (scale * height), (cy + h / 2) / (scale * height)], 0, 1)
        if x2 <= x1 or y2 <= y1:
            continue

        category = int(classes[index])
        area = (x2 - x1) * (y2 - y1)
        duplicate = False
        for box in boxes:
            if box["class_id"] != category:
                continue
            bx1, by1, bx2, by2 = box["box"]
            overlap = max(0, min(x2, bx2) - max(x1, bx1)) * max(0, min(y2, by2) - max(y1, by1))
            union = area + (bx2 - bx1) * (by2 - by1) - overlap
            if overlap / union > 0.45:
                duplicate = True
                break

        if not duplicate:
            boxes.append({
                "class_id": category, "confidence": float(best[index]),
                "box": [float(x1), float(y1), float(x2), float(y2)],
            })
        if len(boxes) == 20:
            break

    return boxes


def main():
    import onnxruntime as ort

    parser = argparse.ArgumentParser()
    parser.add_argument("model")
    parser.add_argument("image")
    parser.add_argument("--threshold", type=float, default=0.65)
    args = parser.parse_args()
    options = ort.SessionOptions()
    options.intra_op_num_threads = 2
    options.inter_op_num_threads = 1
    session = ort.InferenceSession(args.model, options, providers=["CPUExecutionProvider"])
    network_input, = session.get_inputs()
    _, channels, target_height, target_width = network_input.shape
    if channels != 3 or any(type(size) is not int or not 32 <= size <= 1280 for size in [target_height, target_width]):
        raise ValueError("Model must use a fixed NCHW image size between 32 and 1280.")

    Image.MAX_IMAGE_PIXELS = 16_000_000
    warnings.simplefilter("error", Image.DecompressionBombWarning)
    with Image.open(args.image, formats=["JPEG", "PNG", "WEBP"]) as source:
        image = ImageOps.exif_transpose(source).convert("RGB")
        width, height = image.size
        scale = min(target_width / width, target_height / height)
        resized = image.resize((max(1, int(width * scale)), max(1, int(height * scale))), Image.Resampling.BILINEAR)

    canvas = np.full((target_height, target_width, 3), 114, dtype=np.uint8)
    canvas[:resized.height, :resized.width] = np.asarray(resized)[:, :, ::-1]
    tensor = np.ascontiguousarray(canvas.transpose(2, 0, 1)[None], dtype=np.float32)
    output, = session.run(None, {network_input.name: tensor})

    if output.ndim != 3 or output.shape[0] != 1 or output.shape[2] not in (6, 8):
        raise ValueError("Expected decoded YOLOX output with one or three defect classes.")

    print(json.dumps(pick_boxes(output[0], width, height, scale, args.threshold), allow_nan=False))


if __name__ == "__main__":
    main()
