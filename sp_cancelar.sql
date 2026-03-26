DROP PROCEDURE IF EXISTS sp_cancelar_venta;
DELIMITER $$

CREATE PROCEDURE sp_cancelar_venta(
    IN p_venta_id INT
)
BEGIN
    DECLARE v_estatus VARCHAR(40);

  
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;


    SELECT estatus
      INTO v_estatus
      FROM venta
     WHERE id = p_venta_id
     FOR UPDATE;

    IF v_estatus IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La venta no existe.';
    END IF;

    IF UPPER(v_estatus) = 'CANCELADA' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La venta ya está cancelada.';
    END IF;


    UPDATE producto p
    JOIN venta_detalle vd
      ON vd.producto_id = p.id
     SET p.stock = p.stock + vd.cantidad
   WHERE vd.venta_id = p_venta_id;

 
    UPDATE venta
       SET estatus = 'CANCELADA'
     WHERE id = p_venta_id;

    COMMIT;
END$$
DELEMITER;

