// Cliente HTTP de la API. Convierte las respuestas en datos o en ErrorApi.

const URL_BASE = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';
const CLAVE_TOKEN = 'cc_token';

export const almacenToken = {
  leer: () => { try { return localStorage.getItem(CLAVE_TOKEN); } catch { return null; } },
  guardar: (t) => { try { localStorage.setItem(CLAVE_TOKEN, t); } catch { /* sin almacenamiento */ } },
  borrar: () => { try { localStorage.removeItem(CLAVE_TOKEN); } catch { /* sin almacenamiento */ } },
};

/** Error con el formato de la API: mensaje legible, código estable y detalles por campo. */
export class ErrorApi extends Error {
  constructor(mensaje, codigo = 'ERROR', estado = 0, detalles = {}) {
    super(mensaje);
    this.codigo = codigo;
    this.estado = estado;
    this.detalles = detalles;
  }
}

async function solicitar(metodo, ruta, cuerpo) {
  const token = almacenToken.leer();
  let respuesta;
  try {
    respuesta = await fetch(URL_BASE + ruta, {
      method: metodo,
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: cuerpo !== undefined ? JSON.stringify(cuerpo) : undefined,
    });
  } catch {
    throw new ErrorApi('No pudimos conectar con el servidor. Revisa tu conexión e inténtalo de nuevo.', 'SIN_CONEXION');
  }

  if (respuesta.status === 204) return null;
  const json = await respuesta.json().catch(() => null);

  if (!respuesta.ok) {
    const error = json?.error;
    if (respuesta.status === 401 && token && !ruta.startsWith('/autenticacion/')) {
      window.dispatchEvent(new Event('sesion-expirada'));
    }
    throw new ErrorApi(
      error?.mensaje ?? 'Ocurrió un error inesperado. Inténtalo más tarde.',
      error?.codigo ?? 'ERROR',
      respuesta.status,
      error?.detalles ?? {}
    );
  }
  return json?.datos ?? null;
}

export const api = {
  get: (ruta) => solicitar('GET', ruta),
  post: (ruta, cuerpo = {}) => solicitar('POST', ruta, cuerpo),
  put: (ruta, cuerpo = {}) => solicitar('PUT', ruta, cuerpo),
  eliminar: (ruta) => solicitar('DELETE', ruta),
};
