@extends('layouts.app')

@section('css')
    <link rel="stylesheet" href="css/plugins/chosen/bootstrap-chosen.css">
    <style>
        /* Force textareas to fill the entire width of the table cell */
        #departmentKpiTable textarea.form-control {
            width: 100% !important;
            max-width: 100% !important;
            min-width: 100% !important;
            resize: vertical;
        }

        /* Make the table container scrollable */
        .table-scrollable-container {
            max-height: 600px; 
            overflow-y: auto;
            overflow-x: auto;
        }

        /* Make Status column fit just the badge size */
        #departmentKpiTable th.col-status,
        #departmentKpiTable td.col-status {
            width: 1% !important;
            white-space: nowrap !important;
            text-align: center;
        }

        /* Minimize and fit Action column tightly */
        #departmentKpiTable th.col-action,
        #departmentKpiTable td.col-action {
            width: 1% !important;
            white-space: nowrap !important;
            text-align: center !important;
            vertical-align: middle !important;
            padding-left: 6px !important;
            padding-right: 6px !important;
        }
    </style>
@endsection

@section('content')
<div class="wrapper wrapper-content">
  <form action="{{ route('kpi.addBulk', ['department' => $department, 'month' => $selectedMonth, 'year' =>$selectedYear]) }}" method="POST">
        @csrf
        <div class="row">
            <!-- KPI Table -->
            <div class="col-lg-12">
                <div class="ibox float-e-margins">
                    <!-- Action Buttons Header -->
                    <div class="ibox-title clearfix d-flex align-items-center gap-2">
                        @php

                        $isKpiSetupApprover =  \App\Admin\DepartmentApprovers::where('status', 'Active')
                                ->where('status_level', 2)
                                ->where('user_id', auth()->user()->id)
                                ->exists();
                        @endphp
                        @if($isKpiSetupApprover)
                            <button type="button" id="approveAllBtn" class="btn btn-sm btn-success">
                                <i class="fa fa-check"></i>
                                &nbsp;Approve All
                            </button>

                            <button type="button" id="disapproveAllBtn" class="btn btn-sm btn-danger">
                                <i class="fa fa-close"></i>
                                &nbsp;Disapprove All
                            </button>
                        @endif
                    </div>
                    <!-- End Action Buttons Header -->

                    <div class="ibox-content">
                        @include('components.error')

                        
                        <!-- Status Filter Dropdown Control (Active selected by default) -->
                        <div class="row m-b-sm">
                            <div class="col-sm-3">
                                <div class="form-group">
                                    <label class="control-label" for="statusFilter">Filter by Status:</label>
                                    <select id="statusFilter" class="form-control input-sm">
                                        <option value="For Approval">For Approval</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive table-scrollable-container">
                            <table
                                class="table table-striped table-bordered table-hover"
                                id="departmentKpiTable" style="width:100%;">

                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th class="col-action">Actions</th>
                                        <th>KPI</th>
                                        <th>Target</th>
                                        <th>Weight</th>
                                        <th>Attachment Needed</th>
                                        <th class="col-status">Status</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($department_kpis as$department_kpi)
                                        <tr>
                                            <!-- Number Loop -->
                                            <td>{{ $loop->iteration }}</td>
                                            
                                            <td class="col-action">
                                                @if($isKpiSetupApprover)
                                                    <button type="button"
                                                        class="btn btn-sm btn-success action-btn"
                                                        data-url="{{ url('approve_request/'.$department_kpi->id) }}"
                                                        title="Approve">
                                                        <i class="fa fa-check"></i>
                                                    </button>

                                                    <button type="button"
                                                        class="btn btn-sm btn-danger action-btn"
                                                        data-url="{{ url('disapprove_request/'.$department_kpi->id) }}"
                                                        title="Disapprove">
                                                        <i class="fa fa-close"></i>
                                                    </button>
                                                @endif

                                                <!-- Hidden input to track existing IDs for updating -->
                                                <input type="hidden" name="id[]" value="{{ $department_kpi->id }}">
                                            </td>
                                            <!-- DKPI -->
                                            <td>
                                                <textarea name="name[]" class="form-control" rows="3">{{ $department_kpi->name }}</textarea>
                                            </td>
                                            <!-- Target -->
                                            <td>
                                                <textarea name="target[]" class="form-control numerical" rows="3">{{ $department_kpi->target }}</textarea>
                                            </td>
                                            <!-- Weight -->
                                            <td>
                                                <textarea name="weight[]" class="form-control numerical" rows="3">{{ $department_kpi->weight }}</textarea>
                                            </td>
                                            <!-- Attachment needed -->
                                            <td>
                                                <textarea name="attachment_description[]" class="form-control" rows="3">{{ $department_kpi->attachment_description }}</textarea>
                                            </td>
                                            <!-- Status -->
                                            {{-- <td class="col-status">
                                                <div class="label label-{{ 
                                                    $department_kpi->status == 'Inactive'
                                                        ? 'danger'
                                                        : 'primary'
                                                }}">
                                                    {{ 
                                                        $department_kpi->status == 'Inactive'
                                                            ? 'Inactive'
                                                            : 'Active'
                                                    }}
                                                </div>
                                                <input type="hidden" name="status[]" value="{{ $department_kpi->status }}">
                                            </td> --}}
                                            <td class="col-status">
                                                @php
                                                    $statusClass = [
                                                        'Inactive' => 'danger',
                                                        'For Approval' => 'warning',
                                                        'Activation Approval' => 'warning',
                                                        'Deactivation Approval' => 'warning',
                                                        'Active' => 'primary',
                                                    ][$department_kpi->status] ?? 'default';
                                                @endphp

                                                <div class="label label-{{ $statusClass }}">
                                                    {{ $department_kpi->status }}
                                                </div>

                                                <input type="hidden" name="status[]" value="{{ $department_kpi->status }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End KPI Table -->
        </div>
    </form>
    @include('admin.duplicate')
</div>

@endsection

@push('scripts')
<script src="js/plugins/dataTables/datatables.min.js"></script>
<script>
    $(document).ready(function() {
        // Custom search filter
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'departmentKpiTable') {
                return true;
            }

            const selectedStatus = $('#statusFilter').val();
            if (!selectedStatus) {
                return true; // Show all if nothing is selected
            }

            const rowNode = settings.aoData[dataIndex].nTr;
            const statusCell = $(rowNode).find('td.col-status');
            const statusText = statusCell.find('.label').text().trim() || statusCell.find('input[name="status[]"]').val();

            if (selectedStatus === 'For Approval') {
                return [
                    'For Approval',
                    'Activation Approval',
                    'Deactivation Approval'
                ].includes(statusText);
            }
            return statusText === selectedStatus;
        });

        const table = $('#departmentKpiTable').DataTable({
            paging: false,
            info: true,
            ordering: false,
            responsive: false,
            stateSave: false,
            autoWidth: false,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: [],
            columnDefs: [
                { width: '30px', targets: 0 },  
                { className: 'col-action', targets: 1 },
                { className: 'col-status', targets: 6 } 
            ]
        });

        // Trigger row number re-indexing right away based on default Active filter
        updateRowNumbers();

        // Trigger table redraw when status filter dropdown changes
        $('#statusFilter').on('change', function() {
            table.draw();
            updateRowNumbers();
            table.columns.adjust();
        });

        //Re-index sequence numbers dynamically based on visible rows
        function updateRowNumbers() {
            $('#departmentKpiTable tbody tr:visible').each(function(index) {
                $(this).find('td:first').text(index + 1);
            });
        }

        // Column re-adjustment after initial load
        setTimeout(function() {
            table.columns.adjust();
        }, 200);

        // Recalculate columns when sidebar toggle button is clicked
        $('.navbar-minimalize').on('click', function() {
            setTimeout(function() {
                table.columns.adjust();
            }, 300);
        });

        function observeTextarea(textarea) {
            let isResizing = false;
            const observer = new ResizeObserver(entries => {
                if (isResizing) return;
                for (let entry of entries) {
                    const newHeight = entry.target.style.height;
                    if (newHeight) {
                        isResizing = true;
                        const row = entry.target.closest('tr');
                        if (row) {
                            const rowTextareas = row.querySelectorAll('textarea.form-control');
                            rowTextareas.forEach(t => {
                                if (t !== entry.target) {
                                    t.style.height = newHeight;
                                }
                            });
                        }
                        setTimeout(() => { isResizing = false; }, 50);
                    }
                }
            });
            observer.observe(textarea);
        }

        const textareas = document.querySelectorAll('#departmentKpiTable textarea.form-control');
        textareas.forEach(textarea => observeTextarea(textarea));

        $(document).on('click', '.action-btn', function() {
            const actionUrl = $(this).data('url');
            if (typeof show === 'function') {
                show();
            }

            const form = $('<form>', {
                'action': actionUrl,
                'method': 'POST'
            });

            form.append($('<input>', {
                'type': 'hidden',
                'name': '_token',
                'value': '{{ csrf_token() }}'
            }));

            $('body').append(form);
            form.submit();
        });

        // Toggle all checkboxes in the duplicate modal
        $(document).on('change', '#selectAllDuplicate', function() {
            $('#duplicateModal tbody input[type="checkbox"]').prop('checked', this.checked);
        });
        
        // Numerical input restriction
        $(document).on('keypress', 'textarea.numerical', function (e) {
            // Allow numbers
            if (e.which >= 48 && e.which <= 57) {
                return true;
            }
            // Allow decimal point
            if (e.which === 46) {
                return true;
            }
            // Allow Enter
            if (e.which === 13) {
                return true;
            }
            e.preventDefault();
        });

        // Prevent invalid characters when pasting
        $(document).on('input', 'textarea.numerical', function () {
            let value = $(this).val();
            // Keep only numbers and decimal point
            value = value.replace(/[^0-9.]/g, '');

            // Allow only one decimal point
            const parts = value.split('.');
            if (parts.length > 2) {
                value = parts[0] + '.' + parts.slice(1).join('');
            }
            $(this).val(value);
        });

        function processBulkApproval(action) {

            let ids = [];

            table.rows({ search: 'applied' }).nodes().to$().each(function () {

                let row = $(this);
                let id = row.find('input[name="id[]"]').val();
                let status = row.find('.col-status .label').text().trim();

                if (
                    id &&
                    ['For Approval', 'Activation Approval', 'Deactivation Approval'].includes(status)
                ) {
                    ids.push(id);
                }
            });

            if (ids.length === 0) {
                alert('No pending KPI requests found.');
                return;
            }

            let isApprove = action === 'approve';

            let message = isApprove
                ? 'Are you sure you want to approve all selected KPI requests?'
                : 'Are you sure you want to disapprove all selected KPI requests?';

            if (!confirm(message)) {
                return;
            }

            let url = isApprove
                ? "{{ url('approve_all_request') }}"
                : "{{ url('disapprove_all_request') }}";

            let form = $('<form>', {
                method: 'POST',
                action: url
            });

            form.append($('<input>', {
                type: 'hidden',
                name: '_token',
                value: "{{ csrf_token() }}"
            }));

            ids.forEach(function(id) {
                form.append($('<input>', {
                    type: 'hidden',
                    name: 'ids[]',
                    value: id
                }));
            });

            $('body').append(form);
            form.submit();
        }

        $('#approveAllBtn').on('click', function() {
            processBulkApproval('approve');
        });

        $('#disapproveAllBtn').on('click', function() {
            processBulkApproval('disapprove');
        });
    });
</script>
@endpush