<?php
/**
 * CeluStock - Base inteligente de especificaciones técnicas, colores oficiales de fábrica
 * y recuperador/generador automático de imágenes de smartphones.
 */

function guessColorHex(string $colorName): string {
    $c = mb_strtolower(trim($colorName), 'UTF-8');
    $map = [
        'midnight black' => '#181A1F', 'phantom black' => '#25272A', 'black titanium' => '#1E2022', 'awesome graphite' => '#2B2E33',
        'graphite' => '#383B40', 'negro' => '#181A1F', 'black' => '#181A1F', 'obsidian' => '#1A1C20',
        'awesome navy' => '#1B2A4A', 'navy' => '#1B2A4A', 'ocean blue' => '#0E7490',
        'awesome iceblue' => '#C7E2F5', 'ice blue' => '#B8E1F7', 'sky blue' => '#7DD3FC',
        'azul' => '#2563EB', 'blue' => '#2563EB', 'celeste' => '#38BDF8', 'cyan' => '#06B6D4',
        'starlight' => '#F5F2EB', 'cream' => '#E9DDC7', 'white titanium' => '#F1F0EC', 'pearl white' => '#F8FAFC',
        'blanco' => '#F4F6F8', 'white' => '#F4F6F8',
        'mint green' => '#9FE2BF', 'forest green' => '#166534', 'emerald green' => '#10B981',
        'lime' => '#A3E635', 'awesome lime' => '#BEF264', 'verde' => '#16A34A', 'green' => '#16A34A',
        'awesome lilac' => '#D8B4FE', 'lavender' => '#E9D5FF', 'aurora purple' => '#9333EA',
        'morado' => '#7E22CE', 'lila' => '#C084FC', 'purple' => '#7E22CE', 'violeta' => '#8B5CF6',
        'natural titanium' => '#A8A29E', 'desert titanium' => '#C6A992', 'titanio' => '#9CA3AF',
        'gris' => '#64748B', 'silver' => '#CBD5E1', 'plata' => '#CBD5E1', 'plateado' => '#CBD5E1',
        'sunrise gold' => '#F59E0B', 'champagne' => '#FDE68A', 'ocean sunset' => '#FBBF24',
        'awesome lemon' => '#FEF08A', 'amarillo' => '#EAB308', 'dorado' => '#D97706', 'gold' => '#D97706',
        'pink' => '#F472B6', 'rosa' => '#F472B6', 'rosado' => '#F9A8D4',
        'red' => '#A74342', 'rojo' => '#DC2626', 'orange' => '#F97316', 'naranja' => '#F97316',
    ];
    foreach ($map as $key => $hex) {
        if (str_contains($c, $key)) {
            return $hex;
        }
    }
    return '#475569';
}

function getBuiltInPhoneSpecsCatalog(): array {
    return [
        // === SAMSUNG ===
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy A15',
            'aliases' => ['galaxy a15 4g', 'sm-a155', 'a15'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-a15-lte-.jpg',
            'wiki_query' => 'Samsung Galaxy A15',
            'style' => 'samsung_triple',
            'pantalla' => '6.5" Super AMOLED · FHD+ · 90Hz (800 nits)',
            'procesador' => 'MediaTek Helio G99 (6 nm) Octa-Core',
            'camara_principal' => 'Triple: 50 MP + 5 MP Ultra Gran Angular + 2 MP Macro',
            'camara_frontal' => '13 MP (Video 1080p)',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 25W USB-C',
            'red' => '4G LTE Dual SIM',
            'extras' => 'Huella lateral, NFC (según región), Android 14 / One UI 6',
            'resumen_venta' => 'Excelente relación calidad-precio con pantalla Super AMOLED brillante de 90Hz, batería para todo el día y cámara principal nítida de 50 MP.',
            'colores_oficiales' => [
                ['nombre' => 'Negro', 'hex' => '#1B2230'],
                ['nombre' => 'Azul Claro', 'hex' => '#C7E2F5'],
                ['nombre' => 'Azul Oscuro', 'hex' => '#1E3A8A'],
                ['nombre' => 'Amarillo', 'hex' => '#FEF08A'],
            ],
        ],
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy A55',
            'aliases' => ['galaxy a55 5g', 'sm-a556', 'a55', 'a55 5g'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-a55.jpg',
            'wiki_query' => 'Samsung Galaxy A55 5G',
            'style' => 'samsung_triple',
            'pantalla' => '6.6" Super AMOLED · FHD+ · 120Hz · Gorilla Glass Victus+',
            'procesador' => 'Exynos 1480 (4 nm) con GPU AMD Xclipse',
            'camara_principal' => 'Triple: 50 MP con OIS (estabilizador) + 12 MP Ultra Angular + 5 MP Macro · Video 4K',
            'camara_frontal' => '32 MP · Video 4K',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 25W',
            'red' => '5G + eSIM / Dual SIM',
            'extras' => 'Resistencia al agua IP67, marco metálico aluminio, altavoces estéreo, huella en pantalla, NFC',
            'resumen_venta' => 'Gama media-alta premium con marco de aluminio, sumergible IP67, cámara estabilizada OIS para fotos nocturnas y pantalla de 120Hz.',
            'colores_oficiales' => [
                ['nombre' => 'Azul (Awesome Navy)', 'hex' => '#1B2A4A'],
                ['nombre' => 'Celeste (Iceblue)', 'hex' => '#C7E2F5'],
                ['nombre' => 'Lila (Awesome Lilac)', 'hex' => '#D8B4FE'],
                ['nombre' => 'Amarillo (Lemon)', 'hex' => '#FEF08A'],
            ],
        ],
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy A35 5G',
            'aliases' => ['galaxy a35', 'sm-a356', 'a35'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-a35.jpg',
            'wiki_query' => 'Samsung Galaxy A35 5G',
            'style' => 'samsung_triple',
            'pantalla' => '6.6" Super AMOLED · FHD+ · 120Hz · Vision Booster',
            'procesador' => 'Exynos 1380 (5 nm) Octa-Core',
            'camara_principal' => 'Triple: 50 MP con OIS + 8 MP Ultra Angular + 5 MP Macro · 4K',
            'camara_frontal' => '13 MP · Video 4K',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 25W',
            'red' => '5G Dual SIM',
            'extras' => 'Resistencia al agua y polvo IP67, huella bajo pantalla, sonido estéreo, Gorilla Glass Victus+',
            'resumen_venta' => 'Equilibrio ideal con protección contra agua IP67, pantalla Super AMOLED de 120Hz y cámara de 50 MP estabilizada.',
            'colores_oficiales' => [
                ['nombre' => 'Azul Oscuro', 'hex' => '#1B2A4A'],
                ['nombre' => 'Celeste', 'hex' => '#C7E2F5'],
                ['nombre' => 'Lila', 'hex' => '#D8B4FE'],
                ['nombre' => 'Amarillo', 'hex' => '#FEF08A'],
            ],
        ],
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy A25 5G',
            'aliases' => ['galaxy a25', 'sm-a256', 'a25'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-a25.jpg',
            'wiki_query' => 'Samsung Galaxy A25 5G',
            'style' => 'samsung_triple',
            'pantalla' => '6.5" Super AMOLED · FHD+ · 120Hz (1000 nits)',
            'procesador' => 'Exynos 1280 (5 nm) 5G',
            'camara_principal' => 'Triple: 50 MP con OIS + 8 MP Ultra Angular + 2 MP Macro',
            'camara_frontal' => '13 MP',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 25W',
            'red' => '5G Dual SIM',
            'extras' => 'Altavoces estéreo, conector jack 3.5mm de audífonos, huella lateral',
            'resumen_venta' => 'Conectividad 5G económica con estabilizador óptico OIS en cámara, sonido estéreo y entrada clásica de audífonos.',
            'colores_oficiales' => [
                ['nombre' => 'Negro', 'hex' => '#1E2430'],
                ['nombre' => 'Azul', 'hex' => '#3B82F6'],
                ['nombre' => 'Celeste', 'hex' => '#BAE6FD'],
                ['nombre' => 'Amarillo', 'hex' => '#FEF08A'],
            ],
        ],
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy A05s',
            'aliases' => ['sm-a057', 'a05s', 'galaxy a05', 'galaxy a06', 'a06'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-a05s.jpg',
            'wiki_query' => 'Samsung Galaxy A05',
            'style' => 'samsung_triple',
            'pantalla' => '6.7" PLS LCD · FHD+ · 90Hz',
            'procesador' => 'Snapdragon 680 4G (6 nm) eficiente',
            'camara_principal' => 'Triple: 50 MP + 2 MP Macro + 2 MP Profundidad',
            'camara_frontal' => '13 MP',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 25W',
            'red' => '4G LTE Dual SIM',
            'extras' => 'Pantalla grande de 6.7", huella lateral, jack 3.5mm',
            'resumen_venta' => 'Celular económico de pantalla gigante 6.7" fluida y procesador Snapdragon confiable para redes sociales, clases y trabajo diario.',
            'colores_oficiales' => [
                ['nombre' => 'Negro', 'hex' => '#181A1F'],
                ['nombre' => 'Plata', 'hex' => '#CBD5E1'],
                ['nombre' => 'Verde Claro', 'hex' => '#BBF7D0'],
                ['nombre' => 'Violeta', 'hex' => '#C4B5FD'],
            ],
        ],
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy S23 Ultra',
            'aliases' => ['s23 ultra', 'sm-s918', 's918'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-s23-ultra-5g.jpg',
            'wiki_query' => 'Samsung Galaxy S23 Ultra',
            'style' => 'samsung_triple',
            'pantalla' => '6.8" Dynamic AMOLED 2X · QHD+ · 120Hz',
            'procesador' => 'Snapdragon 8 Gen 2 for Galaxy (4 nm)',
            'camara_principal' => 'Cuádruple: 200 MP OIS + 10 MP teleobjetivo 10x + 10 MP teleobjetivo 3x + 12 MP ultra gran angular',
            'camara_frontal' => '12 MP · Video 4K',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 45W · carga inalámbrica',
            'red' => '5G + eSIM / Dual SIM (según región)',
            'extras' => 'S Pen integrado, resistencia IP68, marco Armor Aluminum, NFC',
            'resumen_venta' => 'Gama premium con S Pen integrado, pantalla QHD+ de 120Hz, cámara principal de 200 MP con zoom óptico y batería de 5000 mAh.',
            'colores_oficiales' => [
                ['nombre' => 'Phantom Black', 'hex' => '#25272A'],
                ['nombre' => 'Cream', 'hex' => '#E9DDC7'],
                ['nombre' => 'Green', 'hex' => '#52685D'],
                ['nombre' => 'Lavender', 'hex' => '#B8A9C8'],
                ['nombre' => 'Graphite', 'hex' => '#55575A'],
                ['nombre' => 'Lime', 'hex' => '#D4E65A'],
                ['nombre' => 'Sky Blue', 'hex' => '#9DC7DF'],
                ['nombre' => 'Red', 'hex' => '#A74342'],
            ],
        ],
        [
            'marca' => 'Samsung', 'modelo' => 'Galaxy S24 Ultra',
            'aliases' => ['s24 ultra', 'sm-s928'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-s24-ultra-5g-sm-s928-stylus.jpg',
            'wiki_query' => 'Samsung Galaxy S24',
            'style' => 'samsung_triple',
            'pantalla' => '6.8" Dynamic AMOLED 2X · QHD+ · 120Hz LTPO (2600 nits) Antirreflejo',
            'procesador' => 'Snapdragon 8 Gen 3 for Galaxy (4 nm) con Galaxy AI',
            'camara_principal' => 'Cuádruple: 200 MP OIS + 50 MP Zoom 5x + 10 MP Zoom 3x + 12 MP Ultra Angular · Video 8K',
            'camara_frontal' => '12 MP Dual Pixel AF · 4K 60fps',
            'bateria' => '5000 mAh',
            'carga' => '45W rápida + Carga inalámbrica 15W',
            'red' => '5G + eSIM + Wi-Fi 7',
            'extras' => 'Chasis de Titanio, S-Pen integrado, sumergible IP68, funciones de Inteligencia Artificial Galaxy AI',
            'resumen_venta' => 'El tope de gama absoluto de Samsung: marco de titanio, lápiz S-Pen integrado, zoom óptico profesional con cámara de 200 MP y Galaxy AI.',
            'colores_oficiales' => [
                ['nombre' => 'Gris Titanio', 'hex' => '#9CA3AF'],
                ['nombre' => 'Negro Titanio', 'hex' => '#1E2022'],
                ['nombre' => 'Violeta Titanio', 'hex' => '#6D28D9'],
                ['nombre' => 'Amarillo Titanio', 'hex' => '#FDE68A'],
            ],
        ],

        // === XIAOMI / REDMI / POCO ===
        [
            'marca' => 'Xiaomi', 'modelo' => 'Redmi Note 13',
            'aliases' => ['redmi note 13 4g', 'note 13'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/xiaomi-redmi-note-13-4g.jpg',
            'wiki_query' => 'Redmi Note 13',
            'style' => 'xiaomi_square',
            'pantalla' => '6.67" AMOLED · FHD+ · 120Hz (1800 nits) Gorilla Glass 3',
            'procesador' => 'Snapdragon 685 (6 nm) Octa-Core',
            'camara_principal' => 'Triple: 108 MP Alta Resolución + 8 MP Ultra Angular + 2 MP Macro',
            'camara_frontal' => '16 MP',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 33W (cargador en caja)',
            'red' => '4G LTE Dual SIM',
            'extras' => 'Huella bajo la pantalla, altavoces estéreo Dolby Atmos, infrarrojo, IP54 salpicaduras',
            'resumen_venta' => 'Súper ventas por su cámara de 108 MP, pantalla AMOLED de bordes finos a 120Hz con huella en pantalla y carga rápida de 33W.',
            'colores_oficiales' => [
                ['nombre' => 'Negro (Midnight Black)', 'hex' => '#181A1F'],
                ['nombre' => 'Azul (Ice Blue)', 'hex' => '#93C5FD'],
                ['nombre' => 'Verde (Mint Green)', 'hex' => '#86EFAC'],
                ['nombre' => 'Dorado (Ocean Sunset)', 'hex' => '#FCD34D'],
            ],
        ],
        [
            'marca' => 'Xiaomi', 'modelo' => 'Redmi Note 13 Pro',
            'aliases' => ['redmi note 13 pro 4g', 'redmi note 13 pro 5g', 'note 13 pro', 'redmi note 13 pro+ 5g'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/xiaomi-redmi-note-13-pro-5g.jpg',
            'wiki_query' => 'Redmi Note 13',
            'style' => 'xiaomi_square',
            'pantalla' => '6.67" AMOLED · FHD+ / 1.5K · 120Hz · Gorilla Glass 5',
            'procesador' => 'Helio G99-Ultra / Snapdragon 7s Gen 2 Octa-Core',
            'camara_principal' => 'Triple: 200 MP con OIS (estabilizador óptico) + 8 MP Ultra Angular + 2 MP Macro',
            'camara_frontal' => '16 MP',
            'bateria' => '5000 mAh',
            'carga' => 'Carga turbo de 67W (0 a 100% en ~45 min)',
            'red' => '4G / 5G Dual SIM',
            'extras' => 'Huella en pantalla, sonido estéreo Dolby Atmos, sensor infrarrojo, protección IP54',
            'resumen_venta' => 'Destaca por su impresionante cámara de 200 MP estabilizada y carga turbo de 67W que carga la batería en minutos.',
            'colores_oficiales' => [
                ['nombre' => 'Midnight Black (Negro)', 'hex' => '#181A1F'],
                ['nombre' => 'Lavender Purple (Morado)', 'hex' => '#C4B5FD'],
                ['nombre' => 'Forest Green (Verde)', 'hex' => '#15803D'],
            ],
        ],
        [
            'marca' => 'Xiaomi', 'modelo' => 'Redmi 13C',
            'aliases' => ['13c', 'redmi 14c', '14c', 'redmi a3'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/xiaomi-redmi-13c.jpg',
            'wiki_query' => 'Redmi 13C',
            'style' => 'xiaomi_square',
            'pantalla' => '6.74" IPS LCD · HD+ · 90Hz Gorilla Glass',
            'procesador' => 'MediaTek Helio G85 Octa-Core',
            'camara_principal' => 'Doble/Triple: 50 MP IA + 2 MP Macro',
            'camara_frontal' => '8 MP con aro de luz suave',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 18W USB-C',
            'red' => '4G LTE Dual SIM + ranura MicroSD dedicada',
            'extras' => 'Huella lateral rápida, jack 3.5mm para audífonos',
            'resumen_venta' => 'Uno de los equipos más buscados por su precio accesible, pantalla amplia de 90Hz, buena cámara de 50 MP y gran autonomía.',
            'colores_oficiales' => [
                ['nombre' => 'Verde (Clover Green)', 'hex' => '#22C55E'],
                ['nombre' => 'Negro (Midnight Black)', 'hex' => '#181A1F'],
                ['nombre' => 'Azul (Navy Blue)', 'hex' => '#1D4ED8'],
                ['nombre' => 'Blanco (Glacier White)', 'hex' => '#F1F5F9'],
            ],
        ],
        [
            'marca' => 'Xiaomi', 'modelo' => 'POCO X6 Pro 5G',
            'aliases' => ['poco x6 pro', 'poco m6 pro', 'poco f6'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/xiaomi-poco-x6-pro.jpg',
            'wiki_query' => 'Poco X6',
            'style' => 'xiaomi_square',
            'pantalla' => '6.67" CrystalRes Flow AMOLED · 1.5K · 120Hz',
            'procesador' => 'MediaTek Dimensity 8300-Ultra (4 nm) Gamer',
            'camara_principal' => 'Triple: 64 MP con OIS + 8 MP Ultra Angular + 2 MP Macro · 4K',
            'camara_frontal' => '16 MP',
            'bateria' => '5000 mAh',
            'carga' => 'Carga turbo de 67W incluida',
            'red' => '5G Dual SIM + Wi-Fi 6',
            'extras' => 'Potencia extrema para juegos pesados, huella bajo pantalla, altavoces estéreo, NFC, IR',
            'resumen_venta' => 'El rey del rendimiento gamer en su rango de precio: corre cualquier juego en gráficos altos con pantalla 1.5K AMOLED y carga de 67W.',
            'colores_oficiales' => [
                ['nombre' => 'Negro', 'hex' => '#181A1F'],
                ['nombre' => 'Amarillo POCO', 'hex' => '#FACC15'],
                ['nombre' => 'Gris', 'hex' => '#94A3B8'],
            ],
        ],

        // === APPLE ===
        [
            'marca' => 'Apple', 'modelo' => 'iPhone 13',
            'aliases' => ['iphone 13 5g', 'a2633'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/apple-iphone-13.jpg',
            'wiki_query' => 'IPhone 13',
            'style' => 'iphone_notch',
            'pantalla' => '6.1" Super Retina XDR OLED · HDR10 · Ceramic Shield',
            'procesador' => 'Apple A15 Bionic (5 nm) Hexa-Core',
            'camara_principal' => 'Doble: 12 MP Sensor-Shift OIS + 12 MP Ultra Gran Angular · Modo Cine 4K 60fps',
            'camara_frontal' => '12 MP TrueDepth + Face ID · Video 4K',
            'bateria' => '3240 mAh de alta eficiencia iOS',
            'carga' => 'Carga rápida 20W + MagSafe 15W inalámbrica',
            'red' => '5G + Nano-SIM y eSIM',
            'extras' => 'Sumergible IP68 (6m), Face ID, Apple Pay NFC, sonido estéreo espacial, actualización iOS garantizada',
            'resumen_venta' => 'Fluidez total de Apple con cámaras de calidad profesional para video/redes sociales (Modo Cine), Face ID y resistencia al agua IP68.',
            'colores_oficiales' => [
                ['nombre' => 'Blanco (Starlight)', 'hex' => '#F5F2EB'],
                ['nombre' => 'Negro (Midnight)', 'hex' => '#1C2128'],
                ['nombre' => 'Azul', 'hex' => '#2B6CB0'],
                ['nombre' => 'Rosa', 'hex' => '#F9A8D4'],
                ['nombre' => 'Verde', 'hex' => '#274E37'],
                ['nombre' => 'Rojo', 'hex' => '#DC2626'],
            ],
        ],
        [
            'marca' => 'Apple', 'modelo' => 'iPhone 15',
            'aliases' => ['iphone 15 pro', 'iphone 15 pro max', 'iphone 14', 'iphone 16', 'iphone 16 pro max'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/apple-iphone-15.jpg',
            'wiki_query' => 'IPhone 15',
            'style' => 'iphone_island',
            'pantalla' => '6.1" Super Retina XDR OLED con Dynamic Island (2000 nits)',
            'procesador' => 'Apple A16 Bionic (4 nm)',
            'camara_principal' => 'Doble: 48 MP Principal Zoom 2x óptico + 12 MP Ultra Angular · Video 4K HDR',
            'camara_frontal' => '12 MP Autofocus + Face ID',
            'bateria' => '3349 mAh (hasta 20h reproducción de video)',
            'carga' => 'Puerto USB-C universal 20W + MagSafe 15W',
            'red' => '5G + eSIM',
            'extras' => 'Isla Dinámica, conector USB-C, resistencia al agua IP68, vidrio trasero mate',
            'resumen_venta' => 'Diseño moderno con Isla Dinámica, conector USB-C universal y salto a cámara principal de 48 MP con retratos automáticos.',
            'colores_oficiales' => [
                ['nombre' => 'Negro', 'hex' => '#27292B'],
                ['nombre' => 'Azul Claro', 'hex' => '#D6E6F2'],
                ['nombre' => 'Rosa', 'hex' => '#F6D5DC'],
                ['nombre' => 'Verde Claro', 'hex' => '#DCE8D5'],
                ['nombre' => 'Amarillo', 'hex' => '#F7F0C6'],
            ],
        ],
        [
            'marca' => 'Apple', 'modelo' => 'iPhone 11',
            'aliases' => ['iphone 12'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/apple-iphone-11.jpg',
            'wiki_query' => 'IPhone 11',
            'style' => 'iphone_notch',
            'pantalla' => '6.1" Liquid Retina HD IPS True Tone',
            'procesador' => 'Apple A13 Bionic',
            'camara_principal' => 'Doble: 12 MP OIS + 12 MP Ultra Gran Angular · Video 4K 60fps',
            'camara_frontal' => '12 MP + Face ID · 4K',
            'bateria' => '3110 mAh',
            'carga' => 'Carga rápida 18W + Carga inalámbrica Qi',
            'red' => '4G LTE + eSIM',
            'extras' => 'Face ID, resistencia al agua IP68, grabación 4K muy estable',
            'resumen_venta' => 'Puerta de entrada confiable al ecosistema iPhone con excelente grabación de video 4K y desbloqueo facial Face ID.',
            'colores_oficiales' => [
                ['nombre' => 'Negro', 'hex' => '#1F2024'],
                ['nombre' => 'Blanco', 'hex' => '#F5F5F0'],
                ['nombre' => 'Morado', 'hex' => '#D1C4E9'],
                ['nombre' => 'Verde', 'hex' => '#B2DFDB'],
            ],
        ],

        // === MOTOROLA ===
        [
            'marca' => 'Motorola', 'modelo' => 'Moto G54',
            'aliases' => ['moto g54 5g', 'g54', 'moto g84', 'moto g24', 'moto g34'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/motorola-moto-g54.jpg',
            'wiki_query' => 'Moto G54',
            'style' => 'moto_dual',
            'pantalla' => '6.5" IPS FHD+ · 120Hz',
            'procesador' => 'MediaTek Dimensity 7020 (6 nm) 5G',
            'camara_principal' => 'Doble: 50 MP con OIS (estabilización óptica) + 2 MP Macro',
            'camara_frontal' => '16 MP',
            'bateria' => '5000 mAh',
            'carga' => 'TurboPower rápida USB-C',
            'red' => '5G + eSIM + Nano-SIM',
            'extras' => 'Altavoces estéreo con Dolby Atmos, Android limpio con gestos Moto, NFC, huella lateral',
            'resumen_venta' => 'Android rápido y sin publicidad, conectividad 5G, pantalla fluida de 120Hz, sonido estéreo Dolby Atmos y cámara estabilizada OIS.',
            'colores_oficiales' => [
                ['nombre' => 'Azul (Midnight Blue)', 'hex' => '#1E3A5F'],
                ['nombre' => 'Azul Índigo (Cuero vegano)', 'hex' => '#2563EB'],
                ['nombre' => 'Verde Menta', 'hex' => '#6EE7B7'],
                ['nombre' => 'Negro', 'hex' => '#1E293B'],
            ],
        ],

        // === HONOR / INFINIX / TECNO / REALME ===
        [
            'marca' => 'Honor', 'modelo' => 'Honor Magic6 Lite',
            'aliases' => ['magic 6 lite', 'magic6 lite', 'honor x8b', 'honor x7b', 'honor x6b', 'honor 200'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/honor-magic6-lite.jpg',
            'wiki_query' => 'Honor Magic6',
            'style' => 'honor_ring',
            'pantalla' => '6.78" AMOLED Curva 1.5K · 120Hz Ultra Resistente Anticaídas',
            'procesador' => 'Snapdragon 6 Gen 1 (4 nm) 5G',
            'camara_principal' => 'Triple: 108 MP + 5 MP Ultra Angular + 2 MP Macro · Video 4K',
            'camara_frontal' => '16 MP',
            'bateria' => '5300 / 5800 mAh de ultra duración',
            'carga' => 'SuperCharge 35W',
            'red' => '5G Dual SIM',
            'extras' => 'Pantalla certificada ultra resistente a golpes 360°, huella bajo pantalla, diseño delgado premium',
            'resumen_venta' => 'Famoso por su pantalla curva ultra resistente a caídas, batería gigante para hasta 2 días y cámara de 108 MP.',
            'colores_oficiales' => [
                ['nombre' => 'Naranja Solar', 'hex' => '#F97316'],
                ['nombre' => 'Verde Esmeralda', 'hex' => '#047857'],
                ['nombre' => 'Plata Titanio', 'hex' => '#CBD5E1'],
                ['nombre' => 'Negro', 'hex' => '#181A1F'],
            ],
        ],
        [
            'marca' => 'Infinix', 'modelo' => 'Hot 40 Pro',
            'aliases' => ['infinix note 40 pro', 'note 40 pro', 'spark 20 pro', 'camon 30', 'realme c67'],
            'imagen_url' => 'https://fdn2.gsmarena.com/vv/bigpic/infinix-hot-40-pro.jpg',
            'wiki_query' => 'Infinix Mobile',
            'style' => 'xiaomi_square',
            'pantalla' => '6.78" FHD+ · 120Hz con Magic Ring',
            'procesador' => 'MediaTek Helio G99 Gaming',
            'camara_principal' => 'Triple: 108 MP + 2 MP Macro + Sensor IA',
            'camara_frontal' => '32 MP con flash frontal',
            'bateria' => '5000 mAh',
            'carga' => 'Carga rápida de 33W',
            'red' => '4G LTE Dual SIM',
            'extras' => 'Altavoces estéreo, NFC, ideal para Free Fire / PUBG en presupuesto ajustado',
            'resumen_venta' => 'Mucha memoria, cámara de 108 MP, selfie de 32 MP y pantalla grande de 120Hz a un precio muy competitivo.',
            'colores_oficiales' => [
                ['nombre' => 'Negro (Starlit Black)', 'hex' => '#181A1F'],
                ['nombre' => 'Azul (Palm Blue)', 'hex' => '#38BDF8'],
                ['nombre' => 'Dorado (Horizon Gold)', 'hex' => '#FCD34D'],
                ['nombre' => 'Verde', 'hex' => '#34D399'],
            ],
        ],
    ];
}

function findPhoneSpecsInCatalog(string $marca, string $modelo): ?array {
    $qMod = mb_strtolower(trim($modelo), 'UTF-8');
    $qFull = mb_strtolower(trim($marca . ' ' . $modelo), 'UTF-8');
    if ($qMod === '') {
        return null;
    }

    $catalog = getBuiltInPhoneSpecsCatalog();
    // 1. Coincidencia exacta por modelo o alias
    foreach ($catalog as $item) {
        $im = mb_strtolower($item['modelo'], 'UTF-8');
        $ifull = mb_strtolower($item['marca'] . ' ' . $item['modelo'], 'UTF-8');
        if ($qMod === $im || $qFull === $ifull) {
            return $item;
        }
        foreach ($item['aliases'] as $al) {
            if ($qMod === $al || $qFull === mb_strtolower($item['marca'] . ' ' . $al, 'UTF-8')) {
                return $item;
            }
        }
    }

    // 2. Coincidencia parcial (ej. "Galaxy A55 5G" contiene "galaxy a55")
    foreach ($catalog as $item) {
        $im = mb_strtolower($item['modelo'], 'UTF-8');
        if (str_contains($qMod, $im)) {
            return $item;
        }
        foreach ($item['aliases'] as $al) {
            if (strlen($al) >= 4 && str_contains($qMod, $al)) {
                return $item;
            }
        }
    }

    return null;
}

/**
 * Genera una ilustración SVG realista de estudio del smartphone (vista frontal + trasera con su módulo de cámaras
 * y color oficial), garantizando que el 100% de los modelos tengan imagen nítida incluso sin internet.
 */
function generateStudioPhoneSvg(string $marca, string $modelo, string $primaryHex = '#1E3A8A', string $style = 'samsung_triple'): string {
    $brandEsc = htmlspecialchars(strtoupper($marca), ENT_QUOTES, 'UTF-8');
    $modelEsc = htmlspecialchars($modelo, ENT_QUOTES, 'UTF-8');
    $hex = preg_match('/^#[0-9A-Fa-f]{6}$/', $primaryHex) ? $primaryHex : '#1E3A8A';

    // Si el color del teléfono es muy claro (ej. Blanco), usar texto oscuro en la tapa trasera
    $r = hexdec(substr($hex, 1, 2));
    $g = hexdec(substr($hex, 3, 2));
    $b = hexdec(substr($hex, 5, 2));
    $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b);
    $backTextCol = $lum > 175 ? '#334155' : 'rgba(255,255,255,0.82)';
    $backStroke = $lum > 200 ? '#CBD5E1' : 'rgba(255,255,255,0.22)';

    // Diseño del módulo de cámaras trasero según estilo de marca
    if ($style === 'iphone_island' || $style === 'iphone_notch') {
        $camSvg = '
            <rect x="70" y="54" width="54" height="54" rx="14" fill="' . $hex . '" stroke="' . $backStroke . '" stroke-width="2" filter="brightness(0.92)"/>
            <circle cx="85" cy="70" r="10" fill="#0F172A" stroke="#64748B" stroke-width="2"/>
            <circle cx="85" cy="70" r="4" fill="#1E3A8A"/>
            <circle cx="109" cy="93" r="10" fill="#0F172A" stroke="#64748B" stroke-width="2"/>
            <circle cx="109" cy="93" r="4" fill="#1E3A8A"/>
            <circle cx="110" cy="67" r="4" fill="#FEF3C7"/>';
    } elseif ($style === 'honor_ring') {
        $camSvg = '
            <circle cx="112" cy="86" r="28" fill="#0F172A" stroke="#D4AF37" stroke-width="3"/>
            <circle cx="112" cy="86" r="14" fill="' . $hex . '"/>
            <circle cx="112" cy="65" r="4.5" fill="#38BDF8"/>
            <circle cx="94" cy="95" r="4.5" fill="#38BDF8"/>
            <circle cx="130" cy="95" r="4.5" fill="#38BDF8"/>';
    } elseif ($style === 'xiaomi_square') {
        $camSvg = '
            <rect x="68" y="52" width="60" height="66" rx="12" fill="#111827" stroke="' . $backStroke . '" stroke-width="1.5"/>
            <circle cx="86" cy="71" r="11" fill="#030712" stroke="#475569" stroke-width="2"/>
            <circle cx="86" cy="71" r="4" fill="#0284C7"/>
            <circle cx="86" cy="99" r="9.5" fill="#030712" stroke="#475569" stroke-width="2"/>
            <circle cx="112" cy="73" r="7" fill="#030712" stroke="#475569" stroke-width="1.5"/>
            <circle cx="112" cy="98" r="4" fill="#FDE68A"/>';
    } else {
        // Samsung triple vertical lenses
        $camSvg = '
            <circle cx="82" cy="64" r="9.5" fill="#0F172A" stroke="#94A3B8" stroke-width="2"/>
            <circle cx="82" cy="64" r="3.5" fill="#2563EB"/>
            <circle cx="82" cy="88" r="9.5" fill="#0F172A" stroke="#94A3B8" stroke-width="2"/>
            <circle cx="82" cy="88" r="3.5" fill="#2563EB"/>
            <circle cx="82" cy="112" r="9.5" fill="#0F172A" stroke="#94A3B8" stroke-width="2"/>
            <circle cx="101" cy="76" r="3.5" fill="#FEF08A"/>';
    }

    if ($style === 'iphone_notch') {
        $frontTop = '<rect x="186" y="42" width="44" height="10" rx="5" fill="#090D16"/>';
    } elseif ($style === 'iphone_island') {
        $frontTop = '<rect x="192" y="45" width="32" height="9" rx="4.5" fill="#090D16"/>';
    } else {
        $frontTop = '<circle cx="208" cy="48" r="3.8" fill="#090D16"/>';
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 260" fill="none">
      <defs>
        <linearGradient id="scrG" x1="154" y1="36" x2="262" y2="232" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#9BAEB0"/>
          <stop offset="50%" stop-color="#718A90"/>
          <stop offset="100%" stop-color="#91AA98"/>
        </linearGradient>
        <filter id="sh" x="-10%" y="-10%" width="130%" height="130%">
          <feDropShadow dx="0" dy="8" stdDeviation="8" flood-color="#0F172A" flood-opacity="0.18"/>
        </filter>
      </defs>
      <!-- Vista Trasera (Color oficial) -->
      <g filter="url(#sh)">
        <rect x="58" y="38" width="108" height="194" rx="18" fill="' . $hex . '" stroke="' . $backStroke . '" stroke-width="2"/>
        ' . $camSvg . '
        <text x="112" y="198" text-anchor="middle" fill="' . $backTextCol . '" font-family="system-ui,sans-serif" font-size="9.5" font-weight="800" letter-spacing="1">' . $brandEsc . '</text>
      </g>
      <!-- Vista Frontal (Pantalla) -->
      <g filter="url(#sh)">
        <rect x="154" y="30" width="108" height="198" rx="19" fill="#0F172A" stroke="#334155" stroke-width="2.5"/>
        <rect x="159" y="36" width="98" height="186" rx="15" fill="url(#scrG)"/>
        <circle cx="235" cy="95" r="34" fill="rgba(255,255,255,0.14)"/>
        <circle cx="180" cy="170" r="42" fill="rgba(255,255,255,0.1)"/>
        ' . $frontTop . '
        <text x="208" y="128" text-anchor="middle" fill="#FFFFFF" font-family="system-ui,sans-serif" font-size="11" font-weight="800">' . $modelEsc . '</text>
        <rect x="190" y="214" width="36" height="3" rx="1.5" fill="rgba(255,255,255,0.7)"/>
      </g>
    </svg>';
}

/**
 * Devuelve la foto real del smartphone desde internet (GSMArena CDN oficial).
 * Si existe una foto personalizada subida localmente (jpg/png/webp), la respeta.
 */
function ensureLocalPhoneImage(string $marca, string $modelo, ?array $specEntry = null, string $fallbackColor = ''): string {
    $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($marca . '-' . $modelo)));
    $slug = trim($slug, '-') ?: 'celular';
    $dir = __DIR__ . '/../assets/img/phones';

    // Si el jefe subió manualmente una foto propia (jpg/png/webp) para este slug, respetarla
    foreach (['jpg', 'png', 'webp'] as $ext) {
        if (file_exists("$dir/$slug.$ext") && filesize("$dir/$slug.$ext") > 1000) {
            return "assets/img/phones/$slug.$ext";
        }
    }

    // 1. Foto oficial real de internet del catálogo integrado
    if (!empty($specEntry['imagen_url'])) {
        return $specEntry['imagen_url'];
    }

    // 2. Para cualquier otro modelo nuevo, construir la URL estándar de foto real en CDN de smartphones
    $cleanBrand = strtolower(trim($marca));
    $cleanModel = strtolower(trim($modelo));
    if (str_starts_with($cleanModel, $cleanBrand)) {
        $gsmSlug = preg_replace('/[^a-z0-9]+/', '-', $cleanModel);
    } else {
        $gsmSlug = preg_replace('/[^a-z0-9]+/', '-', trim($cleanBrand . ' ' . $cleanModel));
    }
    $gsmSlug = trim($gsmSlug, '-');
    if ($gsmSlug !== '') {
        return "https://fdn2.gsmarena.com/vv/bigpic/{$gsmSlug}.jpg";
    }

    return 'assets/img/logo-modern.svg';
}

function buildDefaultSpecsForModel(string $marca, string $modelo, string $colorActual = ''): array {
    $found = findPhoneSpecsInCatalog($marca, $modelo);
    if ($found) {
        $colores = $found['colores_oficiales'];
        if ($colorActual !== '') {
            $exists = false;
            foreach ($colores as $co) {
                if (mb_strtolower($co['nombre'], 'UTF-8') === mb_strtolower($colorActual, 'UTF-8')
                    || str_contains(mb_strtolower($co['nombre'], 'UTF-8'), mb_strtolower($colorActual, 'UTF-8'))) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                array_unshift($colores, ['nombre' => $colorActual, 'hex' => guessColorHex($colorActual)]);
            }
        }
        $ficha = [
            'pantalla' => $found['pantalla'],
            'procesador' => $found['procesador'],
            'camara_principal' => $found['camara_principal'],
            'camara_frontal' => $found['camara_frontal'],
            'bateria' => $found['bateria'],
            'carga' => $found['carga'],
            'red' => $found['red'],
            'extras' => $found['extras'],
            'resumen_venta' => $found['resumen_venta'],
            'colores_oficiales' => $colores,
        ];
        $imagen = ensureLocalPhoneImage($marca, $modelo, $found, $colorActual);
        return ['imagen' => $imagen, 'ficha' => $ficha];
    }

    // Fallback inteligente genérico si es un modelo desconocido sin conexión IA
    $colores = [];
    if ($colorActual !== '') {
        $colores[] = ['nombre' => $colorActual, 'hex' => guessColorHex($colorActual)];
    }
    foreach ([['Negro', '#181A1F'], ['Azul', '#2563EB'], ['Blanco', '#F1F5F9']] as [$cn, $ch]) {
        if (mb_strtolower($cn, 'UTF-8') !== mb_strtolower($colorActual, 'UTF-8')) {
            $colores[] = ['nombre' => $cn, 'hex' => $ch];
        }
    }
    $ficha = [
        'pantalla' => 'Pantalla táctil HD+ / FHD+ de alta nitidez',
        'procesador' => 'Procesador Octa-Core de bajo consumo',
        'camara_principal' => 'Cámara trasera de alta definición con IA',
        'camara_frontal' => 'Cámara selfie frontal',
        'bateria' => '5000 mAh larga duración',
        'carga' => 'Carga rápida USB Tipo-C',
        'red' => '4G / 5G Dual SIM liberado',
        'extras' => 'Wi-Fi, Bluetooth, GPS, desbloqueo biométrico',
        'resumen_venta' => "Equipo $marca $modelo liberado para todas las operadoras, excelente autonomía y garantía de tienda.",
        'colores_oficiales' => $colores,
    ];
    $imagen = ensureLocalPhoneImage($marca, $modelo, null, $colorActual);
    return ['imagen' => $imagen, 'ficha' => $ficha];
}
