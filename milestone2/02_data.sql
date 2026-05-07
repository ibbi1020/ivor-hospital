USE IVORHospital;
GO

-- ---------------------------------------------------------------
-- 1. SPECIALTY
-- ---------------------------------------------------------------
INSERT INTO SPECIALTY (SpecialtyID, SpecialtyName) VALUES
(1, 'Orthopedics'),
(2, 'Geriatrics'),
(3, 'Cardiology'),
(4, 'Neurology'),
(5, 'General Surgery');
GO

-- ---------------------------------------------------------------
-- 2. WARD 
-- ---------------------------------------------------------------
INSERT INTO WARD (WardName, SpecialtyID) VALUES
('Ortho Ward A',    1),
('Ortho Ward B',    1),
('Geri Ward',       2),
('Cardio Ward',     3),
('Neuro Ward',      4),
('Surgery Ward A',  5),
('Surgery Ward B',  5),
('Mixed Ward',      2);
GO

-- ---------------------------------------------------------------
-- 3. BED
-- ---------------------------------------------------------------
INSERT INTO BED (BedNo, WardName) VALUES
(101,'Ortho Ward A'),  (102,'Ortho Ward A'),  (103,'Ortho Ward A'),  (104,'Ortho Ward A'),  (105,'Ortho Ward A'),
(201,'Ortho Ward B'),  (202,'Ortho Ward B'),  (203,'Ortho Ward B'),  (204,'Ortho Ward B'),  (205,'Ortho Ward B'),
(301,'Geri Ward'),     (302,'Geri Ward'),     (303,'Geri Ward'),     (304,'Geri Ward'),     (305,'Geri Ward'),
(401,'Cardio Ward'),   (402,'Cardio Ward'),   (403,'Cardio Ward'),   (404,'Cardio Ward'),   (405,'Cardio Ward'),
(501,'Neuro Ward'),    (502,'Neuro Ward'),    (503,'Neuro Ward'),    (504,'Neuro Ward'),    (505,'Neuro Ward'),
(601,'Surgery Ward A'),(602,'Surgery Ward A'),(603,'Surgery Ward A'),(604,'Surgery Ward A'),(605,'Surgery Ward A'),
(701,'Surgery Ward B'),(702,'Surgery Ward B'),(703,'Surgery Ward B'),(704,'Surgery Ward B'),(705,'Surgery Ward B'),
(801,'Mixed Ward'),    (802,'Mixed Ward'),    (803,'Mixed Ward'),    (804,'Mixed Ward'),    (805,'Mixed Ward');
GO

-- ---------------------------------------------------------------
-- 4. CARE_UNIT
-- ---------------------------------------------------------------
INSERT INTO CARE_UNIT (CareUnitNo, WardName, HeadNurseStaffNo) VALUES
(1, 'Ortho Ward A',   NULL),
(2, 'Ortho Ward B',   NULL),
(3, 'Geri Ward',      NULL),
(4, 'Cardio Ward',    NULL),
(5, 'Neuro Ward',     NULL),
(6, 'Surgery Ward A', NULL),
(7, 'Surgery Ward B', NULL),
(8, 'Mixed Ward',     NULL);
GO

-- ---------------------------------------------------------------
-- 5. NURSE
-- Position values: day_sister | night_sister | staff_nurse | non_registered
-- ---------------------------------------------------------------
INSERT INTO NURSE (StaffNo, FName, LName, Position, WardName, CareUnitNo) VALUES
(201, 'Sara',    'Khan',      'day_sister',    'Ortho Ward A',   1),
(202, 'Amna',    'Malik',     'night_sister',  'Ortho Ward A',   1),
(203, 'Hina',    'Raza',      'staff_nurse',   'Ortho Ward A',   1),
(204, 'Zara',    'Ahmed',     'staff_nurse',   'Ortho Ward B',   2),
(205, 'Maria',   'Iqbal',     'day_sister',    'Ortho Ward B',   2),
(206, 'Nadia',   'Shah',      'staff_nurse',   'Geri Ward',      3),
(207, 'Saba',    'Butt',      'night_sister',  'Geri Ward',      3),
(208, 'Aisha',   'Qureshi',   'staff_nurse',   'Cardio Ward',    4),
(209, 'Rabia',   'Javed',     'day_sister',    'Cardio Ward',    4),
(210, 'Farah',   'Ali',       'staff_nurse',   'Neuro Ward',     5),
(211, 'Uzma',    'Hassan',    'non_registered','Neuro Ward',     5),
(212, 'Bushra',  'Chaudhry',  'staff_nurse',   'Surgery Ward A', 6),
(213, 'Tahira',  'Siddiqui',  'night_sister',  'Surgery Ward A', 6),
(214, 'Lubna',   'Nawaz',     'staff_nurse',   'Surgery Ward B', 7),
(215, 'Saima',   'Gillani',   'staff_nurse',   'Mixed Ward',     8);
GO

-- ---------------------------------------------------------------
-- 5b. Assign head nurses (staff_nurses) to their care units
-- ---------------------------------------------------------------
UPDATE CARE_UNIT SET HeadNurseStaffNo = 203 WHERE CareUnitNo = 1;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 204 WHERE CareUnitNo = 2;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 206 WHERE CareUnitNo = 3;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 208 WHERE CareUnitNo = 4;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 210 WHERE CareUnitNo = 5;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 212 WHERE CareUnitNo = 6;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 214 WHERE CareUnitNo = 7;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 215 WHERE CareUnitNo = 8;
GO

-- ---------------------------------------------------------------
-- 6. CONSULTANT
-- ---------------------------------------------------------------
INSERT INTO CONSULTANT (StaffNo, FName, LName, SpecialtyID) VALUES
(101, 'James',   'Wilson',  1),
(102, 'Lisa',    'Cuddy',   2),
(103, 'Gregory', 'House',   3),
(104, 'Eric',    'Foreman', 4),
(105, 'Allison', 'Cameron', 5);
GO

-- ---------------------------------------------------------------
-- 7. DOCTOR
-- Position values: s | jh | sh | ar | r
-- ---------------------------------------------------------------
INSERT INTO DOCTOR (StaffNo, FName, LName, Position, ConsultantStaffNo) VALUES
(301, 'Ahmed',   'Siddiqui', 'jh', 101),
(302, 'Bilal',   'Khan',     'sh', 101),
(303, 'Usman',   'Tariq',    'ar', 101),
(304, 'Faisal',  'Rehman',   'r',  102),
(305, 'Imran',   'Malik',    'jh', 102),
(306, 'Zubair',  'Ahmed',    's',  103),
(307, 'Hassan',  'Raza',     'jh', 103),
(308, 'Kashif',  'Iqbal',    'sh', 104),
(309, 'Naveed',  'Shah',     'ar', 104),
(310, 'Salman',  'Butt',     'r',  105),
(311, 'Tariq',   'Mehmood',  'jh', 105),
(312, 'Waheed',  'Hussain',  'sh', 101);
GO

-- ---------------------------------------------------------------
-- 8. PATIENT
-- BedNo is nullable — all 30 patients have beds assigned here.
-- Patients are spread across all 8 wards and care units.
-- ---------------------------------------------------------------
INSERT INTO PATIENT (PatientNo, FName, LName, DOB, Address, WardName, CareUnitNo, BedNo, DoctorStaffNo) VALUES
(1001, 'Ali',     'Hassan',   '1985-03-12', '12 Gulberg, Lahore',          'Ortho Ward A',   1, 101, 301),
(1002, 'Sara',    'Ahmed',    '1972-07-25', '45 DHA, Karachi',             'Ortho Ward A',   1, 102, 302),
(1003, 'Usman',   'Khan',     '1990-11-04', '7 F-7, Islamabad',            'Ortho Ward A',   1, 103, 301),
(1004, 'Fatima',  'Malik',    '1965-01-30', '33 Johar Town, Lahore',       'Ortho Ward B',   2, 201, 303),
(1005, 'Zaid',    'Raza',     '1978-05-15', '19 Clifton, Karachi',         'Ortho Ward B',   2, 202, 302),
(1006, 'Mariam',  'Shah',     '1955-09-22', '88 Saddar, Rawalpindi',       'Geri Ward',      3, 301, 304),
(1007, 'Nadeem',  'Iqbal',    '1948-12-11', '5 Model Town, Lahore',        'Geri Ward',      3, 302, 304),
(1008, 'Ayesha',  'Qureshi',  '1952-04-07', '22 G-6, Islamabad',           'Geri Ward',      3, 303, 305),
(1009, 'Kamran',  'Javed',    '1943-08-19', '67 PECHS, Karachi',           'Geri Ward',      3, 304, 305),
(1010, 'Sana',    'Ali',      '1988-02-28', '14 Gulshan, Karachi',         'Cardio Ward',    4, 401, 306),
(1011, 'Farhan',  'Hassan',   '1975-06-14', '29 Bahria, Islamabad',        'Cardio Ward',    4, 402, 307),
(1012, 'Hira',    'Tariq',    '1982-10-03', '91 Township, Lahore',         'Cardio Ward',    4, 403, 306),
(1013, 'Mohsin',  'Rehman',   '1969-12-25', '3 Cantt, Rawalpindi',         'Neuro Ward',     5, 501, 308),
(1014, 'Nazia',   'Malik',    '1992-01-16', '56 Zaman Park, Lahore',       'Neuro Ward',     5, 502, 309),
(1015, 'Asad',    'Ahmed',    '1980-07-08', '18 Blue Area, Islamabad',     'Neuro Ward',     5, 503, 308),
(1016, 'Rania',   'Shah',     '1959-03-31', '42 Nazimabad, Karachi',       'Neuro Ward',     5, 504, 309),
(1017, 'Junaid',  'Iqbal',    '1994-09-20', '11 E-7, Islamabad',           'Surgery Ward A', 6, 601, 310),
(1018, 'Shabana', 'Qureshi',  '1966-05-07', '77 Samanabad, Lahore',        'Surgery Ward A', 6, 602, 311),
(1019, 'Bilal',   'Javed',    '1973-11-14', '34 Korangi, Karachi',         'Surgery Ward A', 6, 603, 310),
(1020, 'Amna',    'Ali',      '1987-08-01', '6 F-8, Islamabad',            'Surgery Ward B', 7, 701, 311),
(1021, 'Rizwan',  'Hassan',   '1970-02-22', '48 Gulberg, Lahore',          'Surgery Ward B', 7, 702, 310),
(1022, 'Sadia',   'Tariq',    '1983-06-17', '23 PECHS, Karachi',           'Surgery Ward B', 7, 703, 312),
(1023, 'Fawad',   'Rehman',   '1976-04-09', '15 I-9, Islamabad',           'Mixed Ward',     8, 801, 303),
(1024, 'Zainab',  'Malik',    '1991-10-28', '39 Wapda Town, Lahore',       'Mixed Ward',     8, 802, 304),
(1025, 'Hamza',   'Ahmed',    '1963-07-05', '72 Lyari, Karachi',           'Mixed Ward',     8, 803, 305),
(1026, 'Saira',   'Shah',     '1979-01-13', '8 G-9, Islamabad',            'Ortho Ward A',   1, 104, 301),
(1027, 'Imran',   'Iqbal',    '1956-03-26', '61 Iqbal Town, Lahore',       'Geri Ward',      3, 305, 304),
(1028, 'Maryam',  'Qureshi',  '1995-12-02', '27 Defence, Karachi',         'Cardio Ward',    4, 404, 307),
(1029, 'Adil',    'Javed',    '1968-09-11', '53 F-10, Islamabad',          'Neuro Ward',     5, 505, 308),
(1030, 'Huma',    'Ali',      '1986-04-24', '4 Canal Road, Lahore',        'Surgery Ward A', 6, 604, 311);
GO

-- ---------------------------------------------------------------
-- 9. COMPLAINT
-- ---------------------------------------------------------------
INSERT INTO COMPLAINT (ComplaintID, ComplaintName) VALUES
(1,  'Fractured Femur'),
(2,  'Osteoarthritis'),
(3,  'Hip Replacement'),
(4,  'Dementia'),
(5,  'Atrial Fibrillation'),
(6,  'Heart Failure'),
(7,  'Stroke'),
(8,  'Epilepsy'),
(9,  'Appendicitis'),
(10, 'Hernia'),
(11, 'Hypertension'),
(12, 'Diabetes Type 2');
GO

-- ---------------------------------------------------------------
-- 10. TREATMENT
-- ---------------------------------------------------------------
INSERT INTO TREATMENT (TreatmentID, TreatmentDescription) VALUES
(1,  'Surgical Fixation'),
(2,  'Physiotherapy'),
(3,  'Total Hip Replacement Surgery'),
(4,  'Cognitive Stimulation Therapy'),
(5,  'Anticoagulant Therapy'),
(6,  'ACE Inhibitor Prescription'),
(7,  'Thrombolysis'),
(8,  'Antiepileptic Medication'),
(9,  'Appendectomy'),
(10, 'Laparoscopic Hernia Repair'),
(11, 'Antihypertensive Medication'),
(12, 'Insulin Therapy'),
(13, 'Knee Arthroscopy'),
(14, 'Pacemaker Implantation'),
(15, 'Neurosurgery');
GO

-- ---------------------------------------------------------------
-- 11. PATIENT_COMPLAINT
-- Several patients have 2 complaints to satisfy Query 7.
-- ---------------------------------------------------------------
INSERT INTO PATIENT_COMPLAINT (PatientNo, ComplaintID) VALUES
-- Ortho patients
(1001, 1), (1001, 2),   -- Ali: 2 complaints
(1002, 2),
(1003, 1),
(1004, 3),
(1005, 2), (1005, 11),  -- Zaid: 2 complaints
-- Geri patients
(1006, 4), (1006, 12),  -- Mariam: 2 complaints
(1007, 4),
(1008, 4), (1008, 11),  -- Ayesha: 2 complaints
(1009, 4),
-- Cardio patients
(1010, 5), (1010, 6),   -- Sana: 2 complaints
(1011, 5),
(1012, 6), (1012, 11),  -- Hira: 2 complaints
-- Neuro patients
(1013, 7),
(1014, 8),
(1015, 7), (1015, 8),   -- Asad: 2 complaints
(1016, 7),
-- Surgery patients
(1017, 9),
(1018, 10),
(1019, 9), (1019, 11),  -- Bilal: 2 complaints
(1020, 10),
(1021, 9),
(1022, 10), (1022, 12), -- Sadia: 2 complaints
-- Mixed ward patients
(1023, 3),
(1024, 12),
(1025, 11),
-- Extra ortho/geri/cardio
(1026, 1),
(1027, 4), (1027, 12),  -- Imran: 2 complaints
(1028, 5),
(1029, 7),
(1030, 9);
GO

-- ---------------------------------------------------------------
-- 12. TREATMENT_RECORD
-- TreatmentNo is sequential per (PatientNo, ComplaintID).
-- ---------------------------------------------------------------
INSERT INTO TREATMENT_RECORD (PatientNo, ComplaintID, TreatmentNo, TreatmentDate, TreatmentID, DoctorStaffNo) VALUES
-- Ortho Ward A
(1001, 1, 1, '2026-01-05', 1,  301),
(1001, 1, 2, '2026-01-20', 2,  301),
(1001, 2, 1, '2026-01-08', 2,  302),
(1002, 2, 1, '2026-01-10', 2,  302),
(1002, 2, 2, '2026-02-10', 13, 302),
(1003, 1, 1, '2026-01-15', 1,  301),
-- Ortho Ward B
(1004, 3, 1, '2026-01-12', 3,  303),
(1005, 2, 1, '2026-01-18', 2,  302),
(1005, 11,1, '2026-01-18', 11, 302),
-- Geri Ward
(1006, 4, 1, '2026-01-06', 4,  304),
(1006, 12,1, '2026-01-06', 12, 304),
(1007, 4, 1, '2026-01-09', 4,  304),
(1007, 4, 2, '2026-02-09', 4,  305),
(1008, 4, 1, '2026-01-11', 4,  305),
(1008, 11,1, '2026-01-11', 11, 305),
(1009, 4, 1, '2026-01-14', 4,  304),
-- Cardio Ward
(1010, 5, 1, '2026-01-07', 5,  306),
(1010, 6, 1, '2026-01-07', 6,  306),
(1010, 6, 2, '2026-02-07', 6,  307),
(1011, 5, 1, '2026-01-13', 5,  307),
(1011, 5, 2, '2026-02-13', 14, 307),
(1012, 6, 1, '2026-01-16', 6,  306),
(1012, 11,1, '2026-01-16', 11, 306),
-- Neuro Ward
(1013, 7, 1, '2026-01-04', 7,  308),
(1013, 7, 2, '2026-02-04', 15, 308),
(1014, 8, 1, '2026-01-17', 8,  309),
(1015, 7, 1, '2026-01-19', 7,  308),
(1015, 8, 1, '2026-01-19', 8,  309),
(1016, 7, 1, '2026-01-21', 7,  309),
-- Surgery Ward A
(1017, 9, 1, '2026-01-03', 9,  310),
(1018, 10,1, '2026-01-08', 10, 311),
(1018, 10,2, '2026-02-08', 10, 310),
(1019, 9, 1, '2026-01-10', 9,  310),
(1019, 11,1, '2026-01-10', 11, 311),
-- Surgery Ward B
(1020, 10,1, '2026-01-12', 10, 311),
(1021, 9, 1, '2026-01-15', 9,  310),
(1021, 9, 2, '2026-02-15', 9,  312),
(1022, 10,1, '2026-01-18', 10, 312),
(1022, 12,1, '2026-01-18', 12, 312),
-- Mixed Ward
(1023, 3, 1, '2026-01-06', 3,  303),
(1024, 12,1, '2026-01-09', 12, 304),
(1025, 11,1, '2026-01-11', 11, 305),
-- Remaining patients
(1026, 1, 1, '2026-01-14', 1,  301),
(1027, 4, 1, '2026-01-07', 4,  304),
(1027, 12,1, '2026-01-07', 12, 305),
(1028, 5, 1, '2026-01-16', 5,  307),
(1029, 7, 1, '2026-01-20', 7,  308),
(1030, 9, 1, '2026-01-22', 9,  310),
(1030, 9, 2, '2026-02-22', 9,  311);
GO

-- ---------------------------------------------------------------
-- 13. PERFORMANCE_REVIEW
-- One review per six-month cycle per (consultant, doctor) pair.
-- ---------------------------------------------------------------
INSERT INTO PERFORMANCE_REVIEW (ConsultantStaffNo, DoctorStaffNo, ReviewDate, Grade) VALUES
(101, 301, '2025-06-30', 'B'),
(101, 301, '2025-12-31', 'A'),
(101, 302, '2025-06-30', 'A'),
(101, 302, '2025-12-31', 'A'),
(101, 303, '2025-06-30', 'B'),
(101, 303, '2025-12-31', 'B'),
(101, 312, '2025-06-30', 'C'),
(101, 312, '2025-12-31', 'B'),
(102, 304, '2025-06-30', 'A'),
(102, 304, '2025-12-31', 'A'),
(102, 305, '2025-06-30', 'B'),
(102, 305, '2025-12-31', 'A'),
(103, 306, '2025-06-30', 'B'),
(103, 306, '2025-12-31', 'B'),
(103, 307, '2025-06-30', 'C'),
(103, 307, '2025-12-31', 'B'),
(104, 308, '2025-06-30', 'A'),
(104, 308, '2025-12-31', 'A'),
(104, 309, '2025-06-30', 'B'),
(105, 310, '2025-06-30', 'A');
GO
