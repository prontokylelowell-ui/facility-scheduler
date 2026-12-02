-- =============================================================================
-- WORD OF LIFE CAMP — STANDALONE DB SETUP SCRIPT
-- Use this if you want to demo the database WITHOUT running `php artisan migrate`.
-- Run as postgres superuser in psql:   \i database/sql/00_master_setup.sql
-- =============================================================================

-- 0. Fresh database
DROP DATABASE IF EXISTS facility_scheduler;
CREATE DATABASE facility_scheduler;
\c facility_scheduler

CREATE EXTENSION IF NOT EXISTS btree_gist;
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- =============================================================================
-- 1. TABLES
-- =============================================================================
CREATE TABLE roles (
    id           SERIAL PRIMARY KEY,
    name         VARCHAR(50) UNIQUE NOT NULL,
    description  TEXT,
    created_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE facility_types (
    id           SERIAL PRIMARY KEY,
    name         VARCHAR(100) UNIQUE NOT NULL,
    description  TEXT,
    created_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE users (
    id           SERIAL PRIMARY KEY,
    first_name   VARCHAR(50)  NOT NULL,
    last_name    VARCHAR(50)  NOT NULL,
    email        VARCHAR(100) UNIQUE NOT NULL,
    password     VARCHAR(255) NOT NULL,
    role_id      INTEGER NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    created_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE facilities (
    id               SERIAL PRIMARY KEY,
    name             VARCHAR(150) UNIQUE NOT NULL,
    facility_type_id INTEGER NOT NULL REFERENCES facility_types(id) ON DELETE RESTRICT,
    location         VARCHAR(200) NOT NULL,
    capacity         INTEGER NOT NULL CHECK (capacity > 0),
    notes            TEXT,
    is_active        BOOLEAN DEFAULT TRUE,
    created_at       TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE operating_hours (
    id           SERIAL PRIMARY KEY,
    facility_id  INTEGER NOT NULL REFERENCES facilities(id) ON DELETE CASCADE,
    day_of_week  SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    open_time    TIME NOT NULL,
    close_time   TIME NOT NULL CHECK (close_time > open_time),
    created_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (facility_id, day_of_week)
);

CREATE TABLE blackout_dates (
    id             SERIAL PRIMARY KEY,
    facility_id    INTEGER REFERENCES facilities(id) ON DELETE CASCADE,
    blackout_date  DATE NOT NULL,
    reason         VARCHAR(200),
    is_global      BOOLEAN DEFAULT FALSE,
    created_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (facility_id, blackout_date)
);

CREATE TABLE bookings (
    id             BIGSERIAL PRIMARY KEY,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    facility_id    INTEGER NOT NULL REFERENCES facilities(id) ON DELETE RESTRICT,
    start_time     TIMESTAMPTZ NOT NULL,
    end_time       TIMESTAMPTZ NOT NULL,
    purpose        VARCHAR(255) NOT NULL,
    status         VARCHAR(20) NOT NULL DEFAULT 'pending',
    admin_remarks  TEXT,
    created_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT bookings_end_time_check CHECK (end_time > start_time),
    CONSTRAINT bookings_status_check   CHECK (status IN ('pending','approved','rejected','cancelled'))
);

CREATE INDEX bookings_facility_start_end_idx
    ON bookings (facility_id, start_time, end_time);
CREATE INDEX bookings_user_status_idx   ON bookings (user_id, status);
CREATE INDEX bookings_status_start_idx  ON bookings (status, start_time);

ALTER TABLE bookings ADD CONSTRAINT no_overlap
    EXCLUDE USING gist (
        facility_id WITH =,
        tstzrange(start_time, end_time) WITH &&
    ) WHERE (status IN ('pending','approved'));

CREATE TABLE booking_status_log (
    id                 BIGSERIAL PRIMARY KEY,
    booking_id         BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    old_status         VARCHAR(20),
    new_status         VARCHAR(20) NOT NULL,
    changed_by_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    remarks            TEXT,
    changed_at         TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX booking_status_log_booking_time_idx ON booking_status_log (booking_id, changed_at);
CREATE INDEX booking_status_log_status_time_idx  ON booking_status_log (new_status, changed_at);

-- ----------------------------------------------------------------------------
-- 1b. Camp catalogue tables (guest-experience features)
-- ----------------------------------------------------------------------------
CREATE TABLE facilitators (
    id             SERIAL PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    specialization VARCHAR(100),
    phone          VARCHAR(30),
    email          VARCHAR(150),
    is_active      BOOLEAN DEFAULT TRUE,
    created_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE food_options (
    id          SERIAL PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    meal_type   VARCHAR(50),
    description TEXT,
    price       NUMERIC(10,2) DEFAULT 0,
    is_active   BOOLEAN DEFAULT TRUE,
    created_at  TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE food_packages (
    id             SERIAL PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    description    TEXT,
    inclusions     TEXT,
    price_per_head NUMERIC(10,2) DEFAULT 0,
    min_guests     INTEGER DEFAULT 1,
    is_active      BOOLEAN DEFAULT TRUE,
    created_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE activities (
    id               SERIAL PRIMARY KEY,
    name             VARCHAR(150) NOT NULL,
    description      TEXT,
    price            NUMERIC(10,2) DEFAULT 0,
    duration_minutes INTEGER,
    is_active        BOOLEAN DEFAULT TRUE,
    created_at       TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payment_methods (
    id           SERIAL PRIMARY KEY,
    name         VARCHAR(100) UNIQUE NOT NULL,
    instructions TEXT,
    is_active    BOOLEAN DEFAULT TRUE,
    created_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

-- Which on-site meals each facility offers.
CREATE TABLE facility_food_option (
    id             SERIAL PRIMARY KEY,
    facility_id    INTEGER NOT NULL REFERENCES facilities(id) ON DELETE CASCADE,
    food_option_id INTEGER NOT NULL REFERENCES food_options(id) ON DELETE CASCADE,
    created_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (facility_id, food_option_id)
);

-- Activities a guest has attached to a booking.
CREATE TABLE booking_activity (
    id          SERIAL PRIMARY KEY,
    booking_id  BIGINT  NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    activity_id INTEGER NOT NULL REFERENCES activities(id) ON DELETE CASCADE,
    created_at  TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (booking_id, activity_id)
);

-- On-site meal options a guest picked for their booking.
CREATE TABLE booking_food_option (
    id             SERIAL PRIMARY KEY,
    booking_id     BIGINT  NOT NULL REFERENCES bookings(id)     ON DELETE CASCADE,
    food_option_id INTEGER NOT NULL REFERENCES food_options(id) ON DELETE CASCADE,
    created_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (booking_id, food_option_id)
);

-- New columns on existing tables.
ALTER TABLE facilities ADD COLUMN address VARCHAR(255);
ALTER TABLE facilities ADD COLUMN map_url VARCHAR(500);

ALTER TABLE bookings ADD COLUMN guest_count INTEGER NOT NULL DEFAULT 1;
ALTER TABLE bookings ADD COLUMN facilitator_id    INTEGER REFERENCES facilitators(id)    ON DELETE SET NULL;
ALTER TABLE bookings ADD COLUMN food_package_id   INTEGER REFERENCES food_packages(id)   ON DELETE SET NULL;
ALTER TABLE bookings ADD COLUMN payment_method_id INTEGER REFERENCES payment_methods(id) ON DELETE SET NULL;
ALTER TABLE bookings ADD CONSTRAINT bookings_guest_count_check CHECK (guest_count > 0);

-- Guest breakdown + dietary notes.
ALTER TABLE bookings ADD COLUMN pwd_count      INTEGER NOT NULL DEFAULT 0;
ALTER TABLE bookings ADD COLUMN children_count INTEGER NOT NULL DEFAULT 0;
ALTER TABLE bookings ADD COLUMN senior_count   INTEGER NOT NULL DEFAULT 0;
ALTER TABLE bookings ADD COLUMN allergies      TEXT;
ALTER TABLE bookings ADD CONSTRAINT bookings_guest_breakdown_check
  CHECK (pwd_count + children_count + senior_count <= guest_count);

-- =============================================================================
-- 2. PL/pgSQL FUNCTION + TRIGGER
-- =============================================================================
CREATE OR REPLACE FUNCTION is_facility_available(
    p_facility_id INTEGER,
    p_start_time  TIMESTAMPTZ,
    p_end_time    TIMESTAMPTZ,
    p_exclude_booking_id INTEGER DEFAULT NULL
) RETURNS BOOLEAN AS $$
DECLARE
    v_count INTEGER;
BEGIN
    IF p_end_time <= p_start_time THEN RETURN FALSE; END IF;

    SELECT COUNT(*) INTO v_count
    FROM bookings
    WHERE facility_id = p_facility_id
      AND status IN ('pending','approved')
      AND tstzrange(start_time, end_time) && tstzrange(p_start_time, p_end_time)
      AND (p_exclude_booking_id IS NULL OR id <> p_exclude_booking_id);

    IF v_count > 0 THEN RETURN FALSE; END IF;

    IF EXISTS (
        SELECT 1 FROM blackout_dates
        WHERE (facility_id = p_facility_id OR is_global = TRUE)
          AND blackout_date BETWEEN p_start_time::DATE AND p_end_time::DATE
    ) THEN RETURN FALSE; END IF;

    RETURN TRUE;
END;
$$ LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = public;

CREATE OR REPLACE FUNCTION log_booking_status_change()
RETURNS TRIGGER AS $$
DECLARE
    v_changed_by INTEGER;
BEGIN
    BEGIN
        v_changed_by := current_setting('app.user_id')::INTEGER;
    EXCEPTION WHEN OTHERS THEN
        v_changed_by := NULL;
    END;

    IF TG_OP = 'INSERT' THEN
        INSERT INTO booking_status_log
            (booking_id, old_status, new_status, changed_by_user_id, remarks)
        VALUES (NEW.id, NULL, NEW.status, v_changed_by, 'Booking created');
    ELSIF TG_OP = 'UPDATE' AND OLD.status IS DISTINCT FROM NEW.status THEN
        INSERT INTO booking_status_log
            (booking_id, old_status, new_status, changed_by_user_id, remarks)
        VALUES (NEW.id, OLD.status, NEW.status, v_changed_by,
                'Status changed from ' || OLD.status || ' to ' || NEW.status);
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER SET search_path = public;

CREATE TRIGGER trg_booking_status_change
AFTER INSERT OR UPDATE OF status ON bookings
FOR EACH ROW EXECUTE FUNCTION log_booking_status_change();

-- =============================================================================
-- 3. ROLES, PRIVILEGES, RLS POLICIES
-- =============================================================================
DO $$ BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'app_admin') THEN
        CREATE ROLE app_admin LOGIN PASSWORD 'app_admin_pass_2026';
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'app_user') THEN
        CREATE ROLE app_user LOGIN PASSWORD 'app_user_pass_2026';
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'report_viewer') THEN
        CREATE ROLE report_viewer LOGIN PASSWORD 'report_viewer_pass_2026';
    END IF;
END $$;

GRANT CONNECT ON DATABASE facility_scheduler TO app_admin, app_user, report_viewer;
GRANT USAGE   ON SCHEMA public           TO app_admin, app_user, report_viewer;
GRANT ALL ON ALL SEQUENCES IN SCHEMA public            TO app_admin;
GRANT SELECT, USAGE ON ALL SEQUENCES IN SCHEMA public TO app_user;

GRANT ALL       ON roles, users, facility_types, facilities, operating_hours,
                  blackout_dates, bookings, booking_status_log,
                  facilitators, food_options, food_packages, activities,
                  payment_methods, facility_food_option, booking_activity,
                  booking_food_option                                     TO app_admin;
GRANT SELECT    ON facility_types, facilities, operating_hours, blackout_dates,
                  roles, users,
                  facilitators, food_options, food_packages, activities,
                  payment_methods, facility_food_option                    TO app_user;
GRANT SELECT, INSERT, UPDATE ON bookings                                    TO app_user;
GRANT SELECT, INSERT, DELETE ON booking_activity                            TO app_user;
GRANT SELECT, INSERT, DELETE ON booking_food_option                         TO app_user;
GRANT INSERT    ON users                                                    TO app_user;  -- registration
GRANT SELECT    ON booking_status_log                                       TO app_user;
GRANT SELECT    ON ALL TABLES IN SCHEMA public                              TO report_viewer;

-- RLS is enabled only on bookings / booking_status_log.
-- It is NOT enabled on `users`, because authentication must read the user row
-- by email *before* app.user_id is known (chicken-and-egg on login).
ALTER TABLE bookings            ENABLE ROW LEVEL SECURITY;
ALTER TABLE booking_status_log  ENABLE ROW LEVEL SECURITY;
ALTER TABLE booking_activity    ENABLE ROW LEVEL SECURITY;
ALTER TABLE booking_food_option ENABLE ROW LEVEL SECURITY;

CREATE POLICY own_bookings_select ON bookings FOR SELECT
  USING (current_user = 'app_admin' OR user_id = current_setting('app.user_id', true)::INTEGER);

CREATE POLICY own_bookings_insert ON bookings FOR INSERT
  WITH CHECK (current_user = 'app_admin' OR user_id = current_setting('app.user_id', true)::INTEGER);

CREATE POLICY own_bookings_update ON bookings FOR UPDATE
  USING (current_user = 'app_admin' OR user_id = current_setting('app.user_id', true)::INTEGER)
  WITH CHECK (current_user = 'app_admin' OR user_id = current_setting('app.user_id', true)::INTEGER);

CREATE POLICY admin_all_tables_bookings ON bookings TO app_admin USING (true) WITH CHECK (true);

CREATE POLICY own_status_log ON booking_status_log FOR SELECT
  USING (
    current_user = 'app_admin'
    OR EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_status_log.booking_id
               AND b.user_id = current_setting('app.user_id', true)::INTEGER)
  );
CREATE POLICY admin_all_tables_log ON booking_status_log TO app_admin USING (true);

-- A guest may only attach/detach activities on their OWN bookings.
CREATE POLICY own_booking_activity ON booking_activity
  USING (
    current_user = 'app_admin'
    OR EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_activity.booking_id
               AND b.user_id = current_setting('app.user_id', true)::INTEGER)
  )
  WITH CHECK (
    current_user = 'app_admin'
    OR EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_activity.booking_id
               AND b.user_id = current_setting('app.user_id', true)::INTEGER)
  );

-- A guest may only attach/detach meal options on their OWN bookings.
CREATE POLICY own_booking_food_option ON booking_food_option
  USING (
    current_user = 'app_admin'
    OR EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_food_option.booking_id
               AND b.user_id = current_setting('app.user_id', true)::INTEGER)
  )
  WITH CHECK (
    current_user = 'app_admin'
    OR EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_food_option.booking_id
               AND b.user_id = current_setting('app.user_id', true)::INTEGER)
  );

-- =============================================================================
-- 4. REPORT VIEWS
-- =============================================================================
CREATE OR REPLACE VIEW report_bookings_summary AS
  SELECT f.id facility_id, f.name facility_name, ft.name facility_type,
         DATE_TRUNC('month', b.start_time) booking_month,
         b.status, COUNT(*) total_bookings,
         SUM(EXTRACT(EPOCH FROM (b.end_time - b.start_time))/3600) total_hours_booked
  FROM bookings b JOIN facilities f  ON f.id = b.facility_id
                  JOIN facility_types ft ON ft.id = f.facility_type_id
  GROUP BY f.id, f.name, ft.name, DATE_TRUNC('month', b.start_time), b.status
  ORDER BY booking_month DESC, facility_name;

CREATE OR REPLACE VIEW report_user_booking_history AS
  SELECT u.id user_id, u.first_name||' '||u.last_name user_name,
         r.name user_role, f.name facility_name,
         b.start_time, b.end_time,
         EXTRACT(EPOCH FROM (b.end_time - b.start_time))/3600 duration_hours,
         b.status, b.purpose
  FROM bookings b JOIN users  u ON u.id = b.user_id
                  JOIN roles  r ON r.id = u.role_id
                  JOIN facilities f ON f.id = b.facility_id
  ORDER BY b.start_time DESC;

GRANT SELECT ON report_bookings_summary, report_user_booking_history TO report_viewer;

-- =============================================================================
-- 5. SEED DATA (small — just enough for defense)
-- =============================================================================
INSERT INTO roles (name, description) VALUES
  ('app_admin',       'Full DML on all tables'),
  ('app_user',        'Standard user'),
  ('report_viewer',   'Read-only reporting');

INSERT INTO facility_types (name, description) VALUES
  ('Swimming Pool', 'Pools for swimming and water activities'),
  ('Function Hall', 'Auditorium, session halls, and dining halls for events'),
  ('Cabin / Accommodation', 'Cabins and dormitories for overnight stays'),
  ('Sports Facility', 'Basketball courts, soccer field, and open play areas'),
  ('Camp Grounds', 'Tenting, grilling, and bonfire areas'),
  ('Riverside', 'River-based adventure activities');

-- Passwords are 'password123' (Laravel hash, using bcrypt cost 10)
INSERT INTO users (first_name, last_name, email, password, role_id) VALUES
  ('Admin',   'User',     'admin@pup.edu.ph',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
  ('Report',  'Viewer',   'report@pup.edu.ph',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3),
  ('Juan',    'Dela Cruz','juan.delacruz@gmail.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
  ('Maria',   'Santos',   'maria.santos@gmail.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
  ('Ana',     'Reyes',    'ana.reyes@gmail.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2);

-- Camp catalogues
INSERT INTO facilitators (name, specialization, phone, email) VALUES
  ('Mark Villanueva', 'Camp Counselor',       '0917-100-0001', 'mark.villanueva@wolphilippines.org'),
  ('Grace Bautista',  'Camp Nurse',           '0917-100-0002', 'grace.bautista@wolphilippines.org'),
  ('Paolo Mendoza',   'Sports Coach',         '0917-100-0003', 'paolo.mendoza@wolphilippines.org'),
  ('Rhea Castillo',   'Activities Coordinator','0917-100-0004', 'rhea.castillo@wolphilippines.org'),
  ('Daniel Aguirre',  'Worship Leader',       '0917-100-0005', 'daniel.aguirre@wolphilippines.org'),
  ('Nina Salazar',    'Dining Supervisor',    '0917-100-0006', 'nina.salazar@wolphilippines.org');

-- On-site meals: prices are bundled into the packages (not published per item).
INSERT INTO food_options (name, meal_type, price, description) VALUES
  ('Managed Buffet Meal',       'Buffet', 0.00, 'Camp-managed buffet served in the Dining Hall (included in the day tour and overnight packages).'),
  ('Snack Shack Bites',         'Snack',  0.00, 'Light bites and refreshments from the Snack Shack.'),
  ('Grilled Hotdogs & S''mores','Snack',  0.00, 'Outdoor grilling set for tenting and bonfire nights.'),
  ('Welcome Refreshment',       'Snack',  0.00, 'Welcome drink served on arrival.');

-- Published packages (Standard Group Rate, under 120 people) — rates as of Nov 04, 2025.
INSERT INTO food_packages (name, price_per_head, min_guests, inclusions, description) VALUES
  ('Day Tour Package 1',       200.00,  1, 'Day tour 8AM-5PM: swimming pool, non-AC gather area/session hall, and sports equipment.', 'Package inclusion: day tour without meals.'),
  ('Day Tour Package 2',       490.00,  1, 'Day tour 8AM-5PM with managed lunch buffet, swimming pool, session hall, and sports equipment.', 'Package inclusion: day tour with lunch.'),
  ('Overnight Non-AC Dorm',   1275.00,  1, 'Non-AC accommodation with beddings (9AM-8AM or 2PM-1PM), 3 managed buffet meals, swimming pool, session hall, sports equipment.', 'Package inclusion: overnight non-AC dorm.'),
  ('Overnight AC Dorm',       1665.00,  1, 'AC accommodation with beddings (9AM-8AM or 2PM-1PM), 3 managed buffet meals, swimming pool, session hall, sports equipment.', 'Package inclusion: overnight AC dorm.'),
  ('Outdoor Package 1',        450.00,  1, 'Tenting & grilling area (2PM-1PM), swimming pool, sports equipment, and 1 bonfire pack. No meals.', 'Package inclusion: outdoor tenting without meals.'),
  ('Outdoor Package 2',       1285.00,  1, 'Tenting & grilling area (2PM-1PM), 3 managed buffet meals, swimming pool, sports equipment, and 1 bonfire pack.', 'Package inclusion: outdoor tenting with meals.'),
  ('Executive Room Package',  1275.00,  1, 'Air-conditioned executive room (fridge, water dispenser, kettle, towels, hot/cold shower) plus P2,500 per room per night. Includes 3 buffet meals.', 'Package inclusion: executive room.');

-- Outdoor / riverside activities (zipline and 360 swing rates are published; others on request).
INSERT INTO activities (name, price, duration_minutes, description) VALUES
  ('Zipline',          90.00,   2, 'Adrenaline zipline across the camp. Minimum 20 pax; weather-dependent.'),
  ('360-Degree Swing', 75.00,   2, 'Thrilling 360-degree swing. Minimum 5 pax; weather-dependent.'),
  ('ATV Ride',          0.00,  30, 'Riverside Adventure Camp ATV ride. Rate on request.'),
  ('River Tubing',      0.00,  60, 'Riverside tubing adventure. Rate on request.'),
  ('Kayaking',          0.00,  60, 'Kayak along the river. Rate on request.'),
  ('Bonfire Night',     0.00,  90, 'Evening bonfire (a bonfire pack is included in the outdoor packages).');

-- Payment options documented by the client: online payment during pre-registration, or cash on day one.
INSERT INTO payment_methods (name, instructions) VALUES
  ('Online Payment', 'Pay through the secure payment link provided during online pre-registration (recommended to secure your slot).'),
  ('Cash on Arrival', 'Settle the balance at the camp office on the first day of your stay.');

INSERT INTO facilities (name, facility_type_id, location, address, map_url, capacity) VALUES
  ('Main Swimming Pool',         1, 'Pool Area',         'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 120),
  ('Soccer Field',               4, 'Sports Area',       'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 100),
  ('Basketball Court (Covered)', 4, 'Sports Area',       'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',  50),
  ('Basketball Court (Outdoor)', 4, 'Sports Area',       'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',  50),
  ('Playground',                 5, 'Camp Grounds',      'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',  30),
  ('Amphitheater',               2, 'Camp Grounds',      'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 250),
  ('Dining Hall',                2, 'Main Building',     'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 300),
  ('Auditorium',                 2, 'Multifunction Hall','Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 400),
  ('Upper Hall',                 2, 'Multifunction Hall','Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 150),
  ('Standard Cabin',             3, 'Cabin Area',        'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',  12),
  ('Executive Cabin',            3, 'Cabin Area',        'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',   6),
  ('Riverside Cottage',          6, 'Riverside',         'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',  10),
  ('Tenting Area',               5, 'Riverside',         'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6', 100),
  ('Snack Shack',                5, 'Camp Grounds',      'Brgy. Perez, Calauan, Laguna 4012', 'https://goo.gl/maps/4txw5UAfcFvcAY4h6',  40);

-- On-site meal options per facility
INSERT INTO facility_food_option (facility_id, food_option_id) VALUES
  (1, 4), (1, 2),
  (6, 1), (7, 1), (7, 4),
  (8, 1), (9, 4),
  (10, 2), (11, 2),
  (13, 3), (14, 2), (14, 4);

INSERT INTO operating_hours (facility_id, day_of_week, open_time, close_time)
SELECT f.id, d, '06:00'::time, '22:00'::time
FROM facilities f CROSS JOIN generate_series(1,7) d;

INSERT INTO bookings (user_id, facility_id, start_time, end_time, purpose, guest_count, facilitator_id, food_package_id, payment_method_id, status) VALUES
  (3,  1, '2026-10-15 09:00:00+08','2026-10-15 11:00:00+08','Youth Summer Camp',        25, 1, 1, 1, 'approved'),
  (4,  8, '2026-10-16 13:00:00+08','2026-10-16 16:00:00+08','Church Retreat',          120, 2, 4, 1, 'pending'),
  (5, 10, '2026-10-17 08:00:00+08','2026-10-17 12:00:00+08','Family Reunion',            4, 1, 3, 1, 'approved'),
  (3, 11, '2026-10-20 14:00:00+08','2026-10-20 20:00:00+08','Barkada Getaway',           4, 2, 7, 2, 'pending'),
  (4,  7, '2026-10-25 18:00:00+08','2026-10-25 22:00:00+08','Leadership Seminar',       60, 6, 2, 1, 'approved');

-- Activities attached to bookings
INSERT INTO booking_activity (booking_id, activity_id) VALUES
  (1, 1), (1, 2),
  (2, 6),
  (3, 3), (3, 4),
  (5, 2), (5, 5);

INSERT INTO blackout_dates (facility_id, blackout_date, reason, is_global) VALUES
  (NULL, CURRENT_DATE + 30, 'Camp-wide Annual Maintenance Day', TRUE),
  (10,   CURRENT_DATE + 7,  'Standard Cabin Deep Cleaning', FALSE);

\x
SELECT 'DB setup complete!' AS status,
       (SELECT COUNT(*) FROM users)               AS users,
       (SELECT COUNT(*) FROM facilities)          AS facilities,
       (SELECT COUNT(*) FROM bookings)            AS bookings,
       (SELECT COUNT(*) FROM facilitators)        AS facilitators,
       (SELECT COUNT(*) FROM food_options)        AS food_options,
       (SELECT COUNT(*) FROM food_packages)       AS food_packages,
       (SELECT COUNT(*) FROM activities)          AS activities,
       (SELECT COUNT(*) FROM payment_methods)     AS payment_methods,
       (SELECT COUNT(*) FROM booking_status_log)  AS status_logs;
\x
