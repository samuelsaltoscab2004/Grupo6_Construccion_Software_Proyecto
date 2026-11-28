import { usarMes } from '../contextos/MesContexto.jsx';
import { capitalizar, nombreMes } from '../utilidades/formato.js';
import { Icono } from './Icono.jsx';

/** Navegación entre meses: ‹ Noviembre 2026 › */
export function SelectorMes() {
  const { anio, mes, mover, irAHoy } = usarMes();
  return (
    <div className="selector-mes" role="group" aria-label="Mes seleccionado">
      <button onClick={() => mover(-1)} aria-label="Mes anterior"><Icono nombre="izquierda" /></button>
      <button className="selector-mes__actual" onClick={irAHoy} title="Ir al mes actual">
        {capitalizar(nombreMes(mes))} {anio}
      </button>
      <button onClick={() => mover(1)} aria-label="Mes siguiente"><Icono nombre="derecha" /></button>
    </div>
  );
}
