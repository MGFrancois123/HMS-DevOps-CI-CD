CREATE TABLE pharmacies (
    pharmacy_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    location TEXT,
    license_number TEXT,
    contact_person TEXT,
    contact_phone TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE admin_users (
    admin_id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL DEFAULT '',
    role TEXT NOT NULL DEFAULT 'pharmacist' CHECK (role IN ('pharmacist', 'admin')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'disabled')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    category_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE medicines (
    medicine_id INTEGER PRIMARY KEY AUTOINCREMENT,
    pharmacy_id INTEGER NOT NULL DEFAULT 1 REFERENCES pharmacies (pharmacy_id),
    category_id INTEGER NOT NULL REFERENCES categories (category_id),
    name TEXT NOT NULL,
    description TEXT,
    batch_number TEXT,
    price NUMERIC NOT NULL DEFAULT 0,
    stock_quantity INTEGER NOT NULL DEFAULT 0 CHECK (stock_quantity >= 0),
    reorder_level INTEGER NOT NULL DEFAULT 10 CHECK (reorder_level >= 0),
    expiry_date TEXT,
    restricted INTEGER NOT NULL DEFAULT 0 CHECK (restricted IN (0, 1)),
    active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_medicine_expiry ON medicines (expiry_date);
CREATE INDEX idx_medicine_stock ON medicines (active, stock_quantity);

CREATE TABLE sales (
    sale_id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_name TEXT,
    total_amount NUMERIC NOT NULL,
    admin_id INTEGER NOT NULL REFERENCES admin_users (admin_id),
    sold_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_sales_date ON sales (sold_at);

CREATE TABLE sale_items (
    sale_item_id INTEGER PRIMARY KEY AUTOINCREMENT,
    sale_id INTEGER NOT NULL REFERENCES sales (sale_id),
    medicine_id INTEGER NOT NULL REFERENCES medicines (medicine_id),
    medicine_name TEXT NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price NUMERIC NOT NULL,
    total_price NUMERIC NOT NULL
);

CREATE INDEX idx_sale_items_medicine ON sale_items (medicine_id);

CREATE TABLE stock_movements (
    movement_id INTEGER PRIMARY KEY AUTOINCREMENT,
    medicine_id INTEGER NOT NULL REFERENCES medicines (medicine_id),
    movement_type TEXT NOT NULL CHECK (movement_type IN ('IN', 'OUT', 'ADJUSTMENT', 'EXPIRED')),
    quantity INTEGER NOT NULL,
    previous_stock INTEGER NOT NULL,
    new_stock INTEGER NOT NULL,
    reference_number TEXT,
    notes TEXT,
    admin_id INTEGER REFERENCES admin_users (admin_id),
    user_id INTEGER REFERENCES admin_users (admin_id),
    movement_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_stock_movement_date ON stock_movements (movement_date);
CREATE INDEX idx_stock_movement_medicine ON stock_movements (medicine_id);

CREATE TABLE dispenses (
    dispense_id INTEGER PRIMARY KEY AUTOINCREMENT,
    medicine_id INTEGER NOT NULL REFERENCES medicines (medicine_id),
    patient_name TEXT NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price NUMERIC NOT NULL,
    total_amount NUMERIC NOT NULL,
    notes TEXT,
    user_id INTEGER REFERENCES admin_users (admin_id),
    dispensed_at TEXT NOT NULL
);

CREATE INDEX idx_dispenses_medicine ON dispenses (medicine_id);

INSERT INTO pharmacies (pharmacy_id, name, location, license_number, contact_person, contact_phone, created_at) VALUES
(1, 'HMS Hospital Pharmacy', 'Kigali', 'HMS-PHARM-001', 'Pharmacist in Charge', '+250788000000', '2026-12-03 19:51:39');

INSERT INTO admin_users (admin_id, username, password_hash, full_name, role, status, created_at) VALUES
(1, 'admin', '$2y$10$8tHVjopQQujqJURHuWuagO3PgvUPZqBiXp.TESFYmduD.n3OKHFIK', 'HMS Pharmacist', 'admin', 'active', '2026-12-03 19:51:39');

INSERT INTO categories (category_id, name, description, status, active, created_at) VALUES
(1, 'Antibiotics', 'Medicines that fight bacterial infections', 'active', 1, '2026-12-03 19:51:39'),
(2, 'Pain Relief', 'Pain and fever medicines', 'active', 1, '2026-12-03 19:51:39'),
(3, 'Cardiovascular', 'Heart and blood pressure medicines', 'active', 1, '2026-12-03 19:51:39'),
(4, 'Diabetes', 'Diabetes medicines', 'active', 1, '2026-12-03 19:51:39'),
(5, 'Emergency', 'Emergency medicines', 'active', 1, '2026-12-03 19:51:39');

INSERT INTO medicines (medicine_id, pharmacy_id, category_id, name, description, batch_number, price, stock_quantity, reorder_level, expiry_date, restricted, created_at) VALUES
(1, 1, 1, 'Amoxicillin 500mg', 'Broad-spectrum antibiotic', 'AMX-HMS-001', 1200.00, 150, 20, '2027-06-30', 0, '2026-12-03 19:51:39'),
(2, 1, 2, 'Paracetamol 500mg', 'Pain and fever relief', 'PAR-HMS-002', 500.00, 8, 30, '2027-01-15', 0, '2026-12-03 19:51:39'),
(3, 1, 3, 'Amlodipine 5mg', 'Blood pressure tablet', 'AML-HMS-003', 1800.00, 80, 15, '2026-12-20', 0, '2026-12-03 19:51:39'),
(4, 1, 4, 'Metformin 500mg', 'Oral diabetes medicine', 'MET-HMS-004', 900.00, 120, 20, '2027-03-01', 0, '2026-12-03 19:51:39'),
(5, 1, 5, 'Adrenaline 1mg/ml', 'Emergency injection', 'ADR-HMS-005', 8500.00, 12, 5, '2026-12-23', 1, '2026-12-03 19:51:39');
