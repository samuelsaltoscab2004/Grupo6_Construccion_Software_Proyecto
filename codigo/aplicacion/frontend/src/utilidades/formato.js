// Formato de dinero y fechas (español, soles).

export const MESES = [
  'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
  'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
];

const formateadorMoneda = new Intl.NumberFormat('es-PE', {
  style: 'currency', currency: 'PEN', minimumFractionDigits: 2, maximumFractionDigits: 2,
});

export const moneda = (valor) => formateadorMoneda.format(Number(valor) || 0);

export const nombreMes = (mes) => MESES[mes - 1] ?? '';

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
