/**
 * qr_print.js
 * Centralized client-side printing and downloading utilities for ReviewFlow AI.
 * Handles flyer image capture, PDF generation, printing, and QR downloads.
 */

(function() {
    // Helper to dynamically load external dependencies
    function loadScript(url) {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = url;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    // Ensure html2canvas and jsPDF are loaded
    async function ensureLibraries() {
        const promises = [];
        if (!window.html2canvas) {
            promises.push(loadScript('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js'));
        }
        if (!window.jspdf) {
            promises.push(loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'));
        }
        if (promises.length > 0) {
            await Promise.all(promises);
        }
    }

    window.ensureQrExportLibraries = ensureLibraries;

    // Helper to get clean unscaled flyer element
    function getCleanFlyerElement() {
        // Check active render container first (1:1 scale)
        const activeContainer = document.getElementById('active-flyer-render-container');
        if (activeContainer) {
            const card = activeContainer.querySelector('.qr-design-container, .a6-flyer-canvas');
            if (card && card.offsetHeight > 50) return card;
        }

        // Check flyer-card ID
        const flyerCard = document.getElementById('flyer-card');
        if (flyerCard && flyerCard.offsetHeight > 50) return flyerCard;

        // Fallback to live preview container
        const previewCard = document.querySelector('#live-preview-container .qr-design-container, #live-preview-container .a6-flyer-canvas');
        if (previewCard) return previewCard;

        return document.querySelector('.qr-design-container, .a6-flyer-canvas');
    }

    // Helper to safely convert an image element or URL to a base64 Data URL to completely eliminate CORS taint in html2canvas
    async function convertImageToBase64(imgElement) {
        try {
            const src = imgElement.src;
            if (!src || src.startsWith('data:')) return;
            
            const resp = await fetch(src, { mode: 'cors' });
            if (!resp.ok) return;
            const blob = await resp.blob();
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onloadend = () => {
                    imgElement.src = reader.result;
                    resolve();
                };
                reader.onerror = resolve;
                reader.readAsDataURL(blob);
            });
        } catch (e) {
            console.warn('Could not convert image to base64 data URL, proceeding with CORS:', e);
        }
    }

    // Helper to render flyer element to high-res canvas without mobile zoom/transform artifacts
    async function renderFlyerToCanvas(targetElement, scale = 3) {
        await ensureLibraries();

        // Ensure web fonts are completely loaded before capturing
        if (document.fonts && document.fonts.ready) {
            try {
                await document.fonts.ready;
            } catch (e) {}
        }

        // Create temporary offscreen container to isolate from mobile view transforms
        const offscreenWrap = document.createElement('div');
        offscreenWrap.style.position = 'fixed';
        offscreenWrap.style.left = '-9999px';
        offscreenWrap.style.top = '-9999px';
        offscreenWrap.style.width = 'auto';
        offscreenWrap.style.height = 'auto';
        offscreenWrap.style.zIndex = '-99999';
        offscreenWrap.style.opacity = '1';
        offscreenWrap.style.pointerEvents = 'none';
        offscreenWrap.style.background = '#ffffff';
        offscreenWrap.style.transform = 'none';
        document.body.appendChild(offscreenWrap);

        const clone = targetElement.cloneNode(true);
        clone.id = 'print-flyer-render-target';
        clone.style.transform = 'none';
        clone.style.margin = '0';
        clone.style.position = 'static';
        clone.style.boxShadow = 'none';

        // Check if layout is wide or standard flyer
        let isStandard = false;
        let isWide = false;
        if (targetElement.classList) {
            targetElement.classList.forEach(cls => {
                if (cls.includes('-standard')) isStandard = true;
                if (cls.includes('-wide') || cls === 'size-wide' || cls === 'plain-qr-wide') isWide = true;
            });
        }
        if (targetElement.style && targetElement.style.width === '480px') {
            isWide = true;
        }

        // Apply exact dimensions so html2canvas doesn't collapse height or aspect ratios
        if (isWide) {
            clone.style.width = '480px';
            clone.style.minHeight = '220px';
            clone.style.height = '220px';
        } else if (isStandard) {
            clone.style.width = '310px';
            clone.style.minHeight = '310px';
            clone.style.height = '310px';
        } else {
            // Standard portrait flyer (Classic / Minimalist / Vibrant)
            clone.style.width = '310px';
            clone.style.minHeight = '470px';
            clone.style.height = 'auto';
        }

        offscreenWrap.appendChild(clone);

        // Pre-convert all images in the clone to Base64 to bypass CORS canvas taint
        const images = Array.from(clone.querySelectorAll('img'));
        await Promise.all(images.map(img => convertImageToBase64(img)));

        // Ensure all images are fully loaded & decoded
        await Promise.all(images.map(img => {
            if (img.complete && img.naturalWidth > 0) return Promise.resolve();
            return new Promise(resolve => {
                img.onload = resolve;
                img.onerror = resolve;
                setTimeout(resolve, 800);
            });
        }));

        // Fix gradients: walk all elements in clone and ensure any gradient background has a fallback background-color
        try {
            const allCloneElements = [clone, ...clone.querySelectorAll('*')];
            allCloneElements.forEach(el => {
                const cs = window.getComputedStyle(el);
                const bgImg = cs.backgroundImage || '';
                const bgColor = cs.backgroundColor || '';
                if (bgImg && bgImg.includes('gradient')) {
                    if (!bgColor || bgColor === 'rgba(0, 0, 0, 0)' || bgColor === 'transparent') {
                        const match = bgImg.match(/(#[0-9a-fA-F]{3,8}|rgba?\([^)]+\))/);
                        if (match) {
                            el.style.backgroundColor = match[1];
                        }
                    }
                }
            });
        } catch (gradErr) {}

        // Allow layout calculation
        await new Promise(r => setTimeout(r, 120));

        try {
            const canvas = await html2canvas(clone, {
                useCORS: true,
                scale, // High resolution print capture
                logging: false,
                backgroundColor: null,
                allowTaint: false, // Must be false so toDataURL never throws SecurityError
                scrollX: 0,
                scrollY: 0
            });
            return { canvas, isWide };
        } finally {
            if (offscreenWrap.parentNode) {
                offscreenWrap.parentNode.removeChild(offscreenWrap);
            }
        }
    }

    // Expose robust isolated print flyer function
    window.printFlyer = async function() {
        const flyerCard = getCleanFlyerElement();
        if (!flyerCard) {
            window.print();
            return;
        }

        // Visual feedback on button if available
        let btn = (typeof event !== 'undefined' && event && event.target) ? event.target.closest('button') : document.getElementById('btn-print-main');
        let originalBtnHtml = '';
        if (btn) {
            originalBtnHtml = btn.innerHTML;
            btn.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%;"><i class="fa-solid fa-spinner fa-spin"></i> <span>Preparing Print...</span></div>';
            btn.disabled = true;
        }

        try {
            const { canvas, isWide } = await renderFlyerToCanvas(flyerCard);
            const imgDataUrl = canvas.toDataURL('image/png');

            // Remove existing print iframe if any
            let printFrame = document.getElementById('reviewflow-print-iframe');
            if (printFrame) {
                printFrame.remove();
            }

            printFrame = document.createElement('iframe');
            printFrame.id = 'reviewflow-print-iframe';
            printFrame.style.position = 'fixed';
            printFrame.style.bottom = '0';
            printFrame.style.right = '0';
            printFrame.style.width = '1200px';
            printFrame.style.height = '1600px';
            printFrame.style.border = 'none';
            printFrame.style.opacity = '0.001';
            printFrame.style.pointerEvents = 'none';
            printFrame.style.zIndex = '-99999';
            document.body.appendChild(printFrame);

            const frameDoc = printFrame.contentWindow.document;
            frameDoc.open();

            // Create standalone printable HTML document with exact uncropped image centering
            const printHtml = `
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="utf-8">
                    <title>Review QR Flyer</title>
                    <style>
                        @page {
                            size: ${isWide ? 'A4 landscape' : 'A4 portrait'};
                            margin: 10mm;
                        }
                        *, *::before, *::after {
                            box-sizing: border-box !important;
                            -webkit-print-color-adjust: exact !important;
                            print-color-adjust: exact !important;
                        }
                        html, body {
                            margin: 0 !important;
                            padding: 0 !important;
                            background: #FFFFFF !important;
                            width: 100% !important;
                            height: 100% !important;
                        }
                        .print-container {
                            display: flex !important;
                            align-items: center !important;
                            justify-content: center !important;
                            width: 100% !important;
                            height: 100% !important;
                            min-height: ${isWide ? '170mm' : '257mm'} !important;
                            page-break-inside: avoid !important;
                            break-inside: avoid !important;
                        }
                        .printable-flyer-img {
                            width: ${isWide ? '250mm' : '95mm'} !important;
                            height: auto !important;
                            display: block !important;
                            margin: 0 auto !important;
                            page-break-inside: avoid !important;
                            break-inside: avoid !important;
                            border-radius: 12px;
                        }
                    </style>
                </head>
                <body>
                    <div class="print-container">
                        <img class="printable-flyer-img" src="${imgDataUrl}" alt="Review QR Flyer" />
                    </div>
                </body>
                </html>
            `;

            frameDoc.write(printHtml);
            frameDoc.close();

            // Wait for image inside iframe to load
            const frameImages = Array.from(frameDoc.images);
            await Promise.all(frameImages.map(img => {
                if (img.complete) return Promise.resolve();
                return new Promise(resolve => {
                    img.onload = resolve;
                    img.onerror = resolve;
                    setTimeout(resolve, 2000);
                });
            }));

            // Small delay for layout completion
            await new Promise(r => setTimeout(r, 150));

            // Restore button UI before opening print dialog
            if (btn && originalBtnHtml) {
                btn.innerHTML = originalBtnHtml;
                btn.disabled = false;
            }

            // Trigger print
            try {
                printFrame.contentWindow.focus();
                printFrame.contentWindow.print();
            } catch (e) {
                console.warn('Iframe print error, falling back to window.print()', e);
                window.print();
            }

            // Cleanup iframe after a delay
            setTimeout(() => {
                if (printFrame && printFrame.parentNode) {
                    printFrame.parentNode.removeChild(printFrame);
                }
            }, 6000);

        } catch (err) {
            console.error('Print Flyer error:', err);
            if (btn && originalBtnHtml) {
                btn.innerHTML = originalBtnHtml;
                btn.disabled = false;
            }
            window.print();
        }
    };

    // Expose download flyer as image function
    window.downloadFlyerImage = async function(fileName, scale = 3, target = null) {
        const flyerCard = target || getCleanFlyerElement();
        if (!flyerCard) {
            alert('Flyer preview not found on the page.');
            return;
        }

        let btn = window.event?.target || null;
        if (btn && typeof btn.closest === 'function') {
            btn = btn.closest('button') || btn;
        }
        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generating...';
            btn.disabled = true;
        }

        try {
            const { canvas } = await renderFlyerToCanvas(flyerCard, scale);

            // Trigger download
            const link = document.createElement('a');
            link.download = (fileName || 'ReviewFlow_Flyer') + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        } catch (err) {
            console.error(err);
            alert('Failed to generate image: ' + err.message);
        } finally {
            if (btn) {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
    };

    // Expose download flyer as centered uncropped PDF function
    window.downloadFlyerPdf = async function(fileName, paperSize = 'a4', target = null) {
        const flyerCard = target || getCleanFlyerElement();
        if (!flyerCard) {
            alert('Flyer preview not found on the page.');
            return;
        }

        let btn = window.event?.target || null;
        if (btn && typeof btn.closest === 'function') {
            btn = btn.closest('button') || btn;
        }
        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generating PDF...';
            btn.disabled = true;
        }

        try {
            const { canvas, isWide } = await renderFlyerToCanvas(flyerCard, paperSize === 'a6' ? 4 : 3);

            const isA6 = paperSize === 'a6' && !isWide;
            const jsPDFLib = window.jspdf.jsPDF || window.jsPDF;
            const doc = new jsPDFLib({
                orientation: isWide ? 'landscape' : 'portrait',
                unit: 'mm',
                format: isA6 ? 'a6' : 'a4'
            });

            // Calculate aspect ratio accurately from rendered canvas
            const canvasAspect = canvas.width / canvas.height;
            const imgData = canvas.toDataURL('image/png');

            if (isA6) {
                const width = doc.internal.pageSize.getWidth();
                const height = doc.internal.pageSize.getHeight();
                const printWidth = Math.min(width, height * canvasAspect);
                const printHeight = printWidth / canvasAspect;
                doc.addImage(imgData, 'PNG', (width - printWidth) / 2, (height - printHeight) / 2, printWidth, printHeight);
            } else if (isWide) {
                // A4 Landscape is 297mm x 210mm
                let pdfWidth = 200;
                let pdfHeight = pdfWidth / canvasAspect;
                if (pdfHeight > 170) {
                    pdfHeight = 170;
                    pdfWidth = pdfHeight * canvasAspect;
                }
                const xOffset = (297 - pdfWidth) / 2;
                const yOffset = (210 - pdfHeight) / 2;
                doc.addImage(imgData, 'PNG', xOffset, yOffset, pdfWidth, pdfHeight);
            } else {
                // A4 Portrait is 210mm x 297mm (A6 is ~105mm x 148.5mm)
                let pdfWidth = 110;
                let pdfHeight = pdfWidth / canvasAspect;
                if (pdfHeight > 240) {
                    pdfHeight = 240;
                    pdfWidth = pdfHeight * canvasAspect;
                }
                const xOffset = (210 - pdfWidth) / 2;
                const yOffset = (297 - pdfHeight) / 2;
                doc.addImage(imgData, 'PNG', xOffset, yOffset, pdfWidth, pdfHeight);
            }

            // Trigger download
            doc.save((fileName || 'ReviewFlow_Flyer') + '.pdf');
        } catch (err) {
            console.error(err);
            alert('Failed to generate PDF: ' + err.message);
        } finally {
            if (btn) {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
    };

    // Expose download specific flyer element as image (handles scaled previews)
    window.downloadSpecificFlyerImage = async function(element, fileName, btn) {
        if (!element) {
            alert('Flyer element not found.');
            return;
        }

        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generating...';
            btn.disabled = true;
        }

        try {
            await ensureLibraries();
            const { canvas } = await renderFlyerToCanvas(element);

            // Trigger download
            const link = document.createElement('a');
            link.download = (fileName || 'ReviewFlow_Flyer') + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        } catch (err) {
            console.error(err);
            alert('Failed to generate image: ' + err.message);
        } finally {
            if (btn) {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
    };

    // Expose download QR code image only (using CORS-safe blob download)
    window.downloadQrOnly = async function(qrPath, bizName) {
        if (!qrPath) {
            alert('QR code path not found.');
            return;
        }
        try {
            // If it's an external URL, fetch as blob to bypass browser cross-origin download restrictions
            if (qrPath.startsWith('http') && !qrPath.includes(window.location.origin)) {
                const response = await fetch(qrPath);
                const blob = await response.blob();
                const blobUrl = URL.createObjectURL(blob);
                
                const link = document.createElement('a');
                link.download = (bizName || 'Review') + '_QR.png';
                link.href = blobUrl;
                link.click();
                
                // Clean up URL object
                setTimeout(() => URL.revokeObjectURL(blobUrl), 100);
            } else {
                const link = document.createElement('a');
                link.download = (bizName || 'Review') + '_QR.png';
                link.href = qrPath;
                link.click();
            }
        } catch (err) {
            console.error('Failed to download QR code: ', err);
            // Fallback: open in new tab if blocked
            window.open(qrPath, '_blank');
        }
    };

    // Expose helpers for external multi-location views
    window.renderFlyerToCanvas = renderFlyerToCanvas;
    window.ensureLibraries = ensureLibraries;

    // Multi-location helper: Print flyer for a specific card container
    window.printLocationFlyer = async function(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const flyerTarget = container.querySelector('.qr-design-container, .a6-flyer-canvas') || container;
        if (!flyerTarget) return;

        try {
            await ensureLibraries();
            const res = await renderFlyerToCanvas(flyerTarget);
            const canvas = (res && res.canvas) ? res.canvas : (res || null);
            const isWide = (res && res.isWide) || false;
            if (!canvas) {
                window.print();
                return;
            }
            const imgDataUrl = canvas.toDataURL('image/png', 1.0);
            
            // Create hidden high-dimension iframe for completely reliable popup-proof printing
            let printFrame = document.getElementById('reviewflow-multi-print-frame');
            if (printFrame) {
                printFrame.remove();
            }
            printFrame = document.createElement('iframe');
            printFrame.id = 'reviewflow-multi-print-frame';
            printFrame.style.position = 'fixed';
            printFrame.style.bottom = '0';
            printFrame.style.right = '0';
            printFrame.style.width = '1200px';
            printFrame.style.height = '1600px';
            printFrame.style.border = 'none';
            printFrame.style.opacity = '0.001';
            printFrame.style.pointerEvents = 'none';
            printFrame.style.zIndex = '-99999';
            document.body.appendChild(printFrame);

            const frameDoc = printFrame.contentWindow.document;
            frameDoc.open();

            const printHtml = `
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="utf-8">
                    <title>Review QR Flyer</title>
                    <style>
                        @page {
                            size: ${isWide ? 'A4 landscape' : 'A4 portrait'};
                            margin: 10mm;
                        }
                        *, *::before, *::after {
                            box-sizing: border-box !important;
                            -webkit-print-color-adjust: exact !important;
                            print-color-adjust: exact !important;
                        }
                        html, body {
                            margin: 0 !important;
                            padding: 0 !important;
                            background: #FFFFFF !important;
                            width: 100% !important;
                            height: 100% !important;
                        }
                        .print-container {
                            display: flex !important;
                            align-items: center !important;
                            justify-content: center !important;
                            width: 100% !important;
                            height: 100% !important;
                            min-height: ${isWide ? '170mm' : '257mm'} !important;
                            page-break-inside: avoid !important;
                            break-inside: avoid !important;
                        }
                        .printable-flyer-img {
                            width: ${isWide ? '250mm' : '95mm'} !important;
                            height: auto !important;
                            display: block !important;
                            margin: 0 auto !important;
                            page-break-inside: avoid !important;
                            break-inside: avoid !important;
                            border-radius: 12px;
                        }
                    </style>
                </head>
                <body>
                    <div class="print-container">
                        <img class="printable-flyer-img" src="${imgDataUrl}" alt="Review QR Flyer" />
                    </div>
                </body>
                </html>
            `;

            frameDoc.write(printHtml);
            frameDoc.close();

            // Wait for image inside iframe to load
            const frameImages = Array.from(frameDoc.images);
            await Promise.all(frameImages.map(img => {
                if (img.complete) return Promise.resolve();
                return new Promise(resolve => {
                    img.onload = resolve;
                    img.onerror = resolve;
                    setTimeout(resolve, 2000);
                });
            }));

            await new Promise(r => setTimeout(r, 150));

            try {
                printFrame.contentWindow.focus();
                printFrame.contentWindow.print();
            } catch (e) {
                console.warn('Iframe print error, falling back to window.print()', e);
                window.print();
            }

            setTimeout(() => {
                if (printFrame && printFrame.parentNode) {
                    printFrame.parentNode.removeChild(printFrame);
                }
            }, 6000);

        } catch(e) {
            console.error("Print failed:", e);
            window.print();
        }
    };

    // Multi-location helper: Download HD image for a specific card container
    window.downloadLocationImage = async function(containerId, filename) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const flyerTarget = container.querySelector('.qr-design-container, .a6-flyer-canvas') || container;
        if (!flyerTarget) return;

        try {
            await ensureLibraries();
            const res = await renderFlyerToCanvas(flyerTarget);
            const canvas = (res && res.canvas) ? res.canvas : (res || null);
            if (!canvas) {
                alert('Failed to generate image.');
                return;
            }
            const link = document.createElement('a');
            link.download = (filename || 'Review_Flyer') + '.png';
            link.href = canvas.toDataURL('image/png', 1.0);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        } catch(e) {
            console.error("Download image failed:", e);
            alert('Could not download image: ' + e.message);
        }
    };

    // Multi-location helper: Download PDF for a specific card container
    window.downloadLocationPdf = async function(containerId, filename) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const flyerTarget = container.querySelector('.qr-design-container, .a6-flyer-canvas') || container;
        if (!flyerTarget) return;

        try {
            await ensureLibraries();
            const res = await renderFlyerToCanvas(flyerTarget);
            const canvas = (res && res.canvas) ? res.canvas : (res || null);
            if (!canvas) {
                alert('Failed to generate PDF.');
                return;
            }
            const imgData = canvas.toDataURL('image/png', 1.0);
            const jsPDFLib = window.jspdf ? (window.jspdf.jsPDF || window.jspdf) : (typeof jsPDF !== 'undefined' ? jsPDF : null);
            if (!jsPDFLib) {
                alert('PDF generator library is loading, please try again in a moment.');
                return;
            }

            const isWide = (res && res.isWide) || false;
            const doc = new jsPDFLib({
                orientation: isWide ? 'landscape' : 'portrait',
                unit: 'mm',
                format: 'a4'
            });

            const canvasAspect = canvas.width / canvas.height;

            if (isWide) {
                let pdfWidth = 200;
                let pdfHeight = pdfWidth / canvasAspect;
                if (pdfHeight > 170) {
                    pdfHeight = 170;
                    pdfWidth = pdfHeight * canvasAspect;
                }
                const xOffset = (297 - pdfWidth) / 2;
                const yOffset = (210 - pdfHeight) / 2;
                doc.addImage(imgData, 'PNG', xOffset, yOffset, pdfWidth, pdfHeight);
            } else {
                let pdfWidth = 110;
                let pdfHeight = pdfWidth / canvasAspect;
                if (pdfHeight > 240) {
                    pdfHeight = 240;
                    pdfWidth = pdfHeight * canvasAspect;
                }
                const xOffset = (210 - pdfWidth) / 2;
                const yOffset = (297 - pdfHeight) / 2;
                doc.addImage(imgData, 'PNG', xOffset, yOffset, pdfWidth, pdfHeight);
            }
            doc.save((filename || 'ReviewFlow_Flyer') + '.pdf');
        } catch(e) {
            console.error("Download PDF failed:", e);
            alert('Could not download PDF: ' + e.message);
        }
    };

    // Global helper: Copy funnel URL
    window.copyFunnelUrl = function(url) {
        if (!url) return;
        function notify() {
            if (typeof window.showToast === 'function') {
                window.showToast("Review link copied to clipboard!");
            } else {
                alert("Review link copied to clipboard!");
            }
        }
        function fallback() {
            try {
                const t = document.createElement('textarea');
                t.value = url;
                t.setAttribute('readonly', '');
                t.style.position = 'fixed';
                t.style.left = '-9999px';
                t.style.top = '-9999px';
                t.style.opacity = '0';
                document.body.appendChild(t);
                t.focus();
                t.select();
                const success = document.execCommand('copy');
                document.body.removeChild(t);
                if (success) {
                    notify();
                } else {
                    prompt("Copy review link:", url);
                }
            } catch(e) {
                prompt("Copy review link:", url);
            }
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(notify).catch(fallback);
        } else {
            fallback();
        }
    };

    // Global helper: Show toast
    window.showToast = function(msg) {
        let toast = document.getElementById("toast");
        if (!toast) {
            toast = document.createElement("div");
            toast.id = "toast";
            toast.className = "toast";
            document.body.appendChild(toast);
        }
        toast.textContent = msg;
        toast.classList.add("show");
        clearTimeout(toast._timeout);
        toast._timeout = setTimeout(function() { toast.classList.remove("show"); }, 2200);
    };
})();
