CREATE DATABASE IF NOT EXISTS senorder_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE senorder_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS documents;
DROP TABLE IF EXISTS shipment_tracking;
DROP TABLE IF EXISTS shipments;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_supplier_quotes;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS quotes;
DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS supplier_types;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id INT UNSIGNED NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(255) NULL,
  status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role
    FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visitor_name VARCHAR(150) NOT NULL,
  visitor_phone VARCHAR(30) NULL,
  visitor_email VARCHAR(150) NOT NULL,
  preferred_channel ENUM('email', 'whatsapp') NOT NULL DEFAULT 'email',
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  reply_text TEXT NULL,
  replied_by INT UNSIGNED NULL,
  replied_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE clients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_code VARCHAR(30) NOT NULL UNIQUE,
  company_name VARCHAR(150) NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  country VARCHAR(100) NOT NULL,
  city VARCHAR(100) NULL,
  address TEXT NULL,
  preferred_language VARCHAR(10) NOT NULL DEFAULT 'fr',
  notes TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_clients_email UNIQUE (email),
  CONSTRAINT fk_clients_created_by
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE supplier_types (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_code VARCHAR(30) NOT NULL UNIQUE,
  supplier_type_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  contact_name VARCHAR(150) NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  wechat_number VARCHAR(100) NULL,
  platform_link VARCHAR(255) NULL,
  city VARCHAR(100) NULL,
  province VARCHAR(100) NULL,
  country VARCHAR(100) NOT NULL DEFAULT 'China',
  product_categories VARCHAR(255) NULL,
  trust_level ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  usual_lead_time_days INT UNSIGNED NULL,
  payment_terms VARCHAR(255) NULL,
  internal_notes TEXT NULL,
  last_negotiation_date DATE NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_suppliers_type
    FOREIGN KEY (supplier_type_id) REFERENCES supplier_types(id),
  CONSTRAINT fk_suppliers_created_by
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_number VARCHAR(30) NOT NULL UNIQUE,
  client_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NULL,
  product_name VARCHAR(150) NOT NULL,
  product_description TEXT NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  specifications TEXT NULL,
  estimated_budget DECIMAL(12,2) NULL,
  desired_deadline DATE NULL,
  destination_country VARCHAR(100) NOT NULL,
  destination_city VARCHAR(100) NULL,
  status ENUM('received', 'quoted', 'validated', 'cancelled') NOT NULL DEFAULT 'received',
  source_channel ENUM('web', 'admin', 'whatsapp', 'wechat', 'other') NOT NULL DEFAULT 'web',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_requests_client
    FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_requests_created_by
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE quotes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quote_number VARCHAR(30) NOT NULL UNIQUE,
  request_id INT UNSIGNED NOT NULL,
  prepared_by INT UNSIGNED NULL,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  service_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  logistics_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency_code CHAR(3) NOT NULL DEFAULT 'USD',
  validity_date DATE NULL,
  status ENUM('draft', 'sent', 'accepted', 'rejected', 'expired') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_quotes_request
    FOREIGN KEY (request_id) REFERENCES requests(id),
  CONSTRAINT fk_quotes_prepared_by
    FOREIGN KEY (prepared_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(30) NOT NULL UNIQUE,
  request_id INT UNSIGNED NULL,
  quote_id INT UNSIGNED NULL,
  client_id INT UNSIGNED NOT NULL,
  assigned_to INT UNSIGNED NULL,
  currency_code CHAR(3) NOT NULL DEFAULT 'USD',
  purchase_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  service_fee_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  logistics_fee_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  final_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  margin_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status ENUM(
    'request_received',
    'quote_sent',
    'deposit_received',
    'sourcing_in_progress',
    'supplier_order_validated',
    'production_preparation',
    'received_in_china_warehouse',
    'quality_control',
    'packages_grouped',
    'shipping_in_progress',
    'arrived_in_destination_country',
    'delivered',
    'closed',
    'cancelled'
  ) NOT NULL DEFAULT 'request_received',
  expected_delivery_date DATE NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_request
    FOREIGN KEY (request_id) REFERENCES requests(id),
  CONSTRAINT fk_orders_quote
    FOREIGN KEY (quote_id) REFERENCES quotes(id),
  CONSTRAINT fk_orders_client
    FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_orders_assigned_to
    FOREIGN KEY (assigned_to) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  product_description TEXT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit VARCHAR(30) NOT NULL DEFAULT 'pcs',
  supplier_product_link VARCHAR(255) NULL,
  unit_purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  unit_client_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  moq INT UNSIGNED NULL,
  lead_time_days INT UNSIGNED NULL,
  line_total_purchase DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  line_total_client DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_supplier_quotes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  order_item_id INT UNSIGNED NULL,
  supplier_id INT UNSIGNED NOT NULL,
  quoted_unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  minimum_quantity INT UNSIGNED NULL,
  production_time_days INT UNSIGNED NULL,
  is_selected TINYINT(1) NOT NULL DEFAULT 0,
  negotiation_notes TEXT NULL,
  last_negotiation_date DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_osq_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_osq_order_item
    FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_osq_supplier
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  client_id INT UNSIGNED NOT NULL,
  payment_reference VARCHAR(50) NOT NULL UNIQUE,
  payment_type ENUM('client_deposit', 'client_balance', 'supplier_payment', 'logistics_fee', 'commission', 'refund') NOT NULL,
  payment_method ENUM('cash', 'bank_transfer', 'mobile_money', 'card', 'other') NOT NULL DEFAULT 'bank_transfer',
  amount DECIMAL(12,2) NOT NULL,
  currency_code CHAR(3) NOT NULL DEFAULT 'USD',
  payment_date DATE NOT NULL,
  status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'confirmed',
  notes TEXT NULL,
  recorded_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order
    FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_payments_client
    FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_payments_recorded_by
    FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE shipments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  shipment_number VARCHAR(30) NOT NULL UNIQUE,
  transport_type ENUM('air', 'sea', 'road', 'rail', 'mixed') NOT NULL DEFAULT 'air',
  package_count INT UNSIGNED NOT NULL DEFAULT 1,
  total_weight_kg DECIMAL(10,2) NULL,
  total_volume_cbm DECIMAL(10,3) NULL,
  departure_city VARCHAR(100) NULL,
  destination_country VARCHAR(100) NOT NULL,
  destination_city VARCHAR(100) NULL,
  forwarder_name VARCHAR(150) NULL,
  departure_date DATE NULL,
  estimated_arrival_date DATE NULL,
  actual_arrival_date DATE NULL,
  status ENUM('warehouse_received', 'quality_check', 'grouped', 'in_transit', 'arrived', 'out_for_delivery', 'delivered') NOT NULL DEFAULT 'warehouse_received',
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_shipments_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

CREATE TABLE shipment_tracking (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipment_id INT UNSIGNED NOT NULL,
  tracking_status VARCHAR(100) NOT NULL,
  tracking_details TEXT NULL,
  event_date DATETIME NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_shipment_tracking_shipment
    FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE CASCADE,
  CONSTRAINT fk_shipment_tracking_created_by
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NULL,
  request_id INT UNSIGNED NULL,
  shipment_id INT UNSIGNED NULL,
  client_id INT UNSIGNED NULL,
  supplier_id INT UNSIGNED NULL,
  uploaded_by INT UNSIGNED NULL,
  document_type ENUM('quote', 'supplier_invoice', 'customer_invoice', 'payment_receipt', 'quality_photo', 'quality_video', 'shipping_note', 'customs_document', 'other') NOT NULL DEFAULT 'other',
  title VARCHAR(150) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NULL,
  file_size BIGINT UNSIGNED NULL,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_documents_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_request
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_shipment
    FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_client
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_supplier
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_uploaded_by
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  client_id INT UNSIGNED NULL,
  comment_text TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_comments_client
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  client_id INT UNSIGNED NULL,
  title VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  channel ENUM('in_app', 'email', 'whatsapp') NOT NULL DEFAULT 'in_app',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  sent_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_notifications_client
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  action VARCHAR(100) NOT NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_logs_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO roles (code, name, description) VALUES
('admin', 'Administrateur', 'Accès complet à la plateforme'),
('staff', 'Équipe interne', 'Gestion opérationnelle des commandes'),
('staff_clients', 'Gestion clients', 'Accès limité aux clients et demandes'),
('staff_suppliers', 'Gestion fournisseurs', 'Accès limité aux fournisseurs'),
('staff_quotes', 'Gestion devis', 'Accès limité aux devis'),
('staff_orders', 'Gestion commandes', 'Accès limité aux commandes'),
('staff_payments', 'Gestion paiements', 'Accès limité aux paiements'),
('staff_logistics', 'Gestion logistique', 'Accès limité à la logistique'),
('staff_documents', 'Gestion documents', 'Accès limité aux documents'),
('client', 'Client', 'Suivi des demandes, devis et commandes'),
('supplier', 'Fournisseur', 'Accès fournisseur optionnel');

INSERT INTO supplier_types (code, name, description) VALUES
('local_china', 'Fournisseur local Chine', 'Achat local en Chine'),
('wechat', 'Fournisseur WeChat', 'Contact gere via WeChat'),
('1688', 'Fournisseur 1688', 'Fournisseur provenant de 1688'),
('other', 'Autre plateforme', 'Autre canal fournisseur');
