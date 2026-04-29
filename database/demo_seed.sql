USE senorder_db;

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM activity_logs;
DELETE FROM notifications;
DELETE FROM comments;
DELETE FROM documents;
DELETE FROM shipment_tracking;
DELETE FROM shipments;
DELETE FROM payments;
DELETE FROM order_supplier_quotes;
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM quotes;
DELETE FROM requests;
DELETE FROM suppliers;
DELETE FROM clients;
DELETE FROM users;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (
  role_id,
  first_name,
  last_name,
  email,
  phone,
  password_hash,
  status
)
VALUES
(
  (SELECT id FROM roles WHERE code = 'admin' LIMIT 1),
  'Admin',
  'SenOrder',
  'admin@senorder.test',
  '+221770000001',
  '$2y$10$vQ59yCA31irH.3E7Jfk6cud/qaYs7kHL./nIU/QRd4GLgrHCI1OJq',
  'active'
),
(
  (SELECT id FROM roles WHERE code = 'staff' LIMIT 1),
  'Equipe',
  'Interne',
  'staff@senorder.test',
  '+221770000002',
  '$2y$10$HGgSzD6UKzYrcF3/veWGNOsIExllkyjRVwgQ1dFkiUNdH9FfRoo1S',
  'active'
),
(
  (SELECT id FROM roles WHERE code = 'client' LIMIT 1),
  'Client',
  'Demo',
  'client@senorder.test',
  '+221770000003',
  '$2y$10$gUFPo2aDw1Kj1gRxCgdkF.x21l74XNK7g5z568QvjzREDl3i5GJwO',
  'active'
);

INSERT INTO clients (
  client_code,
  company_name,
  first_name,
  last_name,
  email,
  phone,
  country,
  city,
  address,
  preferred_language,
  notes,
  created_by
)
VALUES
(
  'CLI-001',
  'Dakar Trading',
  'Client',
  'Demo',
  'client@senorder.test',
  '+221770000003',
  'Senegal',
  'Dakar',
  'Zone industrielle, Dakar',
  'fr',
  'Client principal pour la demonstration.',
  (SELECT id FROM users WHERE email = 'admin@senorder.test' LIMIT 1)
),
(
  'CLI-002',
  'Sahel Business',
  'Moussa',
  'Traore',
  'contact@sahel-business.test',
  '+22370000001',
  'Mali',
  'Bamako',
  'ACI 2000, Bamako',
  'fr',
  'Client oriente electronique et accessoires.',
  (SELECT id FROM users WHERE email = 'admin@senorder.test' LIMIT 1)
),
(
  'CLI-003',
  'AfriStock',
  'Awa',
  'Kouassi',
  'contact@afristock.test',
  '+22507000001',
  'Cote dIvoire',
  'Abidjan',
  'Zone 4, Abidjan',
  'fr',
  'Client regulier sur petits lots.',
  (SELECT id FROM users WHERE email = 'admin@senorder.test' LIMIT 1)
);

INSERT INTO suppliers (
  supplier_code,
  supplier_type_id,
  name,
  contact_name,
  phone,
  email,
  wechat_number,
  platform_link,
  city,
  province,
  country,
  product_categories,
  trust_level,
  usual_lead_time_days,
  payment_terms,
  internal_notes,
  last_negotiation_date,
  created_by
)
VALUES
(
  'SUP-001',
  (SELECT id FROM supplier_types WHERE code = 'local_china' LIMIT 1),
  'Guangzhou Smart Parts',
  'Li Wei',
  '+861350000001',
  'sales@smartparts.test',
  'liwei-smartparts',
  'https://supplier.test/guangzhou-smart-parts',
  'Guangzhou',
  'Guangdong',
  'China',
  'Electronique, accessoires, connectique',
  'high',
  7,
  '30% acompte, 70% avant expedition',
  'Fournisseur fiable utilise pour la demo.',
  '2026-04-15',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  'SUP-002',
  (SELECT id FROM supplier_types WHERE code = 'wechat' LIMIT 1),
  'Yiwu Home Link',
  'Chen Yu',
  '+861350000002',
  'contact@yiwuhomelink.test',
  'chenyu-home',
  'https://supplier.test/yiwu-home-link',
  'Yiwu',
  'Zhejiang',
  'China',
  'Maison, rangement, petits equipements',
  'medium',
  10,
  '50% acompte, solde avant depart',
  'Bon fournisseur pour petits articles.',
  '2026-04-10',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  'SUP-003',
  (SELECT id FROM supplier_types WHERE code = '1688' LIMIT 1),
  'Ningbo Market Hub',
  'Zhao Min',
  '+861350000003',
  'sales@ningbohub.test',
  'zhaomin-hub',
  'https://1688.example.com/product-demo',
  'Ningbo',
  'Zhejiang',
  'China',
  'Pieces auto, outils, consommables',
  'high',
  12,
  '40% acompte, 60% avant expedition',
  'Tres bon pour sourcing industriel.',
  '2026-04-12',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
);

INSERT INTO requests (
  request_number,
  client_id,
  created_by,
  product_name,
  product_description,
  quantity,
  specifications,
  estimated_budget,
  desired_deadline,
  destination_country,
  destination_city,
  status,
  source_channel
)
VALUES
(
  'REQ-001',
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'Chargeurs et cables USB-C',
  'Lot de chargeurs rapides et cables USB-C pour distribution locale.',
  500,
  'Chargeurs 20W, cables 1m, packaging simple',
  2500.00,
  '2026-05-05',
  'Senegal',
  'Dakar',
  'validated',
  'admin'
),
(
  'REQ-002',
  (SELECT id FROM clients WHERE client_code = 'CLI-002' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'Lampes LED rechargeables',
  'Lampes LED rechargeables pour vente en boutique.',
  300,
  'Batterie integree, boites individuelles',
  1800.00,
  '2026-05-15',
  'Mali',
  'Bamako',
  'quoted',
  'whatsapp'
),
(
  'REQ-003',
  (SELECT id FROM clients WHERE client_code = 'CLI-003' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'Boites de rangement plastiques',
  'Serie de boites de rangement multi-tailles.',
  200,
  '3 tailles, couleurs neutres',
  1200.00,
  '2026-05-20',
  'Cote dIvoire',
  'Abidjan',
  'received',
  'web'
);

INSERT INTO quotes (
  quote_number,
  request_id,
  prepared_by,
  unit_price,
  service_fee,
  logistics_fee,
  total_amount,
  currency_code,
  validity_date,
  status,
  notes
)
VALUES
(
  'DEV-001',
  (SELECT id FROM requests WHERE request_number = 'REQ-001' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  4.20,
  180.00,
  260.00,
  2540.00,
  'USD',
  '2026-05-02',
  'accepted',
  'Devis accepte par le client demo.'
),
(
  'DEV-002',
  (SELECT id FROM requests WHERE request_number = 'REQ-002' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  4.80,
  120.00,
  210.00,
  1770.00,
  'USD',
  '2026-05-10',
  'sent',
  'Devis en attente de validation.'
);

INSERT INTO orders (
  order_number,
  request_id,
  quote_id,
  client_id,
  assigned_to,
  currency_code,
  purchase_total,
  service_fee_total,
  logistics_fee_total,
  final_total,
  paid_total,
  margin_total,
  status,
  expected_delivery_date,
  notes
)
VALUES
(
  'CMD-001',
  (SELECT id FROM requests WHERE request_number = 'REQ-001' LIMIT 1),
  (SELECT id FROM quotes WHERE quote_number = 'DEV-001' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'USD',
  1840.00,
  180.00,
  260.00,
  2540.00,
  1500.00,
  260.00,
  'shipping_in_progress',
  '2026-05-18',
  'Commande multi-produits de demonstration.'
),
(
  'CMD-002',
  (SELECT id FROM requests WHERE request_number = 'REQ-002' LIMIT 1),
  (SELECT id FROM quotes WHERE quote_number = 'DEV-002' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-002' LIMIT 1),
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'USD',
  1320.00,
  120.00,
  210.00,
  1770.00,
  700.00,
  120.00,
  'quality_control',
  '2026-05-22',
  'Commande en controle qualite.'
);

INSERT INTO order_items (
  order_id,
  product_name,
  product_description,
  quantity,
  unit,
  supplier_product_link,
  unit_purchase_price,
  unit_client_price,
  moq,
  lead_time_days,
  line_total_purchase,
  line_total_client,
  notes
)
VALUES
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  'Chargeur rapide 20W',
  'Chargeur rapide avec prise EU',
  300,
  'pcs',
  'https://supplier.test/item/chargeur-20w',
  2.20,
  3.40,
  100,
  7,
  660.00,
  1020.00,
  'Lot principal'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  'Cable USB-C 1m',
  'Cable de charge et transfert 1 metre',
  500,
  'pcs',
  'https://supplier.test/item/cable-usbc-1m',
  1.10,
  1.80,
  200,
  6,
  550.00,
  900.00,
  'Produit complementaire'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  'Adaptateur secteur universel',
  'Adaptateur compact pour voyage',
  150,
  'pcs',
  'https://supplier.test/item/adaptateur-universel',
  4.20,
  5.80,
  50,
  8,
  630.00,
  870.00,
  'Accessoire supplementaire'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-002' LIMIT 1),
  'Lampe LED rechargeable',
  'Lampe LED avec batterie integree',
  300,
  'pcs',
  'https://supplier.test/item/lampe-led',
  4.40,
  4.80,
  100,
  10,
  1320.00,
  1440.00,
  'Lot unique'
);

INSERT INTO order_supplier_quotes (
  order_id,
  order_item_id,
  supplier_id,
  quoted_unit_price,
  minimum_quantity,
  production_time_days,
  is_selected,
  negotiation_notes,
  last_negotiation_date
)
VALUES
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  (SELECT id FROM order_items WHERE order_id = (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1) AND product_name = 'Chargeur rapide 20W' LIMIT 1),
  (SELECT id FROM suppliers WHERE supplier_code = 'SUP-001' LIMIT 1),
  2.20,
  100,
  7,
  1,
  'Prix valide apres negociation.',
  '2026-04-16'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  (SELECT id FROM order_items WHERE order_id = (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1) AND product_name = 'Cable USB-C 1m' LIMIT 1),
  (SELECT id FROM suppliers WHERE supplier_code = 'SUP-002' LIMIT 1),
  1.10,
  200,
  6,
  1,
  'Fournisseur retenu pour ce produit.',
  '2026-04-14'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  (SELECT id FROM order_items WHERE order_id = (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1) AND product_name = 'Adaptateur secteur universel' LIMIT 1),
  (SELECT id FROM suppliers WHERE supplier_code = 'SUP-003' LIMIT 1),
  4.20,
  50,
  8,
  1,
  'Selection sur 1688 apres comparaison.',
  '2026-04-13'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-002' LIMIT 1),
  (SELECT id FROM order_items WHERE order_id = (SELECT id FROM orders WHERE order_number = 'CMD-002' LIMIT 1) LIMIT 1),
  (SELECT id FROM suppliers WHERE supplier_code = 'SUP-002' LIMIT 1),
  4.40,
  100,
  10,
  1,
  'Commande en preparation avant depart.',
  '2026-04-11'
);

INSERT INTO payments (
  order_id,
  client_id,
  payment_reference,
  payment_type,
  payment_method,
  amount,
  currency_code,
  payment_date,
  status,
  notes,
  recorded_by
)
VALUES
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  'PAY-001',
  'client_deposit',
  'bank_transfer',
  1000.00,
  'USD',
  '2026-04-17',
  'confirmed',
  'Acompte recu du client demo.',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  'PAY-002',
  'client_balance',
  'mobile_money',
  500.00,
  'USD',
  '2026-04-20',
  'confirmed',
  'Deuxieme versement du client.',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-002' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-002' LIMIT 1),
  'PAY-003',
  'client_deposit',
  'bank_transfer',
  700.00,
  'USD',
  '2026-04-18',
  'confirmed',
  'Acompte pour la commande CMD-002.',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-002' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-002' LIMIT 1),
  'PAY-004',
  'logistics_fee',
  'cash',
  120.00,
  'USD',
  '2026-04-21',
  'pending',
  'Frais logistiques en attente de confirmation.',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
);

INSERT INTO shipments (
  order_id,
  shipment_number,
  transport_type,
  package_count,
  total_weight_kg,
  total_volume_cbm,
  departure_city,
  destination_country,
  destination_city,
  forwarder_name,
  departure_date,
  estimated_arrival_date,
  actual_arrival_date,
  status,
  notes
)
VALUES
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  'EXP-001',
  'sea',
  8,
  185.50,
  1.420,
  'Guangzhou',
  'Senegal',
  'Dakar',
  'Global Freight CN',
  '2026-04-19',
  '2026-05-08',
  NULL,
  'in_transit',
  'Expedition principale du client demo.'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-002' LIMIT 1),
  'EXP-002',
  'air',
  4,
  72.20,
  0.530,
  'Yiwu',
  'Mali',
  'Bamako',
  'Sky Cargo Link',
  '2026-04-23',
  '2026-04-30',
  NULL,
  'quality_check',
  'Lots controles avant fermeture colis.'
);

INSERT INTO shipment_tracking (
  shipment_id,
  tracking_status,
  tracking_details,
  event_date,
  created_by
)
VALUES
(
  (SELECT id FROM shipments WHERE shipment_number = 'EXP-001' LIMIT 1),
  'Entrepot recu',
  'Marchandises recues et regroupees dans l entrepot Chine.',
  '2026-04-18 10:30:00',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  (SELECT id FROM shipments WHERE shipment_number = 'EXP-001' LIMIT 1),
  'En transit',
  'Conteneur parti du port de Guangzhou.',
  '2026-04-19 16:00:00',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
),
(
  (SELECT id FROM shipments WHERE shipment_number = 'EXP-002' LIMIT 1),
  'Controle qualite',
  'Verification des lampes LED avant expedition.',
  '2026-04-22 11:15:00',
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1)
);

INSERT INTO documents (
  order_id,
  request_id,
  shipment_id,
  client_id,
  supplier_id,
  uploaded_by,
  document_type,
  title,
  file_name,
  file_path,
  mime_type,
  file_size,
  description
)
VALUES
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  (SELECT id FROM requests WHERE request_number = 'REQ-001' LIMIT 1),
  NULL,
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  NULL,
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'customer_invoice',
  'Facture client CMD-001',
  'demo-facture-client.html',
  'uploads/documents/demo-facture-client.html',
  'text/html',
  6400,
  'Facture de demonstration pour le client demo.'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  NULL,
  NULL,
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  NULL,
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'payment_receipt',
  'Recu acompte client',
  'demo-recu-paiement.txt',
  'uploads/documents/demo-recu-paiement.txt',
  'text/plain',
  160,
  'Recu de demonstration lie au paiement PAY-001.'
),
(
  (SELECT id FROM orders WHERE order_number = 'CMD-001' LIMIT 1),
  NULL,
  (SELECT id FROM shipments WHERE shipment_number = 'EXP-001' LIMIT 1),
  (SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1),
  NULL,
  (SELECT id FROM users WHERE email = 'staff@senorder.test' LIMIT 1),
  'shipping_note',
  'Bordereau expedition EXP-001',
  'demo-bordereau-expedition.txt',
  'uploads/documents/demo-bordereau-expedition.txt',
  'text/plain',
  170,
  'Bordereau de demonstration pour l expedition en cours.'
);
