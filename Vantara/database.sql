-- ============================================
-- VANTARA 2.0 — Database Schema
-- Hotel Platform with AI WhatsApp Integration
-- ============================================

CREATE DATABASE IF NOT EXISTS vantara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vantara;

-- Hotels
CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, slug VARCHAR(255) UNIQUE,
    description TEXT, address TEXT, city VARCHAR(100), state VARCHAR(100),
    country VARCHAR(100) DEFAULT 'México', phone VARCHAR(50), whatsapp VARCHAR(50),
    email VARCHAR(255), logo VARCHAR(500), cover_image VARCHAR(500),
    checkin_time TIME DEFAULT '15:00:00', checkout_time TIME DEFAULT '12:00:00',
    stars INT DEFAULT 4, amenities LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Users (Hotel Staff)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
    role ENUM('admin','manager','receptionist','staff','housekeeper','technician') DEFAULT 'receptionist',
    avatar VARCHAR(500), is_active TINYINT(1) DEFAULT 1, last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Room Types
CREATE TABLE IF NOT EXISTS room_types (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, name VARCHAR(100) NOT NULL,
    description TEXT, base_price DECIMAL(10,2) NOT NULL, max_guests INT DEFAULT 2,
    amenities LONGTEXT, image VARCHAR(500), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Rooms
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, room_type_id INT NOT NULL,
    room_number VARCHAR(20) NOT NULL, floor INT DEFAULT 1,
    status ENUM('available','occupied','maintenance','cleaning','inspected','dirty') DEFAULT 'available',
    notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE,
    UNIQUE KEY unique_room (hotel_id, room_number)
) ENGINE=InnoDB;

-- Guests
CREATE TABLE IF NOT EXISTS guests (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, name VARCHAR(255) NOT NULL,
    phone VARCHAR(50), whatsapp VARCHAR(50), email VARCHAR(255), country VARCHAR(100),
    id_type VARCHAR(50), id_number VARCHAR(100), id_photo VARCHAR(500),
    notes TEXT, vip TINYINT(1) DEFAULT 0, total_stays INT DEFAULT 0,
    digital_checkin_done TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Reservations
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, guest_id INT NOT NULL,
    room_id INT, room_type_id INT NOT NULL, confirmation_code VARCHAR(20) UNIQUE,
    check_in DATE NOT NULL, check_out DATE NOT NULL, guests_count INT DEFAULT 1,
    status ENUM('pending','confirmed','checked_in','checked_out','cancelled','no_show') DEFAULT 'pending',
    source ENUM('whatsapp','web','phone','walkin','ota') DEFAULT 'whatsapp',
    total_price DECIMAL(10,2), notes TEXT, special_requests TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Messages (Chat History)
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, guest_id INT NOT NULL,
    direction ENUM('incoming','outgoing') NOT NULL, content TEXT NOT NULL,
    message_type ENUM('text','image','document','location','system') DEFAULT 'text',
    intent VARCHAR(100), is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
    INDEX idx_guest_messages (guest_id, created_at)
) ENGINE=InnoDB;

-- Room Service Requests
CREATE TABLE IF NOT EXISTS service_requests (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, guest_id INT NOT NULL,
    reservation_id INT, type ENUM('room_service','housekeeping','maintenance','concierge','spa','laundry','transport','other') NOT NULL,
    title VARCHAR(255) NOT NULL, description TEXT,
    status ENUM('pending','in_progress','completed','cancelled') DEFAULT 'pending',
    priority ENUM('low','normal','high','urgent') DEFAULT 'normal',
    assigned_to INT, completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Events
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, title VARCHAR(255) NOT NULL,
    description TEXT, event_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME,
    location VARCHAR(255), image VARCHAR(500), max_capacity INT, is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Event Invitations
CREATE TABLE IF NOT EXISTS event_invitations (
    id INT AUTO_INCREMENT PRIMARY KEY, event_id INT NOT NULL, guest_id INT NOT NULL,
    status ENUM('pending','accepted','declined') DEFAULT 'pending',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, responded_at TIMESTAMP NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
    UNIQUE KEY unique_invitation (event_id, guest_id)
) ENGINE=InnoDB;

-- ============================================
-- NEW TABLES FOR VANTARA 2.0
-- ============================================

-- Housekeeping Tasks
CREATE TABLE IF NOT EXISTS housekeeping_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, room_id INT NOT NULL,
    assigned_to INT, status ENUM('dirty','cleaning','clean','inspected') DEFAULT 'dirty',
    priority ENUM('low','normal','high','urgent') DEFAULT 'normal',
    notes TEXT, started_at TIMESTAMP NULL, completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lost & Found
CREATE TABLE IF NOT EXISTS lost_found (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, room_id INT,
    reported_by INT, item_description VARCHAR(500) NOT NULL, location_found VARCHAR(255),
    status ENUM('found','claimed','disposed') DEFAULT 'found', claimed_by VARCHAR(255),
    photo VARCHAR(500), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Work Orders (Maintenance)
CREATE TABLE IF NOT EXISTS work_orders (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, room_id INT,
    category ENUM('plumbing','electrical','hvac','furniture','painting','general') DEFAULT 'general',
    title VARCHAR(255) NOT NULL, description TEXT,
    priority ENUM('low','normal','high','urgent') DEFAULT 'normal',
    status ENUM('open','assigned','in_progress','completed','closed') DEFAULT 'open',
    assigned_to INT, estimated_cost DECIMAL(10,2), actual_cost DECIMAL(10,2),
    started_at TIMESTAMP NULL, completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- POS Products Catalog
CREATE TABLE IF NOT EXISTS pos_products (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL,
    category ENUM('restaurant','bar','spa','minibar','laundry','room_service','tours','other') NOT NULL,
    name VARCHAR(255) NOT NULL, description TEXT, price DECIMAL(10,2) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Folio Charges (billing per reservation)
CREATE TABLE IF NOT EXISTS folio_charges (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, reservation_id INT NOT NULL,
    product_id INT, description VARCHAR(500) NOT NULL, quantity INT DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL, total DECIMAL(10,2) NOT NULL,
    category VARCHAR(100), charged_by INT,
    status ENUM('active','void') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES pos_products(id) ON DELETE SET NULL,
    FOREIGN KEY (charged_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Guest Surveys
CREATE TABLE IF NOT EXISTS guest_surveys (
    id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, guest_id INT NOT NULL,
    reservation_id INT, overall_rating INT CHECK(overall_rating BETWEEN 1 AND 5),
    room_rating INT CHECK(room_rating BETWEEN 1 AND 5),
    service_rating INT CHECK(service_rating BETWEEN 1 AND 5),
    cleanliness_rating INT CHECK(cleanliness_rating BETWEEN 1 AND 5),
    comments TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL
) ENGINE=InnoDB;


-- ============================================
-- SEED DATA
-- ============================================

INSERT INTO hotels (name, slug, description, address, city, state, phone, whatsapp, email, checkin_time, checkout_time, stars, amenities) VALUES
('Hotel Grand Riviera', 'grand-riviera', 'Un hotel de lujo frente al mar con todas las comodidades para una estadía inolvidable.', 'Blvd. Kukulcán Km 12.5, Zona Hotelera', 'Cancún', 'Quintana Roo', '+52 998 123 4567', '+52 998 123 4567', 'info@grandriviera.com', '15:00:00', '12:00:00', 5,
'["WiFi Gratuito", "Piscina Infinity", "Spa & Wellness", "Restaurante Gourmet", "Bar en la Playa", "Gimnasio", "Estacionamiento", "Room Service 24h"]');

INSERT INTO users (hotel_id, name, email, password, role) VALUES
(1, 'Administrador', 'admin@vantara.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(1, 'María López', 'maria@vantara.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'housekeeper'),
(1, 'Carlos Técnico', 'carlos.t@vantara.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician');

INSERT INTO room_types (hotel_id, name, description, base_price, max_guests, amenities) VALUES
(1, 'Estándar', 'Habitación cómoda con vista al jardín.', 1500.00, 2, '["WiFi", "TV", "Aire Acondicionado", "Minibar", "Caja Fuerte"]'),
(1, 'Superior', 'Amplia habitación con balcón y vista parcial al mar.', 2500.00, 3, '["WiFi", "TV 55\"", "Aire Acondicionado", "Minibar", "Caja Fuerte", "Balcón", "Bata y Pantuflas"]'),
(1, 'Suite Junior', 'Suite elegante con sala de estar y vista panorámica al mar.', 4000.00, 3, '["WiFi", "Smart TV 65\"", "Aire Acondicionado", "Minibar Premium", "Caja Fuerte", "Balcón Privado", "Jacuzzi", "Bata y Pantuflas"]'),
(1, 'Suite Presidencial', 'Nuestra suite más exclusiva con terraza privada y servicio de mayordomo.', 8000.00, 4, '["WiFi Premium", "Smart TV 75\"", "Aire Acondicionado", "Bar Completo", "Caja Fuerte", "Terraza Privada", "Jacuzzi", "Servicio de Mayordomo", "Comedor Privado"]');

INSERT INTO rooms (hotel_id, room_type_id, room_number, floor, status) VALUES
(1,1,'101',1,'available'),(1,1,'102',1,'available'),(1,1,'103',1,'occupied'),(1,1,'104',1,'available'),(1,1,'105',1,'maintenance'),
(1,2,'201',2,'available'),(1,2,'202',2,'occupied'),(1,2,'203',2,'available'),(1,2,'204',2,'available'),
(1,3,'301',3,'available'),(1,3,'302',3,'occupied'),(1,3,'303',3,'available'),
(1,4,'401',4,'available'),(1,4,'402',4,'occupied');

INSERT INTO guests (hotel_id, name, phone, whatsapp, email, country, vip, total_stays) VALUES
(1,'María García López','+52 55 1234 5678','+52 55 1234 5678','maria.garcia@email.com','México',1,5),
(1,'Carlos Rodríguez Sánchez','+52 33 9876 5432','+52 33 9876 5432','carlos.rod@email.com','México',0,2),
(1,'Emily Johnson','+1 555 123 4567','+1 555 123 4567','emily.j@email.com','Estados Unidos',0,1),
(1,'Ana Martínez Flores','+52 81 5555 1234','+52 81 5555 1234','ana.mtz@email.com','México',1,8),
(1,'James Wilson','+44 20 7946 0958','+44 20 7946 0958','james.w@email.com','Reino Unido',0,1),
(1,'Sofía Hernández','+52 55 8888 7777','+52 55 8888 7777','sofia.h@email.com','México',0,3);

INSERT INTO reservations (hotel_id, guest_id, room_id, room_type_id, confirmation_code, check_in, check_out, guests_count, status, source, total_price, notes) VALUES
(1,1,3,1,'VNT-2026-001','2026-03-20','2026-03-25',2,'checked_in','whatsapp',7500.00,'Huésped frecuente, solicita almohadas extra'),
(1,2,7,2,'VNT-2026-002','2026-03-22','2026-03-26',2,'checked_in','whatsapp',10000.00,NULL),
(1,3,11,3,'VNT-2026-003','2026-03-21','2026-03-28',2,'checked_in','web',28000.00,'Celebración de aniversario'),
(1,4,14,4,'VNT-2026-004','2026-03-23','2026-03-30',3,'checked_in','phone',56000.00,'VIP - Arreglo floral en la habitación'),
(1,5,NULL,2,'VNT-2026-005','2026-03-28','2026-04-02',1,'confirmed','whatsapp',12500.00,NULL),
(1,6,NULL,1,'VNT-2026-006','2026-04-01','2026-04-05',2,'pending','whatsapp',6000.00,'Primera vez en el hotel');

INSERT INTO messages (hotel_id, guest_id, direction, content, message_type, intent, is_read) VALUES
(1,1,'incoming','¡Hola! Me gustaría saber los precios de sus habitaciones para la próxima semana.','text','quote_request',1),
(1,1,'outgoing','¡Hola María! 😊 Con gusto te comparto nuestras tarifas:\n\n🏨 *Estándar* - $1,500/noche\n🌊 *Superior* - $2,500/noche\n✨ *Suite Junior* - $4,000/noche\n👑 *Suite Presidencial* - $8,000/noche\n\n¿Te gustaría reservar alguna?','text','quote_response',1),
(1,6,'incoming','Hola, vi su hotel en Instagram y me encantó! ¿Tienen disponibilidad del 1 al 5 de abril?','text','availability_check',0),
(1,6,'outgoing','¡Hola Sofía! 🌟 Sí tenemos disponibilidad. ¿Qué tipo de habitación te interesa?','text','availability_response',0);

INSERT INTO service_requests (hotel_id, guest_id, reservation_id, type, title, description, status, priority) VALUES
(1,1,1,'room_service','Desayuno a la habitación','2 desayunos americanos, jugo de naranja y café.','completed','normal'),
(1,1,1,'housekeeping','Toallas adicionales','Solicita 4 toallas de baño adicionales.','in_progress','normal'),
(1,3,3,'room_service','Botella de champagne','Botella de Moët & Chandon para celebración.','pending','high'),
(1,4,4,'concierge','Reservación en restaurante','Mesa para 3 a las 8:00 PM.','completed','normal'),
(1,2,2,'maintenance','Aire acondicionado','El aire acondicionado no enfría correctamente.','in_progress','high');

INSERT INTO events (hotel_id, title, description, event_date, start_time, end_time, location, max_capacity, is_active) VALUES
(1,'Noche de Jazz en la Terraza','Jazz en vivo con copa de bienvenida.','2026-03-25','19:00:00','23:00:00','Terraza Sky Lounge',80,1),
(1,'Degustación de Tequila Premium','5 tequilas premium artesanales.','2026-03-26','18:00:00','20:00:00','Bar La Perla',30,1),
(1,'Pool Party Sunset','Fiesta en la piscina con DJ en vivo.','2026-03-28','16:00:00','22:00:00','Piscina Infinity',120,1);

INSERT INTO event_invitations (event_id, guest_id, status) VALUES
(1,1,'accepted'),(1,2,'pending'),(1,3,'accepted'),(2,1,'accepted'),(2,4,'accepted'),(3,1,'accepted'),(3,2,'accepted');

-- POS Products Seed
INSERT INTO pos_products (hotel_id, category, name, description, price) VALUES
(1,'restaurant','Desayuno Americano','Huevos, tocino, pan tostado, jugo y café',280.00),
(1,'restaurant','Cena Gourmet','Menú de 3 tiempos del chef',850.00),
(1,'bar','Cocktail Premium','Cocktail de la casa con licor premium',220.00),
(1,'bar','Botella de Vino','Vino tinto reserva de la casa',650.00),
(1,'spa','Masaje Relajante 60min','Masaje corporal relajante de 60 minutos',1200.00),
(1,'spa','Facial Hidratante','Tratamiento facial hidratante premium',800.00),
(1,'minibar','Minibar Restock','Recarga completa del minibar',350.00),
(1,'laundry','Lavandería Express','Servicio de lavandería express mismo día',150.00),
(1,'room_service','Room Service Nocturno','Cargo adicional por servicio nocturno',100.00),
(1,'tours','Tour a Chichén Itzá','Tour guiado con transporte incluido',1800.00);

-- Sample Folio Charges
INSERT INTO folio_charges (hotel_id, reservation_id, product_id, description, quantity, unit_price, total, category) VALUES
(1,1,1,'Desayuno Americano',2,280.00,560.00,'restaurant'),
(1,1,7,'Minibar Restock',1,350.00,350.00,'minibar'),
(1,3,4,'Botella de Vino',1,650.00,650.00,'bar'),
(1,3,5,'Masaje Relajante 60min',2,1200.00,2400.00,'spa'),
(1,4,2,'Cena Gourmet',3,850.00,2550.00,'restaurant');

-- Sample Work Orders
INSERT INTO work_orders (hotel_id, room_id, category, title, description, priority, status, assigned_to) VALUES
(1,5,'hvac','A/C no enfría','El aire acondicionado de la habitación 105 no enfría.','high','in_progress',3),
(1,3,'plumbing','Fuga en baño','Goteo leve en el grifo del lavabo.','normal','open',NULL);

-- Sample Housekeeping Tasks
INSERT INTO housekeeping_tasks (hotel_id, room_id, assigned_to, status, priority) VALUES
(1,1,'2','clean','normal'),(1,2,'2','dirty','normal'),(1,4,NULL,'dirty','high'),
(1,6,NULL,'cleaning','normal'),(1,8,'2','inspected','normal');
