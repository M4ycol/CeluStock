/**
 * CeluStock - Utilidades de interfaz y escáner de IMEI con cámara (html5-qrcode)
 */
let csQrScanner = null;
let csActiveInputId = null;

function toggleMobileSidebar(open) {
    const sb = document.getElementById('csSidebar');
    const bd = document.getElementById('csBackdrop');
    if (!sb || !bd) return;
    const show = typeof open === 'boolean' ? open : !sb.classList.contains('open');
    sb.classList.toggle('open', show);
    bd.classList.toggle('open', show);
}

async function openImeiScanner(targetInputId) {
    csActiveInputId = targetInputId;
    const modalEl = document.getElementById('imeiScannerModal');
    const statusEl = document.getElementById('imeiScannerStatus');
    if (!modalEl) return;

    const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
    bsModal.show();

    if (typeof Html5Qrcode === 'undefined') {
        if (statusEl) statusEl.textContent = 'Cargando librería de cámara o sin conexión CDN. Puedes escribir el IMEI manualmente.';
        return;
    }

    if (statusEl) statusEl.textContent = 'Apunta la cámara al código de barras del IMEI en la caja...';

    setTimeout(async () => {
        try {
            if (csQrScanner) {
                try { await csQrScanner.stop(); } catch (e) {}
                csQrScanner.clear();
            }
            csQrScanner = new Html5Qrcode('imeiScannerReader');
            await csQrScanner.start(
                { facingMode: 'environment' },
                { fps: 12, qrbox: { width: 260, height: 110 } },
                (decodedText) => {
                    const digits = String(decodedText || '').replace(/\D+/g, '');
                    if (digits.length >= 14 && digits.length <= 17) {
                        const imei = digits.slice(0, 15);
                        const inp = document.getElementById(csActiveInputId);
                        if (inp) {
                            inp.value = imei;
                            inp.dispatchEvent(new Event('input', { bubbles: true }));
                            inp.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        if (typeof window.onImeiScanned === 'function') {
                            window.onImeiScanned(imei, csActiveInputId);
                        }
                        bsModal.hide();
                    } else if (statusEl) {
                        statusEl.textContent = 'Código leído (' + decodedText + '), buscando un IMEI de 15 dígitos...';
                    }
                },
                () => {}
            );
        } catch (err) {
            if (statusEl) {
                statusEl.textContent = 'No se pudo acceder a la cámara (' + (err.message || err) + '). En celulares requiere HTTPS o localhost.';
            }
        }
    }, 250);
}

document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('imeiScannerModal');
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', async () => {
            if (csQrScanner) {
                try { await csQrScanner.stop(); } catch (e) {}
                try { csQrScanner.clear(); } catch (e) {}
                csQrScanner = null;
            }
        });
    }
});
