-- =====================================================
-- INVPOS - Datos Semilla: Perfil Repuestos Automotrices
-- Ejecutar DESPUÉS de crear las tablas con newdb.sql
-- =====================================================

-- =====================================================
-- MARCAS DE AUTOS (Ordenadas alfabéticamente)
-- =====================================================

INSERT INTO `brand` (`id_brand`, `name_brand`, `description_brand`, `date_added`) VALUES
-- Marcas Americanas
(1, 'Chevrolet', 'General Motors - Vehículos americanos', NOW()),
(2, 'Ford', 'Ford Motor Company', NOW()),
(3, 'Dodge', 'Stellantis - Chrysler', NOW()),
(4, 'Jeep', 'Stellantis - Vehículos todoterreno', NOW()),
(5, 'Chrysler', 'Stellantis - Vehículos de lujo', NOW()),
(6, 'GMC', 'General Motors - Camionetas y SUV', NOW()),
(7, 'Cadillac', 'General Motors - Vehículos de lujo', NOW()),
(8, 'Buick', 'General Motors', NOW()),
(9, 'Lincoln', 'Ford - Vehículos de lujo', NOW()),
(10, 'RAM', 'Stellantis - Camionetas', NOW()),

-- Marcas Japonesas
(11, 'Toyota', 'Toyota Motor Corporation', NOW()),
(12, 'Honda', 'Honda Motor Company', NOW()),
(13, 'Nissan', 'Nissan Motor Corporation', NOW()),
(14, 'Mazda', 'Mazda Motor Corporation', NOW()),
(15, 'Mitsubishi', 'Mitsubishi Motors', NOW()),
(16, 'Suzuki', 'Suzuki Motor Corporation', NOW()),
(17, 'Subaru', 'Subaru Corporation', NOW()),
(18, 'Lexus', 'Toyota - Vehículos de lujo', NOW()),
(19, 'Acura', 'Honda - Vehículos de lujo', NOW()),
(20, 'Infiniti', 'Nissan - Vehículos de lujo', NOW()),
(21, 'Isuzu', 'Isuzu Motors - Camiones', NOW()),

-- Marcas Coreanas
(22, 'Hyundai', 'Hyundai Motor Company', NOW()),
(23, 'Kia', 'Kia Corporation', NOW()),
(24, 'SsangYong', 'SsangYong Motor', NOW()),
(25, 'Daewoo', 'GM Daewoo (ahora Chevrolet)', NOW()),

-- Marcas Europeas - Alemanas
(26, 'Volkswagen', 'Volkswagen AG', NOW()),
(27, 'Mercedes-Benz', 'Daimler AG - Vehículos de lujo', NOW()),
(28, 'BMW', 'Bayerische Motoren Werke - Lujo', NOW()),
(29, 'Audi', 'Volkswagen Group - Lujo', NOW()),
(30, 'Porsche', 'Volkswagen Group - Deportivos', NOW()),
(31, 'Opel', 'Stellantis (antes GM)', NOW()),

-- Marcas Europeas - Francesas
(32, 'Peugeot', 'Stellantis', NOW()),
(33, 'Renault', 'Groupe Renault', NOW()),
(34, 'Citroën', 'Stellantis', NOW()),

-- Marcas Europeas - Italianas
(35, 'Fiat', 'Stellantis', NOW()),
(36, 'Alfa Romeo', 'Stellantis', NOW()),
(37, 'Lancia', 'Stellantis', NOW()),

-- Marcas Europeas - Otras
(38, 'Volvo', 'Geely - Suecia', NOW()),
(39, 'SEAT', 'Volkswagen Group - España', NOW()),
(40, 'Skoda', 'Volkswagen Group - República Checa', NOW()),
(41, 'Land Rover', 'Tata Motors - Reino Unido', NOW()),
(42, 'Jaguar', 'Tata Motors - Reino Unido', NOW()),
(43, 'Mini', 'BMW Group - Reino Unido', NOW()),

-- Marcas Chinas
(44, 'Chery', 'Chery Automobile', NOW()),
(45, 'Geely', 'Geely Automobile', NOW()),
(46, 'Great Wall', 'Great Wall Motors', NOW()),
(47, 'BYD', 'Build Your Dreams - Eléctricos', NOW()),
(48, 'JAC', 'JAC Motors', NOW()),
(49, 'Haval', 'Great Wall Motors - SUV', NOW()),
(50, 'MG', 'SAIC Motor - Reino Unido/China', NOW()),

-- Marcas de Repuestos Genéricos/Aftermarket
(51, 'Genérico', 'Repuestos genéricos/universales', NOW()),
(52, 'Bosch', 'Robert Bosch GmbH - Autopartes', NOW()),
(53, 'Denso', 'Denso Corporation - Autopartes', NOW()),
(54, 'NGK', 'NGK Spark Plug - Bujías', NOW()),
(55, 'Monroe', 'Tenneco - Amortiguadores', NOW()),
(56, 'Brembo', 'Brembo S.p.A. - Frenos', NOW()),
(57, 'Valeo', 'Valeo - Autopartes', NOW()),
(58, 'Gates', 'Gates Corporation - Correas', NOW()),
(59, 'Dayco', 'Dayco Products - Correas', NOW()),
(60, 'ACDelco', 'General Motors - Autopartes', NOW()),
(61, 'Motorcraft', 'Ford - Autopartes', NOW()),
(62, 'Mopar', 'Stellantis - Autopartes', NOW()),
(63, 'SKF', 'SKF Group - Rodamientos', NOW()),
(64, 'Febi Bilstein', 'Febi - Autopartes', NOW()),
(65, 'Mann Filter', 'Mann+Hummel - Filtros', NOW()),
(66, 'Mobil', 'ExxonMobil - Lubricantes', NOW()),
(67, 'Castrol', 'BP - Lubricantes', NOW()),
(68, 'Shell', 'Shell - Lubricantes', NOW()),
(69, 'Pennzoil', 'Shell - Lubricantes', NOW()),
(70, 'Valvoline', 'Valvoline - Lubricantes', NOW());

-- =====================================================
-- CATEGORÍAS DE REPUESTOS AUTOMOTRICES
-- =====================================================

INSERT INTO `categorias` (`id_categoria`, `nombre_categoria`, `descripcion_categoria`, `date_added`) VALUES
-- Motor
(1, 'Motor - Partes Internas', 'Pistones, bielas, cigüeñal, válvulas, árbol de levas', NOW()),
(2, 'Motor - Culata', 'Culata, juntas de culata, retenes de válvulas', NOW()),
(3, 'Motor - Distribución', 'Correa/cadena de tiempo, tensores, poleas, kit de distribución', NOW()),
(4, 'Motor - Filtros', 'Filtro de aceite, aire, combustible, cabina', NOW()),
(5, 'Motor - Bujías y Encendido', 'Bujías, cables, bobinas de encendido, distribuidor', NOW()),
(6, 'Motor - Sensores', 'Sensor O2, MAP, MAF, TPS, temperatura, posición cigüeñal', NOW()),
(7, 'Motor - Inyección', 'Inyectores, bomba de combustible, riel de inyectores, regulador presión', NOW()),

-- Sistema de Enfriamiento
(8, 'Enfriamiento - Radiador', 'Radiador, mangueras, tapas, depósito expansión', NOW()),
(9, 'Enfriamiento - Bomba de Agua', 'Bomba de agua, termostato, carcasa termostato', NOW()),
(10, 'Enfriamiento - Ventilador', 'Electro ventilador, aspas, motor ventilador, relay', NOW()),

-- Sistema de Frenos
(11, 'Frenos - Pastillas', 'Pastillas de freno delanteras y traseras', NOW()),
(12, 'Frenos - Discos', 'Discos de freno, tambores', NOW()),
(13, 'Frenos - Caliper', 'Calipers, pistones, kit de reparación caliper', NOW()),
(14, 'Frenos - Sistema Hidráulico', 'Bomba de freno, cilindro maestro, mangueras de freno, líquido', NOW()),
(15, 'Frenos - ABS', 'Módulo ABS, sensores ABS, anillo reluctor', NOW()),

-- Suspensión
(16, 'Suspensión - Amortiguadores', 'Amortiguadores delanteros y traseros, bases', NOW()),
(17, 'Suspensión - Resortes', 'Espirales, muelles, hojas de resorte', NOW()),
(18, 'Suspensión - Brazos', 'Brazos de control, mesetas, horquillas', NOW()),
(19, 'Suspensión - Rótulas', 'Rótulas superiores e inferiores, terminales', NOW()),
(20, 'Suspensión - Bujes', 'Bujes de suspensión, silent blocks, gomas', NOW()),
(21, 'Suspensión - Barra Estabilizadora', 'Barra estabilizadora, ligas, bujes de barra', NOW()),

-- Dirección
(22, 'Dirección - Cremallera', 'Cremallera de dirección, kit de reparación', NOW()),
(23, 'Dirección - Bomba Hidráulica', 'Bomba de dirección, mangueras, depósito', NOW()),
(24, 'Dirección - Terminales', 'Terminales de dirección, bieletas, rotulas de dirección', NOW()),
(25, 'Dirección - Columna', 'Columna de dirección, cruceta, volante', NOW()),

-- Transmisión
(26, 'Transmisión - Embrague', 'Kit de embrague, disco, plato, collarín, volante motor', NOW()),
(27, 'Transmisión - Caja de Cambios', 'Sincronizadores, rodamientos, sellos, aceite', NOW()),
(28, 'Transmisión - Cardán', 'Cardan, crucetas, manchones, soporte central', NOW()),
(29, 'Transmisión - Diferencial', 'Corona y piñón, rodamientos, sellos, aceite', NOW()),
(30, 'Transmisión - Ejes/Homocineticos', 'Ejes, puntas de eje, guardapolvos, tripoide', NOW()),

-- Sistema Eléctrico
(31, 'Eléctrico - Batería', 'Baterías, bornes, cables de batería', NOW()),
(32, 'Eléctrico - Alternador', 'Alternador, regulador de voltaje, polea', NOW()),
(33, 'Eléctrico - Motor de Arranque', 'Motor de arranque, bendix, solenoide', NOW()),
(34, 'Eléctrico - Luces', 'Bombillos, faros, stops, direccionales, LED', NOW()),
(35, 'Eléctrico - Fusibles y Relays', 'Fusibles, portafusibles, relays, cajas de fusibles', NOW()),
(36, 'Eléctrico - Cableado', 'Arnés de cables, conectores, terminales', NOW()),

-- Aire Acondicionado
(37, 'A/C - Compresor', 'Compresor de aire acondicionado, embrague compresor', NOW()),
(38, 'A/C - Condensador', 'Condensador, ventilador condensador', NOW()),
(39, 'A/C - Evaporador', 'Evaporador, válvula de expansión, filtro secador', NOW()),
(40, 'A/C - Gas y Accesorios', 'Gas refrigerante R134a, aceite compresor, mangueras', NOW()),

-- Escape
(41, 'Escape - Catalizador', 'Catalizador, sensor O2, convertidor catalítico', NOW()),
(42, 'Escape - Silenciador', 'Silenciador, resonador, tubo de escape', NOW()),
(43, 'Escape - Múltiple', 'Múltiple de escape, empacaduras, studs', NOW()),

-- Carrocería y Exteriores
(44, 'Carrocería - Paragolpes', 'Parachoques delantero y trasero, molduras', NOW()),
(45, 'Carrocería - Espejos', 'Espejos laterales, retrovisor, vidrios de espejo', NOW()),
(46, 'Carrocería - Faros', 'Faros delanteros, neblineros, luz de día', NOW()),
(47, 'Carrocería - Stops', 'Stops traseros, tercera luz de freno', NOW()),
(48, 'Carrocería - Guardafangos', 'Guardafangos, lodera, protectores', NOW()),
(49, 'Carrocería - Capó y Puertas', 'Capó, puertas, tapa maleta, bisagras', NOW()),
(50, 'Carrocería - Vidrios', 'Parabrisas, vidrios laterales, luneta', NOW()),

-- Interior
(51, 'Interior - Tablero', 'Tablero, guantera, molduras interiores', NOW()),
(52, 'Interior - Asientos', 'Asientos, fundas, cinturones de seguridad', NOW()),
(53, 'Interior - Alfombras', 'Alfombras, tapetes, insonorizante', NOW()),

-- Ruedas
(54, 'Ruedas - Cauchos', 'Cauchos/neumáticos, válvulas de aire', NOW()),
(55, 'Ruedas - Rines', 'Rines de acero, de aluminio, tapas', NOW()),
(56, 'Ruedas - Rodamientos', 'Rodamientos de rueda, mazas, tuercas de rueda', NOW()),

-- Lubricantes y Fluidos
(57, 'Lubricantes - Aceite Motor', 'Aceite de motor sintético, semi-sintético, mineral', NOW()),
(58, 'Lubricantes - Aceite Transmisión', 'Aceite de caja, ATF, aceite diferencial', NOW()),
(59, 'Lubricantes - Refrigerante', 'Anticongelante, refrigerante, agua destilada', NOW()),
(60, 'Lubricantes - Líquido Frenos', 'Líquido de frenos DOT 3, DOT 4, DOT 5.1', NOW()),
(61, 'Lubricantes - Dirección', 'Aceite de dirección hidráulica', NOW()),
(62, 'Lubricantes - Grasas', 'Grasa para rodamientos, multiusos, grafitada', NOW()),

-- Accesorios
(63, 'Accesorios - Audio', 'Radios, parlantes, amplificadores, subwoofer', NOW()),
(64, 'Accesorios - Seguridad', 'Alarmas, GPS, cámaras, sensores estacionamiento', NOW()),
(65, 'Accesorios - Limpieza', 'Líquido limpiaparabrisas, cera, pulimento', NOW()),

-- Herramientas
(66, 'Herramientas - Manuales', 'Llaves, dados, destornilladores, alicates', NOW()),
(67, 'Herramientas - Diagnóstico', 'Scanner, multímetro, probadores', NOW()),
(68, 'Herramientas - Elevación', 'Gatos, torres, rampas, plumas', NOW());

-- =====================================================
-- ACTUALIZAR AUTO_INCREMENT DE LAS TABLAS
-- =====================================================

ALTER TABLE `brand` AUTO_INCREMENT = 71;
ALTER TABLE `categorias` AUTO_INCREMENT = 69;
