import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Boton } from '../componentes/Boton.jsx';
import { Campo, CampoMonto } from '../componentes/Campo.jsx';
import { Icono } from '../componentes/Icono.jsx';
import { Modal } from '../componentes/Modal.jsx';
import { SelectorMes } from '../componentes/SelectorMes.jsx';
import { BarraProgreso, Esqueleto, EstadoError, EstadoVacio, tonoPorUso } from '../componentes/Visuales.jsx';
import { usarAvisos } from '../contextos/AvisosContexto.jsx';
import { usarMes } from '../contextos/MesContexto.jsx';
import { api } from '../servicios/api.js';
import { aMonto, capitalizar, diasDelMes, fechaCorta, hoyIso, moneda, nombreMes, rellenar } from '../utilidades/formato.js';
import { usarCarga } from '../utilidades/usarCarga.js';

const ETIQUETA_ESTADO = { normal: null, cerca_del_limite: 'Cerca del límite', excedida: 'Límite superado' };

export default function Gastos() {
  const { avisar } = usarAvisos();
  const { anio, mes } = usarMes();
  const [modalSeccion, setModalSeccion] = useState(null); // { seccion? }
  const [exportando, setExportando] = useState(false);
  const { datos: r, cargando, error, recargar } = usarCarga(() => api.get(`/presupuestos/${anio}/${mes}`), [anio, mes]);
  const { datos: catalogo } = usarCarga(() => api.get('/catalogo-secciones'), []);

  const exportarCsv = async () => {
    setExportando(true);
    try {
      await api.descargar(`/presupuestos/${anio}/${mes}/exportar`);
      avisar('Archivo CSV descargado.');
    } catch (e) {
      avisar(e.message, 'error');
    } finally {
      setExportando(false);
    }
  };

  const sinPresupuesto = error?.estado === 404;
  const plan = r?.plan;
  const topeAlcanzado = plan && plan.max_secciones !== null && plan.secciones_usadas >= plan.max_secciones;

  return (
    <>
      <header className="pagina__cabecera">
        <div>
          <p className="etiqueta">{capitalizar(nombreMes(mes))} {anio}</p>
          <h1>Mis gastos</h1>
        </div>
        <SelectorMes />
      </header>

      {cargando && !r && <div className="tarjeta"><Esqueleto alto={20} ancho="40%" /><Esqueleto alto={90} className="esqueleto--espacio" /></div>}
      {error && !sinPresupuesto && <EstadoError error={error} alReintentar={recargar} />}

      {sinPresupuesto && (
        <section className="tarjeta">
          <EstadoVacio
            titulo="Primero define tu presupuesto"
            texto={`Necesitamos tu ingreso y tu límite de gasto de ${nombreMes(mes)} para crear secciones.`}
            accion={<Link to="/" className="boton boton--primario">Ir al panel</Link>}
          />
        </section>
      )}

      {r && (
        <>
          <section className="tarjeta barra-estado">
            <div>
              <span className="etiqueta">Límite del mes</span>
              <strong className="num">{moneda(r.limite_gasto)}</strong>
            </div>
            <div>
              <span className="etiqueta">Sin asignar</span>
              <strong className="num">{moneda(r.limite_sin_asignar)}</strong>
            </div>
            <div>
              <span className="etiqueta">Secciones</span>
              <strong className="num">{plan.secciones_usadas}{plan.max_secciones !== null ? ` de ${plan.max_secciones}` : ''}</strong>
            </div>
            {topeAlcanzado ? (
              <Link to="/planes" className="boton boton--dorado"><Icono nombre="corona" tamano={18} /> Desbloquear más secciones</Link>
            ) : (
              <Boton onClick={() => setModalSeccion({})}><Icono nombre="mas" tamano={18} /> Nueva sección</Boton>
            )}
            {r.secciones.some((s) => s.gastado > 0) && (
              <Boton variante="secundario" onClick={exportarCsv} cargando={exportando}><Icono nombre="descargar" tamano={18} /> Exportar CSV</Boton>
            )}
          </section>

          {topeAlcanzado && (
            <div className="alerta alerta--info">
              <Icono nombre="brillo" />
              Llegaste al máximo de {plan.max_secciones} secciones del plan gratuito. Con el plan mensual o anual puedes crear todas las que necesites.
            </div>
          )}

          {r.secciones.length === 0 ? (
            <section className="tarjeta">
              <EstadoVacio
                titulo="Aún no tienes secciones"
                texto="Una sección agrupa gastos parecidos, por ejemplo «Servicios básicos» con luz, agua e internet."
                accion={<Boton onClick={() => setModalSeccion({})}>Crear mi primera sección</Boton>}
              />
            </section>
          ) : (
            <div className="secciones">
              {r.secciones.map((s) => (
                <SeccionItem key={s.id} seccion={s} anio={anio} mes={mes} alCambiar={recargar} alEditar={() => setModalSeccion({ seccion: s })} />
              ))}
            </div>
          )}

          {modalSeccion && (
            <ModalSeccion
              anio={anio} mes={mes}
              seccion={modalSeccion.seccion}
              catalogo={catalogo ?? []}
              existentes={r.secciones.map((s) => s.nombre)}
              sinAsignar={r.limite_sin_asignar}
              alCerrar={() => setModalSeccion(null)}
              alGuardar={() => { setModalSeccion(null); recargar(); }}
            />
          )}
        </>
      )}
    </>
  );
}

/** Tarjeta de una sección con sus gastos desplegables. */
function SeccionItem({ seccion: s, anio, mes, alCambiar, alEditar }) {
  const { avisar } = usarAvisos();
  const [abierta, setAbierta] = useState(false);
  const [modalGasto, setModalGasto] = useState(null);
  const [confirmarBorrar, setConfirmarBorrar] = useState(false);
  const { datos: gastos, cargando, error, recargar } = usarCarga(
    () => (abierta ? api.get(`/secciones/${s.id}/gastos`) : Promise.resolve(null)),
    [abierta, s.id, s.gastado]
  );
  const etiqueta = ETIQUETA_ESTADO[s.estado];

  const borrarSeccion = async () => {
    try {
      await api.eliminar(`/secciones/${s.id}`);
      avisar('Sección eliminada.');
      alCambiar();
    } catch (e) { avisar(e.message, 'error'); }
  };

  const borrarGasto = async (id) => {
    try {
      await api.eliminar(`/gastos/${id}`);
      avisar('Gasto eliminado.');
      alCambiar();
    } catch (e) { avisar(e.message, 'error'); }
  };

  return (
    <article className={`tarjeta seccion seccion--${s.estado}`}>
      <button className="seccion__cabecera" onClick={() => setAbierta((a) => !a)} aria-expanded={abierta}>
        <div className="seccion__titulo">
          <h3>{s.nombre}</h3>
          {etiqueta && <span className={`chip chip--${s.estado === 'excedida' ? 'peligro' : 'aviso'}`}>{etiqueta}</span>}
        </div>
        <div className="seccion__cifras">
          <strong className="num">{moneda(s.gastado)}</strong>
          <span className="texto-suave texto-pequeno num">de {moneda(s.monto_limite)}</span>
        </div>
        <Icono nombre="abajo" className={`seccion__flecha ${abierta ? 'seccion__flecha--abierta' : ''}`} />
      </button>
      <BarraProgreso porcentaje={s.porcentaje_usado} tono={tonoPorUso(s.porcentaje_usado)} etiqueta={`Uso de ${s.nombre}`} />
      <p className="texto-pequeno texto-suave seccion__pie">
        {s.disponible >= 0
          ? <>Te quedan <strong className="num">{moneda(s.disponible)}</strong> ({Math.round(s.porcentaje_usado)} % usado)</>
          : <>Excedido por <strong className="num texto--peligro">{moneda(-s.disponible)}</strong></>}
      </p>

      {abierta && (
        <div className="seccion__detalle">
          {cargando && !gastos && <Esqueleto alto={44} />}
          {error && <EstadoError error={error} alReintentar={recargar} />}
          {gastos && gastos.length === 0 && <p className="texto-suave texto-pequeno">Todavía no hay gastos en esta sección.</p>}
          {gastos && gastos.length > 0 && (
            <ul className="gastos">
              {gastos.map((g) => (
                <li key={g.id} className="gasto">
                  <div>
                    <strong>{g.descripcion}</strong>
                    <small className="texto-suave">{fechaCorta(g.fecha)}</small>
                  </div>
                  <span className="num gasto__monto">−{moneda(g.monto)}</span>
                  <div className="gasto__acciones">
                    <button onClick={() => setModalGasto({ gasto: g })} aria-label={`Editar ${g.descripcion}`}><Icono nombre="editar" tamano={18} /></button>
                    <button onClick={() => borrarGasto(g.id)} aria-label={`Eliminar ${g.descripcion}`}><Icono nombre="papelera" tamano={18} /></button>
                  </div>
                </li>
              ))}
            </ul>
          )}
          <div className="seccion__acciones">
            <Boton onClick={() => setModalGasto({})}><Icono nombre="mas" tamano={18} /> Agregar gasto</Boton>
            <Boton variante="secundario" onClick={alEditar}><Icono nombre="editar" tamano={16} /> Editar sección</Boton>
            {confirmarBorrar ? (
              <>
                <Boton variante="peligro" onClick={borrarSeccion}>Sí, eliminar</Boton>
                <Boton variante="fantasma" onClick={() => setConfirmarBorrar(false)}>Cancelar</Boton>
              </>
            ) : (
              <Boton variante="fantasma" className="boton--texto-peligro" onClick={() => setConfirmarBorrar(true)}>
                <Icono nombre="papelera" tamano={16} /> Eliminar
              </Boton>
            )}
          </div>
          {confirmarBorrar && <p className="texto-pequeno texto--peligro">Se eliminarán también todos sus gastos.</p>}
        </div>
      )}

      {modalGasto && (
        <ModalGasto
          seccion={s} anio={anio} mes={mes} gasto={modalGasto.gasto}
          alCerrar={() => setModalGasto(null)}
          alGuardar={() => { setModalGasto(null); alCambiar(); }}
        />
      )}
    </article>
  );
}

function ModalSeccion({ anio, mes, seccion, catalogo, existentes, sinAsignar, alCerrar, alGuardar }) {
  const { avisar } = usarAvisos();
  const editando = Boolean(seccion);
  const [nombre, setNombre] = useState(seccion?.nombre ?? '');
  const [catalogoId, setCatalogoId] = useState(null);
  const [limite, setLimite] = useState(seccion?.monto_limite ?? '');
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');
  const [enviando, setEnviando] = useState(false);
  const disponible = editando ? sinAsignar + seccion.monto_limite : sinAsignar;

  const elegir = (item) => {
    const activo = catalogoId === item.id;
    setCatalogoId(activo ? null : item.id);
    setNombre(activo ? '' : item.nombre);
  };

  const enviar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    try {
      const montoLimite = aMonto(limite);
      if (editando) await api.put(`/secciones/${seccion.id}`, { nombre, monto_limite: montoLimite });
      else await api.post(`/presupuestos/${anio}/${mes}/secciones`, { nombre, catalogo_seccion_id: catalogoId ?? undefined, monto_limite: montoLimite });
      avisar(editando ? 'Sección actualizada.' : 'Sección creada.');
      alGuardar();
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  return (
    <Modal titulo={editando ? 'Editar sección' : 'Nueva sección'} descripcion="Una sección agrupa gastos parecidos y tiene su propio límite." alCerrar={alCerrar}>
      <form onSubmit={enviar} className="formulario" noValidate>
        {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}

        {!editando && catalogo.length > 0 && (
          <div>
            <span className="etiqueta">Sugerencias</span>
            <div className="chips" role="group" aria-label="Secciones sugeridas">
              {catalogo.map((c) => {
                const usada = existentes.includes(c.nombre);
                return (
                  <button
                    type="button" key={c.id}
                    className={`chip chip--eleccion ${catalogoId === c.id ? 'chip--activo' : ''}`}
                    onClick={() => elegir(c)} disabled={usada} title={usada ? 'Ya la creaste este mes' : c.descripcion}
                    aria-pressed={catalogoId === c.id}
                  >{c.nombre}</button>
                );
              })}
            </div>
          </div>
        )}

        <Campo
          etiqueta="Nombre de la sección" value={nombre} placeholder="Ej. Servicios básicos"
          onChange={(e) => { setNombre(e.target.value); setCatalogoId(null); }} error={errores.nombre} maxLength={60}
        />
        <CampoMonto etiqueta="Límite de la sección" value={limite} onChange={(e) => setLimite(e.target.value)} error={errores.monto_limite} ayuda={`Puedes asignar hasta ${moneda(disponible)} de tu límite mensual.`} />

        <div className="formulario__acciones">
          <Boton type="button" variante="secundario" onClick={alCerrar}>Cancelar</Boton>
          <Boton type="submit" cargando={enviando}>{editando ? 'Guardar cambios' : 'Crear sección'}</Boton>
        </div>
      </form>
    </Modal>
  );
}

function ModalGasto({ seccion, anio, mes, gasto, alCerrar, alGuardar }) {
  const { avisar } = usarAvisos();
  const editando = Boolean(gasto);
  const primero = `${anio}-${rellenar(mes)}-01`;
  const ultimo = `${anio}-${rellenar(mes)}-${rellenar(diasDelMes(anio, mes))}`;
  const hoy = hoyIso();
  const [descripcion, setDescripcion] = useState(gasto?.descripcion ?? '');
  const [monto, setMonto] = useState(gasto?.monto ?? '');
  const [fecha, setFecha] = useState(gasto?.fecha ?? (hoy >= primero && hoy <= ultimo ? hoy : primero));
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');
  const [enviando, setEnviando] = useState(false);

  const enviar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    const cuerpo = { descripcion, monto: aMonto(monto), fecha };
    try {
      if (editando) {
        await api.put(`/gastos/${gasto.id}`, cuerpo);
        avisar('Gasto actualizado.');
      } else {
        const r = await api.post(`/secciones/${seccion.id}/gastos`, cuerpo);
        avisar('Gasto registrado.');
        r.advertencias.forEach((a) => avisar(a, 'aviso'));
      }
      alGuardar();
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  return (
    <Modal titulo={editando ? 'Editar gasto' : 'Agregar gasto'} descripcion={`Sección: ${seccion.nombre}`} alCerrar={alCerrar}>
      <form onSubmit={enviar} className="formulario" noValidate>
        {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}
        <Campo etiqueta="¿En qué gastaste?" value={descripcion} onChange={(e) => setDescripcion(e.target.value)} error={errores.descripcion} placeholder="Ej. Luz, agua, salida con amigos" maxLength={150} />
        <div className="formulario__fila">
          <CampoMonto etiqueta="Monto" value={monto} onChange={(e) => setMonto(e.target.value)} error={errores.monto} />
          <Campo etiqueta="Fecha" tipo="date" value={fecha} min={primero} max={ultimo} onChange={(e) => setFecha(e.target.value)} error={errores.fecha} />
        </div>
        <div className="formulario__acciones">
          <Boton type="button" variante="secundario" onClick={alCerrar}>Cancelar</Boton>
          <Boton type="submit" cargando={enviando}>{editando ? 'Guardar cambios' : 'Registrar gasto'}</Boton>
        </div>
      </form>
    </Modal>
  );
}
