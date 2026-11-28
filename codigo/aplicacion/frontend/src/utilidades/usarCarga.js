import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Ejecuta una llamada a la API cuando cambian las dependencias.
 * Devuelve { datos, cargando, error, recargar }.
 */
export function usarCarga(funcion, dependencias) {
  const [estado, setEstado] = useState({ datos: null, cargando: true, error: null });
  const [version, setVersion] = useState(0);
  const funcionRef = useRef(funcion);
  funcionRef.current = funcion;

  useEffect(() => {
    let cancelado = false;
    setEstado((previo) => ({ ...previo, cargando: true, error: null }));
    funcionRef.current()
      .then((datos) => { if (!cancelado) setEstado({ datos, cargando: false, error: null }); })
      .catch((error) => { if (!cancelado) setEstado({ datos: null, cargando: false, error }); });
    return () => { cancelado = true; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [...dependencias, version]);

  const recargar = useCallback(() => setVersion((v) => v + 1), []);
  return { ...estado, recargar };
}
