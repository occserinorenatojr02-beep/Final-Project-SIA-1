<?php
require_once __DIR__ . '/includes/guard.php';
$pageTitle = 'Consultation Notes';
$fid = (int)$facultyUser['id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('INSERT INTO consultation_notes (booking_id, faculty_id, note_text, action_items) VALUES (?, ?, ?, ?)');
    $stmt->execute([(int)$_POST['booking_id'], $fid, trim($_POST['note_text']), trim($_POST['action_items']) ?: null]);
    $msg = 'Consultation note recorded.';
}

$bookingsStmt = $pdo->prepare(
    'SELECT b.id, s.slot_date, u.full_name AS student_name, b.purpose
     FROM bookings b
     JOIN slots s ON b.slot_id = s.id
     JOIN users u ON b.student_id = u.id
     WHERE s.faculty_id = ? AND b.status IN ("approved", "completed")
     ORDER BY s.slot_date DESC'
);
$bookingsStmt->execute([$fid]);
$eligibleBookings = $bookingsStmt->fetchAll();

$notesStmt = $pdo->prepare(
    'SELECT n.*, s.slot_date, u.full_name AS student_name
     FROM consultation_notes n
     JOIN bookings b ON n.booking_id = b.id
     JOIN slots s ON b.slot_id = s.id
     JOIN users u ON b.student_id = u.id
     WHERE n.faculty_id = ?
     ORDER BY n.created_at DESC'
);
$notesStmt->execute([$fid]);
$notes = $notesStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:1rem;">Consultation Notes</h1>
<?php if ($msg): ?><div class="card" style="background:#dcfce7;color:#166534;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="card">
  <h2 style="margin-bottom:0.75rem; font-size:1.05rem;">Record New Note</h2>
  <form method="POST">
    <div class="form-row">
      <div>
        <label>Select Consultation</label>
        <select name="booking_id" required>
          <option value="">-- Choose Approved/Completed Booking --</option>
          <?php foreach ($eligibleBookings as $eb): ?>
            <option value="<?= $eb['id'] ?>"><?= htmlspecialchars($eb['slot_date'] . ' — ' . $eb['student_name'] . ' (' . $eb['purpose'] . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="margin-bottom:0.75rem;">
      <label>Discussion Summary</label>
      <textarea name="note_text" rows="3" required placeholder="Key points discussed during consultation..."></textarea>
    </div>
    <div style="margin-bottom:0.75rem;">
      <label>Action Items / Next Steps</label>
      <input type="text" name="action_items" placeholder="e.g., Revise Chapter 2 ERD and resubmit Friday">
    </div>
    <button type="submit" class="btn btn-primary">Save Note</button>
  </form>
</div>

<div class="card">
  <h2 style="margin-bottom:0.75rem; font-size:1.05rem;">Past Consultation Records</h2>
  <table>
    <thead>
      <tr><th>Date</th><th>Student</th><th>Notes</th><th>Action Items</th></tr>
    </thead>
    <tbody>
      <?php if (!$notes): ?><tr><td colspan="4">No notes recorded yet.</td></tr><?php endif; ?>
      <?php foreach ($notes as $n): ?>
        <tr>
          <td><?= htmlspecialchars($n['slot_date']) ?></td>
          <td><?= htmlspecialchars($n['student_name']) ?></td>
          <td><?= nl2br(htmlspecialchars($n['note_text'])) ?></td>
          <td><?= htmlspecialchars($n['action_items'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>