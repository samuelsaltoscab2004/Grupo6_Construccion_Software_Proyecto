import { useEffect, useState } from 'react';
import { api } from '../servicios/api.js';

/** Lista de preguntas de seguridad que se pueden elegir (viene de la API). */
export function usarPreguntasSeguridad() {
  const [preguntas, setPreguntas] = useState([]);
  useEffect(() => {
    api.get('/autenticacion/preguntas-seguridad').then(setPreguntas).catch(() => setPreguntas([]));
  }, []);
  return preguntas;
}
