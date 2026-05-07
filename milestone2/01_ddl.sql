
USE master;
GO
IF EXISTS (SELECT name FROM sys.databases WHERE name = 'IVORHospital')
    DROP DATABASE IVORHospital;
GO
CREATE DATABASE IVORHospital;
GO
USE IVORHospital;
GO

-- ---------------------------------------------------------------
-- 1. SPECIALTY
-- ---------------------------------------------------------------
CREATE TABLE SPECIALTY (
    SpecialtyID   INT          NOT NULL,
    SpecialtyName VARCHAR(100) NOT NULL,
    CONSTRAINT PK_Specialty PRIMARY KEY (SpecialtyID)
);
GO

-- ---------------------------------------------------------------
-- 2. WARD
-- ---------------------------------------------------------------
CREATE TABLE WARD (
    WardName    VARCHAR(50) NOT NULL,
    SpecialtyID INT         NOT NULL,
    CONSTRAINT PK_Ward           PRIMARY KEY (WardName),
    CONSTRAINT FK_Ward_Specialty FOREIGN KEY (SpecialtyID)
        REFERENCES SPECIALTY(SpecialtyID)
);
GO

-- ---------------------------------------------------------------
-- 3. BED
-- ---------------------------------------------------------------
CREATE TABLE BED (
    BedNo    INT         NOT NULL,
    WardName VARCHAR(50) NOT NULL,
    CONSTRAINT PK_Bed      PRIMARY KEY (BedNo),
    CONSTRAINT FK_Bed_Ward FOREIGN KEY (WardName)
        REFERENCES WARD(WardName)
);
GO

-- ---------------------------------------------------------------
-- 4. CARE_UNIT
-- ---------------------------------------------------------------
CREATE TABLE CARE_UNIT (
    CareUnitNo       INT         NOT NULL,
    WardName         VARCHAR(50) NOT NULL,
    HeadNurseStaffNo INT         NULL,
    CONSTRAINT PK_CareUnit      PRIMARY KEY (CareUnitNo),
    CONSTRAINT FK_CareUnit_Ward FOREIGN KEY (WardName)
        REFERENCES WARD(WardName)
);
GO

-- ---------------------------------------------------------------
-- 5. NURSE
-- ---------------------------------------------------------------
CREATE TABLE NURSE (
    StaffNo    INT         NOT NULL,
    FName      VARCHAR(50) NOT NULL,
    LName      VARCHAR(50) NOT NULL,
    Position   VARCHAR(20) NOT NULL,
    WardName   VARCHAR(50) NOT NULL,
    CareUnitNo INT         NOT NULL,
    CONSTRAINT PK_Nurse          PRIMARY KEY (StaffNo),
    CONSTRAINT FK_Nurse_Ward     FOREIGN KEY (WardName)
        REFERENCES WARD(WardName),
    CONSTRAINT FK_Nurse_CareUnit FOREIGN KEY (CareUnitNo)
        REFERENCES CARE_UNIT(CareUnitNo),
    CONSTRAINT CK_Nurse_Position CHECK (Position IN
        ('day_sister', 'night_sister', 'staff_nurse', 'non_registered'))
);
GO

-- Now add the deferred FK: CARE_UNIT.HeadNurseStaffNo -> NURSE
ALTER TABLE CARE_UNIT
    ADD CONSTRAINT FK_CareUnit_HeadNurse
        FOREIGN KEY (HeadNurseStaffNo) REFERENCES NURSE(StaffNo);
GO

-- ---------------------------------------------------------------
-- 6. CONSULTANT
-- ---------------------------------------------------------------
CREATE TABLE CONSULTANT (
    StaffNo     INT         NOT NULL,
    FName       VARCHAR(50) NOT NULL,
    LName       VARCHAR(50) NOT NULL,
    SpecialtyID INT         NOT NULL,
    CONSTRAINT PK_Consultant           PRIMARY KEY (StaffNo),
    CONSTRAINT FK_Consultant_Specialty FOREIGN KEY (SpecialtyID)
        REFERENCES SPECIALTY(SpecialtyID)
);
GO

-- ---------------------------------------------------------------
-- 7. DOCTOR
-- ---------------------------------------------------------------
CREATE TABLE DOCTOR (
    StaffNo           INT         NOT NULL,
    FName             VARCHAR(50) NOT NULL,
    LName             VARCHAR(50) NOT NULL,
    Position          VARCHAR(5)  NOT NULL,
    ConsultantStaffNo INT         NOT NULL,
    CONSTRAINT PK_Doctor            PRIMARY KEY (StaffNo),
    CONSTRAINT FK_Doctor_Consultant FOREIGN KEY (ConsultantStaffNo)
        REFERENCES CONSULTANT(StaffNo),
    CONSTRAINT CK_Doctor_Position CHECK (Position IN
        ('s', 'jh', 'sh', 'ar', 'r'))
);
GO

-- ---------------------------------------------------------------
-- 8. PATIENT
-- ---------------------------------------------------------------
CREATE TABLE PATIENT (
    PatientNo     INT          NOT NULL,
    FName         VARCHAR(50)  NOT NULL,
    LName         VARCHAR(50)  NOT NULL,
    DOB           DATE         NOT NULL,
    Address       VARCHAR(200) NOT NULL,
    WardName      VARCHAR(50)  NOT NULL,
    CareUnitNo    INT          NOT NULL,
    BedNo         INT          NULL,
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

-- ---------------------------------------------------------------
-- 9. COMPLAINT
-- ---------------------------------------------------------------
CREATE TABLE COMPLAINT (
    ComplaintID   INT          NOT NULL,
    ComplaintName VARCHAR(100) NOT NULL,
    CONSTRAINT PK_Complaint PRIMARY KEY (ComplaintID)
);
GO

-- ---------------------------------------------------------------
-- 10. TREATMENT
-- ---------------------------------------------------------------
CREATE TABLE TREATMENT (
    TreatmentID          INT          NOT NULL,
    TreatmentDescription VARCHAR(200) NOT NULL,
    CONSTRAINT PK_Treatment PRIMARY KEY (TreatmentID)
);
GO

-- ---------------------------------------------------------------
-- 11. PATIENT_COMPLAINT  (M:N resolved into junction table)
-- ---------------------------------------------------------------
CREATE TABLE PATIENT_COMPLAINT (
    PatientNo   INT NOT NULL,
    ComplaintID INT NOT NULL,
    CONSTRAINT PK_PatientComplaint PRIMARY KEY (PatientNo, ComplaintID),
    CONSTRAINT FK_PC_Patient       FOREIGN KEY (PatientNo)
        REFERENCES PATIENT(PatientNo),
    CONSTRAINT FK_PC_Complaint     FOREIGN KEY (ComplaintID)
        REFERENCES COMPLAINT(ComplaintID)
);
GO

-- ---------------------------------------------------------------
-- 12. TREATMENT_RECORD  (N-ary relationship → new table)
-- ---------------------------------------------------------------
CREATE TABLE TREATMENT_RECORD (
    PatientNo     INT  NOT NULL,
    ComplaintID   INT  NOT NULL,
    TreatmentNo   INT  NOT NULL,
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

-- ---------------------------------------------------------------
-- 13. PERFORMANCE_REVIEW  (relationship with attribute → new table)
-- Composite PK allows one review per consultant-doctor pair per
-- six-month cycle.
-- ---------------------------------------------------------------
CREATE TABLE PERFORMANCE_REVIEW (
    ConsultantStaffNo INT        NOT NULL,
    DoctorStaffNo     INT        NOT NULL,
    ReviewDate        DATE       NOT NULL,
    Grade             VARCHAR(2) NOT NULL,
    CONSTRAINT PK_PerfReview    PRIMARY KEY (ConsultantStaffNo, DoctorStaffNo, ReviewDate),
    CONSTRAINT FK_PR_Consultant FOREIGN KEY (ConsultantStaffNo)
        REFERENCES CONSULTANT(StaffNo),
    CONSTRAINT FK_PR_Doctor     FOREIGN KEY (DoctorStaffNo)
        REFERENCES DOCTOR(StaffNo),
    CONSTRAINT CK_PR_Grade CHECK (Grade IN ('A', 'B', 'C', 'D', 'F'))
);
GO
