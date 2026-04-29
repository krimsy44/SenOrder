USE senorder_db;

UPDATE roles
SET name = 'Équipe interne', description = 'Gestion opérationnelle des commandes'
WHERE code = 'staff';

UPDATE roles
SET description = 'Accès complet à la plateforme'
WHERE code = 'admin';

INSERT INTO roles (code, name, description) VALUES
('staff_clients', 'Gestion clients', 'Accès limité aux clients et demandes'),
('staff_suppliers', 'Gestion fournisseurs', 'Accès limité aux fournisseurs'),
('staff_quotes', 'Gestion devis', 'Accès limité aux devis'),
('staff_orders', 'Gestion commandes', 'Accès limité aux commandes'),
('staff_payments', 'Gestion paiements', 'Accès limité aux paiements'),
('staff_logistics', 'Gestion logistique', 'Accès limité à la logistique'),
('staff_documents', 'Gestion documents', 'Accès limité aux documents')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  description = VALUES(description);
