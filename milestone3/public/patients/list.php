<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT p.PatientNo, p.FName, p.LName, p.DOB, p.WardName, p.CareUnitNo, p.BedNo,
         d.FName + ' ' + d.LName AS DoctorName, p.DateAdmitted
  FROM PATIENT p JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
  ORDER BY p.PatientNo")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Patients</h1>
<p><a class="btn" href="new.php">+ New Patient</a></p>
<table>
  <thead><tr><th>No</th><th>Name</th><th>DOB</th><th>Ward</th><th>CU</th><th>Bed</th><th>Doctor</th><th>Admitted</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['PatientNo']) ?></td>
        <td><?= h($r['FName'] . ' ' . $r['LName']) ?></td>
        <td><?= h(as_date($r['DOB'])) ?></td>
        <td><?= h($r['WardName']) ?></td>
        <td><?= h($r['CareUnitNo']) ?></td>
        <td><?= h($r['BedNo'] ?? '—') ?></td>
        <td><?= h($r['DoctorName']) ?></td>
        <td><?= h(as_date($r['DateAdmitted']) ?? '—') ?></td>
        <td class="actions">
          <a href="detail.php?id=<?= h($r['PatientNo']) ?>">View</a>
          <a href="edit.php?id=<?= h($r['PatientNo']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['PatientNo']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
