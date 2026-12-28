CREATE DATABASE IF NOT EXISTS biotech_monitor
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE biotech_monitor;


-- 1. HOSPITAL DEPARTMENTS

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    location VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 2. EQUIPMENT MANUFACTURERS

CREATE TABLE manufacturers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    website VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 3. MEDICAL EQUIPMENT

CREATE TABLE equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,

    asset_code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    equipment_type VARCHAR(80) NOT NULL,

    model VARCHAR(120),
    serial_number VARCHAR(80) UNIQUE,

    manufacturer_id INT,
    department_id INT NOT NULL,

    installation_date DATE,
    warranty_end DATE,

    status ENUM(
        'Operational',
        'Attention',
        'Maintenance',
        'Out of Service'
    ) DEFAULT 'Operational',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_equipment_manufacturer
        FOREIGN KEY (manufacturer_id)
        REFERENCES manufacturers(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_equipment_department
        FOREIGN KEY (department_id)
        REFERENCES departments(id)
        ON DELETE RESTRICT
);


-- 4. MAINTENANCE RECORDS

CREATE TABLE maintenance (
    id INT AUTO_INCREMENT PRIMARY KEY,

    equipment_id INT NOT NULL,

    maintenance_type ENUM(
        'Preventive',
        'Corrective',
        'Inspection'
    ) NOT NULL,

    description TEXT NOT NULL,

    scheduled_date DATE,
    completed_date DATE,

    technician VARCHAR(120),

    status ENUM(
        'Scheduled',
        'In Progress',
        'Completed',
        'Cancelled'
    ) DEFAULT 'Scheduled',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_maintenance_equipment
        FOREIGN KEY (equipment_id)
        REFERENCES equipment(id)
        ON DELETE RESTRICT
);


-- 5. FAULT REPORTS

CREATE TABLE fault_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,

    equipment_id INT NOT NULL,

    title VARCHAR(150) NOT NULL,
    description TEXT,

    priority ENUM(
        'Low',
        'Medium',
        'High',
        'Critical'
    ) DEFAULT 'Medium',

    status ENUM(
        'Open',
        'Under Investigation',
        'Resolved',
        'Closed'
    ) DEFAULT 'Open',

    reported_by VARCHAR(120),

    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME,

    CONSTRAINT fk_fault_equipment
        FOREIGN KEY (equipment_id)
        REFERENCES equipment(id)
        ON DELETE RESTRICT
);


-- 6. MONITORING LOGS
-- Exclusively synthetic demonstration data.

CREATE TABLE monitoring_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,

    equipment_id INT NOT NULL,

    parameter_code VARCHAR(80) NOT NULL,
    parameter_value DECIMAL(12,3),
    unit VARCHAR(30),

    simulation_status ENUM(
        'Normal',
        'Warning',
        'Anomaly'
    ) DEFAULT 'Normal',

    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_monitoring_equipment
        FOREIGN KEY (equipment_id)
        REFERENCES equipment(id)
        ON DELETE RESTRICT
);


-- INDEXES

CREATE INDEX idx_equipment_status
ON equipment(status);

CREATE INDEX idx_equipment_department
ON equipment(department_id);

CREATE INDEX idx_maintenance_date
ON maintenance(scheduled_date);

CREATE INDEX idx_fault_status
ON fault_reports(status);

CREATE INDEX idx_monitoring_time
ON monitoring_logs(equipment_id, recorded_at);