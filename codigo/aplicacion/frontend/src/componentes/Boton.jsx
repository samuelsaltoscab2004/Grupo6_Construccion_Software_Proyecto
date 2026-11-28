/** variante: 'primario' | 'secundario' | 'fantasma' | 'peligro' | 'dorado' */
export function Boton({ variante = 'primario', cargando = false, bloque = false, className = '', children, disabled, ...resto }) {
  return (
    <button
      className={`boton boton--${variante} ${bloque ? 'boton--bloque' : ''} ${className}`}
      disabled={disabled || cargando}
      aria-busy={cargando || undefined}
      {...resto}
    >
      {cargando && <span className="boton__giro" aria-hidden="true" />}
      {children}
    </button>
  );
}
