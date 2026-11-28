// Motor de temas: 12 paletas x 2 modos (claro / oscuro) + modo "sistema".
//
// Cada paleta define solo unos pocos colores "semilla". El resto de tokens
// (bordes, textos, fondos suaves, estados...) se derivan mezclando esas semillas,
// asi todas las combinaciones mantienen el mismo equilibrio y contraste.
//
//   claro : fondo, lateral (barra lateral y titulares fuertes), boton, acento
//   oscuro: fondo, superficie (tarjetas), lateral, boton, acento
//
// Los ids deben coincidir con backend/src/Dominio/Temas.php.

export const PALETAS = [
  {
    id: 'esmeralda', nombre: 'Esmeralda', descripcion: 'Verde bosque y dorado. Sobria y confiable.',
    claro: { fondo: '#F8F6F1', lateral: '#0F3D33', boton: '#14584A', acento: '#C8A45C' },
    oscuro: { fondo: '#0E1513', superficie: '#16201D', lateral: '#0A2A23', boton: '#238068', acento: '#D9B873' },
  },
  {
    id: 'zafiro', nombre: 'Zafiro', descripcion: 'Azul marino con dorado. Clásica y ejecutiva.',
    claro: { fondo: '#F5F7FA', lateral: '#12263F', boton: '#1D4A7A', acento: '#D4A24C' },
    oscuro: { fondo: '#0C121C', superficie: '#131C2B', lateral: '#0A1830', boton: '#2F72B5', acento: '#E0B565' },
  },
  {
    id: 'borgona', nombre: 'Borgoña', descripcion: 'Vino profundo y bronce. Elegante y cálida.',
    claro: { fondo: '#FAF6F4', lateral: '#3D1220', boton: '#7A2338', acento: '#C9A27A' },
    oscuro: { fondo: '#150D10', superficie: '#20141A', lateral: '#2A0F1A', boton: '#B8455F', acento: '#D9B48C' },
  },
  {
    id: 'grafito', nombre: 'Grafito', descripcion: 'Gris azulado con cobre. Moderna y neutra.',
    claro: { fondo: '#F6F6F4', lateral: '#1E2226', boton: '#3A4650', acento: '#C7855A' },
    oscuro: { fondo: '#0F1113', superficie: '#181B1E', lateral: '#121518', boton: '#566E80', acento: '#D69A6F' },
  },
  {
    id: 'lavanda', nombre: 'Lavanda', descripcion: 'Violeta suave con oro. Creativa y serena.',
    claro: { fondo: '#F8F6FB', lateral: '#2A1F4A', boton: '#54409A', acento: '#D2A85A' },
    oscuro: { fondo: '#0F0D18', superficie: '#171424', lateral: '#1C1538', boton: '#8A73E0', acento: '#E0BD72' },
  },
  {
    id: 'atardecer', nombre: 'Atardecer', descripcion: 'Terracota y ámbar. Cálida y acogedora.',
    claro: { fondo: '#FBF6F0', lateral: '#4A2112', boton: '#A04A24', acento: '#D9A441' },
    oscuro: { fondo: '#15100D', superficie: '#211914', lateral: '#2E1608', boton: '#D4693B', acento: '#E3B15A' },
  },
  {
    id: 'oceano', nombre: 'Océano', descripcion: 'Turquesa profundo con coral. Fresca y clara.',
    claro: { fondo: '#F2F8F8', lateral: '#0B3B40', boton: '#0F6B73', acento: '#E09A7A' },
    oscuro: { fondo: '#0A1415', superficie: '#111E20', lateral: '#082A2E', boton: '#2AA6B0', acento: '#EBA98C' },
  },
  {
    id: 'bosque', nombre: 'Bosque', descripcion: 'Verde oliva y latón. Natural y tranquila.',
    claro: { fondo: '#F5F6EF', lateral: '#25301A', boton: '#4B6B2A', acento: '#BFA14A' },
    oscuro: { fondo: '#0F120B', superficie: '#181D12', lateral: '#1B2612', boton: '#7DA23F', acento: '#D0B45A' },
  },
  {
    id: 'peonia', nombre: 'Peonía', descripcion: 'Rosa intenso con arena. Delicada y distinta.',
    claro: { fondo: '#FBF5F6', lateral: '#4A1F33', boton: '#A23B66', acento: '#C9A06A' },
    oscuro: { fondo: '#150C11', superficie: '#211319', lateral: '#2D1021', boton: '#D0608C', acento: '#DDB07A' },
  },
  {
    id: 'medianoche', nombre: 'Medianoche', descripcion: 'Índigo y oro claro. Intensa y nocturna.',
    claro: { fondo: '#F4F5FB', lateral: '#1A1B4B', boton: '#3B3FA8', acento: '#E0B24A' },
    oscuro: { fondo: '#0B0C18', superficie: '#131428', lateral: '#101145', boton: '#5558E0', acento: '#F0C060' },
  },
  {
    id: 'arena', nombre: 'Arena', descripcion: 'Café y crema. Cercana y editorial.',
    claro: { fondo: '#FAF5EC', lateral: '#3B2A1C', boton: '#7A5230', acento: '#C69B4E' },
    oscuro: { fondo: '#14100C', superficie: '#1F1914', lateral: '#2A1D12', boton: '#B07C4A', acento: '#D9AE63' },
  },
  {
    id: 'onix', nombre: 'Ónix', descripcion: 'Negro y oro. Máxima sobriedad.',
    claro: { fondo: '#F7F7F5', lateral: '#111111', boton: '#2B2B2B', acento: '#B8923E' },
    oscuro: { fondo: '#0A0A0A', superficie: '#141414', lateral: '#000000', boton: '#C9A24A', acento: '#D6D0C4' },
  },
];

export const MODOS = [
  { id: 'claro', nombre: 'Claro' },
  { id: 'oscuro', nombre: 'Oscuro' },
  { id: 'sistema', nombre: 'Automático' },
];

export const TEMA_PREDETERMINADO = { paleta: 'esmeralda', modo: 'sistema' };

// ---------- Color ----------
const aRgb = (hex) => {
  const n = parseInt(hex.slice(1), 16);
  return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
};
const aHex = (r, g, b) => '#' + [r, g, b].map((v) => Math.round(v).toString(16).padStart(2, '0')).join('');

/** Mezcla dos colores: t = proporción de b (0 a 1). */
export const mezclar = (a, b, t) => {
  const A = aRgb(a);
  const B = aRgb(b);
  return aHex(...A.map((v, i) => v + (B[i] - v) * t));
};

const luminancia = (hex) => {
  const [r, g, b] = aRgb(hex).map((v) => {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

/** Razón de contraste WCAG entre dos colores (1 a 21). */
export const contraste = (a, b) => {
  const [claro, oscuro] = [luminancia(a), luminancia(b)].sort((x, y) => y - x);
  return (claro + 0.05) / (oscuro + 0.05);
};

const textoSobre = (fondo) => (contraste(fondo, '#FFFFFF') >= contraste(fondo, '#1C1B18') ? '#FFFFFF' : '#1C1B18');
const rgba = (hex, alfa) => `rgba(${aRgb(hex).join(',')},${alfa})`;

// ---------- Derivación de tokens ----------
const SEMANTICOS_CLARO = {
  success: '#25694A', warning: '#86550F', danger: '#B4443C', info: '#2F6B8F',
};
const SEMANTICOS_OSCURO = {
  success: '#5CC09A', warning: '#E0A94E', danger: '#EE938C', info: '#6DB0D6',
};

/** Todos los tokens CSS para una paleta en un modo concreto ('claro' | 'oscuro'). */
export function variablesDe(paleta, modo) {
  return modo === 'oscuro' ? variablesOscuro(paleta.oscuro) : variablesClaro(paleta.claro);
}

function variablesClaro({ fondo, lateral, boton, acento }) {
  const texto = mezclar(lateral, '#000000', 0.5);
  const tarjeta = '#FFFFFF';
  const sem = SEMANTICOS_CLARO;
  return {
    '--primary-900': lateral,
    '--primary-700': boton,
    '--primary-500': mezclar(boton, '#FFFFFF', 0.2),
    '--primary-100': mezclar(boton, '#FFFFFF', 0.86),
    '--primary-50': mezclar(boton, '#FFFFFF', 0.93),
    '--accent-500': acento,
    '--accent-100': mezclar(acento, '#FFFFFF', 0.82),
    '--neutral-0': tarjeta,
    '--neutral-50': fondo,
    '--neutral-100': mezclar(fondo, '#000000', 0.045),
    '--neutral-200': mezclar(fondo, '#000000', 0.12),
    '--neutral-400': mezclar(texto, fondo, 0.55),
    '--neutral-600': mezclar(texto, fondo, 0.36),
    '--neutral-900': texto,
    '--boton-primario': boton,
    '--boton-primario-hover': lateral,
    '--color-enlace': boton,
    '--texto-sobre-primario': textoSobre(boton),
    '--anillo-foco': rgba(boton, 0.35),
    '--portada-inicio': boton,
    '--success': sem.success, '--success-bg': mezclar(tarjeta, sem.success, 0.14),
    '--warning': sem.warning, '--warning-bg': mezclar(tarjeta, sem.warning, 0.16),
    '--danger': sem.danger, '--danger-bg': mezclar(tarjeta, sem.danger, 0.13),
    '--info': sem.info, '--info-bg': mezclar(tarjeta, sem.info, 0.13),
    '--shadow-card': '0 1px 2px rgba(28,27,24,.04), 0 8px 24px rgba(28,27,24,.06)',
    '--shadow-modal': '0 24px 64px rgba(15,25,30,.22)',
    ...graficos(mezclar(boton, '#FFFFFF', 0.1), acento, ['#2F6B8F', '#B4443C', '#7A8F5C', '#8A6FA8', '#D08A5C', '#5E5B52']),
  };
}

function variablesOscuro({ fondo, superficie, lateral, boton, acento }) {
  const sem = SEMANTICOS_OSCURO;
  const enlace = mezclar(boton, '#FFFFFF', 0.45);
  return {
    '--primary-900': lateral,
    '--primary-700': boton,
    '--primary-500': mezclar(boton, '#FFFFFF', 0.15),
    '--primary-100': mezclar(superficie, boton, 0.28),
    '--primary-50': mezclar(superficie, boton, 0.15),
    '--accent-500': acento,
    '--accent-100': mezclar(superficie, acento, 0.18),
    '--neutral-0': superficie,
    '--neutral-50': fondo,
    '--neutral-100': mezclar(superficie, '#FFFFFF', 0.05),
    '--neutral-200': mezclar(superficie, '#FFFFFF', 0.12),
    '--neutral-400': mezclar(superficie, '#FFFFFF', 0.45),
    '--neutral-600': mezclar(superficie, '#FFFFFF', 0.7),
    '--neutral-900': mezclar(superficie, '#FFFFFF', 0.92),
    '--boton-primario': boton,
    // Texto blanco: el hover oscurece. Texto oscuro: el hover aclara. Asi el contraste nunca baja.
    '--boton-primario-hover': mezclar(boton, textoSobre(boton) === '#FFFFFF' ? '#000000' : '#FFFFFF', 0.15),
    '--color-enlace': enlace,
    '--texto-sobre-primario': textoSobre(boton),
    '--anillo-foco': rgba(enlace, 0.4),
    '--portada-inicio': mezclar(lateral, boton, 0.4),
    '--success': sem.success, '--success-bg': mezclar(superficie, sem.success, 0.2),
    '--warning': sem.warning, '--warning-bg': mezclar(superficie, sem.warning, 0.2),
    '--danger': sem.danger, '--danger-bg': mezclar(superficie, sem.danger, 0.2),
    '--info': sem.info, '--info-bg': mezclar(superficie, sem.info, 0.2),
    '--shadow-card': '0 1px 2px rgba(0,0,0,.3), 0 8px 24px rgba(0,0,0,.25)',
    '--shadow-modal': '0 24px 64px rgba(0,0,0,.55)',
    ...graficos(mezclar(boton, '#FFFFFF', 0.25), acento, ['#5B9BC4', '#D9776F', '#9BB574', '#B096CF', '#E3A47A', '#9AA5A0']),
  };
}

function graficos(primero, segundo, resto) {
  return Object.fromEntries([primero, segundo, ...resto].map((color, i) => [`--grafico-${i + 1}`, color]));
}

/** Colores representativos para mostrar la vista previa de una paleta. */
export function muestra(paleta, modo) {
  if (modo === 'oscuro') {
    const { fondo, superficie, lateral, boton, acento } = paleta.oscuro;
    return { fondo, superficie, lateral, boton, acento };
  }
  const { fondo, lateral, boton, acento } = paleta.claro;
  return { fondo, superficie: '#FFFFFF', lateral, boton, acento };
}

// ---------- Aplicación en la página ----------
export const buscarPaleta = (id) => PALETAS.find((p) => p.id === id) ?? PALETAS[0];

export function resolverModo(modo) {
  if (modo === 'claro' || modo === 'oscuro') return modo;
  return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'oscuro' : 'claro';
}

export function aplicarTema(paletaId, modo) {
  const paleta = buscarPaleta(paletaId);
  const efectivo = resolverModo(modo);
  const variables = variablesDe(paleta, efectivo);
  const raiz = document.documentElement;
  Object.entries(variables).forEach(([nombre, valor]) => raiz.style.setProperty(nombre, valor));
  raiz.style.colorScheme = efectivo === 'oscuro' ? 'dark' : 'light';
  raiz.dataset.modo = efectivo;
  raiz.dataset.paleta = paleta.id;
  document.querySelector('meta[name="theme-color"]')?.setAttribute('content', variables['--primary-900']);
  return efectivo;
}

const CLAVE_TEMA = 'cc_tema';

export function leerTemaLocal() {
  try {
    const guardado = JSON.parse(localStorage.getItem(CLAVE_TEMA));
    if (guardado && PALETAS.some((p) => p.id === guardado.paleta) && MODOS.some((m) => m.id === guardado.modo)) return guardado;
  } catch { /* sin almacenamiento o dato dañado */ }
  return TEMA_PREDETERMINADO;
}

export function guardarTemaLocal(tema) {
  try { localStorage.setItem(CLAVE_TEMA, JSON.stringify(tema)); } catch { /* sin almacenamiento */ }
}
