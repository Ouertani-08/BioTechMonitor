USE biotech_monitor;


-- DEPARTMENTS

INSERT INTO departments (name, location)
VALUES
('Radiology', 'Building A - Floor 1'),
('Cardiology', 'Building B - Floor 2'),
('Clinical Engineering', 'Building A - Floor 0');


-- MANUFACTURERS

INSERT INTO manufacturers (name, website)
VALUES
('Siemens Healthineers', 'https://www.siemens-healthineers.com'),
('GE HealthCare', 'https://www.gehealthcare.com'),
('Philips', 'https://www.philips.com/healthcare'),
('Canon Medical Systems', 'https://global.medical.canon');


-- EQUIPMENT

INSERT INTO equipment (
    asset_code,
    name,
    equipment_type,
    model,
    serial_number,
    manufacturer_id,
    department_id,
    status
)
VALUES
(
    'BTM-RM-001',
    'MRI Scanner',
    'Magnetic Resonance Imaging',
    'MAGNETOM Demo',
    'RM-001',
    1,
    1,
    'Operational'
),
(
    'BTM-CT-002',
    'CT Scanner',
    'Computed Tomography',
    'Revolution Demo',
    'CT-002',
    2,
    1,
    'Attention'
),
(
    'BTM-US-003',
    'Ultrasound System',
    'Diagnostic Ultrasound',
    'EPIQ Demo',
    'US-003',
    3,
    2,
    'Operational'
),
(
    'BTM-XR-004',
    'Digital X-Ray',
    'Digital Radiography',
    'DR Demo',
    'XR-004',
    4,
    1,
    'Maintenance'
);


-- MAINTENANCE

INSERT INTO maintenance (
    equipment_id,
    maintenance_type,
    description,
    scheduled_date,
    technician,
    status
)
VALUES
(
    1,
    'Inspection',
    'Routine demonstration inspection',
    '2027-01-05',
    'Biomedical Technician',
    'Scheduled'
),
(
    4,
    'Preventive',
    'Scheduled demonstration maintenance',
    '2027-01-03',
    'Biomedical Technician',
    'In Progress'
);


-- FAULT REPORTS

INSERT INTO fault_reports (
    equipment_id,
    title,
    description,
    priority,
    status,
    reported_by
)
VALUES
(
    2,
    'Simulated system anomaly',
    'Demonstration alert requiring technical review.',
    'Medium',
    'Open',
    'Demo Operator'
);


-- MONITORING LOGS

INSERT INTO monitoring_logs (
    equipment_id,
    parameter_code,
    parameter_value,
    unit,
    simulation_status
)
VALUES
(1, 'DEMO_PARAMETER_A', 24.500, 'units', 'Normal'),
(1, 'DEMO_PARAMETER_B', 50.000, 'units', 'Normal'),
(2, 'DEMO_PARAMETER_A', 35.200, 'units', 'Warning'),
(3, 'DEMO_PARAMETER_A', 18.700, 'units', 'Normal'),
(4, 'DEMO_PARAMETER_A', 42.100, 'units', 'Normal');
                    