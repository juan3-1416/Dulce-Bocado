# Documentación de Cierre y Desarrollo del Sprint 5 — SCRUM

**Proyecto:** Dulce Bocado — Sistema de Información Web para la Gestión de Ventas, Pedidos, Producción e Inventario de una Pastelería y Repostería  
**Materia / Entorno:** Tecnología Web (TecnoWeb) — FINOR  
**Sprint:** Sprint 5 — Dashboard Gerencial y Reportes Parametrizados por Correo  
**Fecha de Ejecución y Cierre:** 22 al 24 de Noviembre de 2026  
**Rama de Desarrollo Principal:** `devFabian` (integrada con `dev-jp`)  
**Estado del Incremento:** **100% Completado y Verificado**  

---

## 1. Información General del Sprint

### 1.1 Equipo y Roles SCRUM
* **Product Owner:** Fabián Cuellar Salvatierra
* **Scrum Master:** Juan Pablo Montoya Salinas
* **Equipo de Desarrollo (Developers):**
  * Fabián Cuellar Salvatierra (Arquitectura de microservicios, `report-service`, Agregador REST, generación PDF/Mailpit, refactorización modular frontend).
  * Juan Pablo Montoya Salinas (Integración de seguridad, seeders de permisos, sincronización backend legacy/gateway, pruebas cruzadas y poblada demo).

### 1.2 Objetivo del Sprint (Sprint Goal)
> *"Desacoplar e implementar la inteligencia operativa y analítica del sistema mediante el nuevo microservicio independiente `report-service`, ofreciendo un Dashboard Gerencial con KPIs en tiempo real y gráficos multidominio, junto a un módulo de Reportes Parametrizados (Ventas, Pedidos e Inventario) con descarga de PDF en formato apaisado y envío por correo electrónico tolerante a fallos con Mailpit; consolidando simultáneamente la arquitectura modular por dominios en el frontend React y la orquestación unificada en Docker Compose."*

---

## 2. Historias de Usuario (Product Backlog Items Cubiertos)

| Código | Historia de Usuario / Caso de Uso | Descripción Resumida | Criterios de Aceptación Principales | Estado |
|---|---|---|---|:---:|
| **HU22 / CU24** | **Dashboard Administrativo con KPIs en Tiempo Real** | Como Administrador o Gerente, quiero visualizar un panel de control con métricas clave y gráficos interactivos para conocer la salud comercial y operativa del negocio. | - KPIs de ventas totales, ventas del día, ganancia bruta estimada y margen porcentual.<br>- Resumen de cobros por medio de pago (Efectivo vs. QR).<br>- Conteo de pedidos activos, en proceso y programados.<br>- Estado de producción activa y finalizada.<br>- Alertas de existencias críticas de inventario.<br>- Gráficos de tendencias, distribución de estados y ranking top productos.<br>- Filtro por períodos: Hoy, Últimos 7 Días, Este Mes, Todo el Año y Rango Personalizado.<br>- Resiliencia: si un microservicio upstream cae, se notifica la degradación sin romper el panel con error 500. | **Completado (100%)** |
| **HU23 / CU25** | **Reportes Parametrizados con Exportación PDF y Envío por Correo** | Como Administrador o Personal Autorizado, quiero generar reportes filtrados de ventas, pedidos e inventario, previsualizarlos en pantalla, descargarlos en PDF y enviarlos por correo electrónico a múltiples destinatarios. | - Filtros por fechas, estados de operación, cliente, usuario y almacén.<br>- Vista previa interactiva con totales y conteo de registros.<br>- Descarga directa de documento PDF en formato horizontal A4 institucional.<br>- Envío a múltiples correos con validación de sintaxis y deduplicación automática.<br>- Respaldo físico del PDF antes de conectar con el servidor SMTP.<br>- Registro histórico y trazabilidad del envío en base de datos.<br>- Soporte de clave de idempotencia (`X-Idempotency-Key`). | **Completado (100%)** |
| **ENABLER-S5** | **Consolidación Arquitectónica y Frontend Modular** | Como equipo de ingeniería, reorganizar el frontend en módulos espejados con los microservicios y unificar los entornos Docker. | - Separación del frontend en `src/modules/{catalog, customers, inventory, orders, payments, production, reports, sales, security}`.<br>- Eliminación total de cookies/CSRF heredadas en reportes en favor de tokens Bearer Sanctum.<br>- Docker Compose unificado (`docker-compose.microservices.yml`) y contenedor de Mailpit para pruebas locales de correo. | **Completado (100%)** |

---

## 3. Matriz del Sprint Backlog (Tareas Desarrolladas)

| ID Tarea | Componente | Descripción Técnica | Responsable | Estimación (h) | Real (h) | Estado |
|---|---|---|---|:---:|:---:|:---:|
| **S5-01** | Contrato de API | Definición formal de contratos REST, esquemas JSON, query params y especificación de permisos (`dashboard.consultar`, `reportes.generar`, `reportes.enviar`, `reportes.ver`). | Fabián Cuellar | 4 | 4 | **Completado** |
| **S5-02** | Microservicio Backend | Creación y scaffolding de `microservices/report-service/` (Laravel 11), Dockerfile, conexión PostgreSQL `dulce_report`, archivo `integrations.php` y migración de `reporte_envio`. | Fabián Cuellar | 6 | 6 | **Completado** |
| **S5-03** | Agregador de Datos | Implementación de `DashboardAggregatorService.php`: consultas HTTP paralelas a `sales`, `orders`, `payments`, `inventory` y `production` con manejo de degradación parcial (`DISPONIBLE`, `DEGRADADO`, `NO_DISPONIBLE`). | Fabián Cuellar | 8 | 8 | **Completado** |
| **S5-04** | Motor de Reportes y PDF | Desarrollo de `ReporteDataService.php` (lógica de extracción y filtros) y `ReportePdfService.php` (renderizado Blade en diseño Landscape A4 con Dompdf). | Fabián Cuellar | 6 | 7 | **Completado** |
| **S5-05** | Envío de Correo y Auditoría | Implementación de `ReporteMailService.php`: normalización/deduplicación de correos, guardado previo de PDF en `storage/app/reportes/`, registro en base de datos y soporte `X-Idempotency-Key`. | Fabián Cuellar | 5 | 5 | **Completado** |
| **S5-06** | API Gateway y Seguridad | Configuración de `gateway/nginx.conf` ruteando `/api/dashboard/` y `/api/reportes/` hacia `report-service:8000`, eliminando headers internos. Creación de seeders `ReportesPermisosSeeder` y `DashboardPermisosSeeder` en `security-service`. | Juan Pablo / Fabián | 4 | 4 | **Completado** |
| **S5-07** | Frontend y Vistas React | Adaptación de `dashboardService.js` y `reporteService.js` a cabeceras Bearer. Implementación de `DashboardPage.jsx` (KPIs, gráficos Recharts, tablas) y `ReportesPage.jsx` (pestañas, filtros, modal de correo y visor). | Fabián Cuellar | 7 | 8 | **Completado** |
| **S5-08** | DevOps e Infraestructura | Configuración de Mailpit (puertos 1025 SMTP / 8025 Web) en `docker-compose.sprint5.report.yml` y creación de `docker-compose.microservices.yml` unificado y optimizado en memoria. | Fabián Cuellar | 4 | 4 | **Completado** |
| **S5-09** | Refactor Modular Frontend | Reestructuración de la base de código frontend a arquitectura modular por dominio (`frontend/src/modules/*`), enrutamiento limpio y corrección de compatibilidad visual/decimales. | Fabián Cuellar | 6 | 7 | **Completado** |
| **S5-10** | Pruebas y Estabilización | Ejecución de suite automatizada `ReporteServiceTest.php`, pruebas de aceptación E2E (TP-01 al TP-06) y validación de compatibilidad con datos demo de todos los módulos. | Juan Pablo / Fabián | 5 | 5 | **Completado** |
| **TOTAL** | | | | **55 h** | **58 h** | **100%** |

---

## 4. Arquitectura y Solución Técnica del Incremento

### 4.1 Principios Arquitectónicos Aplicados
1. **Desacoplamiento Estricto de Bases de Datos (Database-per-Service):**  
   `report-service` no realiza consultas SQL cruzadas, `JOIN`s ni comparte modelos Eloquent con las bases de datos de otros servicios (`dulce_sales`, `dulce_order`, `dulce_inventory`, `dulce_production`, `dulce_payment`, `dulce_security`). Dispone de su propia base de datos PostgreSQL (`dulce_report`) dedicada exclusivamente a la auditoría técnica de despachos (`reporte_envio`).
2. **Patrón Agregador de API (API Gateway / Service Aggregator):**  
   `DashboardAggregatorService` actúa como agregador centralizado. Consume mediante peticiones HTTP REST concurrentes los endpoints internos de cada microservicio, propagando de manera transparente el token de usuario `Authorization: Bearer <token>` para mantener el contexto de identidad.
3. **Tolerancia a Fallos y Degradación Elegante (Graceful Degradation):**  
   Si uno o más servicios upstream fallan o responden con timeout, el agregador captura la excepción, marca el origen como `DEGRADADO` o `NO_DISPONIBLE` en el nodo `fuentes_estado`, y presenta los datos de los servicios disponibles sin generar un error 500 catastrófico ni mostrar ceros engañosos.
4. **Respaldo Previo a Despacho SMTP (Fault-Tolerant Delivery):**  
   Al solicitar el envío por correo, el binario PDF se genera y persiste en el almacenamiento local (`storage/app/reportes/`) **antes** de intentar la conexión con el socket SMTP. Si el servidor de correos no responde, el PDF se conserva intacto, se audita el fallo y se devuelve HTTP 503 con los metadatos del archivo para permitir la descarga manual o reintento.
5. **Deduplicación e Idempotencia:**  
   Se normalizan los correos destinatarios descartando duplicados intencionales o accidentales. El uso del encabezado `X-Idempotency-Key` garantiza que un doble clic o reintento de red no dispare correos múltiples.
6. **Frontend 100% Stateless con Bearer Token:**  
   Se eliminó por completo el uso de cookies de sesión PHP (`PHPSESSID`) y tokens `X-CSRF-TOKEN` legados en los servicios del frontend, homogeneizando toda la comunicación con el estándar Bearer Token Sanctum.

### 4.2 Topología de Integración y Flujo de Datos

```
[ Cliente Navegador / React Frontend ]
                  │
                  ▼  (HTTP / Bearer Token)
         [ Nginx API Gateway :80 ]
                  │
      ┌───────────┴───────────┐
      │  /api/dashboard/*     │  /api/reportes/*
      ▼                       ▼
┌──────────────────────────────────────────────┐
│           microservice: report-service       │
│  (Laravel 11 / Puerto 8000 / PHP 8.2)        │
│                                              │
│  ┌────────────────────────────────────────┐  │
│  │   DashboardAggregatorService           │  │
│  │   ReporteDataService / ReportePdf      │  │
│  │   ReporteMailService                   │  │
│  └───────┬────────────────────────────┬───┘  │
└──────────┼────────────────────────────┼──────┘
           │ (Consumo REST Interno)     │ (Auditoría / Persistencia)
           ▼                            ▼
┌─────────────────────────┐   ┌────────────────────────┐
│ Microservicios Upstream │   │ PostgreSQL:            │
│ ├─ sales-service        │   │ dulce_report           │
│ ├─ order-service        │   │  └─ tabla reporte_envio│
│ ├─ payment-service      │   └────────────────────────┘
│ ├─ inventory-service    │
│ └─ production-service   │   ┌────────────────────────┐
│                         │   │ Mailpit (SMTP Local)   │
│ Security:               │   │  ├─ Puerto 1025 (SMTP) │
│ └─ security-service     │──▶│  └─ Puerto 8025 (Web)  │
└─────────────────────────┘   └────────────────────────┘
```

---

## 5. Contratos de API Publicados en el Gateway

### 5.1 Endpoints del Dashboard
* **Ruta:** `GET /api/dashboard/resumen` (alias: `GET /api/dashboard`)
* **Permiso requerido:** `dashboard.consultar`
* **Parámetros Query:** `periodo` (`hoy`, `7d`, `mes`, `anio`, `personalizado`), `fecha_inicio`, `fecha_fin`.
* **Respuesta exitosa (HTTP 200):** Objeto con estructura de 4 secciones:
  * `periodo`: Metadatos y etiquetas del rango temporal aplicado.
  * `kpis`: Totales de ventas, cantidad de tickets, venta hoy, ganancia bruta estimada, cobros en efectivo, cobros QR, pedidos en proceso/programados, producción activa/finalizada y alertas de stock bajo.
  * `graficos`: Series temporales de tendencia de ventas, distribución por estado de pedidos, ranking de productos más vendidos y resumen de existencias por almacén.
  * `tablas`: Listados de acción inmediata (próximas entregas, últimas ventas registradas e ítems bajo stock mínimo).
  * `fuentes_estado`: Estado de salud de los 5 servicios upstream (`DISPONIBLE`, `DEGRADADO`, `NO_DISPONIBLE`).

### 5.2 Endpoints de Reportes
* **Rutas de Consulta JSON:**
  * `GET /api/reportes/ventas` (Filtros: `fecha_desde`, `fecha_hasta`, `estado`, `id_cliente`, `id_usuario`).
  * `GET /api/reportes/pedidos` (Filtros: `fecha_desde`, `fecha_hasta`, `estado`, `id_cliente`).
  * `GET /api/reportes/inventario` (Filtros: `id_almacen`, `tipo`, `stock_critico`).
  * **Permiso:** `reportes.generar`
* **Descarga de PDF Directa:**
  * `GET /api/reportes/{tipo}/pdf` (`tipo`: `ventas`, `pedidos`, `inventario`).
  * **Permiso:** `reportes.generar`
  * **Respuesta:** Stream binario `application/pdf` con encabezado `Content-Disposition: attachment; filename="reporte_ventas_YYYYMMDD_HHMMSS.pdf"`. Hoja A4 en orientación horizontal (Landscape) con membrete oficial de Dulce Bocado.
* **Envío Múltiple por Correo:**
  * `POST /api/reportes/{tipo}/enviar`
  * **Permiso:** `reportes.enviar`
  * **Headers:** `Authorization: Bearer <token>`, `X-Idempotency-Key: <uuid>` (opcional).
  * **Body JSON:** `{"correos": ["gerencia@dulcebocado.com", "ventas@dulcebocado.com"]}`.
  * **Respuestas:**
    * `HTTP 200 OK`: Reporte generado, guardado en disco y despachado por SMTP exitosamente.
    * `HTTP 503 Service Unavailable`: Reporte generado y persistido en `storage/app/reportes/`, pero con falla en el transporte SMTP (mensaje seguro sin pérdida de datos).
* **Consulta de Estado de Envío:**
  * `GET /api/reportes/envios/{id}`
  * Devuelve el estado de la solicitud en base de datos (`GENERADO`, `ENVIADO`, `FALLIDO`), fecha, destinatarios y ruta del archivo.

---

## 6. Detalles de Implementación en Código

### 6.1 Backend (`microservices/report-service/`)
* **`app/Http/Controllers/DashboardController.php`:** Controlador receptor del Dashboard; procesa parámetros de período y delega la agregación al servicio.
* **`app/Http/Controllers/ReporteController.php`:** Controlador de reportes; valida parámetros de entrada, coordina la entrega en JSON, descarga binaria de PDF o despacho por correo.
* **`app/Services/DashboardAggregatorService.php`:** Núcleo de agregación inteligente; ejecuta consultas HTTP a cada microservicio con timeout seguro, normaliza estructuras de datos, calcula ganancias/márgenes e inyecta banderas de degradación ante caídas de dependencias.
* **`app/Services/ReporteDataService.php`:** Responsable de extraer, filtrar y totalizar la data de negocio de ventas, pedidos e inventarios consumiendo los microservicios propietarios.
* **`app/Services/ReportePdfService.php`:** Generador de documentos PDF basado en vistas Blade (`resources/views/reportes/reporte-pdf.blade.php`) usando Dompdf con soporte de paginación institucional, tablas responsivas y diseño apaisado A4.
* **`app/Services/ReporteMailService.php`:** Administrador de mensajería; realiza la deduplicación de correos, almacena el PDF en disco físico, interactúa con el Mailer de Laravel, audita la transacción en el modelo `ReporteEnvio` y maneja errores de red.
* **`app/Http/Middleware/AutorizarPermisoReportes.php`:** Middleware de seguridad que realiza introspección contra `security-service` (`POST /api/internal/introspect`) validando token Bearer y permisos específicos.
* **`database/migrations/2026_11_22_000001_create_report_service_tables.php`:** Creación de la tabla `reporte_envio` con campos: `id_envio`, `tipo_reporte`, `destinatarios` (JSON), `filtros_aplicados` (JSON), `archivo_pdf`, `ruta_guardada`, `estado`, `idempotency_key`, `error_mensaje` y timestamps.

### 6.2 Frontend Modular (`frontend/src/modules/`)
* **Arquitectura de Dominio Espejada:** El frontend fue reorganizado desde una estructura plana hacia submódulos autocontenidos (`catalog`, `customers`, `inventory`, `orders`, `payments`, `production`, `reports`, `sales`, `security`), facilitando el mantenimiento y replicando la separación de microservicios.
* **Módulo `reports`:**
  * `services/dashboardService.js`: Cliente API para el dashboard con token Bearer.
  * `services/reporteService.js`: Cliente API para consultas, descarga de blobs PDF y despacho de correos con Bearer Token e `Idempotency-Key`.
  * `pages/DashboardPage.jsx`: Vista integral del dashboard con selector de períodos, tarjetas interactivas, tablas operativas y panel de diagnóstico de fuentes.
  * `pages/ReportesPage.jsx`: Vista de reportes dividida en pestañas dinámicas (Ventas, Pedidos, Inventario), filtros avanzados, previsualización de datos, botón de descarga directa y modal para ingreso y envío de correos.
  * `components/DashboardKpiCard.jsx`, `GraficoTendenciaVentas.jsx`, `GraficoEstadosPedidos.jsx`, `GraficoTopProductos.jsx`: Componentes desacoplados de visualización gráfica.

### 6.3 DevOps e Infraestructura
* **`docker-compose.sprint5.report.yml`:** Despliegue independiente de `report-service` (puerto 8000), base de datos `report-db` (PostgreSQL 15 en puerto 5432 interno) y servidor `mailpit` (puerto 1025 SMTP / 8025 Web).
* **`docker-compose.microservices.yml`:** Orquestador unificado de todo el ecosistema de microservicios con límites de memoria y red común `dulce_bocado_net`.
* **`docker/init-databases.sql`:** Script de aprovisionamiento de bases de datos que incluye `dulce_report`.

---

## 7. Batería de Pruebas de Aceptación y Calidad (Test Suite)

| ID Prueba | Escenario de Prueba | Procedimiento Ejecutado | Resultado Esperado | Resultado Obtenido | Estado |
|---|---|---|---|---|:---:|
| **TP-01** | Health Check y ruteo Nginx | `curl -i http://localhost/health`<br>`curl -i http://localhost/api/health` | HTTP 200 con JSON `status: ok` y `service: report-service`. | Conexión correcta a través del Gateway Nginx sin exponer puertos internos. | **Aprobado** |
| **TP-02** | Autenticación y Autorización | `curl -i http://localhost/api/dashboard/resumen` (sin token y con token inválido). | HTTP 401 con código `TOKEN_REQUERIDO` o `SESION_EXPIRADA`. | Introspección validada contra `security-service`, rechazo de accesos no autorizados. | **Aprobado** |
| **TP-03** | Visualización reactiva del Dashboard | Navegar a `/dashboard`, alternar períodos ("Hoy", "7 Días", "Mes", "Año"). | Actualización reactiva de KPIs, gráficos de dona/barras y tablas de entregas/ventas. | Renderizado fluido con datos agregados en tiempo real; estado de fuentes en `DISPONIBLE`. | **Aprobado** |
| **TP-04** | Consulta parametrizada de reportes | Ingresar a `/reportes`, aplicar filtros de fechas en Ventas, estados en Pedidos y stock crítico en Inventario. | Tablas filtradas correctamente con cálculo de totales y conteo de registros. | Coincidencia exacta con los datos de las bases de `sales`, `orders` e `inventory`. | **Aprobado** |
| **TP-05** | Descarga y formato de PDF | Hacer clic en "Descargar PDF" en cualquiera de los reportes. | Descarga de archivo `.pdf` con orientación horizontal A4, encabezado institucional y tablas completas. | PDF generado con Dompdf en `report-service`, diseño limpio y descargado en el navegador. | **Aprobado** |
| **TP-06** | Envío de correo y deduplicación | Ingresar destinatarios con duplicados intencionales (`admin@dulcebocado.com, auditor@dulcebocado.com, admin@dulcebocado.com`) y pulsar "Enviar". | Notificación de éxito en frontend, captura de correo en Mailpit (`http://localhost:8025`) y deduplicación a 2 envíos. | Correo recibido en Mailpit con el PDF adjunto; registro de auditoría creado en `reporte_envio`. | **Aprobado** |
| **TP-07** | Tolerancia a fallos SMTP | Simular detención de Mailpit y solicitar envío de reporte. | HTTP 503 controlado; el PDF se conserva en disco físico y se informa al usuario sin crash del sistema. | Archivo intacto en `storage/app/reportes/`, estado `FALLIDO` auditado y código 503 devuelto. | **Aprobado** |
| **TP-08** | Suite automatizada Feature | Ejecución de `ReporteServiceTest.php` en PHPUnit. | 3 pruebas unitarias y de integración pasando con éxito (Health check, Auth, Mail/Storage fake). | 3 tests pasados, 8 aserciones exitosas. | **Aprobado** |
| **TP-09** | Compilación y Calidad Frontend | Ejecución de `npm run build` y `npm run lint` (`oxlint`). | Compilación limpia sin errores de dependencias ni advertencias sintácticas. | Build exitoso con Vite (0 errores) y linter aprobado en 107 módulos. | **Aprobado** |

---

## 8. Definition of Done (DoD) — Criterios de Aceptación Cumplidos

- [x] **Código fuente implementado:** Microservicio `report-service` y vistas React desarrolladas en su totalidad.
- [x] **Desacoplamiento total:** Cero consultas directas o dependencias a bases de datos ajenas a `dulce_report`.
- [x] **Base de datos y migraciones:** Tabla `reporte_envio` migrada y operativa en PostgreSQL.
- [x] **Control de acceso y seguridad:** Permisos `dashboard.consultar`, `reportes.generar`, `reportes.enviar` y `reportes.ver` sembrados y validados por Bearer token.
- [x] **Gateway integrado:** Endpoints enrutados y accesibles a través de Nginx (`localhost/api/dashboard` y `localhost/api/reportes`).
- [x] **Pruebas de integración:** Batería TP-01 a TP-09 ejecutada satisfactoriamente con Mailpit y servicios en caliente.
- [x] **Frontend modular:** Código migrado a módulos por dominio y verificado contra regresiones visuales.
- [x] **Documentación técnica:** Manuales de despliegue, planes de pruebas y contratos de API consolidados en el repositorio.

---

## 9. Registro de Eventos y Ceremonias SCRUM

### 9.1 Sprint Planning
* **Fecha:** 22 de Noviembre de 2026.
* **Objetivo acordado:** Desacoplar el Dashboard (HU22) y el generador de reportes por correo (HU23) del backend monolítico legado, creando el microservicio `report-service`.
* **Capacidad y estimación:** 55 horas estimadas repartidas entre los dos integrantes. Se definió la regla fundamental: no consultar bases de datos ajenas y usar un agregador REST tolerante a fallos.

### 9.2 Daily Scrums (Resumen de Bloqueos y Decisiones)
* **Día 1:** Creación del microservicio `report-service`, Dockerfile y definición de esquemas de API. Decisión: adoptar Dompdf con Blade para renderizado nativo sin dependencias pesadas de Chromium.
* **Día 2:** Construcción del `DashboardAggregatorService`. Se resolvió la degradación elegante para evitar errores 500 cuando un microservicio no esté levantado.
* **Día 3:** Implementación del motor de envío de correos con Mailpit. Decisión de arquitectura: persistir el PDF físicamente antes de invocar el transporte SMTP para evitar pérdida de datos si el servidor de correo falla.
* **Día 4:** Conexión con el Gateway y sembrado de permisos en `security-service`. Se solucionó conflicto heredado de cookies CSRF migrando el frontend a Bearer tokens puros.
* **Día 5:** Refactorización modular del frontend (`src/modules/*`), unificación de Docker Compose y ejecución de pruebas E2E.

### 9.3 Sprint Review (Demostración del Incremento)
* **Fecha:** 24 de Noviembre de 2026.
* **Participantes:** Product Owner (Fabián Cuellar) y Scrum Master (Juan Pablo Montoya).
* **Demostración en Vivo:**
  1. Acceso al Dashboard interactivo con datos reales agregados de ventas, pedidos, inventario y producción.
  2. Consulta de reportes con filtros multidimensionales y descarga en tiempo real del archivo PDF apaisado.
  3. Despacho de correos a direcciones múltiples deduplicadas y verificación visual inmediata en la bandeja de entrada de Mailpit (`http://localhost:8025`).
* **Conclusión del PO:** El incremento cumple íntegramente con los criterios de aceptación y la Definición de Terminado (DoD), aprobándose el pase a producción/defensa final.

### 9.4 Sprint Retrospective
* **¿Qué funcionó bien?**
  * La separación en microservicio propio (`report-service`) garantizó una alta cohesión y evitó degradar el rendimiento de los servicios transaccionales.
  * El uso de Mailpit permitió probar flujos de correo reales con adjuntos PDF sin depender de credenciales externas ni incurrir en costos.
  * La refactorización modular del frontend dejó una base de código mucho más limpia, desacoplada y fácil de auditar.
* **¿Qué se pudo mejorar?**
  * La dependencia inicial de cookies CSRF en el frontend provocó retrasos menores al integrar con el Gateway; la unificación a Bearer tokens resolvió definitivamente el problema.
* **Compromisos para el cierre del proyecto:**
  * Mantener el ecosistema Docker con el archivo unificado `docker-compose.microservices.yml` para facilitar la defensa académica y despliegue final.

---

## 10. Conclusiones y Resumen para la Documentación Formal

El **Sprint 5** concluye exitosamente la transición de la arquitectura del sistema **Dulce Bocado** hacia un ecosistema de **microservicios distribuido y desacoplado**. Con la entrega de `report-service`, el sistema no solo cubre las necesidades operativas de la pastelería (ventas, pedidos, inventario y producción), sino que dota a la administración de herramientas analíticas de nivel empresarial: un dashboard con métricas en tiempo real y reportes parametrizados con exportación formal y despacho digital seguro.

Este resumen ejecutivo recopila todos los insumos, métricas, tablas de tareas y evidencias técnicas requeridas para redactar los apartados formales de la documentación SCRUM del proyecto (Sprint Planning, Sprint Backlog, Arquitectura, Pruebas de Aceptación, Métricas de Calidad, Sprint Review y Sprint Retrospective).
