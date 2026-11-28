import { createContext, useContext, useMemo, useState } from 'react';

const Contexto = createContext(null);

/** Mes que el usuario está viendo (se comparte entre Panel y Gastos). */
export function ProveedorMes({ children }) {
  const hoy = new Date();
  const [periodo, setPeriodo] = useState({ anio: hoy.getFullYear(), mes: hoy.getMonth() + 1 });

  const valor = useMemo(() => ({
    ...periodo,
    mover: (delta) => setPeriodo(({ anio, mes }) => {
      const total = anio * 12 + (mes - 1) + delta;
      return { anio: Math.floor(total / 12), mes: (total % 12) + 1 };
    }),
    irAHoy: () => setPeriodo({ anio: hoy.getFullYear(), mes: hoy.getMonth() + 1 }),
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }), [periodo]);

  return <Contexto.Provider value={valor}>{children}</Contexto.Provider>;
}

export const usarMes = () => useContext(Contexto);
