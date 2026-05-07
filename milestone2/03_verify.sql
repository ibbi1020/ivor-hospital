-- =============================================================
-- IVOR Hospital System — Verification Queries
-- Run after 01_ddl.sql and 02_data.sql to confirm data integrity.
-- =============================================================

USE IVORHospital;
GO

-- ---------------------------------------------------------------
-- Row counts for every table
-- ---------------------------------------------------------------
SELECT 'SPECIALTY'          AS TableName, COUNT(*) AS Rows FROM SPECIALTY
UNION ALL SELECT 'WARD',              COUNT(*) FROM WARD
UNION ALL SELECT 'BED',               COUNT(*) FROM BED
UNION ALL SELECT 'CARE_UNIT',         COUNT(*) FROM CARE_UNIT
UNION ALL SELECT 'NURSE',             COUNT(*) FROM NURSE
UNION ALL SELECT 'CONSULTANT',        COUNT(*) FROM CONSULTANT
UNION ALL SELECT 'DOCTOR',            COUNT(*) FROM DOCTOR
UNION ALL SELECT 'PATIENT',           COUNT(*) FROM PATIENT
UNION ALL SELECT 'COMPLAINT',         COUNT(*) FROM COMPLAINT
UNION ALL SELECT 'TREATMENT',         COUNT(*) FROM TREATMENT
UNION ALL SELECT 'PATIENT_COMPLAINT', COUNT(*) FROM PATIENT_COMPLAINT
UNION ALL SELECT 'TREATMENT_RECORD',  COUNT(*) FROM TREATMENT_RECORD
UNION ALL SELECT 'PERFORMANCE_REVIEW',COUNT(*) FROM PERFORMANCE_REVIEW;
GO

-- ---------------------------------------------------------------
-- All CARE_UNIT rows should have a head nurse (0 NULLs expected)
-- ---------------------------------------------------------------
PRINT 'Care units without head nurse (expect 0 rows):';
SELECT CareUnitNo, WardName FROM CARE_UNIT WHERE HeadNurseStaffNo IS NULL;
GO

-- ---------------------------------------------------------------
-- Patients with more than one complaint (for Query 7)
-- ---------------------------------------------------------------
PRINT 'Patients with multiple complaints:';
SELECT p.PatientNo, p.FName + ' ' + p.LName AS PatientName,
       COUNT(*) AS NumComplaints
FROM PATIENT_COMPLAINT pc
JOIN PATIENT p ON pc.PatientNo = p.PatientNo
GROUP BY p.PatientNo, p.FName, p.LName
HAVING COUNT(*) > 1
ORDER BY NumComplaints DESC;
GO

-- ---------------------------------------------------------------
-- Sample: doctors and their consultants
-- ---------------------------------------------------------------
PRINT 'Doctors and their consultants:';
SELECT d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS DoctorName,
       d.Position,
       c.FName + ' ' + c.LName AS ConsultantName
FROM DOCTOR d
JOIN CONSULTANT c ON d.ConsultantStaffNo = c.StaffNo
ORDER BY c.StaffNo, d.StaffNo;
GO
