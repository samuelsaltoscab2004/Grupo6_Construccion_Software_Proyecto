import { useId } from 'react';

/**
 * Campo de formulario con etiqueta, ayuda y error.
 * tipo="area" crea un textarea; prefijo (ej. "S/") se muestra dentro del campo.
 */
export function Campo({ etiqueta, error, ayuda, prefijo, tipo = 'text', className = '', ...resto }) {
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
        {tipo === 'area' ? <textarea rows={3} {...propiedades} /> : <input type={tipo} {...propiedades} />}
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
