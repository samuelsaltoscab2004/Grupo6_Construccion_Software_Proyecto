import { Link } from 'react-router-dom';
import { Icono } from '../componentes/Icono.jsx';
import { Esqueleto, EstadoError, EstadoVacio, GraficoAcumulado } from '../componentes/Visuales.jsx';
import { api } from '../servicios/api.js';
import { capitalizar, moneda, nombreMes } from '../utilidades/formato.js';
import { usarCarga } from '../utilidades/usarCarga.js';

function Indicador({ etiqueta, valor, nota, tono }) {
  return (
    <div className="indicador">
      <span className="etiqueta">{etiqueta}</span>
      <strong className={`indicador__valor num ${tono ? `texto--${tono}` : ''}`}>{valor}</strong>
      {nota && <small className="texto-suave">{nota}</small>}
    </div>
  );
}

/** Dinero acumulado: lo que sobra cada mes, menos lo que se aparta a metas de ahorro. */
export default function Acumulado() {
  const { datos: r, cargando, error, recargar } = usarCarga(() => api.get('/acumulado'), []);
  const filas = r ? [...r.meses].reverse() : []; // el más reciente primero

  return (
    <>
      <header className="pagina__cabecera">
        <div>
          <p className="etiqueta">Balance histórico</p>
          <h1>Dinero acumulado</h1>
        </div>
      </header>

      {cargando && !r && <div className="tarjeta"><Esqueleto alto={24} ancho="30%" /><Esqueleto alto={56} ancho="45%" className="esqueleto--espacio" /><Esqueleto alto={180} /></div>}
      {error && <EstadoError error={error} alReintentar={recargar} />}

      {r && r.meses.length === 0 && (
        <section className="tarjeta">
          <EstadoVacio
            titulo="Aún no hay meses para acumular"
            texto="Define el ingreso de un mes en tu panel. Lo que no gastes cada mes se irá sumando aquí."
            accion={<Link to="/" className="boton boton--primario">Ir al panel</Link>}
          />
        </section>
      )}

      {r && r.meses.length > 0 && (
        <>
          <section className="tarjeta resumen" aria-label="Resumen del acumulado">
            <div className="resumen__principal">
              <span className="etiqueta">Acumulado a la fecha</span>
              <p className={`resumen__cifra num ${r.acumulado_total < 0 ? 'texto--peligro' : ''}`}>{moneda(r.acumulado_total)}</p>
              <p className="texto-suave texto-pequeno">
                Es la suma de lo que te sobró cada mes (ingreso menos gastos), descontando lo que aportaste a tus metas de ahorro.
              </p>
            </div>
            <div className="resumen__indicadores">
              <Indicador etiqueta="Ingresos totales" valor={moneda(r.total_ingresos)} />
              <Indicador etiqueta="Gastos totales" valor={moneda(r.total_gastos)} />
              <Indicador etiqueta="Aportado a metas" valor={moneda(r.total_aportado_a_metas)} nota="Se descuenta del acumulado" />
              <Indicador etiqueta="Sobra al mes" valor={moneda(r.promedio_sobrante_mensual)} tono="exito" nota={`Promedio de ${r.meses_con_presupuesto} ${r.meses_con_presupuesto === 1 ? 'mes' : 'meses'}`} />
            </div>
          </section>

          <section className="tarjeta">
            <h3>Evolución</h3>
            <GraficoAcumulado meses={r.meses} />
          </section>

          <section className="tarjeta">
            <h3>Mes a mes</h3>
            <div className="tabla__envoltorio">
              <table className="tabla">
                <thead>
                  <tr>
                    <th scope="col">Mes</th>
                    <th scope="col">Ingreso</th>
                    <th scope="col">Gastado</th>
                    <th scope="col">A metas</th>
                    <th scope="col">Sobrante</th>
                    <th scope="col">Acumulado</th>
                  </tr>
                </thead>
                <tbody>
                  {filas.map((m) => (
                    <tr key={`${m.anio}-${m.mes}`}>
                      <th scope="row" data-etiqueta="Mes">{capitalizar(nombreMes(m.mes))} {m.anio}</th>
                      <td className="num" data-etiqueta="Ingreso">{moneda(m.ingreso_total)}</td>
                      <td className="num" data-etiqueta="Gastado">−{moneda(m.total_gastado)}</td>
                      <td className="num" data-etiqueta="A metas">{m.total_aportado > 0 ? `−${moneda(m.total_aportado)}` : moneda(0)}</td>
                      <td className={`num tabla__fuerte ${m.sobrante < 0 ? 'texto--peligro' : 'texto--exito'}`} data-etiqueta="Sobrante">
                        {m.sobrante >= 0 ? '+' : '−'}{moneda(Math.abs(m.sobrante))}
                      </td>
                      <td className="num tabla__fuerte" data-etiqueta="Acumulado">{moneda(m.acumulado)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <p className="texto-suave texto-pequeno nota">
              <Icono nombre="calendario" tamano={14} /> Solo cuentan los meses hasta hoy. Las metas canceladas no descuentan del acumulado.
            </p>
          </section>
        </>
      )}
    </>
  );
}
