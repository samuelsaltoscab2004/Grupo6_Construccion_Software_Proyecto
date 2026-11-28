import { useEffect, useRef } from 'react';
import { Icono } from './Icono.jsx';

/** Ventana modal accesible: cierra con Escape o clic fuera, y devuelve el foco al cerrar. */
export function Modal({ titulo, descripcion, alCerrar, children, ancho = 520 }) {
  const cajaRef = useRef(null);

  useEffect(() => {
    const previo = document.activeElement;
    const alTeclear = (e) => { if (e.key === 'Escape') alCerrar(); };
    document.addEventListener('keydown', alTeclear);
    document.body.style.overflow = 'hidden';
    cajaRef.current?.querySelector('input, textarea, select, button:not(.modal__cerrar)')?.focus();
    return () => {
      document.removeEventListener('keydown', alTeclear);
      document.body.style.overflow = '';
      previo?.focus?.();
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return (
    <div className="modal__fondo" onMouseDown={(e) => { if (e.target === e.currentTarget) alCerrar(); }}>
      <div className="modal" role="dialog" aria-modal="true" aria-label={titulo} style={{ maxWidth: ancho }} ref={cajaRef}>
        <header className="modal__cabecera">
          <div>
            <h2>{titulo}</h2>
            {descripcion && <p className="texto-suave texto-pequeno">{descripcion}</p>}
          </div>
          <button className="modal__cerrar" onClick={alCerrar} aria-label="Cerrar">
            <Icono nombre="x" />
          </button>
        </header>
        {children}
      </div>
    </div>
  );
}
