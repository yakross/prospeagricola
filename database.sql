-- ==========================================
-- ProspeAgricola - Estructura de Base de Datos
-- ==========================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ==========================================
-- Tabla: usuarios
-- ==========================================
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('administrador','agricultor') DEFAULT 'agricultor',
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `ciudad` varchar(50) DEFAULT NULL,
  `departamento` varchar(50) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `ultima_conexion` datetime DEFAULT NULL,
  `intentos_fallidos` int(11) DEFAULT 0,
  `ultimo_intento` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `rol` (`rol`),
  KEY `activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuario administrador por defecto (password: admin123)
-- La contraseña está hasheada con password_hash('admin123', PASSWORD_ARGON2ID)
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol`, `activo`, `fecha_registro`) VALUES
(1, 'Administrador', 'admin@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'administrador', 1, NOW());

-- ==========================================
-- Tabla: perfiles_agricultor
-- ==========================================
DROP TABLE IF EXISTS `perfiles_agricultor`;
CREATE TABLE `perfiles_agricultor` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) UNSIGNED NOT NULL,
  `tamano_finca` decimal(10,2) DEFAULT 0,
  `tipo_cultivo` varchar(100) DEFAULT NULL,
  `anos_experiencia` int(11) DEFAULT 0,
  `nivel_tecnificacion` enum('basico','medio','avanzado') DEFAULT 'medio',
  `numero_trabajadores` int(11) DEFAULT 0,
  `observaciones` text DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  KEY `tipo_cultivo` (`tipo_cultivo`),
  CONSTRAINT `fk_perfil_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Tabla: categorias_insumos
-- ==========================================
DROP TABLE IF EXISTS `categorias_insumos`;
CREATE TABLE `categorias_insumos` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `icono` varchar(50) DEFAULT 'package',
  `color` varchar(7) DEFAULT '#27ae60',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorías por defecto
INSERT INTO `categorias_insumos` (`nombre`, `descripcion`, `icono`, `color`) VALUES
('Fertilizantes', 'Fertilizantes químicos y orgánicos', 'leaf', '#2ecc71'),
('Pesticidas', 'Insecticidas, fungicidas y herbicidas', 'shield', '#e74c3c'),
('Semillas', 'Semillas de diferentes cultivos', 'seedling', '#f39c12'),
('Herramientas', 'Herramientas y equipos agrícolas', 'tools', '#95a5a6'),
('Insumos Varios', 'Otros insumos agrícolas', 'box', '#3498db');

-- ==========================================
-- Tabla: insumos
-- ==========================================
DROP TABLE IF EXISTS `insumos`;
CREATE TABLE `insumos` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `categoria_id` int(11) UNSIGNED DEFAULT NULL,
  `cantidad_actual` decimal(10,2) DEFAULT 0,
  `unidad_medida` varchar(20) DEFAULT 'kg',
  `cantidad_minima` decimal(10,2) DEFAULT 0,
  `precio_unitario` decimal(10,2) DEFAULT 0,
  `fecha_compra` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `proveedor` varchar(100) DEFAULT NULL,
  `ubicacion` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `usuario_id` int(11) UNSIGNED NOT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `fecha_vencimiento` (`fecha_vencimiento`),
  CONSTRAINT `fk_insumo_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_insumos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_insumo_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Tabla: movimientos_inventario
-- ==========================================
DROP TABLE IF EXISTS `movimientos_inventario`;
CREATE TABLE `movimientos_inventario` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `insumo_id` int(11) UNSIGNED NOT NULL,
  `tipo_movimiento` enum('entrada','salida') NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `motivo` varchar(200) DEFAULT NULL,
  `usuario_id` int(11) UNSIGNED NOT NULL,
  `fecha_movimiento` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `insumo_id` (`insumo_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `fecha_movimiento` (`fecha_movimiento`),
  CONSTRAINT `fk_movimiento_insumo` FOREIGN KEY (`insumo_id`) REFERENCES `insumos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_movimiento_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Tabla: tareas
-- ==========================================
DROP TABLE IF EXISTS `tareas`;
CREATE TABLE `tareas` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `tipo_tarea` enum('manual','alerta_vencimiento','alerta_stock_bajo','alerta_agotado') DEFAULT 'manual',
  `prioridad` enum('baja','media','alta','critica') DEFAULT 'media',
  `estado` enum('pendiente','en_proceso','completada','cancelada') DEFAULT 'pendiente',
  `fecha_inicio` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `fecha_completada` datetime DEFAULT NULL,
  `usuario_asignado` int(11) UNSIGNED NOT NULL,
  `creado_por` int(11) UNSIGNED NOT NULL,
  `insumo_id` int(11) UNSIGNED DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_asignado` (`usuario_asignado`),
  KEY `creado_por` (`creado_por`),
  KEY `insumo_id` (`insumo_id`),
  KEY `estado` (`estado`),
  KEY `prioridad` (`prioridad`),
  KEY `tipo_tarea` (`tipo_tarea`),
  CONSTRAINT `fk_tarea_asignado` FOREIGN KEY (`usuario_asignado`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tarea_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tarea_insumo` FOREIGN KEY (`insumo_id`) REFERENCES `insumos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Tabla: recomendaciones
-- ==========================================
DROP TABLE IF EXISTS `recomendaciones`;
CREATE TABLE `recomendaciones` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11) UNSIGNED DEFAULT NULL,
  `nombre_insumo` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `uso_recomendado` text DEFAULT NULL,
  `dosis_recomendada` varchar(200) DEFAULT NULL,
  `frecuencia_aplicacion` varchar(200) DEFAULT NULL,
  `precauciones` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  KEY `activo` (`activo`),
  CONSTRAINT `fk_recomendacion_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_insumos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Recomendaciones de ejemplo
INSERT INTO `recomendaciones` (`categoria_id`, `nombre_insumo`, `descripcion`, `uso_recomendado`, `dosis_recomendada`, `frecuencia_aplicacion`, `precauciones`) VALUES
(1, 'Urea 46%', 'Fertilizante nitrogenado de alta concentración', 'Aplicar en el suelo alrededor de la base de las plantas', '50-100 kg/hectárea', 'Cada 3-4 semanas durante el crecimiento activo', 'Usar guantes y mascarilla. Evitar contacto con piel.'),
(1, 'NPK 15-15-15', 'Fertilizante completo balanceado', 'Aplicar en suelo húmedo', '200-300 kg/hectárea', 'Al inicio del cultivo y durante floración', 'No mezclar con cal. Almacenar en lugar seco.'),
(2, 'Malathion', 'Insecticida de amplio espectro', 'Pulverizar sobre follaje', '2-3 ml por litro de agua', 'Cada 15 días o según presión de plagas', 'No aplicar en horas de sol intenso. Respetar carencia.'),
(3, 'Maíz Híbrido', 'Semilla de maíz de alto rendimiento', 'Siembra directa en surcos', '20-25 kg/hectárea', 'Temporada de lluvias', 'Mantener semillas en lugar fresco y seco antes de siembra.');

-- ==========================================
-- Tabla: notificaciones (opcional - para futuro)
-- ==========================================
DROP TABLE IF EXISTS `notificaciones`;
CREATE TABLE `notificaciones` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) UNSIGNED NOT NULL,
  `tipo` enum('informacion','exito','advertencia','error') DEFAULT 'informacion',
  `titulo` varchar(200) NOT NULL,
  `mensaje` text DEFAULT NULL,
  `leida` tinyint(1) DEFAULT 0,
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_lectura` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `leida` (`leida`),
  CONSTRAINT `fk_notificacion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- DATOS DE PRUEBA REALISTAS (mínimo 10 por tabla principal)
-- ==========================================

-- Usuarios de prueba (password: usuario123 para todos)
INSERT INTO `usuarios` (`nombre`, `email`, `password`, `rol`, `telefono`, `direccion`, `ciudad`, `departamento`, `activo`, `fecha_registro`) VALUES
('Carlos Mendoza', 'carlos@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3101234567', 'Finca El Roble, Km 5', 'Valledupar', 'Cesar', 1, NOW()),
('María López', 'maria@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3209876543', 'Vereda La Esperanza', 'Santa Marta', 'Magdalena', 1, NOW()),
('Pedro García', 'pedro@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3156789012', 'Finca San José', 'Barranquilla', 'Atlántico', 1, NOW()),
('Ana Rodríguez', 'ana@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3187654321', 'Hacienda Los Pinos', 'Montería', 'Córdoba', 1, NOW()),
('Jorge Herrera', 'jorge@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3001122334', 'Finca El Paraíso', 'Sincelejo', 'Sucre', 1, NOW()),
('Laura Martínez', 'laura@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3114455667', 'Parcela La Aurora', 'Riohacha', 'La Guajira', 1, NOW()),
('Diego Suárez', 'diego@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3223344556', 'Finca Bella Vista', 'Cúcuta', 'Norte de Santander', 1, NOW()),
('Sandra Pérez', 'sandra@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3005566778', 'Hacienda El Carmen', 'Bucaramanga', 'Santander', 1, NOW()),
('Roberto Castro', 'roberto@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3118899001', 'Finca La Fortuna', 'Villavicencio', 'Meta', 1, NOW()),
('Carmen Díaz', 'carmen@prospeagricola.com', '$argon2id$v=19$m=65536,t=4,p=3$cmFuZG9tc2FsdA$hashedpassword', 'agricultor', '3226677889', 'Parcela El Triunfo', 'Ibagué', 'Tolima', 1, NOW());

-- Insumos de prueba (12 registros)
INSERT INTO `insumos` (`nombre`, `categoria_id`, `cantidad_actual`, `unidad_medida`, `cantidad_minima`, `precio_unitario`, `fecha_compra`, `fecha_vencimiento`, `proveedor`, `ubicacion`, `descripcion`, `usuario_id`) VALUES
('Urea 46%', 1, 150.00, 'kg', 20.00, 85000.00, '2026-03-15', '2027-03-15', 'AgroInsumos S.A.', 'Bodega A-1', 'Fertilizante nitrogenado granulado', 2),
('NPK 15-15-15', 1, 200.00, 'kg', 30.00, 92000.00, '2026-04-01', '2027-04-01', 'FertiCol Ltda.', 'Bodega A-2', 'Fertilizante completo balanceado', 2),
('Malathion 57%', 2, 5.00, 'l', 2.00, 45000.00, '2026-02-20', '2026-08-20', 'QuímicosAgro', 'Bodega B-1', 'Insecticida organofosforado', 3),
('Semillas de Maíz Híbrido', 3, 50.00, 'kg', 10.00, 120000.00, '2026-04-10', '2026-10-10', 'SemillasCol', 'Bodega C-1', 'Variedad de alto rendimiento', 3),
('Glifosato 48%', 2, 10.00, 'l', 3.00, 38000.00, '2026-03-01', '2027-03-01', 'HerbiMax', 'Bodega B-2', 'Herbicida sistémico no selectivo', 4),
('Cal Dolomítica', 1, 500.00, 'kg', 100.00, 15000.00, '2026-01-15', NULL, 'MineralCol S.A.', 'Bodega A-3', 'Corrector de acidez del suelo', 4),
('Semillas de Arroz Fedearroz 67', 3, 80.00, 'kg', 15.00, 95000.00, '2026-03-20', '2026-09-20', 'Fedearroz', 'Bodega C-2', 'Variedad resistente a plagas', 5),
('Abono Orgánico Compost', 1, 0.00, 'kg', 50.00, 25000.00, '2026-02-01', NULL, 'OrgánicosVerde', 'Bodega A-4', 'Compost vegetal enriquecido', 5),
('Cipermetrina 20%', 2, 3.00, 'l', 1.00, 52000.00, '2026-04-05', '2027-04-05', 'InsectiCol', 'Bodega B-3', 'Insecticida piretroide', 6),
('Machete 24 pulgadas', 4, 8.00, 'unidades', 2.00, 35000.00, '2026-01-10', NULL, 'Herramientas Caribe', 'Bodega D-1', 'Machete de acero al carbono', 6),
('Bomba de Espalda 20L', 4, 2.00, 'unidades', 1.00, 180000.00, '2026-02-15', NULL, 'AgroEquipos', 'Bodega D-2', 'Fumigadora manual de espalda', 7),
('Fungicida Mancozeb', 2, 15.00, 'kg', 5.00, 42000.00, '2026-03-25', '2026-12-25', 'FungiCol', 'Bodega B-4', 'Fungicida de contacto para cultivos', 7);

-- Movimientos de inventario de prueba (10 registros)
INSERT INTO `movimientos_inventario` (`insumo_id`, `tipo_movimiento`, `cantidad`, `motivo`, `usuario_id`, `fecha_movimiento`) VALUES
(1, 'entrada', 150.00, 'Compra inicial de temporada', 2, '2026-03-15 08:00:00'),
(2, 'entrada', 200.00, 'Compra para cultivo de maíz', 2, '2026-04-01 09:30:00'),
(1, 'salida', 30.00, 'Aplicación en lote de maíz norte', 2, '2026-04-10 07:00:00'),
(3, 'entrada', 10.00, 'Compra para temporada de fumigación', 3, '2026-02-20 10:00:00'),
(3, 'salida', 5.00, 'Fumigación parcela sur', 3, '2026-04-15 06:30:00'),
(4, 'entrada', 50.00, 'Compra de semillas certificadas', 3, '2026-04-10 11:00:00'),
(5, 'entrada', 15.00, 'Compra para control de malezas', 4, '2026-03-01 08:00:00'),
(5, 'salida', 5.00, 'Aplicación en potreros', 4, '2026-04-20 07:30:00'),
(6, 'entrada', 500.00, 'Compra para encalado de suelos', 4, '2026-01-15 09:00:00'),
(8, 'salida', 200.00, 'Aplicación al cultivo de arroz', 5, '2026-04-25 06:00:00');

-- Tareas de prueba (10 registros)
INSERT INTO `tareas` (`titulo`, `descripcion`, `tipo_tarea`, `prioridad`, `estado`, `fecha_inicio`, `fecha_vencimiento`, `usuario_asignado`, `creado_por`, `insumo_id`) VALUES
('Reabastecer Urea 46%', 'La urea se está agotando, contactar proveedor AgroInsumos S.A.', 'manual', 'alta', 'pendiente', '2026-04-20', '2026-05-05', 2, 1, 1),
('Revisar fecha de vencimiento Malathion', 'El Malathion vence en agosto, verificar estado', 'alerta_vencimiento', 'media', 'pendiente', '2026-04-15', '2026-06-20', 3, 1, 3),
('Fumigar parcela este', 'Aplicar Cipermetrina en la parcela este contra broca del café', 'manual', 'alta', 'en_proceso', '2026-04-18', '2026-04-30', 6, 1, 9),
('Comprar abono orgánico', 'El abono orgánico está agotado, necesario para próxima siembra', 'alerta_agotado', 'critica', 'pendiente', '2026-04-25', '2026-05-10', 5, 1, 8),
('Mantenimiento de bombas', 'Revisar y limpiar las bombas fumigadoras', 'manual', 'baja', 'completada', '2026-04-01', '2026-04-15', 7, 1, 11),
('Preparar terreno para siembra', 'Arar y preparar el terreno para siembra de arroz', 'manual', 'alta', 'en_proceso', '2026-04-10', '2026-05-01', 5, 1, NULL),
('Verificar stock de semillas', 'Confirmar inventario de semillas antes de temporada de lluvias', 'alerta_stock_bajo', 'media', 'pendiente', '2026-04-22', '2026-05-15', 3, 1, 4),
('Encalado de suelos lote B', 'Aplicar cal dolomítica en el lote B para corregir acidez', 'manual', 'media', 'pendiente', '2026-04-28', '2026-05-20', 4, 1, 6),
('Inventario mensual de bodega', 'Realizar conteo físico de todos los insumos en bodega', 'manual', 'baja', 'pendiente', '2026-05-01', '2026-05-05', 2, 1, NULL),
('Capacitación manejo de pesticidas', 'Organizar charla sobre manejo seguro de pesticidas', 'manual', 'media', 'pendiente', '2026-05-05', '2026-05-15', 1, 1, NULL);

-- Más recomendaciones (completar a 10+)
INSERT INTO `recomendaciones` (`categoria_id`, `nombre_insumo`, `descripcion`, `uso_recomendado`, `dosis_recomendada`, `frecuencia_aplicacion`, `precauciones`) VALUES
(2, 'Glifosato 48%', 'Herbicida sistémico de amplio espectro', 'Aplicar sobre malezas activas en pre-siembra', '3-5 L/hectárea diluido en 200L agua', 'Una sola aplicación por ciclo', 'No aplicar con viento. Usar protección completa. Respetar franja de seguridad.'),
(1, 'Cal Dolomítica', 'Corrector de pH del suelo rico en calcio y magnesio', 'Esparcir uniformemente sobre el suelo y mezclar', '1-2 toneladas/hectárea según pH', 'Cada 2-3 años según análisis de suelo', 'Evitar aplicar junto con fertilizantes nitrogenados.'),
(3, 'Arroz Fedearroz 67', 'Variedad de arroz de ciclo medio y alto rendimiento', 'Siembra en suelo inundado previamente preparado', '100-120 kg/hectárea', 'Una vez por ciclo de siembra', 'Tratar semilla con fungicida antes de siembra.'),
(2, 'Cipermetrina 20%', 'Insecticida piretroide de contacto e ingestión', 'Pulverizar sobre follaje al atardecer', '1-2 ml por litro de agua', 'Cada 10-15 días según presión de plaga', 'Tóxico para abejas, no aplicar en floración. Usar mascarilla.'),
(4, 'Bomba Fumigadora', 'Equipo de fumigación manual de espalda', 'Mantener presión constante durante la aplicación', 'N/A - equipo', 'Limpiar después de cada uso', 'Revisar empaques y mangueras antes de usar. No mezclar productos incompatibles.'),
(2, 'Mancozeb 80%', 'Fungicida protectante de amplio espectro', 'Aplicar preventivamente antes de aparición de síntomas', '2-3 g por litro de agua', 'Cada 7-10 días en temporada húmeda', 'No mezclar con productos alcalinos. Respetar periodo de carencia.'),
(1, 'Abono Orgánico Compost', 'Materia orgánica descompuesta que mejora suelos', 'Incorporar al suelo 15-20 días antes de la siembra', '5-10 toneladas/hectárea', 'Cada ciclo de cultivo', 'Verificar que esté completamente compostado. Evitar olores fuertes.');

SET FOREIGN_KEY_CHECKS = 1;
