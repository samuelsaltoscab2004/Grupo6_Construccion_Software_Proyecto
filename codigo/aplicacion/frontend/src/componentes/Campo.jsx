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

/** Campo de monto: teclado numérico, 2 decimales, prefijo S/. */
export function CampoMonto(props) {
  return <Campo prefijo="S/" tipo="number" inputMode="decimal" step="0.01" min="0" placeholder="0.00" {...props} />;
}
