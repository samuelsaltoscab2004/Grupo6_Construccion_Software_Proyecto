import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api } from '../servicios/api.js';
import { aplicarTema, guardarTemaLocal, leerTemaLocal, resolverModo } from '../utilidades/temas.js';
import { usarAutenticacion } from './AutenticacionContexto.jsx';
import { usarAvisos } from './AvisosContexto.jsx';

const Contexto = createContext(null);

/**
 * Paleta y modo de la apariencia. Se aplica al instante, se recuerda en el
 * navegador y, con sesión iniciada, se guarda en la cuenta del usuario.
 */
export function ProveedorTema({ children }) {
  const { usuario } = usarAutenticacion();
  const { avisar } = usarAvisos();
  const [tema, setTema] = useState(leerTemaLocal);

  useEffect(() => {
    aplicarTema(tema.paleta, tema.modo);
    guardarTemaLocal(tema);
  }, [tema]);

  // En modo "Automático" sigue los cambios del sistema operativo.
  useEffect(() => {
    if (tema.modo !== 'sistema') return undefined;
    const consulta = window.matchMedia('(prefers-color-scheme: dark)');
    const alCambiar = () => aplicarTema(tema.paleta, tema.modo);
    consulta.addEventListener('change', alCambiar);
    return () => consulta.removeEventListener('change', alCambiar);
  }, [tema]);

  // Al iniciar sesión se carga la preferencia guardada en la cuenta.
  useEffect(() => {
    if (usuario?.tema_paleta) setTema({ paleta: usuario.tema_paleta, modo: usuario.tema_modo });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [usuario?.id]);

  const cambiar = useCallback(async (parcial) => {
    const nuevo = { ...tema, ...parcial };
    setTema(nuevo);
    if (!usuario) return;
    try {
      await api.put('/autenticacion/preferencias', { tema_paleta: nuevo.paleta, tema_modo: nuevo.modo });
    } catch {
      avisar('Se aplicó el tema, pero no pudimos guardarlo en tu cuenta.', 'aviso');
    }
  }, [tema, usuario, avisar]);

  const valor = useMemo(() => ({ ...tema, modoEfectivo: resolverModo(tema.modo), cambiar }), [tema, cambiar]);
  return <Contexto.Provider value={valor}>{children}</Contexto.Provider>;
}

export const usarTema = () => useContext(Contexto);
