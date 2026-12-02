<?php

namespace App\Http\Controllers\DeptHead;

use App\AcceptanceHistory;
use App\Admin\DepartmentApprovers;
use App\Admin\Department;
use App\Admin\DepartmentReviewer;
use App\Admin\MdrGroup;
use App\Admin\MdrSetup;
use App\Approver\MdrSummary;
use App\DepartmentKpi;
use App\DeptHead\Attachments;
use App\DeptHead\BusinessPlan;
use App\DeptHead\DepartmentalGoals;
use App\DeptHead\Innovation;
use App\DeptHead\Mdr;
use App\DeptHead\MdrApprovers;
use App\DeptHead\MdrScore;
use App\DeptHead\MdrStatus;
use App\DeptHead\OnGoingInnovation;
use App\DeptHead\ProcessDevelopment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Notifications\EmailNotification;
use App\Notifications\NotifyDeptHead;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use RealRashid\SweetAlert\Facades\Alert;

class MdrController extends Controller
{
    // Department MDR/new-mdr page
    public function index(Request $request)
    {
        // Selected MDR month/year
        $yearAndMonth = $request->input('yearAndMonth', date('Y-m'));

        $selectedYear = date('Y', strtotime($yearAndMonth));
        $selectedMonth = date('m', strtotime($yearAndMonth));

        $departmentId = auth()->user()->department_id;

        // Get KPI for selected month/year
        $department_kpis = DepartmentKpi::where('department_id', $departmentId)
            ->where('status', 'Active')
            ->where('year', $selectedYear)
            ->where('month', $selectedMonth)
            ->orderBy('name', 'asc')
            ->get();

        // Fallback to latest previous KPI if no KPI exists
        $isKpiFallback = false;
        $fallbackYear = null;
        $fallbackMonth = null;

        if ($department_kpis->isEmpty()) {

            $latestKpi = DepartmentKpi::where('department_id', $departmentId)
                ->where('status', 'Active')
                ->where(function ($query) use ($selectedYear, $selectedMonth) {

                    $query->where('year', '<', $selectedYear)
                        ->orWhere(function ($query) use ($selectedYear, $selectedMonth) {

                            $query->where('year', $selectedYear)
                                ->where('month', '<', $selectedMonth);

                        });

                })
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->first();

            if ($latestKpi) {

                $isKpiFallback = true;

                $fallbackYear = $latestKpi->year;
                $fallbackMonth = $latestKpi->month;

                // Get KPI records from the fallback month
                $department_kpis = DepartmentKpi::where('department_id', $departmentId)
                    ->where('status', 'Active')
                    ->where('year', $fallbackYear)
                    ->where('month', $fallbackMonth)
                    ->orderBy('name', 'asc')
                    ->get();
            }
        }

        // Get departmental goals based on selected month/year
        $departmentalGoals = DepartmentalGoals::where('department_id', $departmentId)
            ->where('year', $selectedYear)
            ->where('month', $selectedMonth)
            ->get();

        // Get innovations based on selected month/year
        $innovations = Innovation::where('department_id', $departmentId)
            ->where('year', $selectedYear)
            ->where('month', $selectedMonth)
            ->get();

        $mdr_groups = MdrGroup::get();


        return view('dept-head.mdr', [
            'department_kpis' => $department_kpis,
            'yearAndMonth' => $yearAndMonth,
            'isKpiFallback' => $isKpiFallback,
            'fallbackYear' => $fallbackYear,
            'fallbackMonth' => $fallbackMonth,
            'departmentalGoals' => $departmentalGoals,
            'innovations' => $innovations,
            'mdr_groups' => $mdr_groups
        ]);

        // dd($mdrSummary);
    }
    
    //Department MDR page
    public function mdrView(Request $request) 
    {
        // $department_approvers = DepartmentApprovers::get();
        $department_approvers = DepartmentApprovers::where('status', 'Active')
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->where('status_level', 1)
                    ->whereRaw('FIND_IN_SET(?, company_id)', [auth()->user()->company_id]);
                })->orWhere('status_level', '>', 1);
            })
            ->orderBy('status_level')
            ->get();
        $mdr_year_exists = Mdr::where('department_id', auth()->user()->department_id)->orderBy('year', 'desc')->orderBy('month', 'desc')->first();
        $mdrs = Mdr::where('department_id', auth()->user()->department_id)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

            return view('dept-head.department_mdr', array(
                'mdrs' => $mdrs,
                'year_and_month' => $mdr_year_exists ? $mdr_year_exists->year.'-'.$mdr_year_exists->month : '',
                'department_approvers' => $department_approvers,
                // 'mdrApprovers' => $mdrApprovers
            )
        );

        // dd($mdrs);
    }
    
    //mdr/edit_mdr page
    public function edit(Request $request) {
        return $this->editMdrPeriod($request, auth()->user()->department_id, 'edit_mdr');
    }

    public function submitMdr(Request $request) 
    {
        $mdrs = Mdr::with('departmentalGoals')->where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->first();
        $departmental_goals = DepartmentalGoals::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->first();
        
        if (empty($departmental_goals))
        {
            Alert::error('Please submit KPI first, before submitting the MDR')->persistent('Dismiss');
            return back();
        }

        if ($mdrs)
        {
            if($mdrs->status === "Returned") {
                $mdrs->status = 'Pending';
                $mdrs->is_accepted = 'Accepted';
                $mdrs->level = 1;

                $innovations = Innovation::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->update(['mdr_id' => $mdrs->id]);

                $innovations = Innovation::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->get();
                // if (count($innovations) > 0) {
                $mdrs->innovation_scores = 0;
                // }
                $mdr_approvers = MdrApprovers::where('mdr_id', $mdrs->id)->orderBy('level', 'asc')->get();
                // if (count($mdr_approvers) == 0)
                // {
                //     $mdrs->is_accepted = null;
                // }          
                // $mdrs->save();

                foreach($mdr_approvers as $key=>$mdr_approver)
                {
                    if ($key == 0)
                    {
                        $mdr_approver->status = 'Pending';
                    }
                    else
                    {
                        $mdr_approver->status = 'Waiting';
                    }
                    $mdr_approver->save();
                }
                // $history_logs = new AcceptanceHistory();
                // $history_logs->user_id = auth()->user()->id;
                // $history_logs->action = "Submitted";
                // // $history_logs->remarks = $request->remarks;
                // $history_logs->mdr_id = $mdrs->id;
                // $history_logs->save();
            } elseif($mdrs->status === "Reviewer Returned" || $mdrs->status === "Draft") {
                // $mdrs->status = 'Reviewer';
                $departmentId = auth()->user()->department_id;
                $reviewerExists = DepartmentReviewer::where('status', 'Active')
                    ->whereRaw('FIND_IN_SET(?, department_id)', [$departmentId])
                    ->exists();
                $mdrs->status = $reviewerExists ? 'Reviewer' : 'Pending';
            }
            // $mdrs->status = 'Pending';
            // $mdrs->timeliness_approval = 'Yes';
            $innovations = Innovation::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->update(['mdr_id' => $mdrs->id]);

            $innovations = Innovation::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->get();
            // if (count($innovations) > 0) {
            $mdrs->innovation_scores = 0;
            // }
            $mdr_approvers = MdrApprovers::where('mdr_id', $mdrs->id)->orderBy('level', 'asc')->get();
            if (count($mdr_approvers) == 0)
            {
                $mdrs->is_accepted = null;
            }          
            $mdrs->save();

            foreach($mdr_approvers as $key=>$mdr_approver)
            {
                if ($key == 0)
                {
                    $mdr_approver->status = 'Pending';
                }
                else
                {
                    $mdr_approver->status = 'Waiting';
                }
                $mdr_approver->save();
            }
            $history_logs = new AcceptanceHistory();
            $history_logs->user_id = auth()->user()->id;
            $history_logs->action = "Submitted";
            // $history_logs->remarks = $request->remarks;
            $history_logs->mdr_id = $mdrs->id;
            $history_logs->save();
        }
        else
        {
            $mdrs = new Mdr;
            $departmentId = auth()->user()->department_id;
            $reviewerExists = DepartmentReviewer::where('status', 'Active')
                ->whereRaw('FIND_IN_SET(?, department_id)', [$departmentId])
                ->exists();
            $mdrs->status = $reviewerExists ? 'Reviewer' : 'Pending';
            $mdrs->department_id = auth()->user()->department_id;
            $mdrs->year = date('Y', strtotime($request->year_and_month));
            $mdrs->month = date('m', strtotime($request->year_and_month));
            $mdrs->save();

            $history_logs = new AcceptanceHistory();
            $history_logs->user_id = auth()->user()->id;
            $history_logs->action = "Submitted";
            // $history_logs->remarks = $request->remarks;
            $history_logs->mdr_id = $mdrs->id;
            $history_logs->save();
            
            DepartmentalGoals::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->update(['mdr_id' => $mdrs->id]);
            $innovations = Innovation::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->update(['mdr_id' => $mdrs->id]);

            // if ($innovations) {
                $mdrs->innovation_scores = 0;
                $mdrs->save();
            // }

            // $userData = User::where('department_id', auth()->user()->department_id)
            //     ->where('role', "Department Head")
            //     ->first();

            // $userData->notify(new NotifyDeptHead($userData->name, $request->yearAndMonth));
        }

        Alert::success('Successfully Submitted')->persistent('Dismiss');
        return redirect('mdr');
    }

    public function submitDraftMdr(Request $request) 
    {
        $year = date('Y', strtotime($request->year_and_month));
        $month = date('m', strtotime($request->year_and_month));
        $departmentId = auth()->user()->department_id;

        $mdrs = Mdr::where('year', $year)
        ->where('month', $month)
        ->where('department_id', $departmentId)
        ->first();
        
        if ($mdrs)
        {
            $mdrs->status = 'Draft';
            $mdrs->department_id = $departmentId;
            $mdrs->year = $year;
            $mdrs->month = $month;
            $mdrs->save();
        }
        else
        {
            $mdrs = new Mdr;
            $mdrs->status = 'Draft';
            $mdrs->department_id = auth()->user()->department_id;
            $mdrs->year = date('Y', strtotime($request->year_and_month));
            $mdrs->month = date('m', strtotime($request->year_and_month));
            $mdrs->innovation_scores = 0;
            $mdrs->save();
            
            DepartmentalGoals::where('year', date('Y', strtotime($request->year_and_month)))->where('month', date('m', strtotime($request->year_and_month)))->where('department_id', auth()->user()->department_id)->update(['mdr_id' => $mdrs->id]);

            $mdrs->save();

        }
        $history = new AcceptanceHistory();
        $history->user_id = auth()->user()->id;
        $history->action = "Saved as Draft";
        $history->mdr_id = $mdrs->id;
        $history->save();

        Alert::success('Successfully Submitted')->persistent('Dismiss');
        return redirect('mdr');
    }

    public function deleteDeptHeadAttachment($id)
    {
        $attachment = Attachments::find($id);

        if (!$attachment) {
            return back()->with('error', 'Attachment not found.');
        }

        $attachment->delete();

        return back()->with('success', 'Attachment deleted successfully.');
    }

    public function iaView(Request $request) 
    {
        $mdrs = Mdr::where('department_id', '20')->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

            return view('special_access.department_mdr', array(
                'mdrs' => $mdrs,
            )
        );

    }

    public function iaViewEdit(Request $request) {
        return $this->editMdrPeriod($request, '20', 'edit_mdr_audit');
    }

    private function editMdrPeriod(Request $request, $departmentId, $editRoute)
    {
        $yearAndMonth = $request->input('yearAndMonth', date('Y-m'));
        $year = date('Y', strtotime($yearAndMonth));
        $month = date('m', strtotime($yearAndMonth));
        $period = Carbon::createFromFormat('Y-m', $year.'-'.$month)->startOfMonth();
        $navigation = $this->mdrNavigation($departmentId, $year, $month);

        $viewData = [
            'yearAndMonth' => $period->format('Y-m'),
            'previousMdr' => $navigation['previous'],
            'nextMdr' => $navigation['next'],
            'editRoute' => $editRoute,
        ];

        $viewData['mdr'] = Mdr::with('departments', 'innovation', 'departmentalGoals')
            ->where('department_id', $departmentId)
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        if ($viewData['mdr']) {
            $viewData['departmentalGoals'] = DepartmentalGoals::where('department_id', $departmentId)
                ->where('year', $year)
                ->where('month', $month)
                ->get();
            $viewData['innovations'] = Innovation::where('department_id', $departmentId)
                ->where('year', $year)
                ->where('month', $month)
                ->get();
            $viewData['department_kpis'] = DepartmentKpi::where('department_id', $departmentId)
                ->where('status', 'Active')
                ->orderBy('name', 'asc')
                ->get();
        }

        return view('dept-head.edit-mdr', $viewData);
    }

    private function mdrNavigation($departmentId, $year, $month)
    {
        $previous = Mdr::where('department_id', $departmentId)
            ->where(function ($query) use ($year, $month) {
                $query->where('year', '<', $year)
                    ->orWhere(function ($query) use ($year, $month) {
                        $query->where('year', $year)
                            ->where('month', '<', (int) $month);
                    });
            })
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->first();

        $next = Mdr::where('department_id', $departmentId)
            ->where(function ($query) use ($year, $month) {
                $query->where('year', '>', $year)
                    ->orWhere(function ($query) use ($year, $month) {
                        $query->where('year', $year)
                            ->where('month', '>', (int) $month);
                    });
            })
            ->orderBy('year')
            ->orderBy('month')
            ->first();

        return [
            'previous' => $previous,
            'next' => $next,
        ];
    }
}
