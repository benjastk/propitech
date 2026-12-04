-- Caché de datos tributarios de receptores de factura (propietarios), tal
-- como los entrega el SII vía API Gateway. Se consulta una sola vez por RUT;
-- después la factura usa lo guardado. Se puede refrescar desde la pantalla
-- de facturación ("Actualizar datos SII").
--
-- giro:       glosa de la 1ª actividad económica recortada a 40 (como sii.cl).
--             NULL si el contribuyente no tiene inicio de actividades.
-- direccion/comuna/ciudad: desde el Portal MiPyme del SII (requiere clave
--             tributaria de un usuario de la empresa); NULL si no se consultó.

START TRANSACTION;

CREATE TABLE dte_contribuyentes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rut VARCHAR(12) NOT NULL,
    razonSocial VARCHAR(255) NULL,
    inicioActividades TINYINT(1) NOT NULL DEFAULT 0,
    giro VARCHAR(40) NULL,
    actividades TEXT NULL,
    direccion VARCHAR(255) NULL,
    comuna VARCHAR(100) NULL,
    ciudad VARCHAR(100) NULL,
    consultadoSituacion DATETIME NULL,
    consultadoDireccion DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY dte_contribuyentes_rut_unique (rut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Credenciales del Portal MiPyme del SII (RUT + clave tributaria de una
-- persona con acceso a la empresa emisora). La clave se guarda encriptada
-- con la APP_KEY de Laravel (Crypt), igual que la del certificado digital.
CREATE TABLE dte_credenciales_sii (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rut VARCHAR(12) NOT NULL,
    claveEncriptada TEXT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
