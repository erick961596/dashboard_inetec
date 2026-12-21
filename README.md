# Sistema INETEC · Matrículas y gestiones de cobro

Sistema web para INETEC: cada empleado entra con su usuario y contraseña y solo ve lo que su rol le permite.
Todo queda registrado: quién matriculó, quién editó, quién registró o anuló un pago, quién envió un correo y qué gestión anotó, con fecha y hora.

## Qué incluye

| Módulo | Qué hace |
|---|---|
| **Matrícula** | Asistente por pasos (estudiante → contacto → curso → plan de pagos → confirmar) con vista previa de todas las cuotas y resumen en vivo. Registro del estudiante (nombre, cédula, nacimiento, teléfonos, correo, provincia/cantón/distrito, dirección exacta), curso técnico, modalidad, sede, matrícula y mensualidad con sus descuentos. Genera solas la cuota de matrícula y las mensualidades con fecha de vencimiento. Avisa si la cédula ya existe. |
| **Gestiones** | Bitácora por estudiante (llamada, WhatsApp, correo, presencial…) con resultado y nota. Se guarda con fecha, hora y usuario y no se puede editar ni borrar. |
| **Gestiones de cobro** | Lista de morosos: cuotas vencidas, días de atraso, interés moratorio calculado, total a cobrar y última gestión. Filtro "sin gestión hoy" para que el cobrador vea a quién le falta llamar. Envío de correo de cobro con un clic (queda anotado como gestión). |
| **Pagos** | Registro de pagos sobre una o varias cuotas, abonos parciales, interés cobrado (si se rebaja queda en auditoría), método, referencia y **comprobante** (imagen o PDF guardado en el servidor). Anulación con motivo obligatorio. |
| **Panel del dueño** | En tiempo real: total vencido, interés, morosos, cobrado del mes y del día, lo que vence en 7 días, antigüedad de la deuda, actividad de cada empleado y cumpleaños de la semana. |
| **Reportes Excel** | Descarga inmediata (.xlsx) de morosidad, pagos, matrículas, estudiantes, cuotas por cobrar, gestiones, correos y auditoría. |
| **Auditoría** | Bitácora completa de quién hizo qué, con los valores antes y después de cada edición. |
| **Roles y permisos** | Tabla de permisos editable (Administrador, Matrícula, Cobros, y los que cree). Los usuarios se pueden limitar a una sede. |
| **Correos automáticos** | Cron diario: recordatorio X días antes del vencimiento, aviso de cobro a morosos cada X días y resumen diario al dueño. |

## Requisitos

- PHP **8.1 o superior** (en cPanel: *Select PHP Version* / *MultiPHP Manager*) con las extensiones `pdo_mysql`, `zip`, `fileinfo`, `mbstring` (vienen activas casi siempre).
- MySQL 5.7+ o MariaDB 10.3+ (la que trae cPanel).
- Apache con `mod_rewrite` (estándar en cPanel).

## Instalación en cPanel (Banahosting)

1. **Base de datos**: cPanel → *MySQL® Databases* → cree una base (ej. `usuario_inetec`), un usuario con contraseña segura y agréguelo a la base con **ALL PRIVILEGES**.
2. **Archivos**: suba el contenido de este repositorio a `public_html/` (o a un subdominio como `sistema.inetec.cr`, recomendado). Con *File Manager* puede subir el .zip y extraerlo.
3. **Configuración**: copie `config.sample.php` como `config.php` y complete `db_name`, `db_user`, `db_pass` y una `cron_key` larga al azar.
4. **Instalar**: abra `https://su-dominio/instalar`, cree el usuario administrador. Las tablas se crean solas. (También puede importar `install/schema.sql` con phpMyAdmin antes.)
5. **Permisos de carpeta**: `storage/comprobantes` debe tener permiso de escritura (755 normalmente basta).
6. Entre con su usuario y vaya a **Sedes y cursos** para cargar los cursos técnicos y **Configuración** para la tasa de interés moratorio y el correo.

> Si instala en una subcarpeta (ej. `public_html/sistema/`), funciona igual: las rutas se ajustan solas.

## Correo

En **Configuración → Correo saliente** use una cuenta de correo creada en cPanel (*Email Accounts*), por ejemplo `cobros@inetec.cr`:

- Servidor SMTP: `mail.inetec.cr` (o el que indique cPanel en *Connect Devices*)
- Puerto 465 con SSL
- Usuario: la dirección completa; contraseña: la de esa cuenta

Use el botón **Probar correo** para confirmar. Si deja el servidor SMTP vacío se usa `mail()` de PHP (funciona en cPanel pero llega a spam con más frecuencia).

## Cron (recordatorios automáticos)

cPanel sí tiene cron: **cPanel → Advanced → Cron Jobs**. Agregue uno diario, por ejemplo a las 7:00 am (hora del servidor):

```
0 7 * * * /usr/local/bin/php /home/USUARIO_CPANEL/public_html/cron/recordatorios.php >/dev/null 2>&1
```

Si su plan no permite PHP por consola, use esta línea en su lugar:

```
0 7 * * * wget -q -O /dev/null "https://SU-DOMINIO/tarea-diaria?key=SU_CRON_KEY"
```

La pantalla de Configuración muestra la última vez que corrió el cron. Cada ejecución queda en la auditoría. Los correos no se duplican: cada cuota recibe un solo recordatorio y los avisos de mora respetan el intervalo configurado.

## Cálculo del interés moratorio

`interés = saldo vencido × (tasa mensual ÷ 100 ÷ 30) × días de atraso`, contado desde el vencimiento y solo cuando el atraso supera los días de gracia. La tasa y los días de gracia se cambian en Configuración (por defecto 2 % mensual y 3 días; **confirme la tasa con INETEC**).

## Respaldos

- Base de datos: cPanel → *Backup* o phpMyAdmin → Exportar (recomendado semanal).
- Comprobantes: carpeta `storage/comprobantes/`.

## Seguridad

- Contraseñas cifradas (bcrypt), sesión con expiración, protección CSRF en todos los formularios y bloqueo tras 8 intentos fallidos en 15 minutos.
- Las carpetas `app/`, `storage/`, `install/` y `cron/` están bloqueadas desde la web; los comprobantes solo se ven con sesión y permiso.
- Use HTTPS (cPanel → SSL/TLS Status → AutoSSL).

## Interfaz (frontend)

La interfaz usa **Tailwind CSS 4**, **Alpine.js** y **Turbo** (navegación sin recargar la página). Se compilan aparte y el resultado (`assets/dist/`) ya viene incluido en el repositorio, así que **en el hosting no se necesita Node** ni ejecutar nada: solo subir los archivos.

Para cambiar estilos o scripts, en su computadora:

```
cd frontend
npm install
npm run build      # genera ../assets/dist (app.css, app.js y fuentes)
npm run dev        # recompila automáticamente mientras edita
```

Luego suba la carpeta `assets/dist/` actualizada (la carpeta `frontend/` no hace falta en el servidor).

## Estructura

```
index.php            Enrutador (rutas limpias sin extensión)
.htaccess            Reescritura de URLs y bloqueo de carpetas internas
config.sample.php    Plantilla de configuración
app/controllers/     Lógica de cada módulo
app/views/           Pantallas (PHP + HTML)
app/lib/             Base de datos, permisos, finanzas, correo, Excel
assets/              Logo y assets/dist (CSS/JS/fuentes compilados)
frontend/            Código fuente de la interfaz (Tailwind + Alpine + Turbo)
cron/                Tarea diaria de recordatorios
install/schema.sql   Tablas, roles y permisos iniciales
storage/comprobantes Comprobantes subidos (privado)
```

## Prospectos, admisiones y día de cobro

- **Prospectos**: en *Nueva matrícula* se elige "Prospecto" para guardar a un interesado sin matricularlo (la cédula es opcional). Se registra el curso o técnico de interés; si no se ofrece todavía, se elige "Otro curso" y se escribe. Se gestionan en *Prospectos* (estado, origen, próximo contacto) y con "Matricular" se convierten en estudiantes.
- **Admisiones** (*Catálogos*): cada admisión tiene fecha de inicio y frecuencia de cobro. Por defecto se cobra **cada 4 semanas a partir de la fecha de inicio** (inicio, inicio + 28 días, …); también puede ser el mismo día de cada mes (1–28).
- **Cobro sin admisión** (*Configuración*): frecuencia general (mensual con día fijo, o cada 4 semanas desde la fecha que se elija al matricular).

## Correos automáticos de cobro

El cron diario envía, por cada cuota pendiente de un estudiante con correo:
1. **Recordatorio** N días antes del vencimiento (por defecto 3).
2. **Aviso el día del vencimiento**, indicando los días de gracia y la tasa de interés.
3. Pasada la gracia, el **aviso de cobro** a morosos (se repite cada X días).

Los textos se editan en *Configuración → Plantillas* (variables `{nombre} {curso} {modalidad} {concepto} {monto} {vencimiento} {gracia} {tasa}` …). El interés moratorio es diario: saldo × tasa mensual ÷ 30 por día de atraso, contado desde el fin de la gracia (o desde el vencimiento, según Configuración). Por defecto 10% mensual y 3 días de gracia.
- **Actualización de base de datos**: al subir una versión nueva, las tablas se actualizan solas en la primera visita (`app/lib/migraciones.php`); no hay que reinstalar.

## Matrícula: condición, rifa, referidos y pago inicial

- **Modalidades**: Presencial, Virtual asincrónico, Virtual sincrónico y Mixto.
- **Condición** de la matrícula: REGULAR, BECADO, IMAS, JUDESUR, EMPLÉATE, MEP, INA, N/A.
- **Pago de certificados**: cuota extra al final del plan (vence con la última mensualidad). Monto por defecto ₡20,000 en *Configuración*; se puede cambiar o poner 0 en cada matrícula.
- **Rifa** (sí/no) y **programa de referidos** (nombre de quien lo refirió).
- **Pago al matricular**: en el paso de pagos se marca lo que paga (matrícula y/o primeras cuotas, admite abonos), el método, la referencia y el comprobante. Solo aparece para usuarios con el permiso *Registrar pagos*.
- En *Estudiantes* hay filtros por admisión, modalidad, condición, rifa, referidos y monto de matrícula, y el botón **Exportar a Excel** exporta lo filtrado.

## Prospectos

- **Condición** del prospecto (Dar seguimiento, Tiene PP, Proforma IMAS/JUDESUR/EMPLÉATE, Prospecto, Volver a llamar, Para después, Descartar, Referido).
- **Fecha de próximo seguimiento**: los pendientes de hoy o atrasados aparecen en la campana del encabezado y en el panel general.
- **Comentarios** desde la lista (botón Comentar) o desde la ficha.
- **Matricular** un prospecto abre el asistente completo con sus datos e interés precargados (curso, sede, modalidad y la condición de su proforma).
