-- ============================================================
-- DATOS DE PRUEBA – Proyecto Restaurante
-- Ejecutar DESPUÉS de sentencias.sql
-- ============================================================

SET TIME ZONE 'America/Bogota';

-- ============================================================
-- ROLES
-- ============================================================
INSERT INTO Roles (nombre) VALUES ('administrador');  -- id 1
INSERT INTO Roles (nombre) VALUES ('maitre');          -- id 2
INSERT INTO Roles (nombre) VALUES ('mesero');          -- id 3
INSERT INTO Roles (nombre) VALUES ('cocinero');        -- id 4
INSERT INTO Roles (nombre) VALUES ('cliente');         -- id 5

-- ============================================================
-- USUARIOS (clave = digest('password', 'sha256'))
-- Login: admin / maitre1 / mesero1 / cocinero1 / cliente_N
-- Contraseña: password (para todos los de prueba)
-- ============================================================

-- Administrador
INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Admin Principal', 'admin', digest('password', 'sha256'), NOW());

-- Maitres
INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Carlos Maître', 'maitre1', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Laura Maître', 'maitre2', digest('password', 'sha256'), NOW());

-- Meseros
INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Pedro Mesero', 'mesero1', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Ana Mesero', 'mesero2', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Luis Mesero', 'mesero3', digest('password', 'sha256'), NOW());

-- Cocineros
INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Chef Ramírez', 'cocinero1', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Chef Gómez', 'cocinero2', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Chef Torres', 'cocinero3', digest('password', 'sha256'), NOW());

-- Clientes
INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Juan García',     'cliente1', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('María López',     'cliente2', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Carlos Pérez',    'cliente3', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Sofía Rodríguez', 'cliente4', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Diego Martínez',  'cliente5', digest('password', 'sha256'), NOW());

INSERT INTO Usuarios (nombre, login, clave, fecha_clave)
VALUES ('Valentina Ruiz',  'cliente6', digest('password', 'sha256'), NOW());

-- ============================================================
-- ACTUACIONES (asignación de roles a usuarios)
-- ============================================================

-- Administrador (usuario 1)
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (1, 1);

-- Maitres (usuarios 2, 3)
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (2, 2);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (2, 3);

-- Meseros (usuarios 4, 5, 6)
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (3, 4);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (3, 5);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (3, 6);

-- Cocineros (usuarios 7, 8, 9)
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (4, 7);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (4, 8);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (4, 9);

-- Clientes (usuarios 10..15)
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (5, 10);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (5, 11);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (5, 12);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (5, 13);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (5, 14);
INSERT INTO Actuaciones (rol_id, usuario_id) VALUES (5, 15);

-- ============================================================
-- MESAS
-- ============================================================
INSERT INTO Mesas (sillas) VALUES (2);   -- Mesa 1
INSERT INTO Mesas (sillas) VALUES (4);   -- Mesa 2
INSERT INTO Mesas (sillas) VALUES (4);   -- Mesa 3
INSERT INTO Mesas (sillas) VALUES (6);   -- Mesa 4
INSERT INTO Mesas (sillas) VALUES (2);   -- Mesa 5
INSERT INTO Mesas (sillas) VALUES (8);   -- Mesa 6
INSERT INTO Mesas (sillas) VALUES (3);   -- Mesa 7
INSERT INTO Mesas (sillas) VALUES (4);   -- Mesa 8

-- ============================================================
-- TIPOS DE PLATO
-- ============================================================
INSERT INTO Tipos (nombre) VALUES ('Entrada');       -- id 1
INSERT INTO Tipos (nombre) VALUES ('Plato fuerte');  -- id 2
INSERT INTO Tipos (nombre) VALUES ('Postre');        -- id 3
INSERT INTO Tipos (nombre) VALUES ('Bebida');        -- id 4

-- ============================================================
-- PLATOS
-- ============================================================

-- Entradas (tipo 1)
INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (1, 'Ensalada César',     'Lechuga romana, crutones, parmesano y aderezo César', INTERVAL '10 minutes', 15000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (1, 'Sopa de Tomate',     'Crema de tomate asado con albahaca fresca',            INTERVAL '15 minutes', 12000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (1, 'Carpaccio de Res',   'Finas láminas de res con alcaparras y limón',          INTERVAL '12 minutes', 22000);

-- Platos fuertes (tipo 2)
INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (2, 'Pollo a la Plancha', 'Pechuga de pollo con papa criolla y ensalada',         INTERVAL '25 minutes', 28000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (2, 'Filete de Res',      'Filete de res término medio con vegetales salteados',  INTERVAL '35 minutes', 45000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (2, 'Pasta Carbonara',    'Pasta con salsa cremosa, tocino y queso parmesano',    INTERVAL '20 minutes', 24000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (2, 'Salmón al Horno',    'Salmón con salsa de mantequilla de limón y arroz',     INTERVAL '30 minutes', 38000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (2, 'Bandeja Paisa',      'Frijoles, chicharrón, chorizo, arepa, huevo y carne',  INTERVAL '40 minutes', 32000);

-- Postres (tipo 3)
INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (3, 'Volcán de Chocolate', 'Bizcocho tibio con centro líquido de chocolate',       INTERVAL '15 minutes', 14000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (3, 'Cheesecake de Frutos Rojos', 'Tarta fría de queso con coulis de frutos rojos', INTERVAL '5 minutes', 13000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (3, 'Helado Artesanal',   'Tres bolas de helado con toppings a elección',         INTERVAL '5 minutes', 10000);

-- Bebidas (tipo 4)
INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (4, 'Limonada de Coco',   'Limonada natural con leche de coco',                   INTERVAL '5 minutes', 9000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (4, 'Jugo Natural',       'Jugo de fruta fresca a elección',                      INTERVAL '5 minutes', 8000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (4, 'Agua Mineral',       'Agua mineral con o sin gas 500ml',                     INTERVAL '1 minutes', 4000);

INSERT INTO Platos (tipo_id, nombre, descripcion, tiempo, precio)
VALUES (4, 'Café Americano',     'Café americano recién preparado',                      INTERVAL '5 minutes', 6000);

-- ============================================================
-- ESPECIALIDADES (cocineros asignados a platos)
-- Chef Ramírez (7): entradas y platos fuertes
-- Chef Gómez (8): platos fuertes
-- Chef Torres (9): platos fuertes y postres
-- ============================================================

-- Chef Ramírez (cocinero 7)
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (7, 1);  -- Ensalada César
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (7, 2);  -- Sopa de Tomate
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (7, 3);  -- Carpaccio de Res
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (7, 4);  -- Pollo a la Plancha
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (7, 5);  -- Filete de Res

-- Chef Gómez (cocinero 8)
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (8, 4);  -- Pollo a la Plancha
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (8, 6);  -- Pasta Carbonara
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (8, 7);  -- Salmón al Horno
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (8, 8);  -- Bandeja Paisa

-- Chef Torres (cocinero 9)
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (9, 7);  -- Salmón al Horno
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (9, 8);  -- Bandeja Paisa
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (9, 9);  -- Volcán de Chocolate
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (9, 10); -- Cheesecake
INSERT INTO Especialidades (cocinero_id, plato_id) VALUES (9, 11); -- Helado Artesanal

-- ============================================================
-- RESERVACIONES Y HORARIOS DE PRUEBA
-- (usando la fecha actual para que aparezcan hoy)
-- ============================================================

-- Reservaciones para el día de hoy
INSERT INTO Reservaciones (cliente_id, cantidad, estado)
VALUES (10, 2, 'reservada');  -- res 1: Juan García, mesa 1

INSERT INTO Horarios (mesa_id, reservacion_id, inicio)
VALUES (1, 1, NOW()::DATE + INTERVAL '12 hours');

INSERT INTO Reservaciones (cliente_id, cantidad, estado)
VALUES (11, 4, 'reservada');  -- res 2: María López, mesa 2

INSERT INTO Horarios (mesa_id, reservacion_id, inicio)
VALUES (2, 2, NOW()::DATE + INTERVAL '13 hours');

INSERT INTO Reservaciones (cliente_id, cantidad, estado)
VALUES (12, 6, 'reservada');  -- res 3: Carlos Pérez, mesa 4

INSERT INTO Horarios (mesa_id, reservacion_id, inicio)
VALUES (4, 3, NOW()::DATE + INTERVAL '20 hours');

INSERT INTO Reservaciones (cliente_id, cantidad, estado)
VALUES (13, 3, 'reservada');  -- res 4: Sofía Rodríguez, mesa 7

INSERT INTO Horarios (mesa_id, reservacion_id, inicio)
VALUES (7, 4, NOW()::DATE + INTERVAL '19 hours');

-- Reservación histórica (2025)
INSERT INTO Reservaciones (cliente_id, cantidad, estado)
VALUES (14, 2, 'liberada');  -- res 5: Diego Martínez (ya pasó)

INSERT INTO Horarios (mesa_id, reservacion_id, inicio)
VALUES (3, 5, '2025-11-15 18:00:00');

-- ============================================================
-- PEDIDOS Y ÓRDENES DE PRUEBA
-- ============================================================

-- Pedido 1: Juan García (cliente 10) atendido por mesero Pedro (4)
INSERT INTO Pedidos (cliente_id, mesero_id) VALUES (10, 4);

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (1, 1, 'entregado', 1);  -- Ensalada César x1

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (4, 1, 'entregado', 1);  -- Pollo a la Plancha x1

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (12, 1, 'entregado', 2); -- Limonada de Coco x2

-- Pedido 2: María López (cliente 11) atendida por mesera Ana (5)
INSERT INTO Pedidos (cliente_id, mesero_id) VALUES (11, 5);

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (5, 2, 'preparado', 2);  -- Filete de Res x2

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (9, 2, 'preparado', 2);  -- Volcán de Chocolate x2

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (13, 2, 'preparado', 2); -- Jugo Natural x2

-- Pedido 3: Carlos Pérez (cliente 12) atendido por mesero Luis (6)
INSERT INTO Pedidos (cliente_id, mesero_id) VALUES (12, 6);

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (8, 3, 'solicitado', 2);  -- Bandeja Paisa x2

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (2, 3, 'solicitado', 1);  -- Sopa de Tomate x1

INSERT INTO Ordenes (plato_id, pedido_id, estado, cantidad)
VALUES (14, 3, 'solicitado', 3); -- Agua Mineral x3

-- ============================================================
-- VERIFICACIÓN
-- ============================================================
SELECT 'Datos de prueba cargados correctamente.' AS estado;

-- Resumen de datos cargados
SELECT 'Roles'          AS tabla, COUNT(*) AS registros FROM Roles
UNION ALL
SELECT 'Usuarios',       COUNT(*) FROM Usuarios
UNION ALL
SELECT 'Mesas',          COUNT(*) FROM Mesas
UNION ALL
SELECT 'Platos',         COUNT(*) FROM Platos
UNION ALL
SELECT 'Especialidades', COUNT(*) FROM Especialidades
UNION ALL
SELECT 'Reservaciones',  COUNT(*) FROM Reservaciones
UNION ALL
SELECT 'Horarios',       COUNT(*) FROM Horarios
UNION ALL
SELECT 'Pedidos',        COUNT(*) FROM Pedidos
UNION ALL
SELECT 'Ordenes',        COUNT(*) FROM Ordenes;
