import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Boton } from '../componentes/Boton.jsx';
import { CampoMonto } from '../componentes/Campo.jsx';
import { Icono } from '../componentes/Icono.jsx';
import { Modal } from '../componentes/Modal.jsx';
import { SelectorMes } from '../componentes/SelectorMes.jsx';
import { BarraProgreso, Dona, Esqueleto, EstadoError, EstadoVacio, tonoPorUso } from '../componentes/Visuales.jsx';
import { usarAutenticacion } from '../contextos/AutenticacionContexto.jsx';
import { usarAvisos } from '../contextos/AvisosContexto.jsx';
import { usarMes } from '../contextos/MesContexto.jsx';
import { api } from '../servicios/api.js';
import { capitalizar, moneda, nombreMes, saludo } from '../utilidades/formato.js';
import { usarCarga } from '../utilidades/usarCarga.js';

/** Formulario para definir el ingreso total y el límite de gasto del mes. */
export function FormularioPresupuesto({ anio, mes, inicial, alGuardar, alCancelar }) {
  const { avisar } = usarAvisos();
  const [ingreso, setIngreso] = useState(inicial?.ingreso_total ?? '');
  const [limite, setLimite] = useState(inicial?.limite_gasto ?? '');
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');
  const [enviando, setEnviando] = useState(false);

  const enviar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    try {
      await api.put(`/presupuestos/${anio}/${mes}`, {
        ingreso_total: ingreso === '' ? null : Number(ingreso),
        limite_gasto: limite === '' ? null : Number(limite),
      });
      avisar('Presupuesto guardado.');
      alGuardar();
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  return (
    <form onSubmit={enviar} className="formulario" noValidate>
      {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}
      <CampoMonto etiqueta="Ingreso total del mes" value={ingreso} onChange={(e) => setIngreso(e.target.value)} error={errores.ingreso_total} ayuda="Todo lo que recibes este mes." />
      <CampoMonto etiqueta="Máximo que quiero gastar" value={limite} onChange={(e) => setLimite(e.target.value)} error={errores.limite_gasto} ayuda="Lo que no gastes será tu ahorro del mes." />
      <div className="formulario__acciones">
        {alCancelar && <Boton type="button" variante="secundario" onClick={alCancelar}>Cancelar</Boton>}
        <Boton type="submit" cargando={enviando}>Guardar presupuesto</Boton>
      </div>
    </form>
  );
}

function Indicador({ etiqueta, valor, tono, nota }) {
  return (
    <div className="indicador">
      <span className="etiqueta">{etiqueta}</span>
      <strong className={`indicador__valor num ${tono ? `texto--${tono}` : ''}`}>{valor}</strong>
      {nota && <small className="texto-suave">{nota}</small>}
    </div>
  );
}

export default function Panel() {
  const { usuario } = usarAutenticacion();
  const { anio, mes } = usarMes();
  const [editando, setEditando] = useState(false);
  const { datos: r, cargando, error, recargar } = usarCarga(() => api.get(`/presupuestos/${anio}/${mes}`), [anio, mes]);

  const { datos: acumulado } = usarCarga(() => api.get('/acumulado'), [anio, mes]);

  const sinPresupuesto = error?.estado === 404;
  const nombrePila = usuario.nombre.split(' ')[0];

  return (
    <>
      <header className="pagina__cabecera">
        <div>
          <p className="etiqueta">{capitalizar(nombreMes(mes))} {anio}</p>
          <h1>{saludo()}, {nombrePila}</h1>
        </div>
        <SelectorMes />
      </header>

      {cargando && !r && <PanelEsqueleto />}
      {error && !sinPresupuesto && <EstadoError error={error} alReintentar={recargar} />}

      {sinPresupuesto && (
        <section className="tarjeta bienvenida">
          <div>
            <h2>Define tu presupuesto de {nombreMes(mes)}</h2>
            <p className="texto-suave">Cuéntanos cuánto ingresas y cuánto quieres gastar como máximo. Con eso te avisaremos cuánto te queda disponible.</p>
          </div>
          <FormularioPresupuesto anio={anio} mes={mes} alGuardar={recargar} />
        </section>
      )}

      {r && (
        <>
          <section className="tarjeta resumen" aria-label="Resumen del mes">
            <div className="resumen__principal">
              <span className="etiqueta">Disponible para gastar</span>
              <p className={`resumen__cifra num ${r.disponible_para_gastar < 0 ? 'texto--peligro' : ''}`}>{moneda(r.disponible_para_gastar)}</p>
              <BarraProgreso porcentaje={r.porcentaje_limite_usado} tono={tonoPorUso(r.porcentaje_limite_usado)} etiqueta="Límite de gasto usado" />
              <p className="texto-suave texto-pequeno">
                Has usado el <strong className="num">{r.porcentaje_limite_usado}%</strong> de tu límite de <span className="num">{moneda(r.limite_gasto)}</span>.
              </p>
              <Boton variante="secundario" onClick={() => setEditando(true)}><Icono nombre="editar" tamano={16} /> Editar presupuesto</Boton>
            </div>
            <div className="resumen__indicadores">
              <Indicador etiqueta="Ingreso del mes" valor={moneda(r.ingreso_total)} />
              <Indicador etiqueta="Gastado" valor={moneda(r.total_gastado)} />
              <Indicador etiqueta="Ahorro previsto" valor={moneda(r.ahorro_estimado)} tono="exito" nota="Ingreso menos tu límite" />
              <Indicador etiqueta="Saldo del ingreso" valor={moneda(r.saldo_del_ingreso)} tono={r.saldo_del_ingreso < 0 ? 'peligro' : undefined} />
            </div>
          </section>

          <Alertas resumen={r} />

          {acumulado && acumulado.meses.length > 0 && (
            <Link to="/acumulado" className="tarjeta acumulado-resumen">
              <span className="acumulado-resumen__icono" aria-hidden="true"><Icono nombre="grafico" /></span>
              <div className="acumulado-resumen__texto">
                <span className="etiqueta">Dinero acumulado</span>
                <strong className={`num ${acumulado.acumulado_total < 0 ? 'texto--peligro' : ''}`}>{moneda(acumulado.acumulado_total)}</strong>
              </div>
              <span className="enlace-flecha">Ver detalle <Icono nombre="derecha" tamano={16} /></span>
            </Link>
          )}

          <div className="cuadricula-2">
            <section className="tarjeta">
              <h3>Gasto por sección</h3>
              {r.secciones.some((s) => s.gastado > 0) ? (
                <Dona
                  datos={r.secciones.filter((s) => s.gastado > 0).map((s) => ({ nombre: s.nombre, valor: s.gastado }))}
                  centroTitulo="Gastado"
                  centroValor={moneda(r.total_gastado)}
                />
              ) : (
                <EstadoVacio titulo="Aún no registras gastos" texto="Cuando agregues gastos verás aquí cómo se reparte tu dinero." />
              )}
            </section>

            <section className="tarjeta">
              <div className="tarjeta__cabecera">
                <h3>Mis secciones</h3>
                <Link to="/gastos" className="enlace-flecha">Gestionar <Icono nombre="derecha" tamano={16} /></Link>
              </div>
              {r.secciones.length === 0 ? (
                <EstadoVacio
                  titulo="Crea tu primera sección"
                  texto="Agrupa tus gastos en secciones como Comida, Estudio o Servicios básicos."
                  accion={<Link to="/gastos" className="boton boton--primario">Crear sección</Link>}
                />
              ) : (
                <ul className="lista-secciones">
                  {r.secciones.map((s) => (
                    <li key={s.id}>
                      <div className="lista-secciones__fila">
                        <span>{s.nombre}</span>
                        <span className="num texto-suave texto-pequeno">{moneda(s.gastado)} de {moneda(s.monto_limite)}</span>
                      </div>
                      <BarraProgreso porcentaje={s.porcentaje_usado} tono={tonoPorUso(s.porcentaje_usado)} etiqueta={`Uso de ${s.nombre}`} />
                    </li>
                  ))}
                </ul>
              )}
              {r.limite_sin_asignar > 0 && r.secciones.length > 0 && (
                <p className="texto-suave texto-pequeno nota">
                  Te quedan <strong className="num">{moneda(r.limite_sin_asignar)}</strong> de tu límite sin asignar a ninguna sección.
                </p>
              )}
            </section>
          </div>

          {editando && (
            <Modal titulo="Editar presupuesto" descripcion={`${capitalizar(nombreMes(mes))} ${anio}`} alCerrar={() => setEditando(false)}>
              <FormularioPresupuesto
                anio={anio} mes={mes} inicial={r}
                alGuardar={() => { setEditando(false); recargar(); }}
                alCancelar={() => setEditando(false)}
              />
            </Modal>
          )}
        </>
      )}
    </>
  );
}

function Alertas({ resumen: r }) {
  const alertas = [];
  if (r.supero_limite) alertas.push({ tono: 'peligro', texto: 'Superaste tu límite de gasto de este mes.' });
  if (r.saldo_del_ingreso < 0) alertas.push({ tono: 'peligro', texto: 'Estás gastando más de lo que ingresaste este mes.' });
  r.secciones.filter((s) => s.estado === 'excedida').forEach((s) => alertas.push({ tono: 'peligro', texto: `Te pasaste del límite de "${s.nombre}".` }));
  r.secciones.filter((s) => s.estado === 'cerca_del_limite').forEach((s) => alertas.push({ tono: 'aviso', texto: `Llevas el ${Math.round(s.porcentaje_usado)} % de tu presupuesto de "${s.nombre}".` }));
  if (alertas.length === 0) return null;
  return (
    <div className="alertas" aria-label="Avisos">
      {alertas.map((a) => (
        <div key={a.texto} className={`alerta alerta--${a.tono}`}><Icono nombre="alerta" />{a.texto}</div>
      ))}
    </div>
  );
}

function PanelEsqueleto() {
  return (
    <div aria-busy="true" aria-label="Cargando">
      <div className="tarjeta"><Esqueleto alto={20} ancho="30%" /><Esqueleto alto={48} ancho="45%" className="esqueleto--espacio" /><Esqueleto alto={8} /></div>
      <div className="cuadricula-2">
        <div className="tarjeta"><Esqueleto alto={180} /></div>
        <div className="tarjeta"><Esqueleto alto={180} /></div>
      </div>
    </div>
  );
}
