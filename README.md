# BuildCost ERP

Backend de un **ERP para el control de costos en proyectos de construcción**, desarrollado con **Laravel 13** y **PostgreSQL**.

El sistema organiza cada obra como un **proyecto** con su **presupuesto dividido en partidas** (*budget items*). El presupuesto total del proyecto se calcula como la suma de los montos asignados a sus partidas.

Proyecto de la materia *Desarrollo Backend con Frameworks Modernos 2026*.

> **Estado:** en desarrollo. Ya están listos el modelo de datos, las migraciones y el formato de respuesta de la API. Los endpoints todavía no están expuestos (ver [Estado del proyecto](#estado-del-proyecto)).

---

## Tabla de contenido

- [Características](#características)
- [Tecnologías](#tecnologías)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Configuración de la base de datos](#configuración-de-la-base-de-datos)
- [Ejecutar el proyecto](#ejecutar-el-proyecto)
- [Modelo de datos](#modelo-de-datos)
- [Reglas de negocio](#reglas-de-negocio)
- [Formato de respuesta de la API](#formato-de-respuesta-de-la-api)
- [Uso](#uso)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Pruebas](#pruebas)
- [Estado del proyecto](#estado-del-proyecto)
- [Comandos útiles](#comandos-útiles)
- [Autor](#autor)

---

## Características

- Gestión de **proyectos de obra**: código único, nombre, descripción, fechas de inicio y fin, estado y presupuesto total.
- **Partidas presupuestales** por proyecto, con código único dentro de cada proyecto y monto asignado.
- **Recálculo automático del presupuesto total** del proyecto al agregar una partida, dentro de una **transacción** de base de datos.
- Respuestas JSON con **API Resources** que incluyen montos numéricos y **montos formateados** (`1,250,000.00`).
- Errores de las rutas `/api/*` devueltos siempre en **JSON**.
- Autenticación preparada con **Laravel Sanctum** (tokens y sesión *stateful* para SPA).
- Frontend base con **Vite** y **Tailwind CSS 4**.

## Tecnologías

| Componente      | Versión         |
|-----------------|-----------------|
| PHP             | 8.3 o superior  |
| Laravel         | 13.x            |
| Laravel Sanctum | 4.x             |
| PostgreSQL      | 14 o superior   |
| Node.js         | 20.19+ o 22+    |
| Vite            | 8.x             |
| Tailwind CSS    | 4.x             |
| PHPUnit         | 12.x            |

## Requisitos

- **PHP 8.3+** con las extensiones `pdo`, `pdo_pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype` y `fileinfo`.
- **Composer 2.x**
- **PostgreSQL 14+**
- **Node.js** y **npm** (solo para compilar los recursos del frontend)
- **Git**

Comprueba las versiones:

```bash
php -v
composer -V
psql --version
node -v
```

## Instalación

1. **Clona el repositorio**

   ```bash
   git clone https://github.com/KevinLlamas0203/BuildCost-Erp.git
   cd BuildCost-Erp
   ```

2. **Instala las dependencias de PHP**

   ```bash
   composer install
   ```

3. **Instala las dependencias de JavaScript**

   ```bash
   npm install
   ```

4. **Crea el archivo de entorno**

   ```bash
   # Linux / macOS / Git Bash
   cp .env.example .env

   # Windows (PowerShell)
   copy .env.example .env
   ```

5. **Genera la clave de la aplicación**

   ```bash
   php artisan key:generate
   ```

6. **Configura la base de datos** (ver la siguiente sección).

7. **Ejecuta las migraciones**

   ```bash
   php artisan migrate
   ```

   Esto crea las tablas `projects`, `budget_items`, `users`, `personal_access_tokens`, `cache`, `jobs` y `sessions`.

8. **(Opcional) Carga datos de prueba**

   ```bash
   php artisan db:seed
   ```

   Crea el usuario `test@example.com` con la contraseña `password`.

## Configuración de la base de datos

Edita el archivo `.env` y cambia la conexión a PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=buildcost_erp
DB_USERNAME=postgres
DB_PASSWORD=tu_contraseña
```

Después crea la base de datos:

```bash
psql -U postgres -c "CREATE DATABASE buildcost_erp;"
```

## Ejecutar el proyecto

Inicia el servidor de Laravel:

```bash
php artisan serve
```

Para trabajar con los estilos y scripts del frontend, en **otra terminal** ejecuta:

```bash
npm run dev      # modo desarrollo con recarga en caliente
# o
npm run build    # compilación para producción
```

- Aplicación: **http://127.0.0.1:8000**
- Verificación de salud: **http://127.0.0.1:8000/up** (devuelve `200`)
- Base de la API: **http://127.0.0.1:8000/api**

---

## Modelo de datos

```
projects 1 ──── * budget_items
```

### Tabla `projects`

| Columna        | Tipo           | Detalles                                |
|----------------|----------------|-----------------------------------------|
| `id`           | bigint         | Llave primaria                          |
| `code`         | varchar(32)    | **Único**. Clave del proyecto           |
| `name`         | varchar(128)   | Nombre de la obra                       |
| `description`  | text           | Opcional                                |
| `start_date`   | date           | Opcional                                |
| `end_date`     | date           | Opcional                                |
| `status`       | varchar(20)    | Por defecto `PLANNING`                  |
| `total_budget` | decimal(12,2)  | Por defecto `0.00`. Suma de las partidas |
| `created_at`   | timestamp      |                                         |
| `updated_at`   | timestamp      |                                         |

### Tabla `budget_items`

| Columna            | Tipo          | Detalles                                         |
|--------------------|---------------|--------------------------------------------------|
| `id`               | bigint        | Llave primaria                                   |
| `project_id`       | bigint        | FK a `projects.id`, **se elimina en cascada**    |
| `code`             | varchar(32)   | Clave de la partida                              |
| `name`             | varchar(128)  | Nombre de la partida                             |
| `allocated_amount` | decimal(12,2) | Monto asignado                                   |
| `created_at`       | timestamp     |                                                  |
| `updated_at`       | timestamp     |                                                  |

Restricción única en `(project_id, code)`: dos partidas del mismo proyecto no pueden tener el mismo código, pero proyectos distintos sí pueden repetirlo.

## Reglas de negocio

1. Cada proyecto tiene un **código único** en todo el sistema.
2. Un proyecto nace con estado **`PLANNING`** y presupuesto **`0.00`**.
3. Al agregar una partida, el sistema:
   1. crea la partida dentro del proyecto,
   2. recalcula `total_budget` como la **suma de `allocated_amount`** de todas sus partidas,
   3. y hace ambas operaciones en una **transacción**: si una falla, no se guarda ninguna.
4. Si se elimina un proyecto, sus partidas se eliminan automáticamente.

## Formato de respuesta de la API

Las respuestas usan `ProjectResource` y `BudgetItemResource`. Un proyecto con sus partidas se ve así:

```json
{
  "data": {
    "id": 1,
    "code": "OBR-2026-001",
    "name": "Edificio Torre Norte",
    "description": "Construcción de edificio de 8 niveles",
    "start_date": "2026-01-15",
    "end_date": "2026-12-20",
    "status": "PLANNING",
    "total_budget": 1250000.0,
    "total_budget_formatted": "1,250,000.00",
    "budget_items": [
      {
        "id": 1,
        "code": "CIM-01",
        "name": "Cimentación",
        "allocated_amount": 450000.0,
        "allocated_amount_formatted": "450,000.00",
        "expreses_count": 0,
        "created_at": "2026-11-30T18:00:00.000000Z",
        "updated_at": "2026-11-30T18:00:00.000000Z"
      }
    ],
    "created_at": "2026-11-30T18:00:00.000000Z",
    "updated_at": "2026-11-30T18:00:00.000000Z"
  }
}
```

- Las fechas del proyecto se devuelven como `YYYY-MM-DD`.
- Los montos vienen como número (`total_budget`) y como texto formateado con separador de miles y dos decimales (`total_budget_formatted`).
- `budget_items` solo aparece cuando las partidas se cargan junto con el proyecto.

### Operaciones del controlador

`app/Http/Controllers/Api/ProjectBudgetController.php` contiene la lógica principal:

| Método  | Qué hace                                                                                   | Respuesta |
|---------|--------------------------------------------------------------------------------------------|-----------|
| `show`  | Devuelve un proyecto con sus partidas y el número de gastos de cada partida                | `200`     |
| `store` | Agrega una partida al proyecto y recalcula su presupuesto total dentro de una transacción  | `201`     |

## Uso

Mientras se registran las rutas de la API, puedes trabajar con los datos desde la consola interactiva de Laravel:

```bash
php artisan tinker
```

Crear un proyecto:

```php
use App\Models\Project;

$project = Project::create([
    'code'        => 'OBR-2026-001',
    'name'        => 'Edificio Torre Norte',
    'description' => 'Construcción de edificio de 8 niveles',
    'start_date'  => '2026-01-15',
    'end_date'    => '2026-12-20',
]);
```

Consultar proyectos:

```php
Project::all();
Project::where('status', 'PLANNING')->get();
Project::where('code', 'OBR-2026-001')->first();
```

Ver un proyecto con el formato JSON de la API:

```php
(new App\Http\Resources\ProjectResource($project))->resolve();
```

## Estructura del proyecto

```
buildcost-erp/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   └── ProjectBudgetController.php   # Proyectos y partidas
│   │   ├── Requests/
│   │   │   └── StoreBudgetItemRequest.php    # Validación de partidas
│   │   └── Resources/
│   │       ├── ProjectResource.php           # JSON de un proyecto
│   │       └── BudgetItemResource.php        # JSON de una partida
│   └── Models/
│       ├── Project.php                       # Relación budgetItems()
│       ├── BudgetItem.php
│       └── User.php
├── bootstrap/app.php                         # API stateful y errores JSON
├── database/
│   └── migrations/                           # projects, budget_items, tokens...
├── resources/                                # CSS (Tailwind) y JS (Vite)
├── routes/
│   ├── api.php
│   └── web.php
└── tests/
    └── Feature/Api/ProjectBudgetResourceTest.php
```

## Pruebas

Las pruebas usan SQLite en memoria (configurado en `phpunit.xml`).

```bash
php artisan test
```

Actualmente la suite contiene pruebas básicas de arranque de la aplicación. Las pruebas de la API de proyectos y partidas están en `tests/Feature/Api/ProjectBudgetResourceTest.php` y se irán ampliando.

## Estado del proyecto

**Completado**

- [x] Migraciones de `projects` y `budget_items` con llaves foráneas, restricciones únicas y borrado en cascada
- [x] Modelo `Project` con *casts* de fechas y montos, y relación con sus partidas
- [x] `ProjectResource` y `BudgetItemResource` con montos formateados
- [x] Lógica de `show` y `store` en `ProjectBudgetController`, con recálculo transaccional del presupuesto
- [x] Errores JSON para todas las rutas `/api/*`
- [x] Sanctum instalado y API *stateful* habilitada

**Pendiente**

- [ ] Registrar en `routes/api.php` las rutas de proyectos y partidas (por ejemplo, `GET /api/projects/{project}` y `POST /api/projects/{project}/budget-items`) en lugar de las rutas de autenticación y publicaciones que hay ahora
- [ ] Definir las reglas de validación y la autorización en `StoreBudgetItemRequest`
- [ ] Completar el modelo `BudgetItem` (campos asignables y relación con `Project`)
- [ ] Módulo de **gastos** (*expenses*) por partida (`ExpenseResource` y su relación)
- [ ] Endpoints de autenticación (registro, inicio y cierre de sesión)
- [ ] CRUD completo de proyectos (listar, actualizar, eliminar)
- [ ] Pruebas de *feature* para los endpoints de la API

## Comandos útiles

| Comando                                 | Descripción                                     |
|-----------------------------------------|-------------------------------------------------|
| `php artisan serve`                     | Inicia el servidor de desarrollo                |
| `npm run dev`                           | Compila el frontend con recarga en caliente     |
| `npm run build`                         | Compila el frontend para producción             |
| `php artisan migrate`                   | Ejecuta las migraciones                         |
| `php artisan migrate:fresh --seed`      | Recrea la base de datos y carga datos de prueba |
| `php artisan tinker`                    | Consola interactiva de Laravel                  |
| `php artisan test`                      | Ejecuta las pruebas                             |
| `./vendor/bin/pint`                     | Formatea el código (Laravel Pint)               |

## Autor

**Kevin Llamas** — [github.com/KevinLlamas0203](https://github.com/KevinLlamas0203)

Proyecto académico con fines educativos.
