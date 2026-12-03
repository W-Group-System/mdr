@extends('layouts.app')
@section('content')

@section('css')
<link href="css/plugins/jasny/jasny-bootstrap.min.css" rel="stylesheet">
<link href="css/plugins/dropzone/basic.css" rel="stylesheet">
<link href="css/plugins/dropzone/dropzone.css" rel="stylesheet">
<link href="css/plugins/datapicker/datepicker3.css" rel="stylesheet">

<!-- Sweet Alert -->
<link href="css/plugins/sweetalert/sweetalert.css" rel="stylesheet">

<style>
    .period {
        margin-left: 5px;
    }
</style>
@endsection

<div class="wrapper wrapper-content">
    <div class="row">
        <div class="col-md-12">
            <div class="row">
                <div class="col-xs-2">
                    @if($previousMdr)
                        <a class="btn btn-default btn-sm" href="{{ url($editRoute) }}?{{ http_build_query([
                            'department_id' => $previousMdr->department_id,
                            'yearAndMonth' => $previousMdr->year.'-'.str_pad($previousMdr->month, 2, '0', STR_PAD_LEFT),
                            'mdr_id' => $previousMdr->id,
                        ]) }}" aria-label="Previous month with MDR">
                            <i class="fa fa-chevron-left"></i>
                        </a>
                    @else
                        <button class="btn btn-default btn-sm" type="button" disabled aria-label="No previous MDR">
                            <i class="fa fa-chevron-left"></i>
                        </button>
                    @endif
                </div>
                <div class="col-xs-8">
                    <h5 class="text-center" style="font-size: 16px;">{{ date('F Y', strtotime($yearAndMonth)) }}</h5>
                </div>
                <div class="col-xs-2 text-right">
                    @if($nextMdr)
                        <a class="btn btn-default btn-sm" href="{{ url($editRoute) }}?{{ http_build_query([
                            'department_id' => $nextMdr->department_id,
                            'yearAndMonth' => $nextMdr->year.'-'.str_pad($nextMdr->month, 2, '0', STR_PAD_LEFT),
                            'mdr_id' => $nextMdr->id,
                        ]) }}" aria-label="Next month with MDR">
                            <i class="fa fa-chevron-right"></i>
                        </a>
                    @else
                        <button class="btn btn-default btn-sm" type="button" disabled aria-label="No next MDR">
                            <i class="fa fa-chevron-right"></i>
                        </button>
                    @endif
                </div>
            </div>
        </div>
        @include('components.error')

        @if(!$mdr)
            <div class="col-md-12">
                <div class="alert alert-info">
                    No MDR report is available for {{ date('F Y', strtotime($yearAndMonth)) }}.
                </div>
            </div>
        @else
        <!-- Department Goals -->
        <div class="col-md-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                     <h5>Department Goals</h5>
                    <div class="ibox-tools">
                        @if($mdr->status == "Returned" || ($mdr->status == "Reviewer Returned"))
                            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#editKpi"
                                style="margin-top: 3px;">
                                <i class="fa fa-pencil"></i>
                                View KPI
                            </button>
                        @endif
                        @if($mdr->status == "Draft")
                            @if(count($departmentalGoals->where('year', date('Y', strtotime($yearAndMonth)))->where('month', date('m', strtotime($yearAndMonth)))) > 0)
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#editKpi"
                                    style="margin-top: 3px;">
                                    <i class="fa fa-pencil"></i>
                                    View KPI
                                </button>
                            @else
                                <button class="btn btn-sm btn-primary" type="button" data-toggle="modal" data-target="#newKpi" @if($departmentalGoals->isNotEmpty()) disabled @endif>
                                    <i class="fa fa-plus"></i>
                                    View KPI
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="departmentalGoals">
                            <thead>
                                <tr>
                                    {{-- <th>Actions</th> --}}
                                    <th>Key Performance Indicator</th>
                                    <th>Target</th>
                                    <th>Actual</th>
                                    <th>Weight</th>
                                    <th>Score</th>
                                    <th>Remarks</th>
                                    <th>Attachments</th>
                                    <th>PMO Attachments</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($departmentalGoals as $dptGoals)
                                <tr>
                                    <td>{!! nl2br($dptGoals->departmentKpi->name) !!}
                                        <p class="m-t-md"><a href="javascript:void(0)" data-toggle="modal"
                                                data-target="#comments{{ $dptGoals->id }}"><i
                                                    class="fa fa-comments"></i> {{ count($dptGoals->comments) }}
                                                Comments</a></p>
                                    </td>
                                    {{-- <td>{!! nl2br($dptGoals->departmentKpi->target) !!}</td> --}}
                                    <td>{!! nl2br($dptGoals->target) !!}</td>
                                    <td>{!! nl2br($dptGoals->actual) !!}</td>
                                    <td class="weightDets">
                                        <!-- {{ $dptGoals->weight }} -->
                                        <input type="hidden"
                                            name="weightInputs[]"
                                            value="{{ $dptGoals->weight }}">

                                        <span class="deptWeightDets">
                                            {!! nl2br($dptGoals->weight) !!}
                                        </span>
                                    </td>
                                    <td class="weightedScoreDets">
                                        <!-- {{$dptGoals->grade}} -->
                                        <input type="hidden"
                                            class="weightedScoreDetsHidden"
                                            name="grade[]"
                                            value="{{ $dptGoals->grade }}">

                                        <span class="deptWeightedScoreDets">
                                            {{ $dptGoals->grade }}
                                        </span>
                                    </td>
                                    <td>{!! nl2br($dptGoals->remarks) !!}</td>
                                    <td>
                                        @foreach ($dptGoals->attachments as $key=>$attachment)
                                            <span>{{$key+1}}. </span>
                                            <a href="{{url($attachment->file_path)}}" target="_blank">
                                                <i class="fa fa-file-pdf-o"></i>
                                            </a>
                                            @if($mdr->status == "Returned" || $mdr->status == "Draft" || ($mdr->status == "Reviewer Returned"))
                                                <form action="{{ url('deleteDeptHeadAttachment/' . $attachment->id) }}" 
                                                    method="POST" 
                                                    class="deleteAttachmentForm m-0 p-0" 
                                                    style="display: contents;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" 
                                                            class="btn btn-danger btn-sm deleteFileBtn p-1 d-flex align-items-center justify-content-center">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <br>
                                        @endforeach
                                    </td>
                                    <td>
                                        @foreach ($dptGoals->pmoAttachments as $key=>$file)
                                            <div class="d-flex align-items-center mb-1" style="gap: 6px;">
                                                <span>{{ $key + 1 }}.</span>

                                                <a href="{{ url($file->file_path) }}" target="_blank">
                                                    <i class="fa fa-file-pdf-o"></i>
                                                </a>

                                                @if (auth()->user()->position === "Performance Management Officer")
                                                    <form action="{{ url('deletePmoAttachment/' . $file->id) }}" 
                                                        method="POST" 
                                                        class="deleteAttachmentForm m-0 p-0" 
                                                        style="display: contents;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" 
                                                                class="btn btn-danger btn-sm deleteAttachmentBtn p-1 d-flex align-items-center justify-content-center">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                        @endforeach
                                    </td>
                                </tr>

                                @include('comments')
                                @endforeach
                            </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3"></td>
                                        <td style="white-space: nowrap;"><b>Total Weight</b></td>
                                        <td style="white-space: nowrap;"><b>Total Weighted Score</b></td>
                                        <td colspan="3"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3">
                                            <input type="hidden" name="sumOfScore" id="sumOfScoreHidden" value="0">
                                        </td>
                                        <td>
                                            <h2><span id="sumTotalWeight">0.00</span></h2>
                                        </td>
                                        <td>
                                            <h2><span id="sumTotalWeightedScore">0.00</span></h2>
                                        </td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- End -->
        
        <!-- Timeliness Objectives -->
        <div class="col-md-12">
            <div class="ibox float-e-margins" style="margin-top: 10px">
                <div class="ibox-title">
                    <h5>Timeliness Objectives</h5>
                </div>

                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="timelinessTable">
                            <thead>
                                <th>Submission Date</th>
                                <th>Submission Deadline</th>
                                <th>Grade</th>
                                <th>Remarks</th>
                            </thead>
                            <tbody>
                                @php
                                    $fullTargetDate = getAdjustedTargetDate($mdr->month, $mdr->year, $mdr->departments->target_date);
                                @endphp
                              
                                    <td>{{ $mdr->created_at ? date('F d, Y', strtotime($mdr->created_at)) : 'N/A' }}</td>
                                    <td>{{ $fullTargetDate ? $fullTargetDate->format('F d, Y') : 'N/A' }}</td>
                                    <td>{{ $mdr->timeliness ?? '0.00'}}</td>
                                    <td>{{ $mdr->timeliness_remarks ?? 'N/A' }}</td>
                      
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- End -->
        
        <!-- Innovation -->
        <div class="col-md-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <h5>Innovation</h5>
                    @if($mdr->status == "Returned" || $mdr->status == "Draft" || $mdr->status == "Reviewer Returned")
                    <div class="ibox-tools">
                        <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addModal">
                            <span><i class="fa fa-plus"></i></span>&nbsp;
                            Add Innovation
                        </button>
                    </div>
                    @endif
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="innovationTable">
                            <thead>
                                <tr>
                                    @if($mdr->status == "Returned" || $mdr->status == "Draft" || ($mdr->status == "Reviewer Returned"))
                                        <th>Actions</th>
                                    @endif
                                    <th>Project Title</th>
                                    <th>Project Expectations/Benefits</th>
                                    <th>Attachment</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- @php
                                        $fullTargetDate = getAdjustedTargetDate($mdr->month, $mdr->year, $mdr->departments->target_date);
                                    @endphp
                                    {{ $fullTargetDate->format('F d, Y') }} -->
                                @foreach ($innovations as $innovation)
                                <tr>
                                    @if($mdr->status == "Returned" || $mdr->status == "Draft" || ($mdr->status == "Reviewer Returned"))
                                        <td>
                                        
                                            <button type="button" class="btn btn-sm btn-warning" data-toggle="modal"
                                                data-target="#edit{{ $innovation->id }}">
                                                <i class="fa fa-pencil-square-o"></i>
                                            </button>

                                            <form action="{{ url('deleteInnovation/'.$innovation->id) }}" method="post"
                                                onsubmit="show()" style="display: inline-block;">
                                                @csrf

                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        
                                        </td>
                                    @endif
                                    <td>{{ $innovation->project_charter }}</td>
                                    <td>{{ $innovation->project_benefit }}</td>
                                    <td>
                                        @foreach ($innovation->innovationAttachments as $attachment)
                                        <a href="{{ url($attachment->filepath) }}" target="_blank">
                                            <i class="fa fa-file-pdf-o"></i>
                                        </a>
                                        <br>
                                        @endforeach
                                    </td>
                                    <td>
                                        {{ $mdr->innovation_scores }}
                                    </td>
                                </tr>

                                @include('dept-head.edit_innovation')
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- End -->

        <!-- MDR Rating -->
        <div class="col-md-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <h5>MDR Rating</h5>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="summaryKpiTable">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Operational</th>
                                    <th>Timeliness</th>
                                    <th>Innovation</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <h2>
                                            <span>
                                                {{ date('F', mktime(0, 0, 0, $mdr->month, 1)) . ' ' . $mdr->year }}
                                            </span>
                                        </h2>
                                    </td>

                                    {{-- OPERATIONAL --}}
                                    <td>
                                        <h2>
                                            <span id="operationalDisplay">0.00</span>
                                        </h2>
                                    </td>

                                    {{-- TIMELINESS --}}
                                    <td>
                                        <h2>
                                            <span id="timelinessDisplay">
                                                {{ number_format($mdr->timeliness ?? 0, 2) }}
                                            </span>
                                        </h2>
                                    </td>

                                    {{-- INNOVATION --}}
                                    <td>
                                        <h2>
                                            <span id="innovationDisplay">
                                                {{ number_format($mdr->innovation_scores ?? 0, 2) }}
                                            </span>
                                        </h2>
                                    </td>

                                    {{-- TOTAL --}}
                                    <td>
                                        <h2>
                                            <span id="totalScoreDisplay">0.00</span>
                                        </h2>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- End -->
        <!-- End -->
        
        <!-- Actions -->
        {{-- <div class="col-md-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addProcessDevelopment">
                        <span><i class="fa fa-plus"></i></span>&nbsp;
                        Add Process Improvement
                    </button>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="processDevelopmentTable">
                            <thead>
                                <tr>
                                    <th>Actions</th>
                                    <th>Activities</th>
                                    <th>Benefit <br>
                                        <small><i>(Specify if Time Savings, Risk Mitigation, Cost Savings / Profit gain,
                                                Employee Morale)</i></small>
                                    </th>
                                    <th>DICR Number</th>
                                    <th>Date Approved</th>
                                    <th>Attachments 1</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($process_improvement as $processDevelopmentData)
                                <tr>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" data-toggle="modal"
                                            data-target="#editProcessDevelopment{{ $processDevelopmentData->id }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>

                                        <form
                                            action="{{ url('deleteProcessDevelopment/' . $processDevelopmentData->id) }}"
                                            method="post" onsubmit="show()" style="display: inline-block;">
                                            @csrf

                                            <input type="hidden" name="yearAndMonth" value="{{$yearAndMonth}}">
                                            <input type="hidden" name="department"
                                                value="{{$processDevelopmentData->department_id}}">

                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td>{{ $processDevelopmentData->activities }}</td>
                                    <td>{!! nl2br($processDevelopmentData->remarks) !!}</td>
                                    <td>{{$processDevelopmentData->dicr_number}}</td>
                                    <td>{{ date('F d, Y', strtotime($processDevelopmentData->accomplished_date )) }}
                                    </td>
                                    <td>
                                        @foreach ($processDevelopmentData->pdAttachments as $key=>$pdFile)
                                        <span>{{$key+1}}. </span>
                                        <a href="{{ url($pdFile->filepath) }}" target="_blank">
                                            <i class="fa fa-file-pdf-o"></i>
                                        </a>
                                        <br>
                                        @endforeach
                                    </td>
                                </tr>

                                @include('dept-head.edit_process_improvement')
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div> --}}
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>Actions</h5>
                </div>
                <div class="ibox-content">
                    <div class="row">
                        <div class="panel panel-primary">
                            <div class="panel-heading">
                                MDR Status
                            </div>
                            <div class="panel-body">
                                <div class='row text-center'>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        <strong>Approver</strong>
                                    </div>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        <strong>Status</strong>
                                    </div>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        <strong>Action Date</strong>
                                    </div>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        <strong>Remarks</strong>
                                    </div>
                                </div>

                                @foreach ($mdr->mdrHistoryLogs as $approver)
                                <div class="row text-center">
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        {{-- @if($approver->users) --}}
                                        {{$approver->user->name}}
                                        {{-- @endif --}}
                                    </div>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        {{$approver->action}}
                                    </div>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        {{-- @if($approver->status == "Approved" || $approver->status == "Returned") --}}
                                        {{date('Y-m-d', strtotime($approver->created_at))}}
                                        {{-- @endif --}}
                                    </div>
                                    <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                        {{$approver->remarks}}
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @if(($mdr->status == "Returned") || ($mdr->status == "Reviewer Returned"))
                        <div class="col-md-12">
                            <form action="{{url('submitMdr')}}" method="POST" onsubmit="show()">
                                @csrf

                                <input type="hidden" name="year_and_month" value="{{$yearAndMonth}}">
                                <button type="button" class="btn btn-block btn-primary approveBtn">
                                    Submit MDR
                                </button>
                            </form>
                        </div>
                        @endif
                        @if($mdr->status == "Draft")
                        <div class="col-md-12">
                            <form action="{{ url('submitDraftMdr') }}" method="post" onsubmit="show()">
                                @csrf

                                <input type="hidden" name="year_and_month" value="{{ $yearAndMonth }}">
                                
                                <button type="submit" class="btn btn-block btn-success">Draft MDR</button>
                            </form>
                            <form action="{{url('submitMdr')}}" method="POST" onsubmit="show()">
                                @csrf

                                <input type="hidden" name="year_and_month" value="{{$yearAndMonth}}">
                                <button type="button" class="btn btn-block btn-primary approveBtn">
                                    Submit MDR
                                </button>
                            </form>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <!-- End -->
    </div>
</div>

@include('dept-head.add_innovation')
@include('dept-head.add_process_improvement')
@include('dept-head.edit_kpi')
        @endif
@endsection

@push('scripts')
<script src="{{ asset('js/plugins/dataTables/datatables.min.js') }}"></script>

<script src="{{ asset('js/plugins/datapicker/bootstrap-datepicker.js') }}"></script>
<!-- DROPZONE -->
<script src="{{ asset('js/plugins/dropzone/dropzone.js') }}"></script>
<!-- Jasny -->
<script src="{{ asset('js/plugins/jasny/jasny-bootstrap.min.js') }}"></script>
<!-- Sweet alert -->
<script src="{{ asset('js/plugins/sweetalert/sweetalert.min.js') }}"></script>

<script src="{{ asset('js/plugins/datapicker/bootstrap-datepicker.js') }}"></script>

<script>
    $(document).ready(function() {

        //round to 2 decimal places
        function roundToTwo(value) {
            return Math.round((value + Number.EPSILON) * 100) / 100;
        }

        // Function to calculate sum of weights and Operational score
        function calculateTotals() {

            let totalWeight = 0;
            let operationalScore = 0;

            $('input[name="weightInputs[]"]').each(function () {
                totalWeight += parseFloat($(this).val()) || 0;
            });

            // Fall Input is part of the Operational score
            $('input[name="fallInput[]"]').each(function () {
                operationalScore += parseFloat($(this).val()) || 0;
            });

            // Grade is also part of the Operational score
            $('input[name="grade[]"]').each(function () {
                operationalScore += parseFloat($(this).val()) || 0;
            });

            // Round the individual calculated values
            totalWeight = roundToTwo(totalWeight);
            operationalScore = roundToTwo(operationalScore);


            // Display values
            $('#sumTotalWeight').text(totalWeight.toFixed(2));

            $('#sumTotalWeightedScore').text(
                operationalScore.toFixed(2)
            );

            $('#sumOfScoreHidden').val(
                operationalScore.toFixed(2)
            );

            // Display the calculated Operational score
            $('#operationalDisplay').text(
                operationalScore.toFixed(2)
            );

            // Calculate the final Total
            calculateDynamicScore(operationalScore);
        }

        // Function to calculate final Total Score
        // Total = Operational + Timeliness + Innovation
        function calculateDynamicScore(operationalScore) {

            // Round Operational first
            operationalScore = roundToTwo(operationalScore);


            let timeliness = parseFloat(
                $('#timelinessDisplay').text()
            ) || 0;

            let innovation = parseFloat(
                $('#innovationDisplay').text()
            ) || 0;


            // Round each displayed component before adding
            timeliness = roundToTwo(timeliness);
            innovation = roundToTwo(innovation);


            // Total = Operational + Timeliness + Innovation
            let totalScore =
                operationalScore +
                timeliness +
                innovation;


            // Round final result
            totalScore = roundToTwo(totalScore);


            $('#totalScoreDisplay').text(
                totalScore.toFixed(2)
            );
        }

        // Trigger calculation when Grade or Fall Input changes
        $(document).on(
            'input',
            '[name="grade[]"], input[name="fallInput[]"]',
            function() {

                calculateTotals();

            }
        );

        // Run calculations on initial page load
        calculateTotals();

        // Numeric validation for grade inputs
        $("[name='grade[]']").keypress(function(event) {

            if (event.keyCode == 8) {
                return;
            }

            if (event.keyCode < 48 || event.keyCode > 57) {
                event.preventDefault();
            }

        });

        // Initialize DataTables
        $('#processDevelopmentTable, #innovationTable, #departmentalGoals').DataTable({
            pageLength: 10,
            ordering: false,
            responsive: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: [],
        });

        // Modal Form Validation and Submission Handler
        $(".approveBtn").on('click', function (e) {

            e.preventDefault();

            let form = $(this).closest('form');
            let hasMissingFields = false;


            $('#editKpi').find('textarea[required], input[required]').each(function () {

                if (!$(this).val().trim()) {

                    hasMissingFields = true;
                    $(this).addClass('is-invalid');

                } else {

                    $(this).removeClass('is-invalid');

                }

            });

            if (hasMissingFields) {
                Swal.fire({
                    title: "Incomplete Fields",
                    text: "Please fill out all required fields in the Edit KPI modal before submitting the MDR.",
                    icon: "warning",
                    confirmButtonText: "OK"
                });

                return false;
            }


            swal({
                title: "Are you sure?",
                text: "The MDR will be submitted",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#1ab394",
                confirmButtonText: "Yes, submit it!",
                closeOnConfirm: false

            }, function () {

                form.submit();

            });

        });

    });

    // Delete file confirmation handler
    document.addEventListener('DOMContentLoaded', function() {

        const deleteButtons = document.querySelectorAll('.deleteFileBtn');

        deleteButtons.forEach(btn => {

            btn.addEventListener('click', function(e) {

                e.preventDefault();

                const form = this.closest('form');

                Swal.fire({
                    title: "Are you sure?",
                    text: "This file will be permanently deleted.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    cancelButtonColor: "#3085d6",
                    confirmButtonText: "Yes, delete it!"

                }).then((result) => {

                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    });
</script>
@include('dept-head.new_kpi')

@endpush
