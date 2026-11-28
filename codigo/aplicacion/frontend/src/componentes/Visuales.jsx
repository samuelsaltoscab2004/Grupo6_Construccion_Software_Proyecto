import { moneda, nombreMes } from '../utilidades/formato.js';

// Colores de gráficos: salen del tema activo (--grafico-1 ... --grafico-8).
export const PALETA_GRAFICOS = Array.from({ length: 8 }, (_, i) => `var(--grafico-${i + 1})`);

/** Barra de progreso. tono: 'ok' | 'aviso' | 'peligro' | 'dorado'. Siempre se acompaña de texto. */
export function BarraProgreso({ porcentaje, tono = 'ok', etiqueta }) {
  const valor = Math.max(0, Math.min(100, porcentaje));
  return (
    <div
      className="barra"
      role="progressbar"
      aria-valuenow={Math.round(valor)}
      aria-valuemin={0}
      aria-valuemax={100}
      aria-label={etiqueta}
    >
      <div className={`barra__relleno barra__relleno--${tono}`} style={{ width: `${valor}%` }} />
    </div>
  );
}

/** Tono según el porcentaje del límite usado. */
export const tonoPorUso = (porcentaje) => (porcentaje > 100 ? 'peligro' : porcentaje >= 80 ? 'aviso' : 'ok');

/** Gráfico de dona en SVG. datos = [{ nombre, valor }] */
export function Dona({ datos, centroTitulo, centroValor }) {
  const total = datos.reduce((suma, d) => suma + d.valor, 0);
  const radio = 52;
  const circunferencia = 2 * Math.PI * radio;
  let acumulado = 0;

  return (
    <div className="dona">
      <svg viewBox="0 0 140 140" className="dona__svg" role="img" aria-label="Gasto por sección">
        <circle cx="70" cy="70" r={radio} fill="none" stroke="var(--neutral-100)" strokeWidth="16" />
        {total > 0 && datos.map((d, i) => {
          const largo = (d.valor / total) * circunferencia;
          const trazo = (
            <circle
              key={d.nombre}
              cx="70" cy="70" r={radio}
              fill="none"
              style={{ stroke: PALETA_GRAFICOS[i % PALETA_GRAFICOS.length] }}
              strokeWidth="16"
              strokeDasharray={`${Math.max(0, largo - 1.5)} ${circunferencia}`}
              strokeDashoffset={-acumulado}
              transform="rotate(-90 70 70)"
            />
          );
          acumulado += largo;
          return trazo;
        })}
        <text x="70" y="64" textAnchor="middle" className="dona__titulo">{centroTitulo}</text>
        <text x="70" y="84" textAnchor="middle" className="dona__valor num">{centroValor}</text>
      </svg>
      <ul className="dona__leyenda">
        {datos.map((d, i) => (
          <li key={d.nombre}>
            <span className="dona__punto" style={{ background: PALETA_GRAFICOS[i % PALETA_GRAFICOS.length] }} />
            <span className="dona__nombre">{d.nombre}</span>
            <span className="num texto-suave">{moneda(d.valor)}</span>
          </li>
        ))}
      </ul>
    </div>
  );
}

/**
 * Evolución del dinero acumulado mes a mes (línea con área).
 * meses = [{ anio, mes, acumulado }] en orden cronológico.
 */
export function GraficoAcumulado({ meses }) {
  const ancho = 640;
  const alto = 240;
  const margen = { arriba: 24, derecha: 24, abajo: 34, izquierda: 24 };
  const valores = meses.map((m) => m.acumulado);
  const maximo = Math.max(0, ...valores);
  const minimo = Math.min(0, ...valores);
  const rango = maximo - minimo || 1;

  const x = (i) => (meses.length === 1
    ? ancho / 2
    : margen.izquierda + (i * (ancho - margen.izquierda - margen.derecha)) / (meses.length - 1));
  const y = (valor) => margen.arriba + ((maximo - valor) / rango) * (alto - margen.arriba - margen.abajo);
  const base = y(0);

  const puntos = meses.map((m, i) => [x(i), y(m.acumulado)]);
  const linea = puntos.map(([px, py], i) => `${i === 0 ? 'M' : 'L'}${px.toFixed(1)},${py.toFixed(1)}`).join(' ');
  const area = `${linea} L${puntos.at(-1)[0].toFixed(1)},${base.toFixed(1)} L${puntos[0][0].toFixed(1)},${base.toFixed(1)} Z`;
  const paso = Math.ceil(meses.length / 8); // evita amontonar etiquetas

  return (
    <svg viewBox={`0 0 ${ancho} ${alto}`} className="grafico-acumulado" role="img" aria-label="Evolución del dinero acumulado">
      <defs>
        <linearGradient id="degradado-acumulado" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" style={{ stopColor: 'var(--grafico-1)', stopOpacity: 0.32 }} />
          <stop offset="100%" style={{ stopColor: 'var(--grafico-1)', stopOpacity: 0 }} />
        </linearGradient>
      </defs>
      <line x1={margen.izquierda} x2={ancho - margen.derecha} y1={base} y2={base} className="grafico-acumulado__cero" />
      {meses.length > 1 && <path d={area} fill="url(#degradado-acumulado)" />}
      <path d={linea} fill="none" style={{ stroke: 'var(--grafico-1)' }} strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
      {puntos.map(([px, py], i) => (
        <g key={`${meses[i].anio}-${meses[i].mes}`}>
          <circle cx={px} cy={py} r="4.5" className="grafico-acumulado__punto" />
          {(i % paso === 0 || i === meses.length - 1) && (
            <text x={px} y={alto - 10} textAnchor="middle" className="grafico-acumulado__etiqueta">
              {nombreMes(meses[i].mes).slice(0, 3)}
            </text>
          )}
          {(i === meses.length - 1 || i === 0) && (
            <text x={px} y={py - 12} textAnchor={i === 0 && meses.length > 1 ? 'start' : i === meses.length - 1 && meses.length > 1 ? 'end' : 'middle'} className="grafico-acumulado__valor num">
              {moneda(meses[i].acumulado)}
            </text>
          )}
        </g>
      ))}
    </svg>
  );
}

/** Anillo de progreso (metas de ahorro), en dorado. */
export function Anillo({ porcentaje, tamano = 96 }) {
  const radio = 40;
  const circunferencia = 2 * Math.PI * radio;
  const valor = Math.max(0, Math.min(100, porcentaje));
  return (
    <svg width={tamano} height={tamano} viewBox="0 0 100 100" role="img" aria-label={`${Math.round(valor)} % completado`}>
      <circle cx="50" cy="50" r={radio} fill="none" stroke="var(--accent-100)" strokeWidth="9" />
      <circle
        cx="50" cy="50" r={radio} fill="none"
        stroke="var(--accent-500)" strokeWidth="9" strokeLinecap="round"
        strokeDasharray={`${(valor / 100) * circunferencia} ${circunferencia}`}
        transform="rotate(-90 50 50)"
        style={{ transition: 'stroke-dasharray .6s ease-out' }}
      />
      <text x="50" y="56" textAnchor="middle" className="anillo__texto num">{Math.round(valor)}%</text>
    </svg>
  );
}

export function Esqueleto({ alto = 20, ancho = '100%', className = '' }) {
  return <div className={`esqueleto ${className}`} style={{ height: alto, width: ancho }} aria-hidden="true" />;
}

export function EstadoVacio({ titulo, texto, accion }) {
  return (
    <div className="vacio">
      <div className="vacio__ilustracion" aria-hidden="true">
        <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
          <circle cx="32" cy="32" r="30" fill="var(--primary-50)" />
          <path d="M20 40 28 31l6 5 10-13" stroke="var(--primary-500)" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
          <circle cx="44" cy="23" r="3" fill="var(--accent-500)" />
        </svg>
      </div>
      <h3>{titulo}</h3>
      {texto && <p className="texto-suave">{texto}</p>}
      {accion}
    </div>
  );
}

export function EstadoError({ error, alReintentar }) {
  return (
    <div className="vacio vacio--error" role="alert">
      <h3>No pudimos cargar esta sección</h3>
      <p className="texto-suave">{error?.message ?? 'Inténtalo de nuevo.'}</p>
      {alReintentar && <button className="boton boton--secundario" onClick={alReintentar}>Reintentar</button>}
    </div>
  );
}
