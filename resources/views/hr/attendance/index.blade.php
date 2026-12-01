@extends('admin_panel.layout.app')

@section('content')
    @include('hr.partials.hr-styles')

    <style>
        .attendance-card {
            background: var(--hr-card);
            border: 1px solid var(--hr-border);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            transition: all 0.2s;
        }

        .attendance-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        }

        .attendance-card.present {
            border-left: 4px solid #22c55e;
        }

        .attendance-card.absent {
            border-left: 4px solid #ef4444;
        }

        .attendance-card.late {
            border-left: 4px solid #f59e0b;
        }

        .attendance-card.leave {
            border-left: 4px solid #3b82f6;
        }

        .time-input-group {
            background: #f8fafc;
            border: 1px solid var(--hr-border);
            border-radius: 10px;
            padding: 12px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .time-label {
            font-size: 0.75rem;
            color: var(--hr-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
            display: block;
        }

        .time-field {
            border: 1px solid var(--hr-border);
            border-radius: 6px;
            padding: 6px;
            width: 100%;
            font-size: 0.9rem;
        }

        .location-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.75rem;
            color: var(--hr-muted);
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 4px;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-select {
            width: 100%;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid var(--hr-border);
            background: white;
            font-weight: 500;
        }

        .shift-info {
            font-size: 0.8rem;
            color: var(--hr-muted);
            background: #f8fafc;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 4px;
        }

        .save-bar {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--hr-bg);
            padding: 12px 24px;
            border-radius: 50px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            z-index: 100;
            display: none;
            border: 1px solid var(--hr-border);
            align-items: center;
            gap: 16px;
        }

        .save-bar.visible {
            display: flex;
            animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideUp {
            from {
                transform: translate(-50%, 100%);
                opacity: 0;
            }

            to {
                transform: translate(-50%, 0);
                opacity: 1;
            }
        }

        .holiday-banner {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);
        }

        /* Punch Gap Timer Styles */
        .punch-timer {
            background: linear-gradient(135deg, #667eea15, #764ba215);
            border: 1px solid #667eea30;
            border-radius: 8px;
            padding: 8px 12px;
            text-align: center;
            margin-top: 8px;
        }

        .punch-timer.waiting {
            background: linear-gradient(135deg, #f59e0b15, #d9770615);
            border-color: #f59e0b50;
        }

        .punch-timer.ready {
            background: linear-gradient(135deg, #22c55e15, #16a34a15);
            border-color: #22c55e50;
        }

        .timer-label {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--hr-muted);
            margin-bottom: 2px;
        }

        .timer-countdown {
            font-size: 1.1rem;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            color: #667eea;
        }

        .timer-countdown.waiting {
            color: #f59e0b;
        }

        .timer-countdown.ready {
            color: #22c55e;
        }

        /* Status Dropdown Styling */
        .status-select {
            font-weight: 600 !important;
            padding: 4px 28px 4px 12px !important;
            border-radius: 20px !important;
            border: 1px solid transparent !important;
            cursor: pointer;
            transition: all 0.2s;
        }

        .status-select:focus {
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1) !important;
        }

        .status-select.status-present {
            background-color: #dcfce7;
            color: #166534;
            border-color: #bbf7d0 !important;
        }

        .status-select.status-absent {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fecaca !important;
        }

        .status-select.status-late {
            background-color: #fef3c7;
            color: #92400e;
            border-color: #fde68a !important;
        }

        .status-select.status-leave {
            background-color: #e0f2fe;
            color: #075985;
            border-color: #bae6fd !important;
        }
    </style>

    <div class="main-content">
        <div class="main-content-inner">
            <div class="container">
                <!-- Page Header -->
                <div class="page-header d-flex justify-content-between align-items-start">
                    <div>
                        <h1 class="page-title"><i class="fa fa-clock"></i> Daily Attendance</h1>
                        <p class="page-subtitle">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</p>
                    </div>
                    <div class="d-flex gap-1 flex-wrap align-items-center">
                        <a href="{{ route('hr.attendance.ledger') }}" class="btn btn-sm btn-dark fw-bold">
                            <i class="fa fa-book-open me-1"></i> Attendance Ledger
                        </a>
                        <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal"
                            data-bs-target="#attendanceGuideModal">
                            <i class="fa fa-question-circle text-primary me-1"></i> System Guide
                        </button>
                        @can('hr.attendance.create')
                            <button type="button" class="btn btn-sm btn-warning" id="markAbsentBtn">
                                <i class="fa fa-user-times me-1"></i> Mark Absent
                            </button>
                        @endcan
                        @can('hr.biometric.devices.edit')
                            <button type="button" class="btn btn-sm btn-info text-white" id="pullAttendanceBtn">
                                <i class="fa fa-sync me-1"></i> Pull Attendance
                            </button>
                        @endcan
                        @can('hr.attendance.create')
                            <a href="{{ route('hr.attendance.kiosk') }}" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-desktop me-1"></i> Kiosk Mode
                            </a>
                        @endcan
                    </div>
                </div>

                <!-- Guidance Modal -->
                <div class="modal fade" id="attendanceGuideModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header gradient text-white">
                                <h5 class="modal-title font-weight-bold"><i class="fa fa-info-circle me-2"></i> HR
                                    Attendance Guide</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold text-primary mb-3"><i class="fa fa-microchip me-2"></i>
                                            Attendance Sources</h6>
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><span class="badge bg-info me-2">Biometric Device</span>
                                                Pulled directly from fingerprint terminals.</li>
                                            <li class="mb-2"><span class="badge bg-warning text-dark me-2">Manual
                                                    (HR)</span> Entries created or modified by HR staff.</li>
                                            <li class="mb-2"><span class="badge bg-primary me-2">Kiosk / Web</span> Marked
                                                via Face recognition or User Panel.</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold text-primary mb-3"><i class="fa fa-calculator me-2"></i>
                                            Calculation Logic</h6>
                                        <ul class="list-unstyled small">
                                            <li class="mb-2"><strong>Late Arrival:</strong> Automatically flagged if
                                                check-in is after the shift start time + grace minutes.</li>
                                            <li class="mb-2"><strong>Early Leave:</strong> Flagged if check-out is before
                                                the scheduled shift end time.</li>
                                            <li class="mb-2"><strong>Total Hours:</strong> Calculated precisely based on
                                                actual check-in and check-out times.</li>
                                        </ul>
                                    </div>
                                    <div class="col-12 mt-4 pt-3 border-top">
                                        <h6 class="fw-bold text-success mb-2"><i class="fa fa-lightbulb me-2"></i> Pro-Tips
                                            for HR</h6>
                                        <div class="p-3 bg-light rounded-3 small">
                                            <ul class="mb-0">
                                                <li><strong>Manual Override:</strong> Changing a status or time will
                                                    highlight the card in blue. Only these "dirty" cards are updated when
                                                    you click "Save Now".</li>
                                                <li><strong>Bulk Absent:</strong> Use the "Mark Absent" button to identify
                                                    all active employees who haven't checked in by today's cutoff.</li>
                                                <li><strong>Punch Gap:</strong> If an employee punches out too soon after
                                                    punching in, the system ignores it to prevent duplicates (Configure this
                                                    in Biometric Settings).</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Holiday Alert -->
                @if ($isHoliday)
                    <div class="holiday-banner">
                        <i class="fa fa-calendar-star fa-lg"></i>
                        <div>
                            <div style="font-size: 0.9rem; opacity: 0.9;">Today is a Holiday</div>
                            <div style="font-size: 1.1rem; font-weight: 700;">{{ $holiday->name }}</div>
                        </div>
                    </div>
                @endif

                <!-- Stats Row -->
                <div class="stats-row">
                    <div class="stat-card success">
                        <div class="stat-icon"><i class="fa fa-check"></i></div>
                        <div class="stat-value">{{ $summary['present'] }}</div>
                        <div class="stat-label">Present</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-icon"><i class="fa fa-times"></i></div>
                        <div class="stat-value">{{ $summary['absent'] }}</div>
                        <div class="stat-label">Absent</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-icon"><i class="fa fa-exclamation-triangle"></i></div>
                        <div class="stat-value">{{ $summary['late'] }}</div>
                        <div class="stat-label">Late</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-icon"><i class="fa fa-umbrella-beach"></i></div>
                        <div class="stat-value">{{ $summary['leave'] }}</div>
                        <div class="stat-label">On Leave</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card border-0 shadow-sm rounded-3 mb-3 p-2 bg-white">
                    <form id="filterForm" method="GET" action="{{ route('hr.attendance.index') }}"
                        class="d-flex flex-wrap gap-2 align-items-end">
                        <div style="flex: 1; min-width: 150px;">
                            <label class="form-label text-muted small fw-bold mb-1" style="font-size: 0.7rem;">DATE</label>
                            <input type="date" name="date" class="form-control form-control-sm" value="{{ $selectedDate }}" onchange="this.form.submit()">
                        </div>
                        <div style="flex: 1; min-width: 160px;">
                            <label class="form-label text-muted small fw-bold mb-1" style="font-size: 0.7rem;">DEPARTMENT</label>
                            <select name="department_id" class="form-select form-select-sm">
                                <option value="">All Departments</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}"
                                        {{ $selectedDepartment == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div style="flex: 1; min-width: 160px;">
                            <label class="form-label text-muted small fw-bold mb-1" style="font-size: 0.7rem;">DESIGNATION</label>
                            <select name="designation_id" class="form-select form-select-sm">
                                <option value="">All Designations</option>
                                @foreach ($designations as $desig)
                                    <option value="{{ $desig->id }}"
                                        {{ $selectedDesignation == $desig->id ? 'selected' : '' }}>
                                        {{ $desig->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div style="flex: 1; min-width: 130px;">
                            <label class="form-label text-muted small fw-bold mb-1" style="font-size: 0.7rem;">STATUS</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">All Status</option>
                                <option value="present" {{ $selectedStatus == 'present' ? 'selected' : '' }}>Present
                                </option>
                                <option value="absent" {{ $selectedStatus == 'absent' ? 'selected' : '' }}>Absent</option>
                                <option value="late" {{ $selectedStatus == 'late' ? 'selected' : '' }}>Late</option>
                                <option value="leave" {{ $selectedStatus == 'leave' ? 'selected' : '' }}>Leave</option>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-filter me-1"></i> Apply</button>
                            <a href="{{ route('hr.attendance.index') }}" class="btn btn-sm btn-light border" title="Reset Filters"><i class="fa fa-sync"></i></a>
                        </div>
                    </form>
                </div>

                <!-- Attendance Grid -->
                <form id="attendanceForm" action="{{ route('hr.attendance.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="date" value="{{ $selectedDate }}">

                    <!-- Attendance List / Table View -->
                    <div class="table-responsive bg-white rounded-3 border shadow-sm mt-3 p-0" id="attendanceTableContainer">
                        <table class="table table-hover table-striped align-middle mb-0" style="font-size: 0.88rem;">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Employee</th>
                                    <th>Department & Shift Timing</th>
                                    <th style="width: 150px;">Status</th>
                                    <th style="width: 130px;">Check In</th>
                                    <th style="width: 130px;">Check Out</th>
                                    <th>Total Hours</th>
                                    <th>Late / Early</th>
                                    <th>Notes / Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($employees as $empIndex => $emp)
                                    @php
                                        $att = $emp->attendances->first();
                                        $appLeave = $emp->leaves->first();
                                        $isWeeklyOff = !$att && ($emp->is_weekly_off_today ?? false);
                                        $st = $att ? strtolower($att->status) : 'absent';
                                        if ($appLeave && !$att) $st = 'leave';
                                        if ($att && $att->status == 'present' && $att->is_late) $st = 'late';
                                        if (!$att && $isHoliday) $st = 'holiday';
                                        elseif (!$att && $isWeeklyOff && !$appLeave) $st = 'off_day';

                                        $disableTimeInputs = in_array($st, ['absent', 'leave', 'holiday', 'off_day']);
                                        $isMissingCheckIn = $att && $att->check_out_time && !$att->check_in_time;
                                        $isMissingCheckOut = $att && $att->check_in_time && !$att->check_out_time;

                                        $stClass = match ($st) {
                                            'present' => 'status-present',
                                            'absent' => 'status-absent',
                                            'late' => 'status-late',
                                            'leave' => 'status-leave',
                                            default => 'status-absent',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="fw-bold text-muted">{{ $empIndex + 1 }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="hr-avatar" style="width: 34px; height: 34px; font-size: 0.8rem; background: linear-gradient(135deg, #667eea, #764ba2);">
                                                    {{ strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark">{{ $emp->full_name }}</div>
                                                    <div class="small text-muted">{{ $emp->designation->name ?? 'N/A' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        @php
                                            $shiftStartFormatted = \Carbon\Carbon::parse($emp->getStartTime())->format('h:i A');
                                            $shiftEndFormatted = \Carbon\Carbon::parse($emp->getEndTime())->format('h:i A');
                                            $isCustomShift = !empty($emp->custom_start_time) && !empty($emp->custom_end_time);
                                        @endphp
                                        <td>
                                            <div class="small fw-semibold text-dark">{{ $emp->department->name ?? 'N/A' }}</div>
                                            <div class="small text-muted mt-1">
                                                <i class="fa fa-clock text-primary me-1"></i><strong>{{ $shiftStartFormatted }} - {{ $shiftEndFormatted }}</strong>
                                                @if ($isCustomShift)
                                                    <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">Custom</span>
                                                @elseif ($emp->shift)
                                                    <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.65rem;">{{ $emp->shift->name }}</span>
                                                @else
                                                    <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.65rem;">Default</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <input type="hidden" name="attendance[{{ $emp->id }}][is_dirty]"
                                                value="0" class="dirty-marker">
                                            <select name="attendance[{{ $emp->id }}][status]"
                                                class="form-select form-select-sm status-select {{ $stClass }}"
                                                onchange="showSaveBar(this)">
                                                @if(in_array($st, ['holiday', 'off_day']))
                                                    <option value="" selected disabled>{{ $st === 'holiday' ? 'Holiday' : 'Weekly Off' }}</option>
                                                @endif
                                                <option value="present" {{ $st == 'present' ? 'selected' : '' }}>Present</option>
                                                <option value="absent" {{ $st == 'absent' ? 'selected' : '' }}>Absent</option>
                                                <option value="late" {{ $st == 'late' ? 'selected' : '' }}>Late</option>
                                                <option value="leave" {{ $st == 'leave' ? 'selected' : '' }}>Leave</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="time" name="attendance[{{ $emp->id }}][clock_in]"
                                                class="form-control form-control-sm time-field" onchange="showSaveBar(this)"
                                                {{ $disableTimeInputs ? 'disabled' : '' }}
                                                style="{{ $disableTimeInputs ? 'opacity:0.5;background-color:#f1f5f9;' : '' }}"
                                                value="{{ $att && $att->check_in_time ? \Carbon\Carbon::parse($att->check_in_time)->format('H:i') : '' }}">
                                        </td>
                                        <td>
                                            <input type="time" name="attendance[{{ $emp->id }}][clock_out]"
                                                class="form-control form-control-sm time-field" onchange="showSaveBar(this)"
                                                {{ $disableTimeInputs ? 'disabled' : '' }}
                                                style="{{ $disableTimeInputs ? 'opacity:0.5;background-color:#f1f5f9;' : '' }}"
                                                value="{{ $att && $att->check_out_time ? \Carbon\Carbon::parse($att->check_out_time)->format('H:i') : '' }}">
                                        </td>
                                        <td class="fw-semibold">
                                            @php
                                                $sStartHis = \Carbon\Carbon::parse($emp->getStartTime())->format('H:i:s');
                                                $sEndHis = \Carbon\Carbon::parse($emp->getEndTime())->format('H:i:s');
                                                $sStartDt = \Carbon\Carbon::parse($selectedDate . ' ' . $sStartHis);
                                                $sEndDt = \Carbon\Carbon::parse($selectedDate . ' ' . $sEndHis);
                                                if ($sEndDt->lte($sStartDt)) {
                                                    $sEndDt->addDay();
                                                }
                                                $listOtMins = 0;
                                                if ($att && $att->check_out_time && $sEndHis) {
                                                    $cOutHis = \Carbon\Carbon::parse($att->check_out_time)->format('H:i:s');
                                                    $cOutDt = \Carbon\Carbon::parse($selectedDate . ' ' . $cOutHis);
                                                    if ($att->check_in_time) {
                                                        $cInHis = \Carbon\Carbon::parse($att->check_in_time)->format('H:i:s');
                                                        $cInDt = \Carbon\Carbon::parse($selectedDate . ' ' . $cInHis);
                                                        if ($cOutDt->lte($cInDt)) {
                                                            $cOutDt->addDay();
                                                        }
                                                    } elseif ($sEndDt->gt(\Carbon\Carbon::parse($selectedDate . ' 23:59:59')) && $cOutDt->lte($sStartDt)) {
                                                        $cOutDt->addDay();
                                                    }
                                                    if ($cOutDt->gt($sEndDt)) {
                                                        $listOtMins = $cOutDt->diffInMinutes($sEndDt);
                                                    }
                                                }
                                            @endphp
                                            {{ $att && $att->total_hours > 0 ? number_format($att->total_hours, 2) . ' hrs' : '-' }}
                                            @if ($listOtMins > 0)
                                                <span class="badge bg-success d-block mt-1" style="font-size: 0.72rem;">
                                                    <i class="fa fa-business-time me-1"></i>OT {{ format_minutes($listOtMins) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($isMissingCheckIn)
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fa fa-exclamation-triangle me-1"></i>Missing Check-In</span>
                                            @elseif($isMissingCheckOut)
                                                <span class="badge bg-secondary-subtle text-dark border"><i class="fa fa-hourglass-half me-1"></i>Missing Check-Out</span>
                                            @endif
                                            @if($att && $att->is_late)
                                                <span class="badge bg-warning text-dark mt-1"><i class="fa fa-exclamation-circle me-1"></i>Late {{ format_minutes($att->late_minutes) }}</span>
                                            @elseif($att && $att->is_early_leave)
                                                <span class="badge bg-info mt-1"><i class="fa fa-clock me-1"></i>Early Leave {{ format_minutes($att->early_leave_minutes) }}</span>
                                            @elseif(!$isMissingCheckIn && !$isMissingCheckOut)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted">
                                            @if($att)
                                                {{ $att->check_in_location ?? ($att->check_out_location ?? '-') }}
                                                @if($att->check_out_location && $att->check_in_location && $att->check_out_location !== $att->check_in_location)
                                                    <div class="text-muted" style="font-size:0.75rem;">Out: {{ $att->check_out_location }}</div>
                                                @endif
                                            @elseif($appLeave)
                                                Leave: {{ $appLeave->reason }}
                                            @elseif($st === 'holiday')
                                                <span class="badge bg-primary-subtle text-primary">Public Holiday</span>
                                            @elseif($st === 'off_day')
                                                <span class="badge bg-secondary-subtle text-dark">Weekly Off</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">No attendance records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-4">
                        {{ $employees->links() }}
                    </div>

                    <!-- Floating Save Bar -->
                    @can('hr.attendance.create')
                        <div class="save-bar" id="saveBar">
                            <span class="fw-bold text-dark">Unsaved changes for <span class="badge bg-primary ms-1">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span></span>
                            <button type="submit" class="btn btn-save shadow-sm">
                                <i class="fa fa-check me-2"></i> Save Now
                            </button>
                        </div>
                    @endcan
                </form>
            </div>
        </div>
    </div>

@endsection

@section('js')
    <script>
        function showSaveBar(element) {

            let bar = document.getElementById('saveBar');
            if (bar) bar.classList.add('visible');

            // Mark card/row as dirty and update UI
            if (element) {
                let card = element.closest('.attendance-card, tr');
                if (card) {
                    // Mark as dirty
                    let dirtyMarker = card.querySelector('.dirty-marker');
                    if (dirtyMarker) dirtyMarker.value = '1';

                    // Highlight the item being edited
                    if (card.classList.contains('attendance-card')) {
                        card.style.borderColor = 'var(--hr-primary)';
                        card.style.boxShadow = '0 0 0 2px var(--hr-primary)20';
                    }

                    let statusSelect = card.querySelector('.status-select');
                    let timeFields = card.querySelectorAll('.time-field');
                    let timeGroup = card.querySelector('.time-input-group');

                    // If user typed in time field directly and status was absent/leave, switch status to present
                    if (element.classList && element.classList.contains('time-field') && element.value) {
                        if (statusSelect && (statusSelect.value === 'absent' || statusSelect.value === 'leave')) {
                            statusSelect.value = 'present';
                        }
                    }

                    let status = statusSelect ? statusSelect.value : '';

                    // Update card/row appearance based on status
                    if (card.classList.contains('attendance-card')) {
                        card.classList.remove('present', 'absent', 'late', 'leave');
                        if (status) card.classList.add(status);
                    }

                    if (statusSelect) {
                        statusSelect.classList.remove('status-present', 'status-absent', 'status-late', 'status-leave');
                        if (status) statusSelect.classList.add('status-' + status);
                    }

                    if (!status || status === 'absent' || status === 'leave') {
                        timeFields.forEach(f => {
                            f.value = '';
                            f.disabled = true;
                            f.style.opacity = '0.5';
                            f.style.backgroundColor = '#f1f5f9';
                        });
                        if (timeGroup) timeGroup.style.opacity = '0.6';
                    } else {
                        timeFields.forEach(f => {
                            f.disabled = false;
                            f.style.opacity = '1';
                            f.style.backgroundColor = '';
                        });
                        if (timeGroup) timeGroup.style.opacity = '1';
                    }
                }
            }
        }

        // Live Countdown Timer
        function updateCountdowns() {
            document.querySelectorAll('.timer-countdown[data-remaining]').forEach(function(el) {
                let remaining = parseInt(el.dataset.remaining);
                if (remaining > 0) {
                    remaining--;
                    el.dataset.remaining = remaining;
                    let hours = Math.floor(remaining / 3600);
                    let minutes = Math.floor((remaining % 3600) / 60);
                    let seconds = remaining % 60;
                    el.textContent = String(hours).padStart(2, '0') + ':' +
                        String(minutes).padStart(2, '0') + ':' +
                        String(seconds).padStart(2, '0');
                    if (remaining <= 0) {
                        el.innerHTML = '<i class="fa fa-check-circle"></i> Ready';
                        el.classList.remove('waiting');
                        el.classList.add('ready');
                        let timerBox = el.closest('.punch-timer');
                        if (timerBox) {
                            timerBox.classList.remove('waiting');
                            timerBox.classList.add('ready');
                            timerBox.querySelector('.timer-label').innerHTML =
                                '<i class="fa fa-stopwatch me-1"></i> Check-out Ready';
                        }
                    }
                }
            });
        }
        setInterval(updateCountdowns, 1000);

        $(document).ready(function() {
            // Initialize state for absent/leave rows on load
            $('.attendance-card, tr').each(function() {
                let card = $(this);
                let statusSelect = card.find('.status-select');
                if (statusSelect.length && (!statusSelect.val() || statusSelect.val() === 'absent' || statusSelect.val() === 'leave')) {
                    card.find('.time-field').prop('disabled', true).css({
                        'opacity': '0.5',
                        'backgroundColor': '#f1f5f9'
                    });
                    card.find('.time-input-group').css('opacity', '0.6');
                }
            });

            // Form Submit Handler
            $('#attendanceForm').on('submit', function(e) {
                e.preventDefault();
                console.log('Form Submit Triggered');

                let form = $(this);

                // Enable dirty time fields temporarily so serialize captures them
                form.find('.dirty-marker[value="1"]').closest('.attendance-card, tr').find('.time-field').prop('disabled', false);

                let btn = form.find('.btn-save');
                let originalBtnContent = btn.html();

                // Debug Check
                // alert('Submitting Form... Check Console for Data');
                console.log('Serialized Data:', form.serialize());

                if (btn.length > 0) {
                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');
                }

                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        console.log('Success Response:', response);
                        Swal.fire({
                            title: 'Saved!',
                            text: response.success || 'Attendance updated.',
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            if (response.reload !== false) location.reload();
                        });
                    },
                    error: function(xhr) {
                        console.error('Error Response:', xhr);
                        let errorMessage = 'Failed to save.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                errorMessage = Object.values(xhr.responseJSON.errors).flat()
                                    .join('<br>');
                            } else if (xhr.responseJSON.error) {
                                errorMessage = xhr.responseJSON.error;
                            } else if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                        }
                        Swal.fire('Error', errorMessage, 'error');
                        if (btn.length > 0) {
                            btn.prop('disabled', false).html(originalBtnContent);
                        }
                    }
                });
            });

            // Pull Attendance Button
            $('#pullAttendanceBtn').click(function() {
                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Pulling...');

                // Show a loading toast so user knows it's working
                Swal.fire({
                    title: 'Pulling Attendance...',
                    html: 'Connecting to office biometric device...<br><small class="text-muted">Downloading punch records, please wait...</small>',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: "{{ route('hr.attendance.pull') }}",
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}" },
                    timeout: 120000, // 2 minutes
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pull Complete',
                            html: '<pre style="text-align:left;font-size:13px;white-space:pre-wrap;">' + res.message + '</pre>',
                            confirmButtonText: 'OK',
                        }).then(() => location.reload());
                    },
                    error: function(xhr) {
                        let errMsg = 'Failed to pull attendance.';
                        if (xhr.status === 0 || xhr.statusText === 'timeout') {
                            errMsg = 'Request timed out. The device may be slow or unreachable. Check device connection and try again.';
                        } else if (xhr.responseJSON) {
                            errMsg = xhr.responseJSON.error || xhr.responseJSON.message || errMsg;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Pull Failed',
                            html: '<pre style="text-align:left;font-size:13px;white-space:pre-wrap;">' + errMsg + '</pre>',
                            confirmButtonText: 'OK'
                        });
                        btn.prop('disabled', false).html('<i class="fa fa-sync me-1"></i> Pull Attendance');
                    }
                });
            });

            // Mark Absent Button
            $('#markAbsentBtn').click(function() {
                Swal.fire({
                    title: 'Mark Absent?',
                    text: "Mark all employees without attendance on {{ $selectedDate }} as 'Absent' (holidays & weekly offs skipped).",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Mark Absent'
                }).then((result) => {
                    if (result.isConfirmed) {
                        let btn = $('#markAbsentBtn');
                        btn.prop('disabled', true).html(
                            '<i class="fa fa-spinner fa-spin me-1"></i> Processing...');
                        $.post("{{ route('hr.attendance.mark-absent') }}", {
                                _token: "{{ csrf_token() }}",
                                date: "{{ $selectedDate }}"
                            })
                            .done(function(res) {
                                Swal.fire('Success', res.message, 'success').then(() => location
                                    .reload());
                            })
                            .fail(function(xhr) {
                                Swal.fire('Error', xhr.responseJSON?.error || 'Failed.',
                                    'error');
                                btn.prop('disabled', false).html(
                                    '<i class="fa fa-user-times me-1"></i> Mark Absent');
                            });
                    }
                });
            });

// Table view is the primary default view
        });
    </script>
@endsection
