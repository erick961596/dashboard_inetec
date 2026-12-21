<?php
declare(strict_types=1);

/**
 * Actualizaciones de la base de datos. Se aplican solas (una vez) al entrar al sistema,
 * así una instalación existente en cPanel no necesita correr SQL a mano.
 */
const DB_VERSION = 5;

function migraciones(): array {
    return [
        2 => [
            "ALTER TABLE estudiantes MODIFY cedula VARCHAR(30) NULL",
            "ALTER TABLE estudiantes ADD COLUMN prospecto_estado VARCHAR(20) NULL AFTER direccion,
                ADD COLUMN curso_interes_id INT UNSIGNED NULL AFTER prospecto_estado,
                ADD COLUMN curso_interes_texto VARCHAR(150) NULL AFTER curso_interes_id,
                ADD COLUMN sede_interes_id INT UNSIGNED NULL AFTER curso_interes_id,
                ADD COLUMN modalidad_interes VARCHAR(20) NULL AFTER sede_interes_id,
                ADD COLUMN origen VARCHAR(60) NULL AFTER modalidad_interes,
                ADD COLUMN proximo_contacto DATE NULL AFTER origen,
                ADD KEY idx_prospecto (prospecto_estado)",
            "CREATE TABLE IF NOT EXISTS admisiones (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                fecha_inicio DATE NOT NULL,
                dia_cobro TINYINT UNSIGNED NOT NULL DEFAULT 1,
                curso_id INT UNSIGNED NULL,
                sede_id INT UNSIGNED NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE SET NULL,
                FOREIGN KEY (sede_id) REFERENCES sedes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "ALTER TABLE matriculas ADD COLUMN admision_id INT UNSIGNED NULL AFTER sede_id,
                ADD CONSTRAINT fk_matricula_admision FOREIGN KEY (admision_id) REFERENCES admisiones(id) ON DELETE SET NULL",
            "INSERT IGNORE INTO configuracion (clave, valor) VALUES ('dia_cobro_general', '1')",
            "INSERT IGNORE INTO permisos (clave, descripcion, grupo) VALUES ('prospectos.ver', 'Ver y dar seguimiento a prospectos', 'Matrícula')",
            "INSERT IGNORE INTO rol_permisos (rol_id, permiso_id) SELECT r.id, p.id FROM roles r JOIN permisos p ON p.clave = 'prospectos.ver' WHERE r.id IN (1, 2)",
        ],
        3 => [
            "ALTER TABLE admisiones ADD COLUMN frecuencia VARCHAR(10) NOT NULL DEFAULT 'cada4' AFTER dia_cobro",
            // Pedido de INETEC: en una admisión se cobra cada 4 semanas desde su fecha de inicio
            "UPDATE admisiones SET frecuencia = 'cada4'",
            "ALTER TABLE matriculas ADD COLUMN frecuencia VARCHAR(10) NOT NULL DEFAULT 'mensual' AFTER cantidad_cuotas",
            "INSERT IGNORE INTO configuracion (clave, valor) VALUES ('frecuencia_cobro_general', 'mensual'), ('mora_interes_desde', 'gracia'),
                ('plantilla_vencimiento_asunto', 'Su {concepto} vence hoy - {institucion}'),
                ('plantilla_vencimiento_cuerpo', 'Estimado(a) {nombre}:\\n\\nEl Instituto {institucion} le recuerda que la {concepto} del {curso}, en modalidad {modalidad}, vence hoy {vencimiento}.\\n\\nMonto: {monto}\\n\\nTendrá {gracia} días de gracia para cancelar sin interés moratorio. Luego de esa fecha se cobrará un {tasa}% mensual sobre el saldo adeudado, calculado por día de atraso.\\n\\nSi ya realizó el pago, por favor envíenos el comprobante.\\n\\nSaludos,\\nInstituto {institucion}')",
            // Valores pedidos por INETEC (solo si siguen los de fábrica)
            "UPDATE configuracion SET valor = '10' WHERE clave = 'mora_tasa_mensual' AND valor = '2'",
            "UPDATE configuracion SET valor = 'Recordatorio: su {concepto} vence el {vencimiento} - {institucion}' WHERE clave = 'plantilla_recordatorio_asunto' AND valor = 'Recordatorio de pago - {institucion}'",
            "UPDATE configuracion SET valor = 'Estimado(a) {nombre}:\\n\\nEl Instituto {institucion} le recuerda que su {concepto} del {curso}, en modalidad {modalidad}, está pronto a vencer el {vencimiento}.\\n\\nMonto: {monto}\\n\\nSi ya realizó el pago, por favor envíenos el comprobante.\\n\\nSaludos,\\nInstituto {institucion}'
                WHERE clave = 'plantilla_recordatorio_cuerpo' AND valor = 'Hola {nombre},\\n\\nLe recordamos que su {concepto} del curso {curso} por {monto} vence el {vencimiento}.\\n\\nSi ya realizó el pago, por favor envíenos el comprobante.\\n\\nSaludos,\\n{institucion}'",
        ],
        4 => [
            "ALTER TABLE matriculas ADD COLUMN condicion VARCHAR(20) NOT NULL DEFAULT 'REGULAR' AFTER modalidad, ADD KEY idx_condicion (condicion)",
            "ALTER TABLE estudiantes ADD COLUMN prospecto_condicion VARCHAR(40) NULL AFTER prospecto_estado",
            // Modalidades de INETEC: presencial, virtual asincrónico, virtual sincrónico y mixto
            "ALTER TABLE matriculas MODIFY modalidad VARCHAR(30) NOT NULL DEFAULT 'presencial'",
            "ALTER TABLE matriculas ADD COLUMN rifa TINYINT(1) NOT NULL DEFAULT 0 AFTER condicion",
            "ALTER TABLE matriculas ADD COLUMN referido_por VARCHAR(150) NULL AFTER rifa",
            "UPDATE matriculas SET modalidad = 'virtual_sincronico' WHERE modalidad = 'virtual'",
            "UPDATE estudiantes SET modalidad_interes = 'virtual_sincronico' WHERE modalidad_interes = 'virtual'",
        ],
        5 => [
            // Pago de certificados: cuota extra al final del plan (número 999), monto por defecto configurable
            "ALTER TABLE matriculas ADD COLUMN monto_certificado DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER descuento_mensualidad",
            "INSERT IGNORE INTO configuracion (clave, valor) VALUES ('monto_certificado', '20000')",
        ],
    ];
}

function migrar(): void {
    try { $v = (int)(val("SELECT valor FROM configuracion WHERE clave = 'db_version'") ?? 1); }
    catch (PDOException $ex) { return; } // aún no instalado
    if ($v >= DB_VERSION) return;
    foreach (migraciones() as $ver => $sqls) {
        if ($ver <= $v) continue;
        foreach ($sqls as $sql) db()->exec($sql);
        q("INSERT INTO configuracion (clave, valor) VALUES ('db_version', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)", [(string)$ver]);
        q('INSERT INTO auditoria (usuario_nombre, accion, entidad, descripcion, ip) VALUES (?,?,?,?,?)', ['Sistema', 'migrar', 'sistema', "Base de datos actualizada a la versión $ver", client_ip()]);
    }
}
