-- IVOR Hospital — Milestone 3 Reports
-- Run against the IVORHospital database after milestone2/run_scripts.py
-- and milestone3/run_schema_additions.py.

USE IVORHospital;
GO

-- =====================================================================
-- Q1. Consultants and the doctors in their team.
-- =====================================================================
SELECT c.StaffNo AS ConsultantID, c.FName + ' ' + c.LName AS Consultant,
       s.SpecialtyName,
       d.StaffNo AS DoctorID, d.FName + ' ' + d.LName AS Doctor, d.Position
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
LEFT JOIN DOCTOR d ON d.ConsultantStaffNo = c.StaffNo
ORDER BY c.StaffNo, d.Position, d.StaffNo;
GO

-- =====================================================================
-- Q2. Wards with respective sisters, care units and head staff nurses.
-- =====================================================================
SELECT w.WardName, s.SpecialtyName,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'day_sister')   AS DaySister,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'night_sister') AS NightSister,
       cu.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM WARD w
JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
LEFT JOIN CARE_UNIT cu ON cu.WardName = w.WardName
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
ORDER BY w.WardName, cu.CareUnitNo;
GO

-- =====================================================================
-- Q3. Patients and their complaints, treatments and treatment dates.
-- =====================================================================
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate,
       d.FName + ' ' + d.LName AS Doctor
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR d        ON d.StaffNo = tr.DoctorStaffNo
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo;
GO

-- =====================================================================
-- Q4. Junior housemen + their patients + the staff nurse heading the
--     patient's care unit.
-- =====================================================================
SELECT d.StaffNo AS DoctorID, d.FName + ' ' + d.LName AS JuniorHouseman,
       p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       p.WardName, p.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM DOCTOR d
JOIN PATIENT p ON p.DoctorStaffNo = d.StaffNo
JOIN CARE_UNIT cu ON cu.CareUnitNo = p.CareUnitNo
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
WHERE d.Position = 'jh'
ORDER BY d.StaffNo, p.PatientNo;
GO

-- =====================================================================
-- Q5. Consultants with a unique specialty.
-- =====================================================================
SELECT c.StaffNo, c.FName + ' ' + c.LName AS Consultant, s.SpecialtyName
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
WHERE c.SpecialtyID IN (
    SELECT SpecialtyID FROM CONSULTANT GROUP BY SpecialtyID HAVING COUNT(*) = 1
)
ORDER BY s.SpecialtyName;
GO

-- =====================================================================
-- Q6. Complaints, treatments given for that complaint, and the
--     experience history of the treating doctor.
-- =====================================================================
SELECT c.ComplaintName,
       t.TreatmentDescription,
       d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS Doctor,
       pe.FromDate, pe.ToDate, pe.Position AS PrevPosition, pe.Establishment
FROM TREATMENT_RECORD tr
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d    ON d.StaffNo     = tr.DoctorStaffNo
LEFT JOIN DOCTOR_PREV_EXPERIENCE pe ON pe.StaffNo = d.StaffNo
ORDER BY c.ComplaintID, t.TreatmentID, d.StaffNo, pe.FromDate;
GO

-- =====================================================================
-- Q7. Patients with more than one complaint and their treatments.
-- =====================================================================
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
WHERE p.PatientNo IN (
    SELECT PatientNo FROM PATIENT_COMPLAINT
    GROUP BY PatientNo HAVING COUNT(*) > 1
)
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo;
GO

-- =====================================================================
-- Q8. Patients grouped by treatment within complaint.
-- =====================================================================
SELECT c.ComplaintName,
       t.TreatmentDescription,
       p.PatientNo,
       p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate
FROM TREATMENT_RECORD tr
JOIN PATIENT p   ON p.PatientNo = tr.PatientNo
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
ORDER BY c.ComplaintID, t.TreatmentID, p.PatientNo;
GO

-- =====================================================================
-- Q9. Performance history for a particular doctor (parameterized).
-- =====================================================================
DECLARE @DoctorStaffNo INT = 301;
SELECT pr.ReviewDate, pr.Grade,
       c.StaffNo AS ConsultantID, c.FName + ' ' + c.LName AS Consultant
FROM PERFORMANCE_REVIEW pr
JOIN CONSULTANT c ON c.StaffNo = pr.ConsultantStaffNo
WHERE pr.DoctorStaffNo = @DoctorStaffNo
ORDER BY pr.ReviewDate;
GO

-- =====================================================================
-- Q10. Full medical details for a particular patient (parameterized).
-- =====================================================================
DECLARE @PatientNo INT = 1001;

SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient, p.DOB, p.Address,
       p.WardName, p.CareUnitNo, p.BedNo, p.DateAdmitted,
       d.FName + ' ' + d.LName AS Doctor,
       c.FName + ' ' + c.LName AS Consultant
FROM PATIENT p
JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
WHERE p.PatientNo = @PatientNo;

SELECT cm.ComplaintName,
       tr.TreatmentNo, tr.TreatmentDate,
       tt.TreatmentDescription,
       dt.FName + ' ' + dt.LName AS TreatingDoctor
FROM PATIENT_COMPLAINT pc
JOIN COMPLAINT cm ON cm.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT tt ON tt.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR dt    ON dt.StaffNo = tr.DoctorStaffNo
WHERE pc.PatientNo = @PatientNo
ORDER BY pc.ComplaintID, tr.TreatmentNo;
GO

-- =====================================================================
-- Q11. Treatments for a complaint between two dates, ordered by
--      treatment (parameterized).
-- =====================================================================
DECLARE @ComplaintID INT = 6, @StartDate DATE = '2026-01-01', @EndDate DATE = '2026-02-28';
SELECT tr.PatientNo, p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate,
       t.TreatmentID, t.TreatmentDescription,
       d.FName + ' ' + d.LName AS Doctor
FROM TREATMENT_RECORD tr
JOIN PATIENT p ON p.PatientNo = tr.PatientNo
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d ON d.StaffNo = tr.DoctorStaffNo
WHERE tr.ComplaintID = @ComplaintID
  AND tr.TreatmentDate BETWEEN @StartDate AND @EndDate
ORDER BY t.TreatmentID, tr.TreatmentDate;
GO

-- =====================================================================
-- Q12. Different positions held by staff and the count per position.
-- =====================================================================
SELECT Position, COUNT(*) AS PositionCount
FROM (
    SELECT Position FROM DOCTOR
    UNION ALL
    SELECT Position FROM NURSE
    UNION ALL
    SELECT 'consultant' AS Position FROM CONSULTANT
) staff
GROUP BY Position
ORDER BY PositionCount DESC, Position;
GO
