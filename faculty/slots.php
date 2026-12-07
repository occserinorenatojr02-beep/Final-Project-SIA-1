<?php
require_once __DIR__ . '/includes/guard.php';
$pageTitle = 'Manage Consultation Slots';
$fid = (int)$facultyUser['id'];

$locationOptions = [
    'IT Faculty Room',
    'College of IT Dean\'s Office',
    'IT Computer Lab 1',
    'IT Computer Lab 2',
    'Google Meet (Online)',
    'Zoom Meeting (Online)',
    'MS Teams (Online)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $stmt = $pdo->prepare('INSERT INTO slots (faculty_id, slot_date, start_time, end_time, location) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$fid, $_POST['slot_date'], $_POST['start_time'], $_POST['end_time'], trim($_POST['location'])]);
        header('Location: slots.php?msg=added');
        exit;
    } elseif ($action === 'edit') {
        $stmt = $pdo->prepare('UPDATE slots SET slot_date = ?, start_time = ?, end_time = ?, location = ? WHERE id = ? AND faculty_id = ?');
        $stmt->execute([$_POST['slot_date'], $_POST['start_time'], $_POST['end_time'], trim($_POST['location']), (int)$_POST['slot_id'], $fid]);
        header('Location: slots.php?msg=updated');
        exit;
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM slots WHERE id = ? AND faculty_id = ? AND status = "available"');
        $stmt->execute([(int)$_POST['slot_id'], $fid]);
        header('Location: slots.php?msg=deleted');
        exit;
    }
}

$messages = [
    'added'   => 'New 1-on-1 consultation slot added.',
    'updated' => 'Slot updated successfully.',
    'deleted' => 'Unbooked slot deleted.',
];
$msg = $messages[$_GET['msg'] ?? ''] ?? '';

$slotsStmt = $pdo->prepare(
    'SELECT s.*, u.full_name AS student_name
     FROM slots s
     LEFT JOIN bookings b ON b.slot_id = s.id AND b.status NOT IN ("declined", "cancelled")
     LEFT JOIN users u ON b.student_id = u.id
     WHERE s.faculty_id = ?
     ORDER BY s.slot_date DESC, s.start_time ASC'
);
$slotsStmt->execute([$fid]);
$slots = $slotsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <h1>Consultation Slots</h1>
  <p>Each slot is strictly assigned to one student (1 Slot = 1 Student).</p>
</div>

<?php if ($msg): ?>
  <div class="alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <h2>Add New Consultation Slot</h2>
  <form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group">
        <label>Date</label>
        <input type="date" name="slot_date" required>
      </div>
      <div class="form-group">
        <label>Start Time</label>
        <input type="time" name="start_time" required>
      </div>
      <div class="form-group">
        <label>End Time</label>
        <input type="time" name="end_time" required>
      </div>
      <div class="form-group">
        <label>Location / Platform</label>
        <select name="location" required>
          <?php foreach ($locationOptions as $loc): ?>
            <option value="<?= htmlspecialchars($loc) ?>"><?= htmlspecialchars($loc) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">+ Create Slot</button>
  </form>
</div>

<div class="card">
  <h2>Your Consultation Schedules</h2>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Start</th>
          <th>End</th>
          <th>Location / Platform</th>
          <th>Status</th>
          <th>Assigned Student</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$slots): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">No consultation slots created yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($slots as $s): ?>
          <tr>
            <form method="POST">
              <input type="hidden" name="action" value="edit">
              <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
              <td><input type="date" name="slot_date" value="<?= htmlspecialchars($s['slot_date']) ?>"></td>
              <td><input type="time" name="start_time" value="<?= htmlspecialchars($s['start_time']) ?>"></td>
              <td><input type="time" name="end_time" value="<?= htmlspecialchars($s['end_time']) ?>"></td>
              <td>
                <select name="location" style="min-width:170px;">
                  <?php
                  $found = false;
                  foreach ($locationOptions as $loc):
                      if ($loc === $s['location']) $found = true;
                  ?>
                    <option value="<?= htmlspecialchars($loc) ?>" <?= $loc === $s['location'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($loc) ?>
                    </option>
                  <?php endforeach; ?>
                  <?php if (!$found && $s['location'] !== ''): ?>
                    <option value="<?= htmlspecialchars($s['location']) ?>" selected><?= htmlspecialchars($s['location']) ?></option>
                  <?php endif; ?>
                </select>
              </td>
              <td><span class="badge badge-<?= htmlspecialchars($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
              <td><?= htmlspecialchars($s['student_name'] ?? '— Open —') ?></td>
              <td style="white-space:nowrap;">
                <button type="submit" class="btn btn-primary btn-sm">Save</button>
            </form>
                <?php if ($s['status'] === 'available'): ?>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this open slot?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                <?php endif; ?>
              </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>