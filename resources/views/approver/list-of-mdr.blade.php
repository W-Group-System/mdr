@extends('layouts.app')
@section('css')
<link href="{{asset('css/plugins/chosen/bootstrap-chosen.css')}}" rel="stylesheet">
<link href="{{ asset('css/plugins/sweetalert/sweetalert.css') }}" rel="stylesheet">

@endsection

@section('content')
<div class="wrapper wrapper-content animated">
    <div class="row">
        <h1 class="text-center">{{$mdrSummary->departments->name}}</h1>
        <div class="col-lg-12">
            <div class="row">
                <div class="col-xs-2">
                    @if($previousMdr)
                        <a class="btn btn-default btn-sm" href="{{ url('list_of_mdr/'.$previousMdr->id) }}?{{ http_build_query(array_merge([
                            'department_id' => $previousMdr->department_id,
                            'yearAndMonth' => $previousMdr->year.'-'.str_pad($previousMdr->month, 2, '0', STR_PAD_LEFT),
                        ], $approvalFilter ? ['filter' => $approvalFilter] : [])) }}" aria-label="Previous month with MDR">
                            <i class="fa fa-chevron-left"></i>
                        </a>
                    @else
                        <button class="btn btn-default btn-sm" type="button" disabled aria-label="No previous MDR">
                            <i class="fa fa-chevron-left"></i>
                        </button>
                    @endif
                </div>
                <div class="col-xs-8">
                    <h5 class="text-center" style="font-size: 16px;">{{ date('F Y', strtotime($mdrSummary->year.'-'.$mdrSummary->month)) }}</h5>
                </div>
                <div class="col-xs-2 text-right">
                    @if($nextMdr)
                        <a class="btn btn-default btn-sm" href="{{ url('list_of_mdr/'.$nextMdr->id) }}?{{ http_build_query(array_merge([
                            'department_id' => $nextMdr->department_id,
                            'yearAndMonth' => $nextMdr->year.'-'.str_pad($nextMdr->month, 2, '0', STR_PAD_LEFT),
                        ], $approvalFilter ? ['filter' => $approvalFilter] : [])) }}" aria-label="Next month with MDR">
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
        <div class="col-lg-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <h5>MDR Rating</h5>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered" >
                            <thead>
                                <tr>
                                    @if(auth()->user()->role != "Department Head" && auth()->user()->role != "Administrator")
                                        <th>Actions</th>
                                    @endif
                                    <th>Month</th>
                                    <th>Operational Objectives</th>
                                    {{-- <th>Process Improvement</th> --}}
                                    <th>Innovation</th>
                                    <th>Timeliness</th>
                                    <th>Rating</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @if(auth()->user()->role != "Department Head" && auth()->user()->role != "Administrator")
                                       <td>
                                            @if ($mdrSummary->is_accepted !== null)
                                                @if(check_access('For Approval MDR','update'))
                                                    <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                        data-target="#editScores{{$mdrSummary->id}}">
                                                        <i class="fa fa-pencil-square-o"></i>
                                                    </button>
                                                @endif
                                            @endif
                                        </td>
                                    @endif
                                    <td>{{ date('F', mktime(0, 0, 0, $mdrSummary->month, 1)) }}</td>
                                    <td>@if($mdrSummary->grade != null){{ $mdrSummary->grade }}@else 0.00 @endif</td>
                                    {{-- <td>@if($mdrSummary->pd_scores != null){{$mdrSummary->pd_scores}}@else 0.0 @endif</td> --}}
                                    <td>@if($mdrSummary->innovation_scores != null){{$mdrSummary->innovation_scores}}@else 0.00 @endif</td>
                                    {{-- <td>{{$score->innovation_scores}}</td> --}}
                                    <td>{{$mdrSummary->timeliness}}</td>
                                    <td>{{ $mdrSummary->score }}</td>
                                    <td>
                                        @php
                                            $lastRemark = $mdrSummary->mdrHistoryLogs->where('action', 'Edit Innovation Score')->last();
                                        @endphp

                                        @if ($lastRemark)
                                            {{ $lastRemark->remarks }}
                                        @else
                                            <span class="text-muted">No remarks found</span>
                                        @endif
                                        {{-- <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#remarksHistory{{$mdrSummary->id}}">
                                                <i class="fa fa-pencil-square-o"></i>
                                        </button> --}}
                                    </td>
                                </tr>

                                @include('approver.edit_mdr_scores')
                            </tbody>
                        </table>
                        @include('approver.mdr_score_hintory')
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <h5>Departmental Goals</h5>
                </div>
                <div class="ibox-content">
                    {{-- {{dd(auth()->user()->role)}} --}}
                    {{-- @if(auth()->user()->role != "Department Head" && auth()->user()->role != "Administrator") --}}
                    @if ($mdrSummary->is_accepted !== null)
                        @if(check_access('For Approval MDR','update'))
                            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#editKpi" style="margin-top: 3px;">
                                <i class="fa fa-pencil"></i>
                                Edit Grade
                            </button>
                        @endif
                    @endif
                    {{-- @endif --}}
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="departmentalGoals">
                            <thead>
                                <tr>
                                    {{-- <th>Actions</th> --}}
                                    <th>KPI</th>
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
                                @foreach ($mdrSummary->departmentalGoals as $dptGoals)
                                <tr>
                                    <!-- {{-- <td>
                                        <button class="btn btn-sm btn-warning" type="button" data-toggle="modal" data-target="#editKpi{{$dptGoals->id}}">
                                            <i class="fa fa-pencil-square-o"></i>
                                        </button>
                                    </td> --}} -->
                                    <td>{!! nl2br($dptGoals->departmentKpi->name) !!}
                                        <p class="m-t-md"><a href="javascript:void(0)" data-toggle="modal" data-target="#comments{{ $dptGoals->id }}"><i class="fa fa-comments"></i> {{ count($dptGoals->comments) }} Comments</a></p>
                                    </td>
                                    {{-- <td>{!! nl2br($dptGoals->departmentKpi->target) !!}</td> --}}
                                    <td>{!! nl2br($dptGoals->target) !!}</td>
                                    <td>{!! nl2br($dptGoals->actual) !!}</td>
                                    {{-- <td>
                                        {{($dptGoals->weight)}}
                                    </td>
                                    <td>
                                        {{($dptGoals->grade)}}
                                    </td> --}}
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
                                    <td>
                                        {!! nl2br($dptGoals->remarks) !!}
                                    </td>
                                    <td>
                                        @foreach ($dptGoals->attachments as $key=>$file)
                                        <span>{{$key+1}}. </span>
                                        <a href="{{url($file->file_path)}}" target="_blank">
                                            <i class="fa fa-file-pdf-o"></i>
                                        </a>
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

        <div class="col-lg-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <h5>Innovation</h5>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="innovationTable">
                            <thead>
                                <tr>
                                    <th>Project Title</th>
                                    <th>Project Expectations/Benefits</th>
                                    <th>Attachments</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($mdrSummary->innovation as $innovationData)
                                <tr>
                                    <td>{{ $innovationData->project_charter }}</td>
                                    <td>{{ $innovationData->project_benefit }}</td>
                                    <td>
                                        @foreach ($innovationData->innovationAttachments as $key=>$file)
                                        <span>{{ $key+1 }}. &nbsp;</span>
                                        <a href="{{ url($file->filepath) }}" target="_blank">
                                            <i class="fa fa-file-pdf-o"></i>
                                        </a>
                                        <br>
                                        @endforeach
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- <div class="col-lg-12">
            <div class="ibox float-e-margins" style="margin-top: 10px;">
                <div class="ibox-title">
                    <p>Process Improvement</p>
                </div>
                <div class="ibox-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="processDevelopmentTable">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>Accomplished Date</th>
                                    <th>Remarks</th>
                                    <th>Attachments</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($mdrSummary->processImprovement as $item)
                                <tr>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#edit{{$item->id}}">  
                                            <i class="fa fa-pencil-square-o"></i>
                                        </button>
                                    </td>
                                    <td>{{ $item->description }}</td>
                                    <td>{{ date('F d, Y', strtotime($item->accomplished_date)) }}</td>
                                    <td>
                                        {!! nl2br(e($item->remarks)) !!}
                                    </td>
                                    <td>
                                        @foreach ($item->pdAttachments as $key=>$file)
                                        <div>
                                            <span>{{ $key+1 }}. &nbsp;</span>
                                            <a href="{{ url($file->filepath) }}" target="_blank">
                                                <i class="fa fa-file-pdf-o"></i>
                                            </a>
                                        </div>
                                        @endforeach
                                    </td>
                                </tr>

                                @include('approver.edit_process_improvement_remarks')
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div> --}}
        @php
            $fullTargetDate = getAdjustedTargetDate($mdrSummary->month, $mdrSummary->year, $mdrSummary->departments->target_date);
        @endphp
        <div class="col-lg-12">
            <div class="ibx float-e-margins">
                <div class="ibox-title">
                    <h5>Actions</h5>
                </div>
                <div class="ibox-content">
                    @if($mdrSummary->is_accepted == null)
                        <form action="{{url('accept_mdr/'.$mdrSummary->id)}}" method="post" onsubmit="show()">
                            @csrf

                            <div class="row">
                                @if ($mdrSummary->timeliness_approval == "Yes") 
                                    <div class="col-md-12">
                                        <div class="panel panel-primary">
                                            <div class="panel-heading">
                                                MDR Status @if ($mdrSummary->timeliness_approval === "Yes") : <strong>This Request is For Timeliness Approval</strong> @endif
                                            </div>
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 80%">Reason</th>
                                                        <th style="width: 20%">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td>{{ $mdrSummary->timeliness_remarks }}</td>
                                                        @if(check_access('Timeliness Approval', 'update'))
                                                            <td>
                                                                <button type="button" class="btn  btn-primary approveTimelinessRequest" data-url="{{ url('approveTime', $mdrSummary->id) }}"><i class="fa fa-thumbs-up"></i></button>
                                                                <button type="button" class="btn  btn-danger disapproveTimelinessRequest" data-url="{{ url('disapproveTime', $mdrSummary->id) }}"><i class="fa fa-thumbs-down"></i></button>
                                                            </td>
                                                        @endif
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif
                                @if ($mdrSummary->timeliness_approval != "Yes")
                                    <div class="col-md-4">
                                        @php
                                            $isReviewer = \App\Admin\DepartmentReviewer::where('user_id', auth()->id())
                                                ->where('status', 'Active')
                                                ->whereRaw('FIND_IN_SET(?, department_id)', [$mdrSummary->department_id])
                                                ->exists();
                                        @endphp
                                        Actions :
                                        @if ($isReviewer)
                                            <select name="action" class="form-control" required> 
                                                <option value="" disabled selected>Select Action</option>
                                                <option value="Reviewer">Reviewed</option>
                                                <option value="Reviewer Returned">Return</option>
                                            </select>
                                        @else
                                            <select name="action" class="form-control" required>
                                                <option value="" disabled selected>Select Action</option>
                                                @if (($mdrSummary->timeliness_approval === "Approved") || ($mdrSummary->timeliness_approval === "Disapproved"))
                                                <option value="AcceptLateApprove">Accept</option>
                                                <option value="Returned">Return</option>
                                                @else    
                                                <option value="Accepted">Accept</option>
                                                <option value="Returned">Return</option>
                                                @if (now() > $fullTargetDate)
                                                <option value="Timeliness Approval">Timeliness Approval</option>
                                                @endif
                                                @endif
                                            </select>
                                        @endif
                                    </div>
                                    <div class="col-md-8">
                                        Remarks :
                                        <textarea name="remarks" class="form-control" cols="30" rows="10" required></textarea>
                                    </div>
                                    <div class="col-md-12">
                                        &nbsp;
                                        <button type="submit" class="btn btn-primary btn-sm btn-block">Submit</button>
                                    </div>
                                @endif
                            </div>
                        </form>
                    @endif

                    {{-- @if(auth()->user()->role == "Administrator")
                        @foreach ($mdrSummary->mdrApprover->where('status', 'Pending') as $key => $approver)
                            @php
                                $mdr = $mdrSummary;
                            @endphp
                            <form action="{{url('approver_mdr/'.$approver->id)}}" method="post" onsubmit="show()">
                                @csrf

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="panel panel-primary">
                                            <div class="panel-heading">
                                                MDR Status
                                            </div>
                                            <div class="panel-body">
                                                <div class='row text-center'>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        <strong>Approver</strong>
                                                    </div>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        <strong>Status</strong>
                                                    </div>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        <strong>Start Date</strong>
                                                    </div>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        <strong>Action Date</strong>
                                                    </div>
                                                    <div class='col-md-4 border border-primary border-top-bottom border-left-right'>
                                                        <strong>Remarks</strong>
                                                    </div>
                                                </div>
                                                @foreach ($mdrSummary->mdrApprover->where('mdr_summary_id', $mdr->id) as $approver)
                                                <div class="row text-center">
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        {{$approver->users->name}}
                                                    </div>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        {{$approver->status}}
                                                    </div>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        {{$approver->start_date}}
                                                    </div>
                                                    <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                        @if($approver->status == "Approved" || $approver->status == "Returned")
                                                        {{date('Y-m-d', strtotime($approver->updated_at))}}
                                                        @endif  
                                                    </div>
                                                    <div class='col-md-4 border border-primary border-top-bottom border-left-right'>
                                                        {{$approver->remarks}}
                                                    </div>
                                                </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        Actions :
                                        <select name="action" class="form-control cat">
                                            <option value="">Select Action</option>
                                            <option value="Approved">Approved</option>
                                            <option value="Returned">Returned</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        Remarks :
                                        <textarea name="remarks" class="form-control" cols="30" rows="10" required></textarea>
                                    </div>
                                    <div class="col-md-12">
                                        &nbsp;
                                        <button type="submit" class="btn btn-primary btn-sm btn-block">Submit</button>
                                    </div>
                                </div>
                            </form>
                        @endforeach
                    @endif --}}

                    @foreach ($mdrSummary->mdrApprover
                        ->where('status', 'Pending')
                        ->where('user_id', auth()->user()->id)
                        ->filter(function($approver) {
                            return $approver->mdrRelationship && $approver->mdrRelationship->is_accepted === 'Accepted';
                        }) as $key => $approver)
                        @php
                            $mdr = $mdrSummary;
                        @endphp

                        <form action="{{url('approver_mdr/'.$approver->id)}}" method="post" onsubmit="show()">
                            @csrf

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="panel panel-primary">
                                        <div class="panel-heading">
                                            MDR Status
                                        </div>
                                        <div class="panel-body">
                                            <div class='row text-center'>
                                                <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                                    <strong>Approver</strong>
                                                </div>
                                                <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                    <strong>Status</strong>
                                                </div>
                                                <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                    <strong>Action Date</strong>
                                                </div>
                                                <div class='col-md-5 border border-primary border-top-bottom border-left-right'>
                                                    <strong>Remarks</strong>
                                                </div>
                                            </div>
                                            @foreach ($mdrSummary->mdrApprover->where('mdr_id', $mdr->id) as $approver)
                                            <div class="row text-center">
                                                <div class='col-md-3 border border-primary border-top-bottom border-left-right'>
                                                    {{$approver->users->name}}
                                                </div>
                                                <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                    {{$approver->status}}
                                                </div>
                                                <div class='col-md-2 border border-primary border-top-bottom border-left-right'>
                                                    {{-- @if($approver->status == "Approved" || $approver->status == "Returned") --}}
                                                    {{date('Y-m-d', strtotime($approver->updated_at))}}
                                                    {{-- @endif   --}}
                                                </div>
                                                <div class='col-md-5 border border-primary border-top-bottom border-left-right'>
                                                    {{$approver->remarks}}
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @php
                                    $approvers = $mdrSummary->mdrApprover->where('mdr_id', $mdr->id)->sortBy('level');
                                    $lastApprover = $approvers->last();
                                @endphp
                                <div class="col-md-4">
                                    Actions :
                                    <select name="action" class="form-control" required>
                                        <option value="">Select Action</option>
                                        <option value="Approved">Approve</option>
                                        {{-- @if(auth()->id() !== $lastApprover->user_id) --}}
                                            <option value="Returned">Return</option>
                                        {{-- @endif --}}
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    Remarks :
                                    <textarea name="remarks" class="form-control" cols="30" rows="10" style="height: 10vh;" required></textarea>
                                </div>
                                <div class="col-md-12">
                                    &nbsp;
                                    <button type="submit" class="btn btn-primary btn-block">Submit</button>
                                </div>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@include('approver.edit_list_of_mdr')

@endsection

@push('scripts')
{{-- chosen --}}
<script src="{{asset('js/plugins/chosen/chosen.jquery.js')}}"></script>
{{-- datatable --}}
<script src="{{ asset('js/plugins/dataTables/datatables.min.js') }}"></script>
<script src="{{ asset('js/plugins/sweetalert/sweetalert.min.js') }}"></script>
<script>
    $(document).ready(function() {
        $(".cat").chosen({width: "100%"})


        $('#processDevelopmentTable').DataTable({
            pageLength: 10,
            ordering: false,
            responsive: true,
            stateSave: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: []
        });

        $('#innovationTable').DataTable({
            pageLength: 10,
            ordering: false,
            responsive: true,
            stateSave: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: []
        });

        $('#departmentalGoals').DataTable({
            pageLength: 10,
            ordering: false,
            responsive: true,
            stateSave: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: []
        });

        $('#kpiScores').DataTable({
            pageLength: 10,
            ordering: false,
            responsive: true,
            stateSave: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: []
        });

        $(".approveTimelinessRequest").on('click', function () {
            var url = $(this).data('url');
            var token = $('meta[name="csrf-token"]').attr('content');

            swal({
                title: "Approve Timeliness?",
                text: "Timeliness will be updated",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#4a88ed",
                confirmButtonText: "Yes, approve it!",
                cancelButtonText: "Cancel",
                closeOnConfirm: false
            }, function (isConfirm) {
                if (isConfirm) {
                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: token
                        },
                        success: function (response) {
                        swal("Approved!", response.message, "success");
                        
                        setTimeout(function () {
                            window.location.href = response.redirect;
                        }, 1000);
                    },
                        error: function () {
                            swal("Error", "Something went wrong!", "error");
                        }
                    });
                }
            });
        });

        $(".disapproveTimelinessRequest").on('click', function () {
            var url = $(this).data('url');
            var token = $('meta[name="csrf-token"]').attr('content');

            swal({
                title: "Disapprove Timeliness?",
                text: "Please enter your remarks:",
                type: "input", 
                showCancelButton: true,
                confirmButtonColor: "#ec4758",
                confirmButtonText: "Yes, disapprove it!",
                cancelButtonText: "Cancel",
                closeOnConfirm: false,
                inputPlaceholder: "Enter remarks here"
            }, function (remarks) {
                if (remarks === false) return; 
                if (remarks.trim() === "") {
                    swal.showInputError("Remarks are required!");
                    return false;
                }

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _token: token,
                        remarks: remarks
                    },
                    success: function (response) {
                        swal("Disapproved!", response.message, "success");
                        setTimeout(function () {
                            window.location.href = response.redirect;
                        }, 1000);
                    },
                    error: function () {
                        swal("Error", "Something went wrong!", "error");
                    }
                });
            });
        });

        const maxTotal = Number(@json($maxTotal));

        $("[name='weight[]']").each(function(weightIndex, weightItem) {
            $(this).on('input', function() {
                $("[name='grade[]']").eq(weightIndex).prop('max', weightItem.value)
            })
        })

        $("[name='weight[]']").on('change', function() {
            let weightGrade = 0;
            
            $("[name='weight[]']").each(function() {
                let val = parseFloat($(this).val()) || 0;
                weightGrade += val;
            });
            weightGrade = parseFloat(weightGrade.toFixed(2));

            if (parseFloat(weightGrade) >  maxTotal)
            {
                alert(`Total weight cannot be greater than ${maxTotal}`);
                $(this).val('');

            }
        });
        

        $("#gradeForm").on('submit', function(e) {
            e.preventDefault()

            var totalWeight = 0
            $("[name='weight[]']").each(function(key, item) {
                totalWeight += parseFloat(item.value) || 0;
            })
            totalWeight = parseFloat(totalWeight.toFixed(2));

            if (totalWeight > maxTotal)
            {
                swal({
                    title: `Error because the weight is greater than ${totalWeight}`,
                    type: "error"
                })
            }
            else
            {
                this.submit()
                show()
            }
        })
        
        //round to 2 decimal places
        function roundToTwo(value) {
            return Math.round((value + Number.EPSILON) * 100) / 100;
        }

        // Function to calculate sum of weights and Operational score
        function calculateTotals() {

            let totalWeight = 0;
            let operationalScore = 0;
            let table = $('#departmentalGoals').DataTable();
            let allRows = table.rows().nodes();

            $(allRows).each(function () {

                let weight = parseFloat(
                    $(this).find('input[name="weightInputs[]"]').val()
                ) || 0;

                let grade = parseFloat(
                    $(this).find('input[name="grade[]"]').val()
                ) || 0;

                let fallInput = parseFloat(
                    $(this).find('input[name="fallInput[]"]').val()
                ) || 0;

                totalWeight += weight;
                operationalScore += grade + fallInput;

            });

            // $('input[name="weightInputs[]"]').each(function () {
            //     totalWeight += parseFloat($(this).val()) || 0;
            // });

            // // Fall Input is part of the Operational score
            // $('input[name="fallInput[]"]').each(function () {
            //     operationalScore += parseFloat($(this).val()) || 0;
            // });

            // // Grade is also part of the Operational score
            // $('input[name="grade[]"]').each(function () {
            //     operationalScore += parseFloat($(this).val()) || 0;
            // });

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
        // $(document).on(
        //     'input',
        //     '[name="grade[]"], input[name="fallInput[]"]',
        //     function() {

        //         calculateTotals();

        //     }
        // );

        $('#departmentalGoals').on('draw.dt', function () {
            calculateTotals();
        });
        // Run calculations on initial page load
        calculateTotals();
    })
    document.addEventListener('DOMContentLoaded', function() {
        const deleteButtons = document.querySelectorAll('.deleteAttachmentBtn');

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

        $('#editKpi').on('shown.bs.modal', function () {
        $('#editKpiTable tbody tr').each(function () {
            computeRow($(this));
        });
        calculateTotalWeightedScore();

    });
    
    $('.numerical').on('keypress', function (e) {
        // Allow numbers (0-9)
        if (e.which >= 48 && e.which <= 57) {
            return true;
        }
        // Allow decimal point (.)
        if (e.which === 46) {
            return true;
        }
        // Allow Enter
        if (e.which === 13) {
            return true;
        }
        e.preventDefault();
    });

    $(this).on('input', '.actual', function () {
        computeRow($(this).closest('tr'));
        calculateTotalWeightedScore();
    });

    function calculateTotalWeightedScore() {
        var total = 0;
        var weightTotal = 0;
        $('.edit-weighted-score').each(function () {
            total += parseFloat($(this).text()) || 0;
        });
        $('.weight-edit').each(function () {
            // weightTotal += parseFloat($(this).text()) || 0;
            weightTotal += parseFloat($(this).find('input[name="weight[]"]').val()) || 0;
        });
        $('#editTotalWeightedScoreHidden').val(total.toFixed(2));
        $('#EditTotalWeightedScore').text(total.toFixed(2));

        $('#editTotalWeight').text(weightTotal.toFixed(2));
    }

    function computeRow(row) {
        // var target = parseFloat(row.find('.target').text()) || 0;
        var target = parseFloat(row.find('.target input[name="target[]"]').val()) || 0;
        var actual = parseFloat(row.find('.actual').val()) || 0;
        // var weight = parseFloat(row.find('.weight-edit').text()) || 0;
        var weight = parseFloat(row.find('.weight-edit input[name="weight[]"]').val()) || 0;

        var weightedScore = 0;

        if (actual > target) {
            actual = target;
        }
        if (target > 0) {
            weightedScore = (actual / target) * weight;
        }

        row.find('.edit-weighted-score').find('.weighted-score-span').text((Math.floor(weightedScore * 1000) / 1000).toFixed(3));
        row.find('input[name="grade[]"]').val((Math.floor(weightedScore * 1000) / 1000).toFixed(3));
    }
    });

</script>
@endpush