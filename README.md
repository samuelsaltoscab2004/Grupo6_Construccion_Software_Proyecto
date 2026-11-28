# Grupo6_Construccion_Software_Proyecto

**Integrantes:** DANIEL ALEXANDER ACOSTA VELEZ, LEONEL JALMAR ALVAREZ CORDOVA, STEVEN ANIBAL COLLAGUAZO TOALA, KENIA JULEXI DE SANTIS CEREZO, MIGUEL MOISES MOREIRA MORAN, SAMUEL ELIEZER SALTOS CABRERA

---

# Cuentas Claras

Aplicación web para **controlar los gastos del mes, respetar un límite de gasto y ahorrar a largo plazo**.

| Capa | Tecnología |
|------|-----------|
| Backend (API REST) | **PHP puro** (sin framework), PDO, JWT, PHPUnit |
| Frontend | **React** + Vite |
| Base de datos | **MySQL 8.4** (en Docker) |

## Estructura del repositorio

```
.
├── codigo/
│   ├── base-de-datos/            # Scripts .sql (esquema, datos iniciales y migraciones)
│   │   ├── 01_esquema_y_datos.sql
│   │   └── 02_migracion_tema.sql
│   └── aplicacion/
│       ├── backend/              # API en PHP puro (+ pruebas PHPUnit)
│       └── frontend/             # Aplicación React
└── documentacion/                # (se agregará en un commit posterior)
```

## Ramas

| Rama | Para qué sirve |
|------|----------------|
| `main` | Versión estable y entregable. No se sube código directamente |
| `develop` | Integración del equipo. **Cada desarrollador crea su rama desde aquí** |
| `test` | Ambiente de pruebas: aquí se verifica el código antes de pasarlo a `main` |

Para trabajar en algo nuevo:

```bash
git switch develop
git pull
git switch -c feature/tu-nombre-tarea     # ej. feature/ana-reporte-mensual
# ... programar y probar ...
git add .
git commit -m "feat: descripción corta"
git push -u origin feature/tu-nombre-tarea
# En GitHub: abrir un Pull Request hacia develop
```

Convención de commits: `feat:` (nuevo), `fix:` (corrección), `refactor:`, `test:`, `docs:`, `chore:`.

---

## Requisitos para instalar y correr en local

| Programa | Versión | Para qué | Cómo comprobar |
|----------|---------|----------|----------------|
| **Git** | cualquiera reciente | Clonar el repositorio | `git --version` |
| **Docker Desktop** | cualquiera reciente | Base de datos MySQL | `docker --version` |
| **PHP** | **8.2 o superior** (probado con 8.3) | Backend | `php -v` |
| **Composer** | 2.x | Dependencias de PHP | `composer --version` |
| **Node.js** | **20 o superior** (probado con 22) + npm | Frontend | `node -v` y `npm -v` |

**Extensiones de PHP necesarias:** `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`.
Se activan en `php.ini` quitando el `;` de la línea `extension=...`. Comprobar con `php -m`.

<details>
<summary><b>Instalar PHP y Composer en Windows</b></summary>

```powershell
winget install --id PHP.PHP.8.3 -e --source winget
```
Descargar `composer.phar` desde https://getcomposer.org/download/ y crear un archivo `composer.bat` junto a él con:
```bat
@php "%~dp0composer.phar" %*
```
Agregar esa carpeta al `PATH` y **abrir una terminal nueva**. Luego copiar `php.ini-development` como `php.ini` (en la carpeta de PHP) y activar las extensiones de arriba.
</details>

---

## Credenciales de la base de datos

La base se crea en un contenedor Docker con estos datos (son **solo para desarrollo local**):

| Dato | Valor |
|------|-------|
| Nombre del contenedor | `mysql-db` |
| Imagen | `mysql:8.4` |
| Host | `127.0.0.1` (o `localhost`) |
| **Puerto** | **`3307`** (el 3306 del contenedor se publica en el 3307 de tu PC) |
| **Base de datos** | **`mibd`** |
| **Usuario** | **`root`** |
| **Contraseña** | **`TuClave123`** |

Cadena de conexión equivalente: `mysql://root:TuClave123@127.0.0.1:3307/mibd`

Estos mismos valores vienen ya escritos en `codigo/aplicacion/backend/.env.example`.

> ⚠️ En un servidor real **no** se usan estos datos: se crea un usuario propio con una contraseña fuerte.

---

## Instalación y ejecución paso a paso

Se necesitan **3 terminales abiertas a la vez**: base de datos (una sola vez), backend y frontend.

### Paso 1 · Clonar el repositorio

```bash
git clone https://github.com/samuelsaltoscab2004/Grupo6_Construccion_Software_Proyecto.git
cd Grupo6_Construccion_Software_Proyecto
git switch develop
```

### Paso 2 · Levantar la base de datos

**2.1** Crear el contenedor (solo la primera vez):

```bash
docker run -d --name mysql-db -e MYSQL_ROOT_PASSWORD=TuClave123 -e MYSQL_DATABASE=mibd -p 3307:3306 -v mysql_data:/var/lib/mysql mysql:8.4
```

Si ya lo habías creado antes, solo enciéndelo: `docker start mysql-db`. Espera unos 20 segundos a que MySQL termine de iniciar.

**2.2** Cargar las tablas y los datos iniciales (desde la raíz del repositorio):

```bash
docker cp codigo/base-de-datos/01_esquema_y_datos.sql mysql-db:/tmp/esquema.sql
docker exec mysql-db sh -c "mysql -uroot -pTuClave123 --default-character-set=utf8mb4 < /tmp/esquema.sql"
```

**2.3** Comprobar que quedó bien (deben salir **9 tablas** y **3 planes**):

```bash
docker exec mysql-db mysql -uroot -pTuClave123 -e "USE mibd; SHOW TABLES; SELECT codigo, precio FROM planes;"
```

> El script `01_esquema_y_datos.sql` **borra y recrea** las tablas. Úsalo para empezar de cero. Si ya tienes datos y una base creada con una versión anterior, ejecuta solo la migración correspondiente (`02_migracion_tema.sql`).

### Paso 3 · Backend (API en PHP)

```bash
cd codigo/aplicacion/backend
composer install
```

Crear el archivo de configuración a partir del ejemplo:

```bash
# Windows (PowerShell)
Copy-Item .env.example .env

# Linux / macOS
cp .env.example .env
```

Arrancar la API:

```bash
php -S localhost:8000 -t public
```

Comprobar: abrir http://localhost:8000/api/salud → debe responder `{"datos":{"estado":"ok"}}`.

| URL | Qué es |
|-----|--------|
| http://localhost:8000/api/salud | Comprobación de la API |
| http://localhost:8000/docs/ | **Swagger**: probar todos los endpoints |

Para probar los endpoints protegidos en Swagger: usar `POST /autenticacion/registro`, copiar el `token`, pulsar **Authorize** (candado) y pegarlo.
También se puede importar `http://localhost:8000/docs/openapi.yaml` en **Postman** (*Import → Link*).

### Paso 4 · Frontend (React)

En **otra terminal**:

```bash
cd codigo/aplicacion/frontend
npm install
npm run dev
```

Abrir http://localhost:5173 → pantalla de ingreso. Pulsar **Regístrate gratis** para crear una cuenta.

> Por defecto el frontend llama a `http://localhost:8000/api`. Si la API está en otra dirección, copiar `.env.example` como `.env` y cambiar `VITE_API_URL`.

### Paso 5 · Ejecutar las pruebas del backend

```bash
cd codigo/aplicacion/backend
php vendor/bin/phpunit --testdox        # Windows: php vendor\bin\phpunit --testdox
```

Resultado esperado: `OK (71 tests, 200 assertions)`.

### Paso 6 · Compilar el frontend para producción (opcional)

```bash
cd codigo/aplicacion/frontend
npm run build        # genera la carpeta dist/
```

---

## Variables de configuración

**Backend** — archivo `codigo/aplicacion/backend/.env` (no se sube a Git):

| Variable | Valor para desarrollo | Descripción |
|----------|----------------------|-------------|
| `BD_HOST` | `127.0.0.1` | Servidor MySQL |
| `BD_PUERTO` | `3307` | Puerto publicado por Docker |
| `BD_NOMBRE` | `mibd` | Nombre de la base |
| `BD_USUARIO` | `root` | Usuario |
| `BD_CLAVE` | `TuClave123` | Contraseña |
| `JWT_SECRETO` | (el del ejemplo) | Firma de los tokens. En producción usar una cadena larga y aleatoria |
| `JWT_DURACION` | `7200` | Vigencia del token en segundos (2 horas) |
| `CORS_ORIGEN` | `*` | Origen permitido. En producción, solo el dominio del frontend |
| `ZONA_HORARIA` | `America/Lima` | Zona horaria de las fechas |

**Frontend** — variable `VITE_API_URL` (opcional): dirección de la API. Por defecto `http://localhost:8000/api`.

---

## Problemas frecuentes

| Problema | Solución |
|----------|----------|
| `php` o `composer` "no se reconoce" | Abrir una **terminal nueva** después de instalar, o agregar la carpeta al `PATH` |
| La API responde `BASE_DATOS_NO_DISPONIBLE` (503) | El contenedor está apagado: `docker start mysql-db` y esperar unos segundos |
| `composer install` falla con *"unable to get local issuer certificate"* | Configurar `curl.cainfo` y `openssl.cafile` en `php.ini` con un archivo `cacert.pem` |
| `composer install` falla con *"Acceso denegado"* al renombrar en `vendor/` | Pasa en carpetas como Escritorio por el antivirus. Clonar el repositorio en una ruta como `C:\proyectos\` |
| El puerto 3307, 8000 o 5173 está ocupado | Cerrar el programa que lo usa o cambiar el puerto del comando |
| El frontend muestra "No pudimos conectar con el servidor" | Verificar que la API está corriendo en el puerto 8000 |
| Las pruebas muestran `Could not find vendor/autoload.php` | Ejecutar `composer install` dentro de `codigo/aplicacion/backend` |

---

## Funcionalidades

- Registro e inicio de sesión (JWT).
- **Presupuesto mensual:** ingreso total y el máximo que se quiere gastar.
- **Secciones de gasto** (del catálogo o con nombre propio) con su propio límite. Plan gratuito: hasta 5 por mes.
- **Gastos** dentro de cada sección, con advertencias al superar los límites.
- **Dinero acumulado** mes a mes (lo que sobra, menos lo aportado a metas).
- **Metas de ahorro a largo plazo** (máximo 3 activas) con calculadora de cuota y aportes.
- **Planes** gratuito, mensual y anual (pago simulado).
- **12 paletas de color** en modo claro, oscuro o automático.
- Diseño **responsive** (celular, tablet y escritorio).
