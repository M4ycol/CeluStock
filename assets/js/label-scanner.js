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
    { marca: 'Samsung', modelo: 'Galaxy S23 Ultra', ram: '8GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy S23 Ultra', ram: '12GB', almacenamiento: '256GB' },
    { marca: 'Samsung', modelo: 'Galaxy S23 Ultra', ram: '12GB', almacenamiento: '512GB' },
    { marca: 'Samsung', modelo: 'Galaxy S23 Ultra', ram: '12GB', almacenamiento: '1TB' },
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
    'A266': 'Galaxy A26 5G',
    'A346': 'Galaxy A34 5G',
    'A356': 'Galaxy A35 5G',
    'A366': 'Galaxy A36 5G',
    'A546': 'Galaxy A54 5G',
    'A556': 'Galaxy A55 5G',
    'A566': 'Galaxy A56 5G',
    'S911': 'Galaxy S23',
    'S918': 'Galaxy S23 Ultra',
    'S921': 'Galaxy S24',
    'S926': 'Galaxy S24+',
    'S928': 'Galaxy S24 Ultra',
    'S931': 'Galaxy S25',
    'S936': 'Galaxy S25+',
    'S938': 'Galaxy S25 Ultra'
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
        s.onerror = () => {
            tesseractLoadedPromise = null;
            reject(new Error('No se pudo cargar el lector de texto. Revisa tu conexión e inténtalo otra vez.'));
        };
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
        if (!/^\d{15}$/.test(digits) || !isValidLuhn15(digits)) return;
        if (seen.has(digits)) return;
        seen.add(digits);
        let score = boost + 100;
        if (/^(35|86|01|99)/.test(digits)) score += 25;
        candidates.push({ imei: digits, score });
    };

    const pushFromText = (value, boost = 0) => {
        const compact = fixOcrDigits(String(value || '')).replace(/\D+/g, '');
        if (compact.length < 15) return;
        for (let start = 0; start <= compact.length - 15; start++) {
            pushCandidate(compact.slice(start, start + 15), boost - start);
        }
    };

    // 1. Códigos de barras tienen máxima confiabilidad
    barcodeImeis.forEach(b => pushFromText(b, 140));

    const cleanLines = String(text || '').split(/\r?\n/);
    for (let i = 0; i < cleanLines.length; i++) {
        const line = cleanLines[i];
        const hasImeiWord = /IMEI|MEID/i.test(line);

        // En varias etiquetas el OCR separa “IMEI 1:” y los dígitos en la siguiente línea.
        if (hasImeiWord) {
            let context = line;
            for (let j = i + 1; j < Math.min(cleanLines.length, i + 3); j++) {
                const nextLine = cleanLines[j].trim();
                if (!nextLine || /IMEI|MEID/i.test(nextLine)) break;
                context += ' ' + nextLine;
                if (fixOcrDigits(context).replace(/\D+/g, '').length >= 15) break;
            }
            const afterLabel = context.replace(/(?:IMEI|MEID)\s*[12]?\s*(?:NO\.?|NUMBER)?\s*[:#\-]?/ig, ' ');
            pushFromText(afterLabel, 90);
        }

        // Leer números directos y errores OCR habituales (O/0, I/1, S/5), no solo 15 cifras exactas.
        const rawTokens = line.match(/[0-9OoQDdIl|!SsBbZz]{14,18}/g) || [];
        rawTokens.forEach(token => pushFromText(token, hasImeiWord ? 70 : 20));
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
    const smMatch = normalized.match(/\bSM[-\s]?([A-Z]\d{3})[A-Z0-9/]*\b/i);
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
        'Phantom Black', 'Midnight Black', 'Black Titanium', 'White Titanium', 'Natural Titanium', 'Desert Titanium',
        'Awesome Navy', 'Awesome Iceblue', 'Awesome Lilac', 'Awesome Lemon',
        'Awesome Graphite', 'Awesome Black', 'Awesome Gray', 'Titanium Gray', 'Titanium Violet',
        'Ocean Blue', 'Forest Green', 'Mint Green', 'Ice Blue', 'Sky Blue', 'Starlight', 'Midnight',
        'Graphite', 'Lavender', 'Cream', 'Lime', 'Red', 'Negro', 'Azul', 'Blanco', 'Verde', 'Morado', 'Dorado', 'Plata',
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
 * Prepara la imagen para visión y OCR. Amplía fotos pequeñas y limita fotos enormes
 * para conservar texto legible sin agotar la memoria del teléfono.
 */
function prepareCanvasesFromImage(img) {
    const maxDim = 1800;
    let w = img.naturalWidth || img.width;
    let h = img.naturalHeight || img.height;
    const longestSide = Math.max(w, h);
    const ratio = Math.min(1.6, maxDim / longestSide);
    w = Math.max(1, Math.round(w * ratio));
    h = Math.max(1, Math.round(h * ratio));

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
        const contrasted = Math.max(0, Math.min(255, ((gray - 128) * 1.5) + 128));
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
        const sequences = String(raw || '').match(/\d+/g) || [];
        for (const sequence of sequences) {
            if (sequence.length < 15 || sequence.length > 60) continue;
            for (let start = 0; start <= sequence.length - 15; start++) {
                const imei = sequence.slice(start, start + 15);
                if (isValidLuhn15(imei) && !found.includes(imei)) found.push(imei);
            }
        }
    };

    // 1. API nativa BarcodeDetector (Chrome / Edge / Android)
    if ('BarcodeDetector' in window) {
        try {
            const wanted = ['code_128', 'code_39', 'ean_13', 'itf', 'qr_code', 'data_matrix'];
            let detectorOptions;
            if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
                const supported = await window.BarcodeDetector.getSupportedFormats();
                const formats = wanted.filter(format => supported.includes(format));
                detectorOptions = formats.length ? { formats } : undefined;
            }
            // No pasar formatos no soportados: algunos navegadores rechazaban el detector completo.
            const detector = detectorOptions
                ? new window.BarcodeDetector(detectorOptions)
                : new window.BarcodeDetector();
            const barcodes = await detector.detect(colorCanvas);
            for (const b of barcodes) {
                addDigits(b.rawValue);
            }
        } catch (e) {}
    }

    // 2. Fallback con Html5Qrcode, configurado para los formatos habituales de las cajas.
    if (found.length < 2 && typeof Html5Qrcode !== 'undefined' && fileOrBlob) {
        try {
            let tempDiv = document.getElementById('csHiddenFileQr');
            if (!tempDiv) {
                tempDiv = document.createElement('div');
                tempDiv.id = 'csHiddenFileQr';
                tempDiv.style.display = 'none';
                document.body.appendChild(tempDiv);
            }
            const enumFormats = window.Html5QrcodeSupportedFormats || {};
            const formatNames = ['QR_CODE', 'DATA_MATRIX', 'CODE_128', 'CODE_39', 'EAN_13', 'ITF'];
            const formatsToSupport = formatNames.map(name => enumFormats[name]).filter(value => value !== undefined);
            const qr = formatsToSupport.length
                ? new Html5Qrcode('csHiddenFileQr', { formatsToSupport, verbose: false })
                : new Html5Qrcode('csHiddenFileQr');
            const f = fileOrBlob instanceof File ? fileOrBlob : new File([fileOrBlob], 'label.jpg', { type: 'image/jpeg' });
            const decoded = await qr.scanFile(f, false);
            addDigits(decoded);
            await qr.clear();
        } catch (e) {}
    }

    return found;
}

/**
 * Flujo completo: recibe un File/Blob de la foto de la etiqueta, ejecuta Código de Barras + IA / OCR y rellena el modal.
 */
async function processSmartphoneBoxLabel(fileOrBlob, callbacks = {}) {
    const onStatus = callbacks.onStatus || (() => {});
    if (!fileOrBlob || !(fileOrBlob instanceof Blob)) {
        throw new Error('Selecciona o toma una foto de la etiqueta de la caja.');
    }
    onStatus('Preparando imagen de la etiqueta...', 15);

    const imgUrl = URL.createObjectURL(fileOrBlob);
    try {
        const img = await new Promise((resolve, reject) => {
            const el = new Image();
            el.onload = () => resolve(el);
            el.onerror = () => reject(new Error('No se pudo abrir la foto. Toma otra e inténtalo de nuevo.'));
            el.src = imgUrl;
        });

        const { colorCanvas, ocrCanvas, colorDataUrl } = prepareCanvasesFromImage(img);
        if (callbacks.onPreview) callbacks.onPreview(colorDataUrl);

        onStatus('Buscando códigos de barras de IMEI...', 30);
        const barcodeImeis = await detectBarcodesInImage(colorCanvas, fileOrBlob);

        // 1. Intentar Visión IA si está configurada en el servidor.
        onStatus('Probando reconocimiento de la etiqueta...', 42);
        let aiExtracted = null;
        try {
            const aiRes = await fetch('api_label_ai.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'analyze', image_base64: colorDataUrl })
            });
            if (aiRes.ok) {
                const aiJson = await aiRes.json();
                if (aiJson && aiJson.ai_used && aiJson.extracted && typeof aiJson.extracted === 'object') {
                    const ext = { ...aiJson.extracted };
                    const cleanImei = value => {
                        const digits = String(value || '').replace(/\D/g, '');
                        return digits.length === 15 && isValidLuhn15(digits) ? digits : '';
                    };
                    ext.imei1 = barcodeImeis[0] || cleanImei(ext.imei1);
                    ext.imei2 = barcodeImeis[1] || cleanImei(ext.imei2);
                    if (ext.imei2 === ext.imei1) ext.imei2 = '';
                    aiExtracted = {};
                    ['marca', 'modelo', 'ram', 'almacenamiento', 'color'].forEach(key => {
                        const value = String(ext[key] || '').trim();
                        if (value) aiExtracted[key] = value;
                    });
                    if (ext.imei1) aiExtracted.imei1 = ext.imei1;
                    if (ext.imei2) aiExtracted.imei2 = ext.imei2;
                    const hasAiFields = Object.keys(aiExtracted).length > 0;
                    if (hasAiFields) {
                        const hasCoreFields = ['marca', 'modelo', 'ram', 'almacenamiento', 'color']
                            .every(key => String(aiExtracted[key] || '').trim() !== '');
                        if (hasCoreFields && aiExtracted.imei1) {
                            onStatus('Etiqueta leída. Revisa los datos antes de guardar.', 100);
                            return { source: 'gemini_vision', extracted: aiExtracted, match: aiJson.match || null, rawText: '' };
                        }
                    }
                }
            }
        } catch (e) {
            // La visión remota es opcional; el lector local sigue funcionando sin ella.
        }

        // 2. Motor OCR local gratuito. No depende de una clave de IA del servidor.
        onStatus('Cargando lector de texto local...', 55);
        const Tesseract = await loadTesseractJs();
        const recognizeOptions = {
            logger: m => {
                if (m.status === 'recognizing text') {
                    const pct = 60 + Math.round((m.progress || 0) * 32);
                    onStatus('Leyendo la etiqueta... ' + Math.round((m.progress || 0) * 100) + '%', pct);
                }
            }
        };
        let result = await Tesseract.recognize(ocrCanvas, 'eng', recognizeOptions);

        let rawText = result?.data?.text || '';
        let extracted = parseBoxLabelText(rawText, barcodeImeis);
        // Si faltan datos clave, reintentar sobre el original en color, que conserva mejor
        // los grises tenues y suele recuperar códigos de modelo, memoria e IMEI.
        if (['marca', 'modelo', 'ram', 'almacenamiento'].some(key => !String(extracted[key] || '').trim())) {
            onStatus('Probando otra lectura para recuperar texto tenue...', 91);
            result = await Tesseract.recognize(colorCanvas, 'eng', recognizeOptions);
            rawText = result?.data?.text || '';
            const retryExtracted = parseBoxLabelText(rawText, barcodeImeis);
            ['marca', 'modelo', 'ram', 'almacenamiento', 'color', 'imei1', 'imei2'].forEach(key => {
                if (!String(extracted[key] || '').trim() && retryExtracted[key]) extracted[key] = retryExtracted[key];
            });
        }

        // Si la visión de IA solo encontró algunos datos, completar con el OCR local.
        if (aiExtracted) {
            ['marca', 'modelo', 'ram', 'almacenamiento', 'color'].forEach(key => {
                if (!String(extracted[key] || '').trim() && aiExtracted[key]) extracted[key] = aiExtracted[key];
            });
            if (!extracted.imei1 && aiExtracted.imei1) extracted.imei1 = aiExtracted.imei1;
            if (!extracted.imei2 && aiExtracted.imei2 && aiExtracted.imei2 !== extracted.imei1) extracted.imei2 = aiExtracted.imei2;
        }
        // El código de barras verificado tiene prioridad sobre OCR o IA.
        if (barcodeImeis[0]) extracted.imei1 = barcodeImeis[0];
        if (barcodeImeis[1] && barcodeImeis[1] !== extracted.imei1) extracted.imei2 = barcodeImeis[1];

        onStatus('Verificando si el equipo ya existe...', 94);
        let match = null;
        try {
            const mRes = await fetch('api_label_ai.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'match_only', fields: extracted })
            });
            if (mRes.ok) {
                const mJson = await mRes.json();
                if (mJson && mJson.ok) match = mJson.match;
            }
        } catch (e) {}

        onStatus('Lectura lista. Revisa los datos detectados.', 100);
        return {
            source: aiExtracted ? 'ocr+gemini_vision' : 'local_ocr',
            extracted,
            match,
            rawText
        };
    } finally {
        URL.revokeObjectURL(imgUrl);
    }
}

/**
 * Control de cámara web en vivo para capturar foto de la etiqueta desde PC o celular
 */
async function startLabelLiveCamera(videoEl) {
    stopLabelLiveCamera();
    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        throw new Error('Este navegador no permite usar la cámara. Prueba con “Foto Etiqueta”.');
    }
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
