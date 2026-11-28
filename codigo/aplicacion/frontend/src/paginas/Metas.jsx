import { useEffect, useState } from 'react';
import { Boton } from '../componentes/Boton.jsx';
import { Campo, CampoMonto } from '../componentes/Campo.jsx';
import { Icono } from '../componentes/Icono.jsx';
import { Modal } from '../componentes/Modal.jsx';
import { Anillo, Esqueleto, EstadoError, EstadoVacio } from '../componentes/Visuales.jsx';
import { usarAvisos } from '../contextos/AvisosContexto.jsx';
import { api } from '../servicios/api.js';
import { fechaCorta, hoyIso, moneda } from '../utilidades/formato.js';
import { usarCarga } from '../utilidades/usarCarga.js';

export default function Metas() {
  const [creando, setCreando] = useState(false);
  const { datos, cargando, error, recargar } = usarCarga(() => api.get('/metas'), []);
  const metas = datos?.metas ?? [];
  const maximo = datos?.maximo_activas ?? 3;
  const activas = metas.filter((m) => m.estado === 'activa').length;
  const lleno = activas >= maximo;

  return (
    <>
      <header className="pagina__cabecera">
        <div>
          <p className="etiqueta">Ahorro a largo plazo</p>
          <h1>Mis metas</h1>
        </div>
        <div className="pagina__acciones">
          <span className="chip chip--dorado">{activas} de {maximo} metas activas</span>
          <Boton onClick={() => setCreando(true)} disabled={lleno || !datos} title={lleno ? 'Completa o cancela una meta para crear otra' : undefined}>
            <Icono nombre="mas" tamano={18} /> Nueva meta
          </Boton>
        </div>
      </header>

      {cargando && !datos && <div className="cuadricula-metas"><div className="tarjeta"><Esqueleto alto={220} /></div><div className="tarjeta"><Esqueleto alto={220} /></div></div>}
      {error && <EstadoError error={error} alReintentar={recargar} />}

      {datos && metas.length === 0 && (
        <section className="tarjeta">
          <EstadoVacio
            titulo="Empieza tu primera meta de ahorro"
            texto="Dinos qué quieres lograr, cuánto necesitas y en cuánto tiempo. Te diremos exactamente cuánto ahorrar cada mes."
            accion={<Boton onClick={() => setCreando(true)}>Crear mi primera meta</Boton>}
          />
        </section>
      )}

      {metas.length > 0 && (
        <div className="cuadricula-metas">
          {metas.map((m) => <TarjetaMeta key={m.id} meta={m} alCambiar={recargar} />)}
        </div>
      )}

      {creando && <ModalNuevaMeta alCerrar={() => setCreando(false)} alGuardar={() => { setCreando(false); recargar(); }} />}
    </>
  );
}

function Dato({ etiqueta, valor }) {
  return (
    <div className="dato">
      <span className="etiqueta">{etiqueta}</span>
      <strong className="num">{valor}</strong>
    </div>
  );
}

function TarjetaMeta({ meta: m, alCambiar }) {
  const { avisar } = usarAvisos();
  const [aportando, setAportando] = useState(false);
  const [verHistorial, setVerHistorial] = useState(false);
  const [confirmar, setConfirmar] = useState(false);
  const { datos: detalle } = usarCarga(
    () => (verHistorial ? api.get(`/metas/${m.id}`) : Promise.resolve(null)),
    [verHistorial, m.id, m.ahorrado]
  );
  const completada = m.estado === 'completada';

  const cancelar = async () => {
    try {
      await api.eliminar(`/metas/${m.id}`);
      avisar('Meta cancelada. Ya tienes un cupo libre.');
      alCambiar();
    } catch (e) { avisar(e.message, 'error'); }
  };

  return (
    <article className={`tarjeta meta ${completada ? 'meta--completada' : ''}`}>
      <div className="meta__cabecera">
        <Anillo porcentaje={m.porcentaje} />
        <div>
          <div className="meta__titulo">
            <h3>{m.nombre}</h3>
            {completada && <span className="chip chip--exito"><Icono nombre="check" tamano={14} /> Lograda</span>}
          </div>
          <p className="texto-suave texto-pequeno">{m.descripcion}</p>
        </div>
      </div>

      <blockquote className="meta__motivacion">“{m.motivacion}”</blockquote>

      <div className="meta__datos">
        <Dato etiqueta="Ahorrado" valor={moneda(m.ahorrado)} />
        <Dato etiqueta="Objetivo" valor={moneda(m.monto_objetivo)} />
        <Dato etiqueta="Te falta" valor={moneda(m.falta)} />
        {!completada && <Dato etiqueta="Ahorra al mes" valor={moneda(m.cuota_sugerida_hoy)} />}
        <Dato etiqueta="Fecha meta" valor={fechaCorta(m.fecha_objetivo)} />
        {!completada && <Dato etiqueta="Meses restantes" valor={m.meses_restantes} />}
      </div>

      {!completada && (
        <div className="meta__acciones">
          <Boton variante="dorado" onClick={() => setAportando(true)}><Icono nombre="mas" tamano={18} /> Registrar aporte</Boton>
          {confirmar ? (
            <>
              <Boton variante="peligro" onClick={cancelar}>Sí, cancelar meta</Boton>
              <Boton variante="fantasma" onClick={() => setConfirmar(false)}>Volver</Boton>
            </>
          ) : (
            <Boton variante="fantasma" className="boton--texto-peligro" onClick={() => setConfirmar(true)}>Cancelar meta</Boton>
          )}
        </div>
      )}

      <button className="enlace-boton meta__historial" onClick={() => setVerHistorial((v) => !v)} aria-expanded={verHistorial}>
        {verHistorial ? 'Ocultar aportes' : 'Ver aportes'}
      </button>
      {verHistorial && detalle && (
        detalle.aportes.length === 0
          ? <p className="texto-suave texto-pequeno">Aún no registras aportes.</p>
          : (
            <ul className="gastos">
              {detalle.aportes.map((a) => (
                <li key={a.id} className="gasto">
                  <small className="texto-suave">{fechaCorta(a.fecha)}</small>
                  <span className="num gasto__monto texto--exito">+{moneda(a.monto)}</span>
                </li>
              ))}
            </ul>
          )
      )}

      {aportando && <ModalAporte meta={m} alCerrar={() => setAportando(false)} alGuardar={() => { setAportando(false); alCambiar(); }} />}
    </article>
  );
}

function ModalAporte({ meta, alCerrar, alGuardar }) {
  const { avisar } = usarAvisos();
  const [monto, setMonto] = useState(meta.cuota_sugerida_hoy || '');
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');
  const [enviando, setEnviando] = useState(false);

  const enviar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    try {
      const r = await api.post(`/metas/${meta.id}/aportes`, { monto: monto === '' ? null : Number(monto) });
      avisar(r.estado === 'completada' ? '¡Felicidades, lograste tu meta!' : 'Aporte registrado.');
      alGuardar();
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  return (
    <Modal titulo="Registrar aporte" descripcion={meta.nombre} alCerrar={alCerrar} ancho={440}>
      <form onSubmit={enviar} className="formulario" noValidate>
        {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}
        <CampoMonto etiqueta="¿Cuánto ahorraste?" value={monto} onChange={(e) => setMonto(e.target.value)} error={errores.monto} ayuda={`Te faltan ${moneda(meta.falta)} para lograrla.`} />
        <div className="formulario__acciones">
          <Boton type="button" variante="secundario" onClick={alCerrar}>Cancelar</Boton>
          <Boton type="submit" variante="dorado" cargando={enviando}>Registrar aporte</Boton>
        </div>
      </form>
    </Modal>
  );
}

/** Formulario con calculadora en vivo: muestra cuánto ahorrar antes de guardar. */
function ModalNuevaMeta({ alCerrar, alGuardar }) {
  const { avisar } = usarAvisos();
  const [datos, setDatos] = useState({ nombre: '', descripcion: '', motivacion: '', monto_objetivo: '', monto_inicial: '' });
  const [modo, setModo] = useState('meses');
  const [meses, setMeses] = useState('12');
  const [fechaObjetivo, setFechaObjetivo] = useState('');
  const [simulacion, setSimulacion] = useState(null);
  const [errorSimulacion, setErrorSimulacion] = useState('');
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');
  const [enviando, setEnviando] = useState(false);

  const cambiar = (campo) => (e) => setDatos((d) => ({ ...d, [campo]: e.target.value }));
  const plazo = () => (modo === 'meses' ? { meses: Number(meses) } : { fecha_objetivo: fechaObjetivo });

  // Recalcula la cuota mientras el usuario escribe (con una pequeña pausa).
  useEffect(() => {
    const objetivo = Number(datos.monto_objetivo);
    const plazoListo = modo === 'meses' ? Number(meses) >= 1 : Boolean(fechaObjetivo);
    if (!(objetivo > 0) || !plazoListo) { setSimulacion(null); setErrorSimulacion(''); return undefined; }

    let vigente = true;
    const temporizador = setTimeout(() => {
      api.post('/metas/simulador', { monto_objetivo: objetivo, monto_inicial: Number(datos.monto_inicial) || 0, ...plazo() })
        .then((r) => { if (vigente) { setSimulacion(r); setErrorSimulacion(''); } })
        .catch((e) => { if (vigente) { setSimulacion(null); setErrorSimulacion(Object.values(e.detalles ?? {})[0] ?? e.message); } });
    }, 400);
    return () => { vigente = false; clearTimeout(temporizador); };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [datos.monto_objetivo, datos.monto_inicial, modo, meses, fechaObjetivo]);

  const enviar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    try {
      await api.post('/metas', {
        nombre: datos.nombre,
        descripcion: datos.descripcion,
        motivacion: datos.motivacion,
        monto_objetivo: datos.monto_objetivo === '' ? null : Number(datos.monto_objetivo),
        monto_inicial: datos.monto_inicial === '' ? 0 : Number(datos.monto_inicial),
        ...plazo(),
      });
      avisar('¡Meta creada! Ya puedes empezar a ahorrar.');
      alGuardar();
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  return (
    <Modal titulo="Nueva meta de ahorro" descripcion="Cuéntanos qué quieres lograr y calculamos cuánto ahorrar." alCerrar={alCerrar} ancho={620}>
      <form onSubmit={enviar} className="formulario" noValidate>
        {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}

        <Campo etiqueta="Nombre de la meta" value={datos.nombre} onChange={cambiar('nombre')} error={errores.nombre} placeholder="Ej. Viaje a Cusco" maxLength={100} />
        <Campo tipo="area" etiqueta="Descripción" value={datos.descripcion} onChange={cambiar('descripcion')} error={errores.descripcion} placeholder="¿En qué consiste?" maxLength={500} />
        <Campo tipo="area" etiqueta="¿Por qué es importante para ti?" value={datos.motivacion} onChange={cambiar('motivacion')} error={errores.motivacion} placeholder="Tu motivación te ayudará a no abandonarla." maxLength={500} />

        <div className="formulario__fila">
          <CampoMonto etiqueta="Monto que necesitas" value={datos.monto_objetivo} onChange={cambiar('monto_objetivo')} error={errores.monto_objetivo} />
          <CampoMonto etiqueta="Ya tengo ahorrado" value={datos.monto_inicial} onChange={cambiar('monto_inicial')} error={errores.monto_inicial} ayuda="Opcional" />
        </div>

        <div>
          <span className="etiqueta">Plazo</span>
          <div className="segmentos" role="group" aria-label="Tipo de plazo">
            <button type="button" className={modo === 'meses' ? 'segmentos--activo' : ''} onClick={() => setModo('meses')} aria-pressed={modo === 'meses'}>En cuántos meses</button>
            <button type="button" className={modo === 'fecha' ? 'segmentos--activo' : ''} onClick={() => setModo('fecha')} aria-pressed={modo === 'fecha'}>Hasta una fecha</button>
          </div>
          {modo === 'meses'
            ? <Campo etiqueta="Meses" tipo="number" min="1" max="600" value={meses} onChange={(e) => setMeses(e.target.value)} error={errores.meses} />
            : <Campo etiqueta="Fecha objetivo" tipo="date" min={hoyIso()} value={fechaObjetivo} onChange={(e) => setFechaObjetivo(e.target.value)} error={errores.fecha_objetivo} />}
        </div>

        <div className={`simulacion ${simulacion ? 'simulacion--lista' : ''}`} aria-live="polite">
          {simulacion ? (
            <>
              <span className="etiqueta">Para lograrlo debes ahorrar</span>
              <p className="simulacion__cifra num">{moneda(simulacion.cuota_mensual)} <small>al mes</small></p>
              <p className="texto-suave texto-pequeno num">
                o {moneda(simulacion.cuota_semanal)} por semana · {moneda(simulacion.cuota_diaria)} por día
                {' '}durante {simulacion.meses} {simulacion.meses === 1 ? 'mes' : 'meses'} (hasta el {fechaCorta(simulacion.fecha_objetivo)}).
              </p>
            </>
          ) : (
            <p className="texto-suave texto-pequeno">
              {errorSimulacion || 'Completa el monto y el plazo para ver cuánto debes ahorrar.'}
            </p>
          )}
        </div>

        <div className="formulario__acciones">
          <Boton type="button" variante="secundario" onClick={alCerrar}>Cancelar</Boton>
          <Boton type="submit" variante="dorado" cargando={enviando}>Empezar a ahorrar</Boton>
        </div>
      </form>
    </Modal>
  );
}
