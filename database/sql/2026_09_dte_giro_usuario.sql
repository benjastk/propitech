-- Mueve la captura de giro/razón social de facturación desde el formulario
-- de mandato al formulario de Usuario (dato maestro de la persona, no de
-- cada mandato). mandatos_propiedad.giroPropietario/razonSocialFacturaPropietario
-- (creadas en 2026_09_dte_facturacion_mandatarios.sql) se mantienen como
-- snapshot autocompletado por RUT, igual que nombrePropietario/apellidoPropietario.

START TRANSACTION;

ALTER TABLE users
    ADD COLUMN giro VARCHAR(255) NULL AFTER profesion,
    ADD COLUMN razonSocialFactura VARCHAR(255) NULL AFTER giro;

COMMIT;
