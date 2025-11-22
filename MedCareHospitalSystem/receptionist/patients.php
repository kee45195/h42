<?php
require_once '../config/config.php';

if (!isset($_SESSION['receptionist_id']) || ($_SESSION['user_type'] ?? '') !== 'receptionist') {
    $redirectParam = urlencode($_SERVER['REQUEST_URI'] ?? 'patients.php');
    header('Location: login.php?redirect=' . $redirectParam);
    exit();
}

$receptionist_name = $_SESSION['receptionist_name'] ?? 'Receptionist';
$errors = [];
$patients = [];
$appointments_by_patient = [];
$has_registered_by_column = false;
$registration_success = '';
$credential_hint = '';

$form_values = [
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="summary-card text-center">
        <div class="summary-icon"><i class="fas fa-users"></i></div>
        <div class="summary-value"><?php echo number_format($total_patients); ?></div>
        <p class="summary-label">Total Registered Patients</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="summary-card text-center">
        <div class="summary-icon" style="color:var(--secondary);"><i class="fas fa-calendar-alt"></i></div>
        <div class="summary-value"><?php echo number_format($total_appointments); ?></div>
        <p class="summary-label">Total Appointments</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="summary-card text-center">
        <div class="summary-icon" style="color:var(--accent);"><i class="fas fa-bell"></i></div>
        <div class="summary-value"><?php echo number_format($total_upcoming); ?></div>
        <p class="summary-label">Upcoming Visits</p>
      </div>
    </div>
  </div>

  <?php if (empty($patients)): ?>
    <div class="empty-state">
      <i class="fas fa-clipboard-list fa-2x mb-3"></i>
      <h5 class="fw-bold">No patients registered yet</h5>
      <p class="mb-0">New patient registrations will appear here once patients sign up.</p>
    </div>
  <?php else: ?>
    <div class="patient-accordion accordion" id="patientsAccordion">
      <?php foreach ($patients as $idx => $patient): ?>
        <?php
          $patient_id = (int) $patient['id'];
          $patient_appointments = $appointments_by_patient[$patient_id] ?? [];
          $has_allergy = !empty($patient['allergy']);
          $age = !empty($patient['date_of_birth']) ? calculateAge($patient['date_of_birth']) : null;
        ?>
        <div class="accordion-item">
          <h2 class="accordion-header" id="heading-<?php echo $patient_id; ?>">
            <button class="accordion-button <?php echo $idx === 0 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $patient_id; ?>" aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>" aria-controls="collapse-<?php echo $patient_id; ?>">
              <div class="w-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                  <span class="h5 mb-0"><?php echo htmlspecialchars($patient['name']); ?></span>
                          <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($patient['email']); ?>
                  <span class="mx-2">•</span>
                  <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($patient['phone']); ?>
                  <span class="mx-2">•</span>
                  Registered <?php echo !empty($patient['created_at']) ? formatDateTime($patient['created_at'], 'M d, Y') : 'N/A'; ?>
                  <span class="mx-2">•</span>
                  <i class="fas fa-id-badge me-1"></i>
                  <?php if (!empty($patient['registered_by_name'])): ?>
                    Registered by <?php echo htmlspecialchars($patient['registered_by_name']); ?>
                  <?php elseif (!empty($patient['registered_by_receptionist_id'])): ?>
                    Registered by receptionist #<?php echo (int) $patient['registered_by_receptionist_id']; ?>
                  <?php else: ?>
                    Self-registration
                  <?php endif; ?>
                </div>
              </div>
           
          </h2>
          <div id="collapse-<?php echo $patient_id; ?>" class="accordion-collapse collapse <?php echo $idx === 0 ? 'show' : ''; ?>" aria-labelledby="heading-<?php echo $patient_id; ?>" data-bs-parent="#patientsAccordion">
            <div class="accordion-body bg-white">
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <div class="detail-card h-100">
                    <h6><i class="fas fa-id-card me-2"></i>Personal Information</h6>
                    <ul class="detail-list">
                      <li><span class="label">Gender</span><span><?php echo htmlspecialchars($patient['gender']); ?></span></li>
                      <li><span class="label">Date of Birth</span><span><?php echo !empty($patient['date_of_birth']) ? formatDate($patient['date_of_birth']) : 'Not provided'; ?></span></li>
                      <li><span class="label">Age</span><span><?php echo $age !== null ? $age . ' years' : '—'; ?></span></li>
                      
                    </ul>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="detail-card h-100">
                    <h6><i class="fas fa-location-dot me-2"></i>Contact & Health</h6>
                    <ul class="detail-list">
                      <li><span class="label">Phone</span><span><?php echo htmlspecialchars($patient['phone']); ?></span></li>
                      <li><span class="label">Email</span><span><?php echo htmlspecialchars($patient['email']); ?></span></li>
                      <li><span class="label">Address</span><span class="value"><?php echo htmlspecialchars($patient['address']); ?></span></li>
                      <li><span class="label">Allergy</span><span class="value"><?php echo $has_allergy ? htmlspecialchars($patient['allergy']) : 'None reported'; ?></span></li>
                    </ul>
                  </div>
                </div>
              </div>

              <h5 class="section-title"><i class="fas fa-calendar-check me-2"></i>Appointment History</h5>
              <?php if (empty($patient_appointments)): ?>
                <div class="alert alert-light border"><i class="fas fa-info-circle me-2"></i>No appointments found for this patient.</div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table align-middle">
                    <thead>
                      <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Time</th>
                        <th scope="col">Doctor</th>
                        <th scope="col">Status</th>
                        <th scope="col">Notes</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($patient_appointments as $appointment): ?>
                        <tr>
                          <td><?php echo !empty($appointment['appointment_date']) ? formatDate($appointment['appointment_date']) : '—'; ?></td>
                          <td><?php echo !empty($appointment['appointment_time']) ? formatTime($appointment['appointment_time']) : '—'; ?></td>
                          <td>
                            <?php echo htmlspecialchars($appointment['doctor_name'] ?? 'Unknown Doctor'); ?>
                            <?php if (!empty($appointment['specialization'])): ?>
                              <span class="badge rounded-pill text-bg-light ms-2"><?php echo htmlspecialchars($appointment['specialization']); ?></span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <span class="<?php echo getStatusClass($appointment['status'] ?? ''); ?>">
                              <i class="fas fa-circle"></i><?php echo htmlspecialchars($appointment['status']); ?>
                            </span>
                          </td>
                          <td class="text-muted" style="max-width:220px;">
                            <?php echo !empty($appointment['notes']) ? nl2br(htmlspecialchars($appointment['notes'])) : '<span class="text-muted">—</span>'; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const specSelect = document.getElementById('specialization_id');
    const doctorSelect = document.getElementById('doctor_id');
    const dateInput = document.getElementById('appointment_date');
    const timeInput = document.getElementById('appointment_time');
    const timeSlotsContainer = document.getElementById('timeSlots');
    const workingDaysHint = document.getElementById('working_days_hint');
    const appointmentFields = document.querySelectorAll('.appointment-fields');

    let allTimeSlots = {};
    let workingDays = [];
    let slotStates = {};

    // Pre-fill values if PHP set them (e.g. after error)
    const initialSpec = "<?php echo $form_values['specialization_id']; ?>";
    const initialDoctor = "<?php echo $form_values['doctor_id']; ?>";
    const initialDate = "<?php echo $form_values['appointment_date']; ?>";
    const initialTime = "<?php echo $form_values['appointment_time']; ?>";

    function toggleAppointmentFields(show) {
        appointmentFields.forEach(el => el.style.display = show ? 'block' : 'none');
        if (!show) {
            dateInput.value = '';
            timeInput.value = '';
            document.getElementById('reason').value = '';
        }
    }

    function loadDoctors(specId, selectedDocId = '') {
        doctorSelect.innerHTML = '<option value="">Loading...</option>';
        doctorSelect.disabled = true;
        
        fetch(`get_doctors.php?specialization_id=${specId}`)
            .then(response => response.json())
            .then(data => {
                doctorSelect.innerHTML = '<option value="">Select Doctor</option>';
                data.forEach(doc => {
                    const selected = doc.id == selectedDocId ? 'selected' : '';
                    doctorSelect.innerHTML += `<option value="${doc.id}" ${selected}>${doc.name}</option>`;
                });
                doctorSelect.disabled = false;
                if (selectedDocId) {
                    doctorSelect.dispatchEvent(new Event('change'));
                }
            })
            .catch(() => {
                doctorSelect.innerHTML = '<option value="">Error loading doctors</option>';
            });
    }

    function loadAvailability(doctorId) {
        if (!doctorId) {
            toggleAppointmentFields(false);
            return;
        }
        
        fetch(`get_doctor_availability.php?doctor_id=${doctorId}`)
            .then(response => response.json())
            .then(data => {
                allTimeSlots = data.all_slots || {};
                workingDays = data.working_days || [];
                slotStates = data.slot_states || {};
                
                workingDaysHint.textContent = 'Available days: ' + (workingDays.length ? workingDays.join(', ') : 'None');
                toggleAppointmentFields(true);
                
                if (dateInput.value) {
                    renderSlots(dateInput.value);
                }
            });
    }

    function toAmPm(hm) {
        const [H, m] = hm.split(':').map(Number);
        let h = H % 12; if (h === 0) h = 12;
        const ampm = H < 12 ? 'AM' : 'PM';
        return `${h}:${String(m).padStart(2,'0')} ${ampm}`;
    }

    function toWeekday(dateStr) {
        const d = new Date(dateStr + 'T00:00:00');
        return d.toLocaleDateString('en-US', { weekday: 'long' });
    }

    function hmFromDate(d) {
        return `${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
    }

    function renderSlots(selectedDate) {
        const selectedDay = toWeekday(selectedDate);
        const todaysHmPlusHour = hmFromDate(new Date(Date.now() + 60 * 60 * 1000));
        const todayStr = new Date().toISOString().slice(0,10);

        if (!workingDays.includes(selectedDay)) {
            timeSlotsContainer.innerHTML = `<p class="text-danger text-center mb-0 small">Doctor not available on ${selectedDay}s</p>`;
            timeInput.value = '';
            return;
        }

        const dayTimeSlots = (allTimeSlots[selectedDay] || []).filter(hm => {
            if (selectedDate === todayStr) {
                return hm >= todaysHmPlusHour;
            }
            return true;
        });

        if (dayTimeSlots.length === 0) {
            timeSlotsContainer.innerHTML = '<p class="text-muted text-center mb-0 small">No slots available.</p>';
            timeInput.value = '';
            return;
        }

        let slotsHtml = '';
        const statesForDate = slotStates[selectedDate] || {};
        
        dayTimeSlots.forEach(hm => {
            const stateInfo = statesForDate[hm];
            if (stateInfo) {
                const reasonText = stateInfo.label || (stateInfo.state === 'closed' ? 'Closed' : 'Booked');
                slotsHtml += `<span class="time-slot disabled-slot" title="${reasonText}">${toAmPm(hm)}<small>${reasonText}</small></span>`;
            } else {
                const isSelected = timeInput.value === hm ? 'selected' : '';
                slotsHtml += `<span class="time-slot ${isSelected}" data-time="${hm}">${toAmPm(hm)}</span>`;
            }
        });
        
        timeSlotsContainer.innerHTML = slotsHtml;

        document.querySelectorAll('.time-slot:not(.disabled-slot)').forEach(slot => {
            slot.addEventListener('click', function() {
                document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
                this.classList.add('selected');
                timeInput.value = this.dataset.time;
            });
        });
    }

    specSelect.addEventListener('change', function() {
        loadDoctors(this.value);
        toggleAppointmentFields(false);
    });

    doctorSelect.addEventListener('change', function() {
        loadAvailability(this.value);
    });

    dateInput.addEventListener('change', function() {
        renderSlots(this.value);
    });

    // Initial Load logic
    if (initialSpec) {
        loadDoctors(initialSpec, initialDoctor);
    } else {
        // Just to enable the dropdown if no spec selected but we want to show all doctors? 
        // The PHP logic for get_doctors handles spec_id=0 by returning all.
        // But let's wait for user interaction or just load all initially if desired.
        // For now, we wait for interaction.
        loadDoctors(0); // Load all doctors initially
    }
    
    if (initialDoctor) {
        // Availability will be loaded by the loadDoctors callback if initialDoctor is set
        // But we need to make sure it happens after the options are populated.
        // The loadDoctors function handles this via the selectedDocId param.
    }
});
</script>
</body>
</html>