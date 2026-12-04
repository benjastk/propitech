-- "Facturar a" otra persona: RUT opcional por mandato al que se emite la
-- factura de la comisión en vez del propietario (ej. familiares que se
-- reparten las propiedades). La persona debe existir en `users`; sus datos
-- tributarios se toman del SII (dte_contribuyentes) y de su ficha.
-- NULL = se factura al propietario (comportamiento por defecto).
-- Se guarda normalizado: sin puntos, con guion y K mayúscula (12345678-K).

START TRANSACTION;

ALTER TABLE mandatos_propiedad
    ADD COLUMN rutFacturacion VARCHAR(12) NULL AFTER razonSocialFacturaPropietario;

COMMIT;
