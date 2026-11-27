USE tupoint_mascotas;
-- Usuario de demostración. Cambia la contraseña tras la instalación.
INSERT INTO usuarios(nombre,correo,password_hash,rol) VALUES
('Administrador Demo','admin@tupoint.test','$2y$12$WrY0BXo0kspvDEqFa.W5yupNqunBkWOol4YDTlV9ZgDPYzDOK7nU6','admin'),
('Usuario Demo','demo@tupoint.test','$2y$12$WrY0BXo0kspvDEqFa.W5yupNqunBkWOol4YDTlV9ZgDPYzDOK7nU6','usuario')
ON DUPLICATE KEY UPDATE nombre=VALUES(nombre);
INSERT INTO reportes(usuario_id,tipo,nombre,especie,color,patron,pelo,orejas,descripcion,fecha_evento,latitud,longitud,direccion_referencia,contacto_nombre,contacto_telefono,contacto_correo,estado,atributos_json) VALUES
(2,'perdida','Luna','Perro','Marrón','manchas','corto','caídas','Perrita pequeña con collar rojo. Es muy dócil.','2026-10-08',-13.52310,-71.96720,'Wanchaq, cerca al mercado','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'encontrada','', 'Gato','Gris','rayado','medio','erguidas','Gato gris atigrado, se encontró junto a una plaza.','2026-10-09',-13.51890,-71.97810,'Santiago, plaza principal','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'perdida','Max','Perro','Negro','bicolor','corto','erguidas','Tiene una mancha blanca en el pecho.','2026-10-06',-13.53140,-71.94450,'San Sebastián, avenida principal','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'encontrada',NULL,'Perro','Canela','liso','corto','caídas','Perro mediano, sin collar, tranquilo.','2026-10-07',-13.53560,-71.96780,'Centro Histórico, cerca a plaza','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'perdida','Michi','Gato','Blanco','bicolor','largo','erguidas','Gata blanca con manchas negras en la cola.','2026-10-05',-13.50920,-71.96080,'Magisterio, parque vecinal','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'encontrada',NULL,'Gato','Negro','liso','corto','erguidas','Gatito negro encontrado cerca de viviendas.','2026-10-04',-13.54510,-71.93120,'San Jerónimo, zona residencial','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'perdida','Toby','Perro','Blanco','manchas','medio','caídas','Tiene manchas marrones en el lomo y responde a Toby.','2026-10-03',-13.52600,-71.98540,'Santiago, avenida Antonio Lorena','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'encontrada',NULL,'Perro','Marrón','bicolor','largo','caídas','Perro de pelo largo, collar azul.','2026-10-02',-13.51520,-71.95370,'San Blas, calle empedrada','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}'),
(2,'perdida','Nube','Gato','Gris','liso','corto','erguidas','Gato joven gris, ojos claros.','2026-10-01',-13.54100,-71.97600,'Ttio, cerca al parque','Usuario Demo','+51987654321','demo@tupoint.test','recuperada','{"demo":true}'),
(2,'encontrada',NULL,'Perro','Mixto','manchas','corto','semicaídas','Cachorro tricolor encontrado en una calle transitada.','2026-09-29',-13.50680,-71.97430,'Santa Ana, Cusco','Usuario Demo','+51987654321','demo@tupoint.test','activo','{"demo":true}');
-- Las fotos apuntan al placeholder incluido, para que los registros se vean sin imágenes reales.
INSERT INTO fotos(reporte_id,archivo,embedding) SELECT id,'assets/paw-placeholder.svg',NULL FROM reportes WHERE id NOT IN (SELECT reporte_id FROM fotos);
