<?php
require_once __DIR__ . '/includes/guard.php';
$pageTitle = 'Student Bookings';
$fid = (int)$facultyUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $slotId    = (int)($_POST['slot_id'] ?? 0);
    $status    = $_POST['status'] ?? '';
    $remarks   = trim($_POST['faculty_remarks'] ?? '');

    $pdo->beginTransaction();

    if ($status === 'save_remarks') {
        $upd = $pdo->prepare('UPDATE bookings SET faculty_remarks = ? WHERE id = ?');
        $upd->execute([$remarks !== '' ? $remarks : null, $bookingId]);
    } elseif ($status === 'rescheduled') {
        $newDate  = $_POST['new_date'] ?? '';
        $newStart = $_POST['new_start_time'] ?? '';
        $newEnd   = $_POST['new_end_time'] ?? '';

        if ($newDate !== '' && $newStart !== '' && $newEnd !== '') {
            $updSlot = $pdo->prepare('UPDATE slots SET slot_date = ?, start_time = ?, end_time = ?, status = "booked" WHERE id = ? AND faculty_id = ?');
            $updSlot->execute([$newDate, $newStart, $newEnd, $slotId, $fid]);

            $autoRemark = $remarks !== '' ? $remarks : "Rescheduled to {$newDate} ({$newStart} - {$newEnd})";
            $updBook = $pdo->prepare('UPDATE bookings SET status = "rescheduled", faculty_remarks = ? WHERE id = ?');
            $updBook->execute([$autoRemark, $bookingId]);
        }
    } elseif (in_array($status, ['approved', 'completed', 'declined'], true)) {
        $upd = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        $upd->execute([$status, $bookingId]);

        if ($status === 'declined') {
            $pdo->prepare('UPDATE slots SET status = "available" WHERE id = ? AND faculty_id = ?')->execute([$slotId, $fid]);
        }
    }

    $pdo->commit();
    header("Location: bookings.php?msg=" . urlencode($status));
    exit;
}

$msgMap = [
    'save_remarks' => 'Faculty remarks saved.',
    'approved'     => 'Booking marked as Approved.',
    'rescheduled'  => 'Consultation rescheduled.',
    'completed'    => 'Consultation marked as Completed.',
    'declined'     => 'Booking declined and slot reopened.',
];
$msg = $msgMap[$_GET['msg'] ?? ''] ?? '';

$stmt = $pdo->prepare(
    'SELECT b.*, s.slot_date, s.start_time, s.end_time, s.location,
            u.full_name AS student_name, u.student_id, u.email
     FROM bookings b
     JOIN slots s ON b.slot_id = s.id
     JOIN users u ON b.student_id = u.id
     WHERE s.faculty_id = ?
     ORDER BY s.slot_date DESC, s.start_time ASC'
);
$stmt->execute([$fid]);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .action-dropdown {
    position: relative;
    display: inline-block;
  }
  .dots-btn {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: #ffffff;
    color: var(--text);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
  }
  .dots-btn:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
  }
  .dots-menu {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 6px);
    min-width: 165px;
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
    padding: 0.35rem;
    z-index: 500;
  }
  .dots-menu.open {
    display: block;
  }
  .dots-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.52rem 0.7rem;
    border: none;
    background: transparent;
    border-radius: 7px;
    font-size: 0.84rem;
    font-weight: 600;
    text-align: left;
    cursor: pointer;
    transition: background 0.12s;
  }
  .dots-item:hover {
    background: #f8fafc;
  }
  .dots-approve  { color: #059669; }
  .dots-resched  { color: #d97706; }
  .dots-complete { color: #2563eb; }
  .dots-decline  { color: #dc2626; }
  .dots-divider  {
    height: 1px;
    background: var(--border);
    margin: 0.25rem 0;
  }
  .remarks-inline-form {
    display: flex;
    align-items: center;
    gap: 6px;
  }
</style>

<div class="page-header">
  <h1>Student Consultation Requests</h1>
  <p>Review student topics, leave remarks, or manage booking status via the action menu.</p>
</div>

<?php if ($msg): ?>
  <div class="alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card" style="overflow: visible;">
  <div class="table-responsive" style="overflow: visible;">
    <table>
      <thead>
        <tr>
          <th style="width:17%;">Schedule &amp; Venue</th>
          <th style="width:18%;">Student</th>
          <th style="width:24%;">Consultation Purpose</th>
          <th style="width:11%;">Status</th>
          <th style="width:23%;">Remarks</th>
          <th style="width:7%; text-align:center;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$bookings): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.5rem;">No student bookings found.</td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td>
              <div style="font-weight:700; color:var(--text);"><?= htmlspecialchars($b['slot_date']) ?></div>
              <div style="font-size:0.82rem; color:var(--muted); margin:2px 0;">
                <?= substr($b['start_time'], 0, 5) ?> – <?= substr($b['end_time'], 0, 5) ?>
              </div>
              <span style="display:inline-block; font-size:0.74rem; background:#eff6ff; color:#1e40af; padding:2px 7px; border-radius:5px; font-weight:600;">
                <?= htmlspecialchars($b['location']) ?>
              </span>
            </td>

            <td>
              <div style="font-weight:700; color:var(--text);"><?= htmlspecialchars($b['student_name']) ?></div>
              <div style="font-size:0.8rem; color:var(--muted);"><?= htmlspecialchars($b['student_id'] ?? '') ?></div>
            </td>

            <td>
              <div style="background:#f8fafc; border:1px solid var(--border); border-radius:8px; padding:0.55rem 0.7rem; font-size:0.85rem; word-break:break-word;">
                <?= nl2br(htmlspecialchars($b['purpose'])) ?>
              </div>
            </td>

            <td>
              <span class="badge badge-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span>
            </td>

            <td>
              <form method="POST" class="remarks-inline-form">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <input type="hidden" name="slot_id" value="<?= $b['slot_id'] ?>">
                <input type="hidden" name="status" value="save_remarks">
                <input
                  type="text"
                  name="faculty_remarks"
                  placeholder="Write remarks..."
                  value="<?= htmlspecialchars($b['faculty_remarks'] ?? '') ?>"
                  style="font-size:0.83rem; padding:0.42rem 0.6rem;"
                >
                <button type="submit" class="btn btn-primary btn-sm" title="Save Remarks">Save</button>
              </form>
            </td>

            <td style="text-align:center;">
              <div class="action-dropdown">
                <button type="button" class="dots-btn" onclick="toggleActionMenu(event, <?= (int)$b['id'] ?>)" aria-label="Booking Actions">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <circle cx="12" cy="5" r="2"/>
                    <circle cx="12" cy="12" r="2"/>
                    <circle cx="12" cy="19" r="2"/>
                  </svg>
                </button>

                <div id="dotsMenu-<?= (int)$b['id'] ?>" class="dots-menu">
                  <form method="POST" style="margin:0;">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <input type="hidden" name="slot_id" value="<?= $b['slot_id'] ?>">

                    <button type="submit" name="status" value="approved" class="dots-item dots-approve">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                      Approve
                    </button>

                    <button
                      type="button"
                      class="dots-item dots-resched"
                      onclick="openRescheduleModal(
                        <?= (int)$b['id'] ?>,
                        <?= (int)$b['slot_id'] ?>,
                        '<?= htmlspecialchars($b['student_name'], ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($b['slot_date'], ENT_QUOTES) ?>',
                        '<?= substr($b['start_time'], 0, 5) ?>',
                        '<?= substr($b['end_time'], 0, 5) ?>',
                        '<?= htmlspecialchars($b['faculty_remarks'] ?? '', ENT_QUOTES) ?>'
                      )"
                    >
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                      Reschedule
                    </button>

                    <button type="submit" name="status" value="completed" class="dots-item dots-complete">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                      Completed
                    </button>

                    <div class="dots-divider"></div>

                    <button type="submit" name="status" value="declined" class="dots-item dots-decline" onclick="return confirm('Decline this booking and reopen the slot?');">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                      Declined
                    </button>
                  </form>
                </div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Reschedule Calendar Modal -->
<div id="rescheduleModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:2000; align-items:center; justify-content:center; padding:1rem;">
  <div class="card" style="width:100%; max-width:420px; margin:0; padding:1.5rem;">
    <h2 style="margin-bottom:0.25rem;">Reschedule Consultation</h2>
    <p id="reschedStudentLabel" style="font-size:0.85rem; color:var(--muted); margin-bottom:1rem;"></p>

    <form method="POST">
      <input type="hidden" name="status" value="rescheduled">
      <input type="hidden" name="booking_id" id="reschedBookingId">
      <input type="hidden" name="slot_id" id="reschedSlotId">

      <div class="form-group" style="margin-bottom:0.85rem;">
        <label>Select New Date (Calendar)</label>
        <input type="date" name="new_date" id="reschedDate" required>
      </div>

      <div class="form-row" style="margin-bottom:0.85rem;">
        <div class="form-group">
          <label>New Start Time</label>
          <input type="time" name="new_start_time" id="reschedStart" required>
        </div>
        <div class="form-group">
          <label>New End Time</label>
          <input type="time" name="new_end_time" id="reschedEnd" required>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:1.1rem;">
        <label>Reschedule Note / Remarks</label>
        <input type="text" name="faculty_remarks" id="reschedRemarks" placeholder="Reason for rescheduling...">
      </div>

      <div style="display:flex; gap:0.5rem; justify-content:flex-end;">
        <button type="button" class="btn" style="background:#e2e8f0; color:#0f172a;" onclick="closeRescheduleModal()">Cancel</button>
        <button type="submit" class="btn btn-warning">Confirm Reschedule</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleActionMenu(event, id) {
  event.stopPropagation();
  const target = document.getElementById('dotsMenu-' + id);
  const isOpen = target.classList.contains('open');
  document.querySelectorAll('.dots-menu').forEach(m => m.classList.remove('open'));
  if (!isOpen) target.classList.add('open');
}

document.addEventListener('click', () => {
  document.querySelectorAll('.dots-menu').forEach(m => m.classList.remove('open'));
});

function openRescheduleModal(bookingId, slotId, studentName, currentDate, startTime, endTime, remarks) {
  document.querySelectorAll('.dots-menu').forEach(m => m.classList.remove('open'));
  document.getElementById('reschedBookingId').value = bookingId;
  document.getElementById('reschedSlotId').value = slotId;
  document.getElementById('reschedStudentLabel').textContent = 'Student: ' + studentName;
  document.getElementById('reschedDate').value = currentDate;
  document.getElementById('reschedStart').value = startTime;
  document.getElementById('reschedEnd').value = endTime;
  document.getElementById('reschedRemarks').value = remarks;
  document.getElementById('rescheduleModal').style.display = 'flex';
}

function closeRescheduleModal() {
  document.getElementById('rescheduleModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>