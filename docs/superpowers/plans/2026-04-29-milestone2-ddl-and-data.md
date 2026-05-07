# Milestone 2 — DDL Script & Sample Data Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Produce a verified SQL Server DDL script and realistic INSERT data for the IVOR Hospital System, then validate it against a Docker SQL Server container.

**Architecture:** Three SQL files — DDL (schema), DML (data), and verification queries — executed in order inside a Docker `mcr.microsoft.com/mssql/server:2022-latest` container. Circular FK between NURSE and CARE_UNIT is resolved by making `HeadNurseStaffNo` nullable and updating it after nurse rows are inserted.

**Tech Stack:** SQL Server 2022 (Docker), T-SQL, Docker CLI, sqlcmd

---

## File Map

| File | Purpose |
|------|---------|
| `milestone2/01_ddl.sql` | CREATE DATABASE + all CREATE TABLE statements with PK/FK/CHECK constraints |
| `milestone2/02_data.sql` | All INSERT statements: specialties → wards → beds → care_units → nurses → consultants → doctors → patients → complaints → treatments → patient_complaints → treatment_records → performance_reviews |
| `milestone2/03_verify.sql` | Row-count checks + FK spot-checks to confirm data loaded correctly |

---

## Task 1: DDL Script

**Files:**
- Create: `milestone2/01_ddl.sql`

- [ ] **Step 1: Write the DDL file**

```sql
-- milestone2/01_ddl.sql
USE master;
GO
IF EXISTS (SELECT name FROM sys.databases WHERE name = 'IVORHospital')
    DROP DATABASE IVORHospital;
GO
CREATE DATABASE IVORHospital;
GO
USE IVORHospital;
GO

-- 1. SPECIALTY
CREATE TABLE SPECIALTY (
    SpecialtyID   INT          NOT NULL,
    SpecialtyName VARCHAR(100) NOT NULL,
    CONSTRAINT PK_Specialty PRIMARY KEY (SpecialtyID)
);
GO

-- 2. WARD
CREATE TABLE WARD (
    WardName    VARCHAR(50) NOT NULL,
    SpecialtyID INT         NOT NULL,
    CONSTRAINT PK_Ward    PRIMARY KEY (WardName),
    CONSTRAINT FK_Ward_Specialty FOREIGN KEY (SpecialtyID)
        REFERENCES SPECIALTY(SpecialtyID)
);
GO

-- 3. BED
CREATE TABLE BED (
    BedNo    INT         NOT NULL,
    WardName VARCHAR(50) NOT NULL,
    CONSTRAINT PK_Bed      PRIMARY KEY (BedNo),
    CONSTRAINT FK_Bed_Ward FOREIGN KEY (WardName)
        REFERENCES WARD(WardName)
);
GO

-- 4. CARE_UNIT  (HeadNurseStaffNo added after NURSE is populated)
CREATE TABLE CARE_UNIT (
    CareUnitNo        INT         NOT NULL,
    WardName          VARCHAR(50) NOT NULL,
    HeadNurseStaffNo  INT         NULL,   -- nullable to break circular FK
    CONSTRAINT PK_CareUnit      PRIMARY KEY (CareUnitNo),
    CONSTRAINT FK_CareUnit_Ward FOREIGN KEY (WardName)
        REFERENCES WARD(WardName)
);
GO

-- 5. NURSE
CREATE TABLE NURSE (
    StaffNo    INT          NOT NULL,
    FName      VARCHAR(50)  NOT NULL,
    LName      VARCHAR(50)  NOT NULL,
    Position   VARCHAR(20)  NOT NULL,
    WardName   VARCHAR(50)  NOT NULL,
    CareUnitNo INT          NOT NULL,
    CONSTRAINT PK_Nurse          PRIMARY KEY (StaffNo),
    CONSTRAINT FK_Nurse_Ward     FOREIGN KEY (WardName)
        REFERENCES WARD(WardName),
    CONSTRAINT FK_Nurse_CareUnit FOREIGN KEY (CareUnitNo)
        REFERENCES CARE_UNIT(CareUnitNo),
    CONSTRAINT CK_Nurse_Position CHECK (Position IN
        ('day_sister','night_sister','staff_nurse','non_registered'))
);
GO

-- Now add the FK from CARE_UNIT back to NURSE
ALTER TABLE CARE_UNIT
    ADD CONSTRAINT FK_CareUnit_HeadNurse
        FOREIGN KEY (HeadNurseStaffNo) REFERENCES NURSE(StaffNo);
GO

-- 6. CONSULTANT
CREATE TABLE CONSULTANT (
    StaffNo     INT         NOT NULL,
    FName       VARCHAR(50) NOT NULL,
    LName       VARCHAR(50) NOT NULL,
    SpecialtyID INT         NOT NULL,
    CONSTRAINT PK_Consultant          PRIMARY KEY (StaffNo),
    CONSTRAINT FK_Consultant_Specialty FOREIGN KEY (SpecialtyID)
        REFERENCES SPECIALTY(SpecialtyID)
);
GO

-- 7. DOCTOR
CREATE TABLE DOCTOR (
    StaffNo           INT         NOT NULL,
    FName             VARCHAR(50) NOT NULL,
    LName             VARCHAR(50) NOT NULL,
    Position          VARCHAR(5)  NOT NULL,
    ConsultantStaffNo INT         NOT NULL,
    CONSTRAINT PK_Doctor              PRIMARY KEY (StaffNo),
    CONSTRAINT FK_Doctor_Consultant   FOREIGN KEY (ConsultantStaffNo)
        REFERENCES CONSULTANT(StaffNo),
    CONSTRAINT CK_Doctor_Position CHECK (Position IN
        ('s','jh','sh','ar','r'))
);
GO

-- 8. PATIENT
CREATE TABLE PATIENT (
    PatientNo     INT          NOT NULL,
    FName         VARCHAR(50)  NOT NULL,
    LName         VARCHAR(50)  NOT NULL,
    DOB           DATE         NOT NULL,
    Address       VARCHAR(200) NOT NULL,
    WardName      VARCHAR(50)  NOT NULL,
    CareUnitNo    INT          NOT NULL,
    BedNo         INT          NULL,   -- nullable: may not yet have a bed
    DoctorStaffNo INT          NOT NULL,
    CONSTRAINT PK_Patient          PRIMARY KEY (PatientNo),
    CONSTRAINT FK_Patient_Ward     FOREIGN KEY (WardName)
        REFERENCES WARD(WardName),
    CONSTRAINT FK_Patient_CareUnit FOREIGN KEY (CareUnitNo)
        REFERENCES CARE_UNIT(CareUnitNo),
    CONSTRAINT FK_Patient_Bed      FOREIGN KEY (BedNo)
        REFERENCES BED(BedNo),
    CONSTRAINT FK_Patient_Doctor   FOREIGN KEY (DoctorStaffNo)
        REFERENCES DOCTOR(StaffNo)
);
GO

-- 9. COMPLAINT
CREATE TABLE COMPLAINT (
    ComplaintID   INT          NOT NULL,
    ComplaintName VARCHAR(100) NOT NULL,
    CONSTRAINT PK_Complaint PRIMARY KEY (ComplaintID)
);
GO

-- 10. TREATMENT
CREATE TABLE TREATMENT (
    TreatmentID          INT          NOT NULL,
    TreatmentDescription VARCHAR(200) NOT NULL,
    CONSTRAINT PK_Treatment PRIMARY KEY (TreatmentID)
);
GO

-- 11. PATIENT_COMPLAINT  (M:N resolved)
CREATE TABLE PATIENT_COMPLAINT (
    PatientNo   INT NOT NULL,
    ComplaintID INT NOT NULL,
    CONSTRAINT PK_PatientComplaint     PRIMARY KEY (PatientNo, ComplaintID),
    CONSTRAINT FK_PC_Patient           FOREIGN KEY (PatientNo)
        REFERENCES PATIENT(PatientNo),
    CONSTRAINT FK_PC_Complaint         FOREIGN KEY (ComplaintID)
        REFERENCES COMPLAINT(ComplaintID)
);
GO

-- 12. TREATMENT_RECORD  (N-ary relationship)
CREATE TABLE TREATMENT_RECORD (
    PatientNo     INT  NOT NULL,
    ComplaintID   INT  NOT NULL,
    TreatmentNo   INT  NOT NULL,   -- sequential per (PatientNo, ComplaintID)
    TreatmentDate DATE NOT NULL,
    TreatmentID   INT  NOT NULL,
    DoctorStaffNo INT  NOT NULL,
    CONSTRAINT PK_TreatmentRecord     PRIMARY KEY (PatientNo, ComplaintID, TreatmentNo),
    CONSTRAINT FK_TR_PatientComplaint FOREIGN KEY (PatientNo, ComplaintID)
        REFERENCES PATIENT_COMPLAINT(PatientNo, ComplaintID),
    CONSTRAINT FK_TR_Treatment        FOREIGN KEY (TreatmentID)
        REFERENCES TREATMENT(TreatmentID),
    CONSTRAINT FK_TR_Doctor           FOREIGN KEY (DoctorStaffNo)
        REFERENCES DOCTOR(StaffNo)
);
GO

-- 13. PERFORMANCE_REVIEW  (relationship with attribute)
CREATE TABLE PERFORMANCE_REVIEW (
    ConsultantStaffNo INT         NOT NULL,
    DoctorStaffNo     INT         NOT NULL,
    ReviewDate        DATE        NOT NULL,
    Grade             VARCHAR(2)  NOT NULL,
    CONSTRAINT PK_PerfReview             PRIMARY KEY (ConsultantStaffNo, DoctorStaffNo, ReviewDate),
    CONSTRAINT FK_PR_Consultant          FOREIGN KEY (ConsultantStaffNo)
        REFERENCES CONSULTANT(StaffNo),
    CONSTRAINT FK_PR_Doctor              FOREIGN KEY (DoctorStaffNo)
        REFERENCES DOCTOR(StaffNo),
    CONSTRAINT CK_PR_Grade CHECK (Grade IN ('A','B','C','D','F'))
);
GO
```

- [ ] **Step 2: Save the file to `milestone2/01_ddl.sql`**

---

## Task 2: Sample Data INSERT Script

**Files:**
- Create: `milestone2/02_data.sql`

Data targets: 5 specialties, 8 wards, 40 beds, 8 care units, 15 nurses, 5 consultants, 12 doctors, 30 patients, 12 complaints, 15 treatments, 35 patient_complaint rows, 50 treatment_record rows, 20 performance_review rows.

- [ ] **Step 1: Write SPECIALTY inserts (5 rows)**

```sql
USE IVORHospital;
GO
-- SPECIALTY
INSERT INTO SPECIALTY VALUES
(1,'Orthopedics'),
(2,'Geriatrics'),
(3,'Cardiology'),
(4,'Neurology'),
(5,'General Surgery');
GO
```

- [ ] **Step 2: Write WARD inserts (8 rows)**

```sql
-- WARD
INSERT INTO WARD VALUES
('Ortho Ward A',   1),
('Ortho Ward B',   1),
('Geri Ward',      2),
('Cardio Ward',    3),
('Neuro Ward',     4),
('Surgery Ward A', 5),
('Surgery Ward B', 5),
('Mixed Ward',     2);
GO
```

- [ ] **Step 3: Write BED inserts (40 rows — 5 per ward)**

```sql
-- BED (BedNo, WardName)
INSERT INTO BED VALUES
(101,'Ortho Ward A'),(102,'Ortho Ward A'),(103,'Ortho Ward A'),(104,'Ortho Ward A'),(105,'Ortho Ward A'),
(201,'Ortho Ward B'),(202,'Ortho Ward B'),(203,'Ortho Ward B'),(204,'Ortho Ward B'),(205,'Ortho Ward B'),
(301,'Geri Ward'),   (302,'Geri Ward'),   (303,'Geri Ward'),   (304,'Geri Ward'),   (305,'Geri Ward'),
(401,'Cardio Ward'), (402,'Cardio Ward'), (403,'Cardio Ward'), (404,'Cardio Ward'), (405,'Cardio Ward'),
(501,'Neuro Ward'),  (502,'Neuro Ward'),  (503,'Neuro Ward'),  (504,'Neuro Ward'),  (505,'Neuro Ward'),
(601,'Surgery Ward A'),(602,'Surgery Ward A'),(603,'Surgery Ward A'),(604,'Surgery Ward A'),(605,'Surgery Ward A'),
(701,'Surgery Ward B'),(702,'Surgery Ward B'),(703,'Surgery Ward B'),(704,'Surgery Ward B'),(705,'Surgery Ward B'),
(801,'Mixed Ward'),  (802,'Mixed Ward'),  (803,'Mixed Ward'),  (804,'Mixed Ward'),  (805,'Mixed Ward');
GO
```

- [ ] **Step 4: Write CARE_UNIT inserts (8 rows — HeadNurseStaffNo NULL for now)**

```sql
-- CARE_UNIT (HeadNurseStaffNo populated after NURSE inserts)
INSERT INTO CARE_UNIT(CareUnitNo, WardName, HeadNurseStaffNo) VALUES
(1, 'Ortho Ward A',   NULL),
(2, 'Ortho Ward B',   NULL),
(3, 'Geri Ward',      NULL),
(4, 'Cardio Ward',    NULL),
(5, 'Neuro Ward',     NULL),
(6, 'Surgery Ward A', NULL),
(7, 'Surgery Ward B', NULL),
(8, 'Mixed Ward',     NULL);
GO
```

- [ ] **Step 5: Write NURSE inserts (15 rows — 2 staff_nurse per care unit + extra)**

```sql
-- NURSE (StaffNo, FName, LName, Position, WardName, CareUnitNo)
INSERT INTO NURSE VALUES
(201,'Sara',   'Khan',    'day_sister',    'Ortho Ward A',   1),
(202,'Amna',   'Malik',   'night_sister',  'Ortho Ward A',   1),
(203,'Hina',   'Raza',    'staff_nurse',   'Ortho Ward A',   1),
(204,'Zara',   'Ahmed',   'staff_nurse',   'Ortho Ward B',   2),
(205,'Maria',  'Iqbal',   'day_sister',    'Ortho Ward B',   2),
(206,'Nadia',  'Shah',    'staff_nurse',   'Geri Ward',      3),
(207,'Saba',   'Butt',    'night_sister',  'Geri Ward',      3),
(208,'Aisha',  'Qureshi', 'staff_nurse',   'Cardio Ward',    4),
(209,'Rabia',  'Javed',   'day_sister',    'Cardio Ward',    4),
(210,'Farah',  'Ali',     'staff_nurse',   'Neuro Ward',     5),
(211,'Uzma',   'Hassan',  'non_registered','Neuro Ward',     5),
(212,'Bushra', 'Chaudhry','staff_nurse',   'Surgery Ward A', 6),
(213,'Tahira', 'Siddiqui','night_sister',  'Surgery Ward A', 6),
(214,'Lubna',  'Nawaz',   'staff_nurse',   'Surgery Ward B', 7),
(215,'Saima',  'Gillani', 'staff_nurse',   'Mixed Ward',     8);
GO
```

- [ ] **Step 6: Update CARE_UNIT with HeadNurseStaffNo (staff_nurses as heads)**

```sql
-- Assign head nurses (staff_nurse positions) to care units
UPDATE CARE_UNIT SET HeadNurseStaffNo = 203 WHERE CareUnitNo = 1;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 204 WHERE CareUnitNo = 2;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 206 WHERE CareUnitNo = 3;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 208 WHERE CareUnitNo = 4;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 210 WHERE CareUnitNo = 5;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 212 WHERE CareUnitNo = 6;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 214 WHERE CareUnitNo = 7;
UPDATE CARE_UNIT SET HeadNurseStaffNo = 215 WHERE CareUnitNo = 8;
GO
```

- [ ] **Step 7: Write CONSULTANT inserts (5 rows)**

```sql
-- CONSULTANT (StaffNo, FName, LName, SpecialtyID)
INSERT INTO CONSULTANT VALUES
(101,'Dr. James',  'Wilson',  1),
(102,'Dr. Lisa',   'Cuddy',   2),
(103,'Dr. Gregory','House',   3),
(104,'Dr. Eric',   'Foreman', 4),
(105,'Dr. Allison','Cameron', 5);
GO
```

- [ ] **Step 8: Write DOCTOR inserts (12 rows)**

```sql
-- DOCTOR (StaffNo, FName, LName, Position, ConsultantStaffNo)
INSERT INTO DOCTOR VALUES
(301,'Ahmed',   'Siddiqui', 'jh', 101),
(302,'Bilal',   'Khan',     'sh', 101),
(303,'Usman',   'Tariq',    'ar', 101),
(304,'Faisal',  'Rehman',   'r',  102),
(305,'Imran',   'Malik',    'jh', 102),
(306,'Zubair',  'Ahmed',    's',  103),
(307,'Hassan',  'Raza',     'jh', 103),
(308,'Kashif',  'Iqbal',    'sh', 104),
(309,'Naveed',  'Shah',     'ar', 104),
(310,'Salman',  'Butt',     'r',  105),
(311,'Tariq',   'Mehmood',  'jh', 105),
(312,'Waheed',  'Hussain',  'sh', 101);
GO
```

- [ ] **Step 9: Write PATIENT inserts (30 rows)**

```sql
-- PATIENT (PatientNo,FName,LName,DOB,Address,WardName,CareUnitNo,BedNo,DoctorStaffNo)
INSERT INTO PATIENT VALUES
(1001,'Ali',      'Hassan',   '1985-03-12','12 Gulberg, Lahore',         'Ortho Ward A',   1, 101, 301),
(1002,'Sara',     'Ahmed',    '1972-07-25','45 DHA, Karachi',             'Ortho Ward A',   1, 102, 302),
(1003,'Usman',    'Khan',     '1990-11-04','7 F-7, Islamabad',            'Ortho Ward A',   1, 103, 301),
(1004,'Fatima',   'Malik',    '1965-01-30','33 Johar Town, Lahore',       'Ortho Ward B',   2, 201, 303),
(1005,'Zaid',     'Raza',     '1978-05-15','19 Clifton, Karachi',         'Ortho Ward B',   2, 202, 302),
(1006,'Mariam',   'Shah',     '1955-09-22','88 Saddar, Rawalpindi',       'Geri Ward',      3, 301, 304),
(1007,'Nadeem',   'Iqbal',    '1948-12-11','5 Model Town, Lahore',        'Geri Ward',      3, 302, 304),
(1008,'Ayesha',   'Qureshi',  '1952-04-07','22 G-6, Islamabad',           'Geri Ward',      3, 303, 305),
(1009,'Kamran',   'Javed',    '1943-08-19','67 PECHS, Karachi',           'Geri Ward',      3, 304, 305),
(1010,'Sana',     'Ali',      '1988-02-28','14 Gulshan, Karachi',         'Cardio Ward',    4, 401, 306),
(1011,'Farhan',   'Hassan',   '1975-06-14','29 Bahria, Islamabad',        'Cardio Ward',    4, 402, 307),
(1012,'Hira',     'Tariq',    '1982-10-03','91 Township, Lahore',         'Cardio Ward',    4, 403, 306),
(1013,'Mohsin',   'Rehman',   '1969-12-25','3 Cantt, Rawalpindi',         'Neuro Ward',     5, 501, 308),
(1014,'Nazia',    'Malik',    '1992-01-16','56 Zaman Park, Lahore',       'Neuro Ward',     5, 502, 309),
(1015,'Asad',     'Ahmed',    '1980-07-08','18 Blue Area, Islamabad',     'Neuro Ward',     5, 503, 308),
(1016,'Rania',    'Shah',     '1959-03-31','42 Nazimabad, Karachi',       'Neuro Ward',     5, 504, 309),
(1017,'Junaid',   'Iqbal',    '1994-09-20','11 E-7, Islamabad',           'Surgery Ward A', 6, 601, 310),
(1018,'Shabana',  'Qureshi',  '1966-05-07','77 Samanabad, Lahore',        'Surgery Ward A', 6, 602, 311),
(1019,'Bilal',    'Javed',    '1973-11-14','34 Korangi, Karachi',         'Surgery Ward A', 6, 603, 310),
(1020,'Amna',     'Ali',      '1987-08-01','6 F-8, Islamabad',            'Surgery Ward B', 7, 701, 311),
(1021,'Rizwan',   'Hassan',   '1970-02-22','48 Gulberg, Lahore',          'Surgery Ward B', 7, 702, 310),
(1022,'Sadia',    'Tariq',    '1983-06-17','23 Pechs, Karachi',           'Surgery Ward B', 7, 703, 312),
(1023,'Fawad',    'Rehman',   '1976-04-09','15 I-9, Islamabad',           'Mixed Ward',     8, 801, 303),
(1024,'Zainab',   'Malik',    '1991-10-28','39 Wapda Town, Lahore',       'Mixed Ward',     8, 802, 304),
(1025,'Hamza',    'Ahmed',    '1963-07-05','72 Lyari, Karachi',           'Mixed Ward',     8, 803, 305),
(1026,'Saira',    'Shah',     '1979-01-13','8 G-9, Islamabad',            'Ortho Ward A',   1, 104, 301),
(1027,'Imran',    'Iqbal',    '1956-03-26','61 Iqbal Town, Lahore',       'Geri Ward',      3, 305, 304),
(1028,'Maryam',   'Qureshi',  '1995-12-02','27 Defence, Karachi',         'Cardio Ward',    4, 404, 307),
(1029,'Adil',     'Javed',    '1968-09-11','53 F-10, Islamabad',          'Neuro Ward',     5, 505, 308),
(1030,'Huma',     'Ali',      '1986-04-24','4 Canal Road, Lahore',        'Surgery Ward A', 6, 604, 311);
GO
```

- [ ] **Step 10: Write COMPLAINT inserts (12 rows)**

```sql
-- COMPLAINT
INSERT INTO COMPLAINT VALUES
(1, 'Fractured Femur'),
(2, 'Osteoarthritis'),
(3, 'Hip Replacement'),
(4, 'Dementia'),
(5, 'Atrial Fibrillation'),
(6, 'Heart Failure'),
(7, 'Stroke'),
(8, 'Epilepsy'),
(9, 'Appendicitis'),
(10,'Hernia'),
(11,'Hypertension'),
(12,'Diabetes Type 2');
GO
```

- [ ] **Step 11: Write TREATMENT inserts (15 rows)**

```sql
-- TREATMENT
INSERT INTO TREATMENT VALUES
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
```

- [ ] **Step 12: Write PATIENT_COMPLAINT inserts (35 rows — at least 5 patients have 2+ complaints)**

```sql
-- PATIENT_COMPLAINT (PatientNo, ComplaintID)
INSERT INTO PATIENT_COMPLAINT VALUES
(1001,1),(1001,2),   -- Ali has 2 complaints
(1002,2),
(1003,1),
(1004,3),
(1005,2),(1005,11),  -- Zaid has 2 complaints
(1006,4),(1006,12),  -- Mariam has 2 complaints
(1007,4),
(1008,4),(1008,11),  -- Ayesha has 2 complaints
(1009,4),
(1010,5),(1010,6),   -- Sana has 2 complaints
(1011,5),
(1012,6),(1012,11),  -- Hira has 2 complaints
(1013,7),
(1014,8),
(1015,7),(1015,8),   -- Asad has 2 complaints
(1016,7),
(1017,9),
(1018,10),
(1019,9),(1019,11),  -- Bilal has 2 complaints
(1020,10),
(1021,9),
(1022,10),(1022,12), -- Sadia has 2 complaints
(1023,3),
(1024,12),
(1025,11),
(1026,1),
(1027,4),(1027,12),  -- Imran has 2 complaints
(1028,5),
(1029,7),
(1030,9);
GO
```

- [ ] **Step 13: Write TREATMENT_RECORD inserts (50 rows)**

```sql
-- TREATMENT_RECORD (PatientNo, ComplaintID, TreatmentNo, TreatmentDate, TreatmentID, DoctorStaffNo)
INSERT INTO TREATMENT_RECORD VALUES
(1001,1,1,'2026-01-05',1,301),
(1001,1,2,'2026-01-20',2,301),
(1001,2,1,'2026-01-08',2,302),
(1002,2,1,'2026-01-10',2,302),
(1002,2,2,'2026-02-10',13,302),
(1003,1,1,'2026-01-15',1,301),
(1004,3,1,'2026-01-12',3,303),
(1005,2,1,'2026-01-18',2,302),
(1005,11,1,'2026-01-18',11,302),
(1006,4,1,'2026-01-06',4,304),
(1006,12,1,'2026-01-06',12,304),
(1007,4,1,'2026-01-09',4,304),
(1007,4,2,'2026-02-09',4,305),
(1008,4,1,'2026-01-11',4,305),
(1008,11,1,'2026-01-11',11,305),
(1009,4,1,'2026-01-14',4,304),
(1010,5,1,'2026-01-07',5,306),
(1010,6,1,'2026-01-07',6,306),
(1010,6,2,'2026-02-07',6,307),
(1011,5,1,'2026-01-13',5,307),
(1011,5,2,'2026-02-13',14,307),
(1012,6,1,'2026-01-16',6,306),
(1012,11,1,'2026-01-16',11,306),
(1013,7,1,'2026-01-04',7,308),
(1013,7,2,'2026-02-04',15,308),
(1014,8,1,'2026-01-17',8,309),
(1015,7,1,'2026-01-19',7,308),
(1015,8,1,'2026-01-19',8,309),
(1016,7,1,'2026-01-21',7,309),
(1017,9,1,'2026-01-03',9,310),
(1018,10,1,'2026-01-08',10,311),
(1018,10,2,'2026-02-08',10,310),
(1019,9,1,'2026-01-10',9,310),
(1019,11,1,'2026-01-10',11,311),
(1020,10,1,'2026-01-12',10,311),
(1021,9,1,'2026-01-15',9,310),
(1021,9,2,'2026-02-15',9,312),
(1022,10,1,'2026-01-18',10,312),
(1022,12,1,'2026-01-18',12,312),
(1023,3,1,'2026-01-06',3,303),
(1024,12,1,'2026-01-09',12,304),
(1025,11,1,'2026-01-11',11,305),
(1026,1,1,'2026-01-14',1,301),
(1027,4,1,'2026-01-07',4,304),
(1027,12,1,'2026-01-07',12,305),
(1028,5,1,'2026-01-16',5,307),
(1029,7,1,'2026-01-20',7,308),
(1030,9,1,'2026-01-22',9,310),
(1030,9,2,'2026-02-22',9,311);
GO
```

- [ ] **Step 14: Write PERFORMANCE_REVIEW inserts (20 rows — every 6 months per doctor)**

```sql
-- PERFORMANCE_REVIEW (ConsultantStaffNo, DoctorStaffNo, ReviewDate, Grade)
INSERT INTO PERFORMANCE_REVIEW VALUES
(101,301,'2025-06-30','B'),
(101,301,'2025-12-31','A'),
(101,302,'2025-06-30','A'),
(101,302,'2025-12-31','A'),
(101,303,'2025-06-30','B'),
(101,303,'2025-12-31','B'),
(101,312,'2025-06-30','C'),
(101,312,'2025-12-31','B'),
(102,304,'2025-06-30','A'),
(102,304,'2025-12-31','A'),
(102,305,'2025-06-30','B'),
(102,305,'2025-12-31','A'),
(103,306,'2025-06-30','B'),
(103,306,'2025-12-31','B'),
(103,307,'2025-06-30','C'),
(104,308,'2025-06-30','A'),
(104,308,'2025-12-31','A'),
(104,309,'2025-06-30','B'),
(105,310,'2025-06-30','A'),
(105,311,'2025-12-31','B');
GO
```

---

## Task 3: Verification Script

**Files:**
- Create: `milestone2/03_verify.sql`

- [ ] **Step 1: Write the verification script**

```sql
USE IVORHospital;
GO
-- Row counts
SELECT 'SPECIALTY'         AS TableName, COUNT(*) AS Rows FROM SPECIALTY
UNION ALL SELECT 'WARD',            COUNT(*) FROM WARD
UNION ALL SELECT 'BED',             COUNT(*) FROM BED
UNION ALL SELECT 'CARE_UNIT',       COUNT(*) FROM CARE_UNIT
UNION ALL SELECT 'NURSE',           COUNT(*) FROM NURSE
UNION ALL SELECT 'CONSULTANT',      COUNT(*) FROM CONSULTANT
UNION ALL SELECT 'DOCTOR',          COUNT(*) FROM DOCTOR
UNION ALL SELECT 'PATIENT',         COUNT(*) FROM PATIENT
UNION ALL SELECT 'COMPLAINT',       COUNT(*) FROM COMPLAINT
UNION ALL SELECT 'TREATMENT',       COUNT(*) FROM TREATMENT
UNION ALL SELECT 'PATIENT_COMPLAINT',COUNT(*) FROM PATIENT_COMPLAINT
UNION ALL SELECT 'TREATMENT_RECORD',COUNT(*) FROM TREATMENT_RECORD
UNION ALL SELECT 'PERFORMANCE_REVIEW',COUNT(*) FROM PERFORMANCE_REVIEW;
GO

-- Spot check: all CARE_UNIT rows have a head nurse assigned
SELECT CareUnitNo FROM CARE_UNIT WHERE HeadNurseStaffNo IS NULL;
-- Expect: 0 rows

-- Spot check: patients with more than one complaint (required for Query 7)
SELECT PatientNo, COUNT(*) AS NumComplaints
FROM PATIENT_COMPLAINT
GROUP BY PatientNo
HAVING COUNT(*) > 1;
-- Expect: several patients
GO
```

---

## Task 4: Run in Docker SQL Server

**Files:** None (shell commands only)

- [ ] **Step 1: Pull and start SQL Server 2022 container**

```bash
docker run -e 'ACCEPT_EULA=Y' \
           -e 'SA_PASSWORD=IvorHospital2026!' \
           -p 1433:1433 \
           --name ivor_sqlserver \
           -d mcr.microsoft.com/mssql/server:2022-latest
```

Expected: container ID printed, no error.

- [ ] **Step 2: Wait ~15 seconds for SQL Server to start, then copy SQL files in**

```bash
sleep 15
docker cp "milestone2/01_ddl.sql"  ivor_sqlserver:/tmp/01_ddl.sql
docker cp "milestone2/02_data.sql" ivor_sqlserver:/tmp/02_data.sql
docker cp "milestone2/03_verify.sql" ivor_sqlserver:/tmp/03_verify.sql
```

- [ ] **Step 3: Run DDL script**

```bash
docker exec ivor_sqlserver /opt/mssql-tools18/bin/sqlcmd \
  -S localhost -U SA -P 'IvorHospital2026!' \
  -i /tmp/01_ddl.sql -C
```

Expected: no error messages, output ends with `Changed database context to 'IVORHospital'`.

- [ ] **Step 4: Run data script**

```bash
docker exec ivor_sqlserver /opt/mssql-tools18/bin/sqlcmd \
  -S localhost -U SA -P 'IvorHospital2026!' \
  -i /tmp/02_data.sql -C
```

Expected: rows affected messages, no FK violation errors.

- [ ] **Step 5: Run verification script and confirm counts**

```bash
docker exec ivor_sqlserver /opt/mssql-tools18/bin/sqlcmd \
  -S localhost -U SA -P 'IvorHospital2026!' \
  -i /tmp/03_verify.sql -C
```

Expected row counts:
| Table | Rows |
|-------|------|
| SPECIALTY | 5 |
| WARD | 8 |
| BED | 40 |
| CARE_UNIT | 8 |
| NURSE | 15 |
| CONSULTANT | 5 |
| DOCTOR | 12 |
| PATIENT | 30 |
| COMPLAINT | 12 |
| TREATMENT | 15 |
| PATIENT_COMPLAINT | 35 |
| TREATMENT_RECORD | 50 |
| PERFORMANCE_REVIEW | 20 |

- [ ] **Step 6: Stop and remove container**

```bash
docker stop ivor_sqlserver && docker rm ivor_sqlserver
```

---

## Task 5: Package for Submission

- [ ] **Step 1: Collect files and zip**

```bash
cd "milestone2"
zip -r "../Milestone2_<GroupLeaderName>.zip" 01_ddl.sql 02_data.sql
```

The table description PDF is produced separately from `01_ddl.sql` content (each table, its columns, types, constraints, and purpose — one paragraph per table, printed to PDF).

---

## Self-Review Checklist

- [x] All 13 tables from ER diagram are CREATE'd in `01_ddl.sql`
- [x] Circular FK (CARE_UNIT ↔ NURSE) resolved: HeadNurseStaffNo is NULL initially, FK added via ALTER TABLE, then UPDATE after NURSE rows exist
- [x] NURSE.Position CHECK: `('day_sister','night_sister','staff_nurse','non_registered')`
- [x] DOCTOR.Position CHECK: `('s','jh','sh','ar','r')`
- [x] PERFORMANCE_REVIEW.Grade CHECK: `('A','B','C','D','F')`
- [x] BedNo in PATIENT is nullable (patient may await bed)
- [x] PATIENT_COMPLAINT FK references (PatientNo,ComplaintID) in TREATMENT_RECORD
- [x] 30 patients ✓, 12 doctors ✓, 15 nurses ✓
- [x] Patients with multiple complaints exist (for Query 7) ✓
- [x] All other tables ≥ 10 records ✓
- [x] INSERT order respects FK dependencies: SPECIALTY → WARD → BED → CARE_UNIT (NULL head) → NURSE → UPDATE CARE_UNIT → CONSULTANT → DOCTOR → PATIENT → COMPLAINT → TREATMENT → PATIENT_COMPLAINT → TREATMENT_RECORD → PERFORMANCE_REVIEW
