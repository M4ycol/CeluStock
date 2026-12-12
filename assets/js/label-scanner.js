/**
 * CeluStock - Escáner Inteligente de Etiqueta de Caja (Cámara + Código de Barras + OCR Local + Visión IA opcional)
 * Extrae automáticamente: Marca, Modelo, RAM, Memoria (Almacenamiento), Color, IMEI 1 e IMEI 2.
 */

const POPULAR_PHONES_CATALOG = [
    { marca: 'Samsung', modelo: 'Galaxy A05', ram: '4GB', almacenamiento: '64GB' },
    { marca: 'Samsung', modelo: 'Galaxy A05s', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Samsung', modelo: 'Galaxy A06', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Samsung', modelo: 'Galaxy A15', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Samsung', modelo: 'Galaxy A15', ram: '6GB', almacenamiento: '128GB' },
    { marca: 'Samsung', modelo: 'Galaxy A15', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy A16', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy A25 5G', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy A35 5G', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy A55 5G', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy S24', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy S24 Ultra', ram: '12GB', almacenamiento: '256GB' },
    { marca: 'Xiaomi', modelo: 'Redmi A3', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Xiaomi', modelo: 'Redmi 13C', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Xiaomi', modelo: 'Redmi 13C', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Xiaomi', modelo: 'Redmi 14C', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Xiaomi', modelo: 'Redmi Note 13', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Xiaomi', modelo: 'Redmi Note 13 Pro', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Xiaomi', modelo: 'Redmi Note 13 Pro+ 5G', ram: '12GB', almacenamiento: '512GB' },
    { marca: 'Xiaomi', modelo: 'POCO M6 Pro', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Xiaomi', modelo: 'POCO X6 Pro 5G', ram: '12GB', almacenamiento: '512GB' },
    { marca: 'Xiaomi', modelo: 'POCO F6', ram: '12GB', almacenamiento: '512GB' },
    { marca: 'Apple', modelo: 'iPhone 11', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Apple', modelo: 'iPhone 12', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Apple', modelo: 'iPhone 13', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Apple', modelo: 'iPhone 13', ram: '4GB', almacenamiento: '256GB' },
    { marca: 'Apple', modelo: 'iPhone 14', ram: '6GB', almacenamiento: '128GB' },
    { marca: 'Apple', modelo: 'iPhone 15', ram: '6GB', almacenamiento: '128GB' },
    { marca: 'Apple', modelo: 'iPhone 15 Pro Max', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Apple', modelo: 'iPhone 16', ram: '8GB', almacenamiento: '128GB' },
    { marca: 'Apple', modelo: 'iPhone 16 Pro Max', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Honor', modelo: 'Honor X6b', ram: '6GB', almacenamiento: '256GB' },
    { marca: 'Honor', modelo: 'Honor X7b', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Honor', modelo: 'Honor X8b', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Honor', modelo: 'Honor Magic6 Lite', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Honor', modelo: 'Honor 200', ram: '12GB', almacenamiento: '512GB' },
    { marca: 'Motorola', modelo: 'Moto G24', ram: '4GB', almacenamiento: '128GB' },
    { marca: 'Motorola', modelo: 'Moto G54', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Motorola', modelo: 'Moto G84', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Infinix', modelo: 'Hot 40 Pro', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Infinix', modelo: 'Note 40 Pro', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Tecno', modelo: 'Spark 20 Pro', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Tecno', modelo: 'Camon 30', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Realme', modelo: 'Realme C67', ram: '8GB', almacenamiento: '256GB' }
];

const SAMSUNG_SM_MAP = {
    'A055': 'Galaxy A05',
    'A057': 'Galaxy A05s',
    'A065': 'Galaxy A06',
    'A145': 'Galaxy A14',
    'A155': 'Galaxy A15',
    'A156': 'Galaxy A15 5G',
    'A165': 'Galaxy A16',
    'A166': 'Galaxy A16 5G',
    'A245': 'Galaxy A24',
    'A256': 'Galaxy A25 5G',
    'A346': 'Galaxy A34 5G',
    'A356': 'Galaxy A35 5G',
    'A546': 'Galaxy A54 5G',
    'A556': 'Galaxy A55 5G',
    'S911': 'Galaxy S23',
    'S918': 'Galaxy S23 Ultra',
    'S921': 'Galaxy S24',
    'S926': 'Galaxy S24+',
    'S928': 'Galaxy S24 Ultra'
};

let labelVideoStream = null;
let tesseractLoadedPromise = null;

function loadTesseractJs() {
    if (typeof window.Tesseract !== 'undefined') {
        return Promise.resolve(window.Tesseract);
    }
    if (tesseractLoadedPromise) {
        return tesseractLoadedPromise;
    }
    tesseractLoadedPromise = new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
        s.onload = () => resolve(window.Tesseract);
        s.onerror = () => reject(new Error('No se pudo cargar el motor OCR (verifica conexión a internet).'));
        document.head.appendChild(s);
    });
    return tesseractLoadedPromise;
}

function isValidLuhn15(num) {
    if (!/^\d{15}$/.test(num)) return false;
    let sum = 0;
    for (let i = 0; i < 15; i++) {
        let d = parseInt(num[i], 10);
        if (i % 2 === 1) {
            d *= 2;
            if (d > 9) d -= 9;
        }
        sum += d;
    }
    return (sum % 10) === 0;
}

function fixOcrDigits(token) {
    return token
        .replace(/[OoQD]/g, '0')
        .replace(/[Il|!]/g, '1')
        .replace(/[Zz]/g, '2')
        .replace(/[Ss]/g, '5')
        .replace(/[Bb]/g, '8');
}

/**
 * Extrae IMEIs desde texto OCR y los combina con los leídos por código de barras.
 */
function extractImeisFromAllSources(text, barcodeImeis = []) {
    const candidates = [];
    const seen = new Set();

    const pushCandidate = (digits, boost = 0) => {
        if (!/^\d{15}$/.test(digits)) return;
        if (seen.has(digits)) return;
        seen.add(digits);
        let score = boost;
        if (isValidLuhn15(digits)) score += 50;
        if (/^(35|86|01|99)/.test(digits)) score += 25;
        candidates.push({ imei: digits, score });
    };

    // 1. Códigos de barras tienen máxima confiabilidad
    barcodeImeis.forEach(b => pushCandidate(b, 100));

    const cleanLines = String(text || '').split(/\r?\n/);
    for (const line of cleanLines) {
        const hasImeiWord = /IMEI|MEID/i.test(line);
        // Buscar bloques de 15 caracteres alfanuméricos cercanos en líneas con palabra IMEI
        if (hasImeiWord) {
            const rawTokens = line.match(/[0-9OoIl|!SsBbZz]{14,17}/g) || [];
            for (const tok of rawTokens) {
                const fixed = fixOcrDigits(tok).replace(/\D+/g, '');
                if (fixed.length === 15) pushCandidate(fixed, 40);
                else if (fixed.length > 15) pushCandidate(fixed.slice(0, 15), 20);
            }
            // También si el OCR separó el IMEI con espacios (ej. 354829 11 123456 8)
            const afterColon = line.split(/IMEI\s*[12]?\s*[:\-]?/i).slice(1);
            for (const seg of afterColon) {
                const compact = fixOcrDigits(seg.trim().slice(0, 22)).replace(/\D+/g, '');
                if (compact.length >= 15) pushCandidate(compact.slice(0, 15), 35);
            }
        }
        // Secuencias directas de 15 dígitos en cualquier línea
        const direct15 = line.match(/\b\d{15}\b/g) || [];
        direct15.forEach(d => pushCandidate(d, 20));
    }

    candidates.sort((a, b) => b.score - a.score);
    return {
        imei1: candidates[0] ? candidates[0].imei : '',
        imei2: candidates[1] ? candidates[1].imei : ''
    };
}

function inferIphoneRam(modelStr) {
    const m = modelStr.toLowerCase();
    if (/iphone\s*16/.test(m)) return '8GB';
    if (/iphone\s*15\s*pro/.test(m)) return '8GB';
    if (/iphone\s*15/.test(m)) return '6GB';
    if (/iphone\s*14/.test(m)) return '6GB';
    if (/iphone\s*13\s*pro|iphone\s*12\s*pro/.test(m)) return '6GB';
    if (/iphone\s*(11|12|13)/.test(m)) return '4GB';
    return '';
}

/**
 * Interpreta el texto OCR de una etiqueta de caja de celular.
 */
function parseBoxLabelText(rawText, barcodeImeis = []) {
    const text = String(rawText || '').replace(/[—–]/g, '-');
    const normalized = text.replace(/\s+/g, ' ');

    const { imei1, imei2 } = extractImeisFromAllSources(text, barcodeImeis);

    let ram = '';
    let almacenamiento = '';
    const validRam = [2, 3, 4, 6, 8, 12, 16, 18, 24];
    const validRom = [32, 64, 128, 256, 512, 1024];

    // 1. Formato explícito "8GB RAM" y "256GB ROM"
    const mRamExplicit = normalized.match(/\b(\d{1,2})\s*GB\s*RAM\b|\bRAM\s*[:\-]?\s*(\d{1,2})\s*GB\b/i);
    if (mRamExplicit) {
        const r = parseInt(mRamExplicit[1] || mRamExplicit[2], 10);
        if (validRam.includes(r)) ram = r + 'GB';
    }
    const mRomExplicit = normalized.match(/\b(32|64|128|256|512)\s*GB\s*(?:ROM|STORAGE|MEMORIA)\b|\b(?:ROM|STORAGE)\s*[:\-]?\s*(32|64|128|256|512)\s*GB\b/i);
    if (mRomExplicit) {
        const s = parseInt(mRomExplicit[1] || mRomExplicit[2], 10);
        if (validRom.includes(s)) almacenamiento = s + 'GB';
    }

    // 2. Formato combinado "8GB+256GB", "8/256GB", "256GB / 8GB", "8GB 256GB"
    if (!ram || !almacenamiento) {
        const pairRegex = /\b(\d{1,4})\s*(?:GB)?\s*[\/+|]\s*(\d{1,4})\s*GB\b/ig;
        let pm;
        while ((pm = pairRegex.exec(normalized)) !== null) {
            const n1 = parseInt(pm[1], 10);
            const n2 = parseInt(pm[2], 10);
            const lo = Math.min(n1, n2);
            const hi = Math.max(n1, n2);
            if (validRam.includes(lo) && validRom.includes(hi)) {
                if (!ram) ram = lo + 'GB';
                if (!almacenamiento) almacenamiento = hi === 1024 ? '1TB' : (hi + 'GB');
                break;
            }
        }
    }

    // 3. Si falta almacenamiento o RAM suelta (ej. cajas de iPhone que solo dicen "128GB" o "256GB" o "1TB")
    if (!almacenamiento) {
        if (/\b1\s*TB\b/i.test(normalized)) {
            almacenamiento = '1TB';
        } else {
            const romMatches = normalized.match(/\b(64|128|256|512)\s*GB\b/ig) || [];
            if (romMatches.length > 0) {
                almacenamiento = romMatches[0].toUpperCase().replace(/\s+/g, '');
            }
        }
    }
    if (!ram) {
        const ramMatches = normalized.match(/\b(3|4|6|8|12|16)\s*GB\b/ig) || [];
        for (const rm of ramMatches) {
            const val = rm.toUpperCase().replace(/\s+/g, '');
            if (val !== almacenamiento) {
                ram = val;
                break;
            }
        }
    }

    // Marca y Modelo
    let marca = '';
    let modelo = '';

    // Código Samsung SM-XXXX
    const smMatch = normalized.match(/\bSM-([A-Z]\d{3})[A-Z0-9\/]*\b/i);
    if (smMatch) {
        marca = 'Samsung';
        const key = smMatch[1].toUpperCase();
        if (SAMSUNG_SM_MAP[key]) {
            modelo = SAMSUNG_SM_MAP[key];
        }
    }

    const modelPatterns = [
        { brand: 'Apple', rx: /\b(iPhone\s+\d{1,2}(?:\s+Pro\s+Max|\s+Pro|\s+Plus|\s+mini|e)?)\b/i },
        { brand: 'Samsung', rx: /\b(Galaxy\s+(?:S\d{2}(?:\s+Ultra|\s+FE|\+)?|A\d{2}s?(?:\s+5G)?|M\d{2}(?:\s+5G)?|Z\s+(?:Flip|Fold)\s*\d?))\b/i },
        { brand: 'Xiaomi', rx: /\b(Redmi\s+Note\s+\d{1,2}(?:\s+Pro\+?)?(?:\s+5G)?)\b/i },
        { brand: 'Xiaomi', rx: /\b(Redmi\s+(?:A\d|\d{1,2}[A-Za-z]?)(?:\s+5G)?)\b/i },
        { brand: 'Xiaomi', rx: /\b(POCO\s+[A-Z]\d{1,2}(?:\s+Pro|\s+GT)?(?:\s+5G)?)\b/i },
        { brand: 'Xiaomi', rx: /\bXiaomi\s+(\d{1,2}T?(?:\s+Pro|\s+Ultra|\s+Lite)?)\b/i },
        { brand: 'Honor', rx: /\b(Honor\s+(?:Magic\s*\d(?:\s+Lite|\s+Pro)?|X\d{1,2}[a-z]?|\d{2,3}(?:\s+Lite|\s+Pro)?))\b/i },
        { brand: 'Motorola', rx: /\b(Moto\s+(?:G\d{2,3}(?:\s+Power|\s+5G)?|E\d{2}|Edge\s+\d{2}(?:\s+Pro|\s+Neo|\s+Fusion)?))\b/i },
        { brand: 'Infinix', rx: /\b(?:Infinix\s+)?((?:Hot|Note|Smart|Zero)\s+\d{1,2}(?:\s+Pro|\s+i|\s+5G)?)\b/i },
        { brand: 'Tecno', rx: /\b(?:Tecno\s+)?((?:Spark|Camon|Pova|Pop)\s+\d{1,2}(?:\s+Pro|\s+C)?)\b/i },
        { brand: 'Realme', rx: /\bRealme\s+(C\d{2}|\d{1,2}(?:\s+Pro\+?)?|Note\s+\d{1,2})\b/i }
    ];

    for (const item of modelPatterns) {
        const m = normalized.match(item.rx);
        if (m) {
            marca = item.brand;
            if (!modelo) {
                modelo = m[1].replace(/\s+/g, ' ').trim();
            }
            break;
        }
    }

    if (!marca) {
        const brandFallback = [
            ['Samsung', /\bSAMSUNG\b/i],
            ['Xiaomi', /\b(XIAOMI|REDMI|POCO)\b/i],
            ['Apple', /\b(APPLE|IPHONE)\b/i],
            ['Honor', /\bHONOR\b/i],
            ['Motorola', /\b(MOTOROLA|MOTO)\b/i],
            ['Infinix', /\bINFINIX\b/i],
            ['Tecno', /\bTECNO\b/i],
            ['Realme', /\bREALME\b/i],
            ['Oppo', /\bOPPO\b/i],
            ['Vivo', /\bVIVO\b/i],
            ['Huawei', /\bHUAWEI\b/i]
        ];
        for (const [bName, bRx] of brandFallback) {
            if (bRx.test(normalized)) {
                marca = bName;
                break;
            }
        }
    }

    if (marca === 'Apple' && modelo && !ram) {
        ram = inferIphoneRam(modelo);
    }

    // Color
    let color = '';
    const colorPatterns = [
        'Midnight Black', 'Awesome Navy', 'Awesome Iceblue', 'Awesome Lilac', 'Awesome Lemon',
        'Awesome Graphite', 'Natural Titanium', 'Black Titanium', 'White Titanium', 'Desert Titanium',
        'Ocean Blue', 'Forest Green', 'Mint Green', 'Ice Blue', 'Sky Blue', 'Starlight', 'Midnight',
        'Graphite', 'Lavender', 'Negro', 'Azul', 'Blanco', 'Verde', 'Morado', 'Dorado', 'Plata',
        'Gris', 'Titanio', 'Celeste', 'Rosa', 'Black', 'Blue', 'White', 'Green', 'Gold', 'Silver', 'Purple', 'Pink'
    ];
    for (const c of colorPatterns) {
        const rx = new RegExp('\\b' + c.replace(/\s+/g, '\\s+') + '\\b', 'i');
        if (rx.test(normalized)) {
            color = c;
            break;
        }
    }

    return { marca, modelo, ram, almacenamiento, color, imei1, imei2 };
}

/**
 * Prepara la imagen en dos formatos: DataURL a color (max 1500px) y Canvas B/N de alto contraste para OCR.
 */
function prepareCanvasesFromImage(img) {
    const maxDim = 1500;
    let w = img.naturalWidth || img.width;
    let h = img.naturalHeight || img.height;
    if (w > maxDim || h > maxDim) {
        const ratio = Math.min(maxDim / w, maxDim / h);
        w = Math.round(w * ratio);
        h = Math.round(h * ratio);
    }

    const colorCanvas = document.createElement('canvas');
    colorCanvas.width = w;
    colorCanvas.height = h;
    const cCtx = colorCanvas.getContext('2d');
    cCtx.drawImage(img, 0, 0, w, h);

    // Canvas mejorado en escala de grises y contraste para OCR
    const ocrCanvas = document.createElement('canvas');
    ocrCanvas.width = w;
    ocrCanvas.height = h;
    const oCtx = ocrCanvas.getContext('2d');
    oCtx.drawImage(img, 0, 0, w, h);
    const imgData = oCtx.getImageData(0, 0, w, h);
    const d = imgData.data;
    for (let i = 0; i < d.length; i += 4) {
        const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        // Estiramiento suave de contraste sin destruir grises finos
        const contrasted = Math.max(0, Math.min(255, ((gray - 128) * 1.35) + 128));
        d[i] = d[i + 1] = d[i + 2] = contrasted;
    }
    oCtx.putImageData(imgData, 0, 0);

    return {
        colorCanvas,
        ocrCanvas,
        colorDataUrl: colorCanvas.toDataURL('image/jpeg', 0.86)
    };
}

/**
 * Intenta extraer códigos de barras de 15 dígitos de la imagen.
 */
async function detectBarcodesInImage(colorCanvas, fileOrBlob) {
    const found = [];
    const addDigits = (raw) => {
        const digits = String(raw || '').replace(/\D+/g, '');
        if (digits.length >= 15 && digits.length <= 17) {
            const im = digits.slice(0, 15);
            if (!found.includes(im)) found.push(im);
        }
    };

    // 1. API nativa BarcodeDetector (Chrome / Edge / Android)
    if ('BarcodeDetector' in window) {
        try {
            const detector = new window.BarcodeDetector({
                formats: ['code_128', 'code_39', 'ean_13', 'itf', 'qr_code', 'data_matrix']
            });
            const barcodes = await detector.detect(colorCanvas);
            for (const b of barcodes) {
                addDigits(b.rawValue);
            }
        } catch (e) {}
    }

    // 2. Fallback con Html5Qrcode.scanFile
    if (found.length === 0 && typeof Html5Qrcode !== 'undefined' && fileOrBlob) {
        try {
            let tempDiv = document.getElementById('csHiddenFileQr');
            if (!tempDiv) {
                tempDiv = document.createElement('div');
                tempDiv.id = 'csHiddenFileQr';
                tempDiv.style.display = 'none';
                document.body.appendChild(tempDiv);
            }
            const qr = new Html5Qrcode('csHiddenFileQr');
            const f = fileOrBlob instanceof File ? fileOrBlob : new File([fileOrBlob], 'label.jpg', { type: 'image/jpeg' });
            const decoded = await qr.scanFile(f, false);
            addDigits(decoded);
            qr.clear();
        } catch (e) {}
    }

    return found;
}

/**
 * Flujo completo: recibe un File/Blob de la foto de la etiqueta, ejecuta Código de Barras + IA / OCR y rellena el modal.
 */
async function processSmartphoneBoxLabel(fileOrBlob, callbacks = {}) {
    const onStatus = callbacks.onStatus || (() => {});
    onStatus('Preparando imagen de la etiqueta...', 15);

    const imgUrl = URL.createObjectURL(fileOrBlob);
    const img = await new Promise((resolve, reject) => {
        const el = new Image();
        el.onload = () => resolve(el);
        el.onerror = () => reject(new Error('No se pudo leer la imagen seleccionada.'));
        el.src = imgUrl;
    });

    const { colorCanvas, ocrCanvas, colorDataUrl } = prepareCanvasesFromImage(img);
    if (callbacks.onPreview) callbacks.onPreview(colorDataUrl);

    onStatus('Buscando códigos de barras de IMEI...', 30);
    const barcodeImeis = await detectBarcodesInImage(colorCanvas, fileOrBlob);

    // 1. Intentar Visión IA si está configurada en el servidor
    onStatus('Consultando reconocimiento inteligente...', 45);
    try {
        const aiRes = await fetch('api_label_ai.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'analyze', image_base64: colorDataUrl })
        });
        const aiJson = await aiRes.json();
        if (aiJson && aiJson.ai_used && aiJson.extracted) {
            const ext = aiJson.extracted;
            if (!ext.imei1 && barcodeImeis[0]) ext.imei1 = barcodeImeis[0];
            if (!ext.imei2 && barcodeImeis[1] && barcodeImeis[1] !== ext.imei1) ext.imei2 = barcodeImeis[1];
            URL.revokeObjectURL(imgUrl);
            onStatus('¡Etiqueta leída con Visión IA!', 100);
            return {
                source: 'gemini_vision',
                extracted: ext,
                match: aiJson.match || null,
                rawText: ''
            };
        }
    } catch (e) {}

    // 2. Motor OCR local gratuito (Tesseract.js)
    onStatus('Cargando lector OCR local...', 55);
    const Tesseract = await loadTesseractJs();
    const result = await Tesseract.recognize(ocrCanvas, 'eng', {
        logger: m => {
            if (m.status === 'recognizing text') {
                const pct = 60 + Math.round((m.progress || 0) * 32);
                onStatus('Leyendo características e IMEIs en la etiqueta... ' + Math.round((m.progress || 0) * 100) + '%', pct);
            }
        }
    });

    URL.revokeObjectURL(imgUrl);
    const rawText = result?.data?.text || '';
    const extracted = parseBoxLabelText(rawText, barcodeImeis);

    onStatus('Verificando catálogo...', 95);
    let match = null;
    try {
        const mRes = await fetch('api_label_ai.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'match_only', fields: extracted })
        });
        const mJson = await mRes.json();
        if (mJson && mJson.ok) match = mJson.match;
    } catch (e) {}

    onStatus('¡Lectura completada!', 100);
    return {
        source: 'local_ocr',
        extracted,
        match,
        rawText
    };
}

/**
 * Control de cámara web en vivo para capturar foto de la etiqueta desde PC o celular
 */
async function startLabelLiveCamera(videoEl) {
    stopLabelLiveCamera();
    labelVideoStream = await navigator.mediaDevices.getUserMedia({
        video: {
            facingMode: { ideal: 'environment' },
            width: { ideal: 1920 },
            height: { ideal: 1080 }
        },
        audio: false
    });
    videoEl.srcObject = labelVideoStream;
    await videoEl.play();
}

function stopLabelLiveCamera() {
    if (labelVideoStream) {
        labelVideoStream.getTracks().forEach(t => t.stop());
        labelVideoStream = null;
    }
}

function captureBlobFromVideo(videoEl) {
    return new Promise((resolve) => {
        const c = document.createElement('canvas');
        c.width = videoEl.videoWidth || 1280;
        c.height = videoEl.videoHeight || 720;
        c.getContext('2d').drawImage(videoEl, 0, 0, c.width, c.height);
        c.toBlob(blob => resolve(blob), 'image/jpeg', 0.92);
    });
}
