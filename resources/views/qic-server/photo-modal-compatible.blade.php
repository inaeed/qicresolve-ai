@once
<style>
    .qic-evidence-card a:has(img), .report-attachment a:has(img) { cursor: zoom-in; }
    .qic-evidence-card .qic-detection-thumbnail { margin-top: 6px; }
    .qic-evidence-card .qic-detection-thumbnail .qic-photo { margin-top: 0; }
    #qic-saved-photo-dialog {
        box-sizing: border-box; width: min(840px, calc(100vw - 32px)); max-height: calc(100dvh - 24px);
        margin: auto; padding: 14px; overflow: auto; border: 1px solid #dce7eb;
        border-radius: 12px; background: #fff; color: #12384b;
    }
    .dark #qic-saved-photo-dialog { background: #172b37; color: #eef8fa; border-color: #426373; }
    #qic-saved-photo-dialog::backdrop { background: rgb(238 247 249 / 36%); }
    #qic-saved-photo-dialog header {
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
        padding: 0; margin: 0 0 12px; border: 0; background: transparent;
    }
    #qic-saved-photo-dialog h2 { margin: 0; font-size: 18px; }
    #qic-saved-photo-dialog button {
        display: grid; place-items: center; min-width: 36px; min-height: 36px;
        border-radius: 6px; color: inherit; background: transparent; font-size: 20px; cursor: pointer;
    }
    #qic-saved-photo-dialog .qic-saved-photo-content { width: fit-content; max-width: 100%; margin: auto; }
    #qic-saved-photo-dialog img {
        display: block; width: auto !important; height: auto !important;
        max-width: 100%; max-height: 64dvh !important; object-fit: contain;
    }
    @media print { #qic-saved-photo-dialog { display: none; } }
</style>
<dialog id="qic-saved-photo-dialog" aria-labelledby="qic-saved-photo-title">
    <header>
        <h2 id="qic-saved-photo-title">Pratinjau Foto Bukti</h2>
        <button type="button" aria-label="Tutup pratinjau">×</button>
    </header>
    <div data-qic-photo-body></div>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('qic-saved-photo-dialog');
        const body = dialog.querySelector('[data-qic-photo-body]');
        const close = dialog.querySelector('button');
        let opener;
        const storedDetections = {{ \Illuminate\Support\Js::from(
            ($issue ?? $record ?? null)?->evidence
                ?->filter(fn ($file) => $file->category === 'defect' && $file->detections)
                ->mapWithKeys(fn ($file) => [$file->id => $file->detections])->all() ?? []
        ) }};

        function addStoredBoxes(preview, image, url, isThumbnail = false) {
            if (!image || preview.querySelector('svg')) return;

            const id = url.pathname.match(/\/qic\/evidence\/(\d+)\/?$/)?.[1];
            const boxes = storedDetections[id];
            if (!Array.isArray(boxes) || !boxes.length) return;

            const namespace = 'http://www.w3.org/2000/svg';
            const overlay = document.createElementNS(namespace, 'svg');
            overlay.setAttribute('viewBox', '0 0 1 1');
            overlay.setAttribute('preserveAspectRatio', 'none');
            overlay.setAttribute('aria-hidden', 'true');
            overlay.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none';
            const marks = document.createElementNS(namespace, 'g');
            for (const detection of boxes) {
                if (!Array.isArray(detection.box) || detection.box.length !== 4) continue;
                const [left, top, right, bottom] = detection.box;
                const rect = document.createElementNS(namespace, 'rect');
                rect.setAttribute('x', left);
                rect.setAttribute('y', top);
                rect.setAttribute('width', right - left);
                rect.setAttribute('height', bottom - top);
                rect.setAttribute('fill', 'none');
                rect.setAttribute('stroke', '#facc15');
                rect.setAttribute('stroke-width', '2');
                rect.setAttribute('vector-effect', 'non-scaling-stroke');
                marks.append(rect);
            }
            if (!marks.childElementCount) return;

            overlay.append(marks);
            const frame = document.createElement('div');

            frame.style.position = 'relative';
            if (isThumbnail) {
                frame.className = 'qic-detection-thumbnail';
                overlay.setAttribute('preserveAspectRatio', 'xMidYMid meet');
                overlay.style.visibility = 'hidden';

                // Match the centered object-fit: contain image inside the thumbnail.
                const fitOverlay = () => {
                    const { naturalWidth, naturalHeight } = image;
                    if (!naturalWidth || !naturalHeight) return;

                    overlay.setAttribute('viewBox', `0 0 ${naturalWidth} ${naturalHeight}`);
                    marks.setAttribute('transform', `scale(${naturalWidth} ${naturalHeight})`);
                    overlay.style.visibility = '';
                };
                image.addEventListener('load', fitOverlay);
                fitOverlay();
            } else {
                frame.style.width = 'fit-content';
                frame.style.maxWidth = '100%';
            }
            image.replaceWith(frame);
            frame.append(image, overlay);
        }

        for (const source of document.querySelectorAll('.qic-evidence-card a[href]:has(img), .report-attachment a[href]:has(img)')) {
            addStoredBoxes(source, source.querySelector('img'), new URL(source.href), true);
        }

        document.addEventListener('click', event => {
            if (!(event.target instanceof Element)) return;
            const trigger = event.target.closest('a[href]');
            if (!trigger || dialog.open || typeof dialog.showModal !== 'function') return;

            const card = trigger.closest('.qic-evidence-card, .report-attachment');
            const source = card?.querySelector('a:has(img)');
            if (!source || trigger.hasAttribute('download')) return;

            const destination = new URL(trigger.href);
            const imageUrl = new URL(source.href);
            if (destination.origin !== imageUrl.origin || destination.pathname !== imageUrl.pathname
                || destination.searchParams.has('download')) return;

            event.preventDefault();
            event.stopImmediatePropagation();
            const preview = document.createElement('div');
            preview.className = 'qic-saved-photo-content';
            for (const child of source.childNodes) preview.append(child.cloneNode(true));
            const image = preview.querySelector('img');
            if (image) {
                const thumbnailFrame = image.closest('.qic-detection-thumbnail');
                if (thumbnailFrame) thumbnailFrame.replaceWith(image);
                image.removeAttribute('class');
                image.loading = 'eager';
            }
            addStoredBoxes(preview, image, imageUrl);
            body.replaceChildren(preview);
            opener = trigger;
            dialog.showModal();
            close.focus();
        }, true);

        close.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right ||
                event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        });
        dialog.addEventListener('close', () => {
            body.replaceChildren();
            opener?.focus();
        });
    })();
</script>
@endonce
