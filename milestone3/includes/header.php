<?php require_once __DIR__ . '/helpers.php'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>IVOR Hospital</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="topnav">
  <a class="brand" href="/index.php">IVOR Hospital</a>
  <nav>
    <details><summary>Entities</summary>
      <a href="/specialties/list.php">Specialties</a>
      <a href="/wards/list.php">Wards</a>
      <a href="/beds/list.php">Beds</a>
      <a href="/care_units/list.php">Care Units</a>
      <a href="/nurses/list.php">Nurses</a>
      <a href="/consultants/list.php">Consultants</a>
      <a href="/doctors/list.php">Doctors</a>
      <a href="/patients/list.php">Patients</a>
      <a href="/complaints/list.php">Complaints</a>
      <a href="/treatments/list.php">Treatments</a>
      <a href="/patient_complaints/list.php">Patient-Complaints</a>
      <a href="/treatment_records/list.php">Treatment Records</a>
      <a href="/performance_reviews/list.php">Performance Reviews</a>
      <a href="/prev_experience/list.php">Prev Experience</a>
    </details>
    <details><summary>Forms</summary>
      <a href="/patients/detail.php">Patient Record</a>
      <a href="/wards/detail.php">Ward Record</a>
      <a href="/doctors/detail.php">Consultant Team Record</a>
    </details>
    <details><summary>Reports</summary>
      <a href="/reports/q01_consultant_teams.php">Q1 Consultant Teams</a>
      <a href="/reports/q02_ward_overview.php">Q2 Ward Overview</a>
      <a href="/reports/q03_patient_complaints_treatments.php">Q3 Patient Complaints/Treatments</a>
      <a href="/reports/q04_jh_patients_carenurse.php">Q4 JH Patients/Care Nurse</a>
      <a href="/reports/q05_unique_specialty_consultants.php">Q5 Unique-Specialty Consultants</a>
      <a href="/reports/q06_complaint_treatment_doctor_history.php">Q6 Complaint/Treatment/Doctor Hx</a>
      <a href="/reports/q07_patients_multi_complaints.php">Q7 Patients &gt; 1 Complaint</a>
      <a href="/reports/q08_patients_grouped_treatment_complaint.php">Q8 By Treatment/Complaint</a>
      <a href="/reports/q09_doctor_performance_history.php">Q9 Doctor Performance</a>
      <a href="/reports/q10_patient_full_medical.php">Q10 Patient Full Medical</a>
      <a href="/reports/q11_treatments_for_complaint_daterange.php">Q11 Treatments by Date</a>
      <a href="/reports/q12_position_counts.php">Q12 Position Counts</a>
    </details>
  </nav>
</header>
<main>
<?php $f = flash_pop(); if ($f): ?>
  <div class="flash flash-<?= h($f['kind']) ?>"><?= h($f['msg']) ?></div>
<?php endif ?>
