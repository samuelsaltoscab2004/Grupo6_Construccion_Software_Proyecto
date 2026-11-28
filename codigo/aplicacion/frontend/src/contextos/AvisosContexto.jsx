import { createContext, useCallback, useContext, useMemo, useRef, useState } from 'react';
import { Icono } from '../componentes/Icono.jsx';

const Contexto = createContext(null);

/** Mensajes breves (toasts). tipo: 'exito' | 'aviso' | 'error' */
export function ProveedorAvisos({ children }) {
  const [avisos, setAvisos] = useState([]);
  const contador = useRef(0);

  const cerrar = useCallback((id) => setAvisos((lista) => lista.filter((a) => a.id !== id)), []);

  const avisar = useCallback((texto, tipo = 'exito') => {
    const id = ++contador.current;
    setAvisos((lista) => [...lista, { id, texto, tipo }]);
    setTimeout(() => cerrar(id), tipo === 'exito' ? 3500 : 6000);
  }, [cerrar]);

  const valor = useMemo(() => ({ avisar }), [avisar]);

  return (
    <Contexto.Provider value={valor}>
      {children}
      <div className="avisos" role="status" aria-live="polite">
        {avisos.map((a) => (
          <div key={a.id} className={`aviso aviso--${a.tipo}`}>
            <Icono nombre={a.tipo === 'exito' ? 'check' : 'alerta'} tamano={18} />
            <span>{a.texto}</span>
            <button className="aviso__cerrar" onClick={() => cerrar(a.id)} aria-label="Cerrar aviso">
              <Icono nombre="x" tamano={16} />
            </button>
          </div>
        ))}
      </div>
    </Contexto.Provider>
  );
}

export const usarAvisos = () => useContext(Contexto);
