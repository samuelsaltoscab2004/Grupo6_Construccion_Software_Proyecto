// Formato de dinero y fechas (español, soles).

export const MESES = [
  'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
  'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
];

const formateadorMoneda = new Intl.NumberFormat('es-PE', {
  style: 'currency', currency: 'PEN', minimumFractionDigits: 2, maximumFractionDigits: 2,
});

export const moneda = (valor) => formateadorMoneda.format(Number(valor) || 0);

/**
 * Convierte lo que escribe el usuario en un número, aceptando separadores de miles.
 * '20.000' → 20000 · '1,500' → 1500 · '20.000,50' → 20000.5 · '1.5' → 1.5 · '' → null
 * Regla: si hay punto y coma, el último es el decimal. Si solo hay uno y va seguido
 * de exactamente 3 dígitos (o se repite), es separador de miles.
 */
export function aMonto(texto) {
  const limpio = String(texto ?? '').replace(/[\sS/]/g, '');
  if (limpio === '') return null;
  if (!/^\d[\d.,]*$/.test(limpio)) return NaN;

  let normal;
  const ultimoPunto = limpio.lastIndexOf('.');
  const ultimaComa = limpio.lastIndexOf(',');
  if (ultimoPunto >= 0 && ultimaComa >= 0) {
    const decimal = ultimoPunto > ultimaComa ? '.' : ',';
    const miles = decimal === '.' ? ',' : '.';
    normal = limpio.split(miles).join('').replace(decimal, '.');
  } else {
    const sep = ultimoPunto >= 0 ? '.' : ultimaComa >= 0 ? ',' : null;
    if (!sep) return Number(limpio);
    const partes = limpio.split(sep);
    const esMiles = partes.length > 2 || partes[1].length === 3;
    normal = esMiles ? partes.join('') : partes.join('.');
  }
  const n = Number(normal);
  return Number.isFinite(n) ? n : NaN;
}

export const nombreMes =(mes) => MESES[mes - 1] ?? '';

export const capitalizar = (texto) => texto.charAt(0).toUpperCase() + texto.slice(1);

/** '2026-11-15' → '15 nov 2026' */
export function fechaCorta(iso) {
  if (!iso) return '';
  const [anio, mes, dia] = iso.split('-').map(Number);
  return `${dia} ${MESES[mes - 1].slice(0, 3)} ${anio}`;
}

export const saludo = () => {
  const hora = new Date().getHours();
  if (hora < 12) return 'Buenos días';
  if (hora < 19) return 'Buenas tardes';
  return 'Buenas noches';
};

export const rellenar = (n) => String(n).padStart(2, '0');
export const diasDelMes = (anio, mes) => new Date(anio, mes, 0).getDate();
export const hoyIso = () => {
  const h = new Date();
  return `${h.getFullYear()}-${rellenar(h.getMonth() + 1)}-${rellenar(h.getDate())}`;
};
