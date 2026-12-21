{{-- Turns .paper into a PNG to save or share. Needs: $imageName, $isOwner. --}}
    <script src="https://cdn.jsdelivr.net/npm/html-to-image@1.11.11/dist/html-to-image.js"></script>
    <script>
        (function () {
            const paper = document.querySelector('.paper');
            const fileName = @json($imageName);
            const shareBtn = document.getElementById('shareImage');
            const downloadBtn = document.getElementById('downloadImage');
            const isOwner = @json($isOwner);

            // Render the invoice to a PNG (the browser draws the text, so Arabic stays joined correctly).
            async function makeImage() {
                await document.fonts.ready;
                paper.classList.add('capturing');
                try {
                    const opts = { pixelRatio: 2, backgroundColor: '#ffffff', cacheBust: true };
                    await htmlToImage.toPng(paper, opts); // first pass warms up fonts and images (Safari)
                    const blob = await htmlToImage.toBlob(paper, opts);
                    return new File([blob], fileName, { type: 'image/png' });
                } finally {
                    paper.classList.remove('capturing');
                }
            }

            function download(file) {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(file);
                a.download = file.name;
                document.body.appendChild(a); a.click(); a.remove();
                setTimeout(() => URL.revokeObjectURL(a.href), 4000);
            }

            async function busy(btn, task) {
                const html = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split"></i> بنجهّز الصورة...';
                try { await task(); }
                catch (e) { if (e && e.name !== 'AbortError') { console.error(e); alert('حصلت مشكلة وإحنا بنعمل الصورة، جرّب تاني.'); } }
                finally { btn.disabled = false; btn.innerHTML = html; }
            }

            downloadBtn.addEventListener('click', () => busy(downloadBtn, async () => download(await makeImage())));

            shareBtn.addEventListener('click', () => busy(shareBtn, async () => {
                const file = await makeImage();
                // Phones: the system share sheet sends the picture straight to WhatsApp.
                if (navigator.canShare && navigator.canShare({ files: [file] }) && /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                    await navigator.share({ files: [file], title: fileName });
                    return;
                }
                // Computer: save it (and copy it when the browser allows), then guide to the customer's chat.
                download(file);
                let copied = false;
                try {
                    if (navigator.clipboard && window.ClipboardItem) {
                        await navigator.clipboard.write([new ClipboardItem({ 'image/png': file })]);
                        copied = true;
                    }
                } catch (e) { /* clipboard not allowed: the download is enough */ }
                const panel = document.getElementById('sendPanel');
                if (isOwner && panel) {
                    document.getElementById('sendPreview').src = URL.createObjectURL(file);
                    document.getElementById('copiedNote').hidden = !copied;
                    panel.hidden = false;
                    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }));

            document.getElementById('sendClose')?.addEventListener('click', () => document.getElementById('sendPanel').hidden = true);
        })();
    </script>
