USE IVORHospital;
GO

UPDATE PATIENT SET DateAdmitted = COALESCE(
    (SELECT DATEADD(day, -2, MIN(TreatmentDate))
       FROM TREATMENT_RECORD WHERE TREATMENT_RECORD.PatientNo = PATIENT.PatientNo),
    '2026-01-01'
)
WHERE DateAdmitted IS NULL;
GO

UPDATE DOCTOR SET DateJoinedTeam = DATEADD(month, -((StaffNo - 300) * 3), '2026-01-01')
WHERE DateJoinedTeam IS NULL;
GO

INSERT INTO DOCTOR_PREV_EXPERIENCE (StaffNo, FromDate, ToDate, Position, Establishment)
SELECT d.StaffNo, '2020-07-01', '2022-06-30', 's', 'Aga Khan University Hospital'
FROM DOCTOR d
WHERE NOT EXISTS (
    SELECT 1 FROM DOCTOR_PREV_EXPERIENCE x
    WHERE x.StaffNo = d.StaffNo AND x.FromDate = '2020-07-01' AND x.Position = 's'
      AND x.Establishment = 'Aga Khan University Hospital'
);
GO

INSERT INTO DOCTOR_PREV_EXPERIENCE (StaffNo, FromDate, ToDate, Position, Establishment)
SELECT d.StaffNo, '2022-07-01', '2024-06-30', 'jh', 'Shaukat Khanum Memorial'
FROM DOCTOR d
WHERE NOT EXISTS (
    SELECT 1 FROM DOCTOR_PREV_EXPERIENCE x
    WHERE x.StaffNo = d.StaffNo AND x.FromDate = '2022-07-01' AND x.Position = 'jh'
      AND x.Establishment = 'Shaukat Khanum Memorial'
);
GO
