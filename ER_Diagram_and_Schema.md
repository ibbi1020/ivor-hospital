# IVOR Hospital System — ER Diagram & Relational Schema

---

## ER Diagram (Crow's Foot / IE Notation)

> Uses crow's foot (IE) notation — the closest Mermaid equivalent to Chen's model.
> Crow's foot key: `||` = exactly one · `|{` = one or many · `o|` = zero or one · `o{` = zero or many

```mermaid
erDiagram
    SPECIALTY {
        int SpecialtyID PK
        varchar SpecialtyName
    }
    WARD {
        varchar WardName PK
        int SpecialtyID FK
    }
    BED {
        int BedNo PK
        varchar WardName FK
    }
    CARE_UNIT {
        int CareUnitNo PK
        varchar WardName FK
        int HeadNurseStaffNo FK
    }
    NURSE {
        int StaffNo PK
        varchar FName
        varchar LName
        varchar Position
        varchar WardName FK
        int CareUnitNo FK
    }
    CONSULTANT {
        int StaffNo PK
        varchar FName
        varchar LName
        int SpecialtyID FK
    }
    DOCTOR {
        int StaffNo PK
        varchar FName
        varchar LName
        varchar Position
        int ConsultantStaffNo FK
    }
    PATIENT {
        int PatientNo PK
        varchar FName
        varchar LName
        date DOB
        varchar Address
        varchar WardName FK
        int CareUnitNo FK
        int BedNo FK
        int DoctorStaffNo FK
    }
    COMPLAINT {
        int ComplaintID PK
        varchar ComplaintName
    }
    TREATMENT {
        int TreatmentID PK
        varchar TreatmentDescription
    }
    PATIENT_COMPLAINT {
        int PatientNo PK
        int ComplaintID PK
    }
    TREATMENT_RECORD {
        int PatientNo PK
        int ComplaintID PK
        int TreatmentNo PK
        date TreatmentDate
        int TreatmentID FK
        int DoctorStaffNo FK
    }
    PERFORMANCE_REVIEW {
        int ConsultantStaffNo PK
        int DoctorStaffNo PK
        date ReviewDate PK
        varchar Grade
    }

    SPECIALTY       ||--|{ WARD               : "caters for (N:1)"
    SPECIALTY       ||--|{ CONSULTANT         : "specializes in (N:1)"
    WARD            ||--|{ BED                : "contains (1:N)"
    WARD            ||--|{ CARE_UNIT          : "has (1:N)"
    WARD            ||--|{ NURSE              : "employs (1:N)"
    WARD            ||--|{ PATIENT            : "admits (1:N)"
    CARE_UNIT       ||--|{ NURSE              : "staffed by (1:N)"
    CARE_UNIT       ||--o| NURSE              : "headed by (1:1)"
    CARE_UNIT       ||--|{ PATIENT            : "groups (1:N)"
    BED             ||--o| PATIENT            : "assigned to (1:0..1)"
    CONSULTANT      ||--|{ DOCTOR             : "leads team (1:N)"
    DOCTOR          ||--|{ PATIENT            : "responsible for (1:N)"
    PATIENT         ||--|{ PATIENT_COMPLAINT  : "has (1:N)"
    COMPLAINT       ||--|{ PATIENT_COMPLAINT  : "affects (1:N)"
    PATIENT_COMPLAINT ||--o{ TREATMENT_RECORD : "treated via (1:N)"
    TREATMENT       ||--|{ TREATMENT_RECORD   : "used in (1:N)"
    DOCTOR          ||--|{ TREATMENT_RECORD   : "administers (1:N)"
    CONSULTANT      ||--|{ PERFORMANCE_REVIEW : "conducts (1:N)"
    DOCTOR          ||--|{ PERFORMANCE_REVIEW : "reviewed in (1:N)"
```

---

## Relational Schema / Mapping

> **Notation:** **Bold** = Primary Key (PK). Regular text = non-key attribute. FK references listed below each table.
> Schema mapping follows Lec_12 rules: 1:N → FK on N-side · M:N → new table · N-ary → new table.

---

**1. SPECIALTY**

| **SpecialtyID** | SpecialtyName |
|---|---|

---

**2. WARD**

| **WardName** | SpecialtyID |
|---|---|

- FK: SpecialtyID → SPECIALTY

---

**3. BED**

| **BedNo** | WardName |
|---|---|

- FK: WardName → WARD

---

**4. CARE_UNIT**

| **CareUnitNo** | WardName | HeadNurseStaffNo |
|---|---|---|

- FK: WardName → WARD
- FK: HeadNurseStaffNo → NURSE *(nullable — circular dependency resolved by inserting nurses first)*

---

**5. NURSE**

| **StaffNo** | FName | LName | Position | WardName | CareUnitNo |
|---|---|---|---|---|---|

- Position ∈ { day_sister, night_sister, staff_nurse, non_registered }
- FK: WardName → WARD
- FK: CareUnitNo → CARE_UNIT

---

**6. CONSULTANT**

| **StaffNo** | FName | LName | SpecialtyID |
|---|---|---|---|

- FK: SpecialtyID → SPECIALTY

---

**7. DOCTOR**

| **StaffNo** | FName | LName | Position | ConsultantStaffNo |
|---|---|---|---|---|

- Position ∈ { student, jh, sh, ar, r }
- FK: ConsultantStaffNo → CONSULTANT

---

**8. PATIENT**

| **PatientNo** | FName | LName | DOB | Address | WardName | CareUnitNo | BedNo | DoctorStaffNo |
|---|---|---|---|---|---|---|---|---|

- FK: WardName → WARD
- FK: CareUnitNo → CARE_UNIT
- FK: BedNo → BED *(nullable — patient may be awaiting bed assignment)*
- FK: DoctorStaffNo → DOCTOR *(the one doctor responsible/in-charge for this patient)*
- Constraint: patient's CareUnitNo must belong to patient's WardName

---

**9. COMPLAINT**

| **ComplaintID** | ComplaintName |
|---|---|

---

**10. TREATMENT**

| **TreatmentID** | TreatmentDescription |
|---|---|

---

**11. PATIENT_COMPLAINT** *(M:N → new table)*

| **PatientNo** | **ComplaintID** |
|---|---|

- FK: PatientNo → PATIENT
- FK: ComplaintID → COMPLAINT
- Kept separate from TREATMENT_RECORD so complaints with no treatment yet are still recorded *(required for Query 7)*

---

**12. TREATMENT_RECORD** *(N-ary relationship → new table)*

| **PatientNo** | **ComplaintID** | **TreatmentNo** | TreatmentDate | TreatmentID | DoctorStaffNo |
|---|---|---|---|---|---|

- FK: (PatientNo, ComplaintID) → PATIENT_COMPLAINT
- FK: TreatmentID → TREATMENT
- FK: DoctorStaffNo → DOCTOR
- TreatmentNo is a sequential integer per (PatientNo, ComplaintID) — e.g., 1st, 2nd, 3rd treatment for that complaint
- The business rule *"at any given time, only one treatment per complaint"* is enforced at the application/trigger level

---

**13. PERFORMANCE_REVIEW** *(relationship with attributes → new table)*

| **ConsultantStaffNo** | **DoctorStaffNo** | **ReviewDate** | Grade |
|---|---|---|---|

- FK: ConsultantStaffNo → CONSULTANT
- FK: DoctorStaffNo → DOCTOR
- Composite PK allows multiple reviews over time (one per 6-month cycle per doctor)

---

## Key Design Decisions

| Decision | Reason |
|---|---|
| SPECIALTY is a shared entity | Both WARD and CONSULTANT reference the same domain of specialties |
| CONSULTANT and DOCTOR are separate entities | Keeps model within standard ER (no EER/ISA); consultants are senior staff with a distinct specialty attribute |
| PATIENT carries both WardName and CareUnitNo | Document explicitly states both assignments; consistency must be enforced (care unit must belong to patient's ward) |
| CARE_UNIT.HeadNurseStaffNo is nullable | Breaks the circular FK dependency with NURSE; head nurse assigned after nurse records exist |
| TREATMENT_RECORD PK uses TreatmentNo | Sequential integer per (PatientNo, ComplaintID) — allows multiple treatments on the same date |
| PATIENT_COMPLAINT kept separate | A patient may have a complaint before any treatment; needed for counting complaints (Query 7) |

---

## M3 Schema Additions (added 2026-05-08)

The following additive changes were introduced in milestone 3 to support the three manual-record forms specified in the assignment brief. They are applied by `milestone3/00_schema_additions.sql` (idempotent) and backfilled by `milestone3/00_seed_additions.sql`.

| Field / Table | Purpose |
|---|---|
| `PATIENT.DateAdmitted DATE NULL` | Required by the **Ward Record** form's "Date Admitted" column. |
| `DOCTOR.DateJoinedTeam DATE NULL` | Required by the **Consultant Team Record** form's "Date joined team" header field. |
| New table `DOCTOR_PREV_EXPERIENCE(StaffNo, FromDate, ToDate, Position, Establishment)` | Required by the **Consultant Team Record** form's "Previous Experience" sub-table; also referenced by Q6. Composite PK on (StaffNo, FromDate, Position, Establishment), FK StaffNo → DOCTOR, CHECK FromDate ≤ ToDate. |

These additions do not change any existing M2 table semantics — they only add nullable columns and one new table, so M2 SQL scripts continue to run unchanged.
