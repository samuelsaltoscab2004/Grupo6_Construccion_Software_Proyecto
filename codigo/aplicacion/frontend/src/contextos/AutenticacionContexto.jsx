import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { almacenToken, api } from '../servicios/api.js';

const Contexto = createContext(null);

export function ProveedorAutenticacion({ children }) {
  const [usuario, setUsuario] = useState(null);
  const [cargando, setCargando] = useState(Boolean(almacenToken.leer()));

  const salir = useCallback(() => {
    almacenToken.borrar();
    setUsuario(null);
  }, []);

  // Al abrir la app, si hay token se recupera el perfil.
  useEffect(() => {
    if (!almacenToken.leer()) return;
    api.get('/autenticacion/perfil')
      .then(setUsuario)
      .catch(() => almacenToken.borrar())
      .finally(() => setCargando(false));
  }, []);

  // La API avisa cuando el token expira.
  useEffect(() => {
    window.addEventListener('sesion-expirada', salir);
    return () => window.removeEventListener('sesion-expirada', salir);
  }, [salir]);

  const iniciar = useCallback(async (ruta, datos) => {
    const respuesta = await api.post(ruta, datos);
    almacenToken.guardar(respuesta.token);
    setUsuario(respuesta.usuario);
  }, []);

  const valor = useMemo(() => ({
    usuario,
    cargando,
    ingresar: (correo, contrasena) => iniciar('/autenticacion/ingreso', { correo, contrasena }),
    registrar: (datos) => iniciar('/autenticacion/registro', datos),
    // Restablece la contraseña con la respuesta de seguridad e inicia sesión.
    recuperar: (datos) => iniciar('/autenticacion/recuperacion', datos),
    // Actualiza datos del usuario en memoria (ej. tras configurar la pregunta).
    actualizarUsuario: (cambios) => setUsuario((u) => (u ? { ...u, ...cambios } : u)),
    salir,
  }), [usuario, cargando, iniciar, salir]);

  return <Contexto.Provider value={valor}>{children}</Contexto.Provider>;
}

export const usarAutenticacion = () => useContext(Contexto);
