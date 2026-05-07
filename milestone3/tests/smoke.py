"""End-to-end smoke test. Boots `php -S` first, then run this."""
import sys
import urllib.request
import urllib.parse
import urllib.error

BASE = 'http://localhost:8000'

PAGES = [
    ('/index.php',                                          'Dashboard'),
    ('/specialties/list.php',                               'Specialties'),
    ('/wards/list.php',                                     'Wards'),
    ('/beds/list.php',                                      'Beds'),
    ('/care_units/list.php',                                'Care'),
    ('/nurses/list.php',                                    'Nurses'),
    ('/consultants/list.php',                               'Consultants'),
    ('/doctors/list.php',                                   'Doctors'),
    ('/patients/list.php',                                  'Patients'),
    ('/complaints/list.php',                                'Complaints'),
    ('/treatments/list.php',                                'Treatments'),
    ('/patient_complaints/list.php',                        'Patient'),
    ('/treatment_records/list.php',                         'Treatment'),
    ('/performance_reviews/list.php',                       'Performance'),
    ('/prev_experience/list.php',                           'Prev'),
    ('/specialties/new.php',                                'Specialty'),
    ('/wards/new.php',                                      'Ward'),
    ('/patients/detail.php?id=1001',                        'Medical History'),
    ('/wards/detail.php?ward=' + urllib.parse.quote('Ortho Ward A'),
                                                             'Patient Information'),
    ('/doctors/detail.php?id=301',                          'Previous Experience'),
    ('/reports/q01_consultant_teams.php',                   'Q1'),
    ('/reports/q02_ward_overview.php',                      'Q2'),
    ('/reports/q03_patient_complaints_treatments.php',      'Q3'),
    ('/reports/q04_jh_patients_carenurse.php',              'Q4'),
    ('/reports/q05_unique_specialty_consultants.php',       'Q5'),
    ('/reports/q06_complaint_treatment_doctor_history.php', 'Q6'),
    ('/reports/q07_patients_multi_complaints.php',          'Q7'),
    ('/reports/q08_patients_grouped_treatment_complaint.php','Q8'),
    ('/reports/q09_doctor_performance_history.php?doctor=301',          'Q9'),
    ('/reports/q10_patient_full_medical.php?patient=1001',              'Q10'),
    ('/reports/q11_treatments_for_complaint_daterange.php?complaint=6&start_date=2026-01-01&end_date=2026-02-28',
                                                             'Q11'),
    ('/reports/q12_position_counts.php',                    'Q12'),
]

NEGATIVES = [
    ('/patients/detail.php?id=99999', 404),
    ('/doctors/detail.php?id=99999',  404),
]


def get(path: str) -> tuple[int, str]:
    try:
        with urllib.request.urlopen(BASE + path, timeout=10) as r:
            return r.status, r.read().decode('utf-8', errors='replace')
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', errors='replace') if e.fp else ''


fails = 0
for path, want in PAGES:
    code, body = get(path)
    if code != 200 or want not in body:
        print(f'FAIL {code:>3} {path}  (looking for "{want}")')
        fails += 1
    else:
        print(f' OK  200 {path}')

for path, want_code in NEGATIVES:
    code, _ = get(path)
    if code != want_code:
        print(f'FAIL {code:>3} {path}  (expected {want_code})')
        fails += 1
    else:
        print(f' OK  {code} {path}')

print(f'\n{fails} failures')
sys.exit(0 if fails == 0 else 1)
