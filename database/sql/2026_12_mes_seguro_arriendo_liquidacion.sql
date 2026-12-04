-- Mes de seguro de arriendo usado en la liquidación al inversionista.
-- Cuando el arrendatario no paga y el pago al propietario se cubre con el
-- seguro de arriendo, se registra a qué mes del seguro corresponde (1, 2 o 3).
-- Se elige al imprimir o enviar el comprobante y se muestra en el PDF.
-- NULL = la liquidación no usa seguro de arriendo.
-- Script manual: revisar y ejecutar directamente en MySQL (no es una
-- migración de Laravel).

ALTER TABLE estados_pagos_mandatarios
    ADD COLUMN mesSeguroArriendo TINYINT UNSIGNED NULL AFTER valorSeguroArriendo;

-- Verificación
SHOW COLUMNS FROM estados_pagos_mandatarios LIKE 'mesSeguroArriendo';
