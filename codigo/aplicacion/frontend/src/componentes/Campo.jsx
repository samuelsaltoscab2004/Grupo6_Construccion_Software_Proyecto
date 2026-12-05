import { useId, useState } from 'react';
import { Icono } from './Icono.jsx';

/**
 * Campo de formulario con etiqueta, ayuda y error.
 * tipo="area" crea un textarea; tipo="select" una lista con `opciones` (textos);
 * prefijo (ej. "S/") se muestra dentro del campo.
 */
export function Campo({ etiqueta, error, ayuda, prefijo, tipo = 'text', className = '', opciones = [], placeholder, ...resto }) {
  const id = useId();
  const idAyuda = `${id}-ayuda`;
  const propiedades = {
    id,
    'aria-invalid': error ? true : undefined,
    'aria-describedby': error || ayuda ? idAyuda : undefined,
    ...resto,
  };

  return (
    <div className={`campo ${error ? 'campo--error' : ''} ${className}`}>
      <label htmlFor={id}>{etiqueta}</label>
      <div className={`campo__control ${prefijo ? 'campo__control--prefijo' : ''}`}>
        {prefijo && <span className="campo__prefijo" aria-hidden="true">{prefijo}</span>}
        {tipo === 'area' && <textarea rows={3} placeholder={placeholder} {...propiedades} />}
        {tipo === 'select' && (
          <select {...propiedades}>
            <option value="" disabled>{placeholder ?? 'Elige una opción'}</option>
            {opciones.map((o) => <option key={o} value={o}>{o}</option>)}
          </select>
        )}
        {tipo !== 'area' && tipo !== 'select' && <input type={tipo} placeholder={placeholder} {...propiedades} />}
      </div>
      {(error || ayuda) && (
        <small id={idAyuda} className={error ? 'campo__error' : 'campo__ayuda'} role={error ? 'alert' : undefined}>
          {error || ayuda}
        </small>
      )}
    </div>
  );
}

/**
 * Campo de monto: teclado numérico y prefijo S/.
 * Es de texto (no type="number") para aceptar separadores de miles como "20.000";
 * el valor se convierte con aMonto() de utilidades/formato.js.
 */
export function CampoMonto(props) {
  return <Campo prefijo="S/" tipo="text" inputMode="decimal" autoComplete="off" placeholder="0.00" {...props} />;
}

/** Campo de contraseña con botón para mostrarla u ocultarla. */
export function CampoClave({ etiqueta = 'Contraseña', ...props }) {
  const [ver, setVer] = useState(false);
  return (
    <div className="campo-clave">
      <Campo etiqueta={etiqueta} tipo={ver ? 'text' : 'password'} required {...props} />
      <button type="button" className="campo-clave__ojo" onClick={() => setVer((v) => !v)} aria-label={ver ? 'Ocultar contraseña' : 'Mostrar contraseña'}>
        <Icono nombre={ver ? 'ojoCerrado' : 'ojo'} />
      </button>
    </div>
  );
}
