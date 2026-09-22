-- Facturación electrónica (DTE) de comisión de mandatarios.
-- Script manual: revisar y ejecutar directamente en MySQL (no es una
-- migración de Laravel; este proyecto no gestiona el schema de esta BD con
-- `php artisan migrate`).
--
-- Ejecutar dentro de una transacción cuando el motor/engine lo soporte
-- (InnoDB) para poder revertir todo el script si algo falla a mitad de camino.

START TRANSACTION;

-- 1) Datos del propietario necesarios para facturar (GiroRecep/RznSocRecep
--    del XML del DTE). No hay webservice SII para autocompletar esto (se
--    investigó y confirmó que no existe uno accesible con certificado de
--    facturación electrónica), así que se capturan a mano una vez por
--    propietario en el formulario de mandato de administración.
--    razonSocialFacturaPropietario solo se usa si difiere de
--    nombrePropietario+apellidoPropietario (ej. el propietario es una
--    empresa, no una persona natural).
ALTER TABLE mandatos_propiedad
    ADD COLUMN giroPropietario VARCHAR(255) NULL AFTER rutPropietario,
    ADD COLUMN razonSocialFacturaPropietario VARCHAR(255) NULL AFTER giroPropietario;

-- 2) Enlace de cada estado de pago mandatario al DTE que lo facturó
--    (individual o agrupado). NULL = aún no facturado. El estado real del
--    flujo de negocio sigue siendo `idEstado` (ver punto 4), esta columna
--    solo apunta al detalle del documento emitido.
ALTER TABLE estados_pagos_mandatarios
    ADD COLUMN idDteDocumento INT NULL AFTER idEstado;

-- 3) Cabecera de cada DTE emitido (uno por emisión, sea individual o
--    agrupando hasta 10 estados de pago del mismo propietario).
CREATE TABLE dte_documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipoDte SMALLINT NOT NULL,
    folio INT NOT NULL,
    rutReceptor VARCHAR(20) NOT NULL,
    razonSocialReceptor VARCHAR(255) NOT NULL,
    giroReceptor VARCHAR(255) NULL,
    montoNeto INT NOT NULL,
    montoIva INT NOT NULL,
    montoTotal INT NOT NULL,
    trackIdSii VARCHAR(50) NULL,
    estadoSii VARCHAR(30) NULL,
    respuestaSiiGlosa TEXT NULL,
    xmlPath VARCHAR(500) NULL,
    fechaEmision DATETIME NOT NULL,
    idUsuarioEmisor INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FK lógica de estados_pagos_mandatarios.idDteDocumento hacia dte_documentos.id
ALTER TABLE estados_pagos_mandatarios
    ADD CONSTRAINT fk_estados_pagos_mandatarios_dte_documento
        FOREIGN KEY (idDteDocumento) REFERENCES dte_documentos(id);

-- 4) Control de folios (CAF) por tipo de documento.
CREATE TABLE dte_folios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipoDte SMALLINT NOT NULL,
    folioDesde INT NOT NULL,
    folioHasta INT NOT NULL,
    folioSiguiente INT NOT NULL,
    rutaArchivoCaf VARCHAR(500) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5) Certificado digital (.pfx) activo para firmar los DTE.
CREATE TABLE dte_certificados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rutaArchivo VARCHAR(500) NOT NULL,
    passwordEncriptado TEXT NOT NULL,
    fechaVencimiento DATE NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6) Nuevo estado FACTURADO en el catálogo `estados`, alcanzable solo desde
--    VALIDADO (idEstado=69). Se copian idTipoEstado/idUsuarioPropietarioEstado/
--    idColorEstado desde la fila de VALIDADO para mantener consistencia con
--    el resto del catálogo, en vez de adivinar esos valores.
--
--    IMPORTANTE: revisar antes de ejecutar que en esta base el idEstado de
--    VALIDADO efectivamente sea 69 (confirmado en el código de
--    MandatoAdministracionController.php de este checkout); si difiere,
--    ajustar el WHERE de abajo.
INSERT INTO estados (nombreEstado, idTipoEstado, idUsuarioPropietarioEstado, idEstadoDependiente, idColorEstado)
SELECT 'FACTURADO', idTipoEstado, idUsuarioPropietarioEstado, idEstado, idColorEstado
FROM estados
WHERE idEstado = 69;

-- Anotar aquí manualmente el idEstado resultante (SELECT LAST_INSERT_ID();
-- justo después de correr el INSERT de arriba) para usarlo en el código del
-- servicio de emisión (no se hardcodea en este script).
-- SELECT LAST_INSERT_ID() AS idEstadoFacturado;

COMMIT;
