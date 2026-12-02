<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Department;
use App\Admin\MdrGroup;
use App\DepartmentKpi;
use Illuminate\Support\Facades\DB; 
use App\DeptHead\DepartmentalGoals;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use RealRashid\SweetAlert\Facades\Alert;

class DepartmentKpiController extends Controller
{

    public function index(Request $request) 
    {
        $selectedMonth = $request->input('month', date('m'));
        $selectedYear = $request->input('year', date('Y'));
        $selectedDepartment = $request->department;
        
        $departmentList = Department::select('id', 'name', 'code')
            ->where('status', 'Active')
            ->get();

        $department_kpis = DB::table('departments as dept')
            ->join('department_kpis as kpi', 'dept.id', '=', 'kpi.department_id')
            ->select(
                'dept.id as department_id',
                'dept.name as department_name',
                'dept.code as department_code',
                'kpi.year',
                'kpi.month',
                DB::raw('COUNT(kpi.id) as total_kpi')
            )
            ->where('kpi.status', 'Active')
            ->when($selectedDepartment, function ($query, $selectedDepartment) {
                $query->where('kpi.department_id', $selectedDepartment);
            })
            ->when($request->filled('month'), function ($query) use ($request) {
                $query->where('kpi.month', $request->month);
            })
            ->when($request->filled('year'), function ($query) use ($request) {
                $query->where('kpi.year', $request->year);
            })
            ->groupBy(
                'dept.id',
                'dept.name',
                'dept.code',
                'kpi.year',
                'kpi.month'
            )
            ->orderBy('kpi.year', 'desc')
            ->orderBy('kpi.month', 'desc')
            ->orderBy('dept.name', 'asc')
            ->get();

        return view('admin.department_kpi', [
            'departmentList' => $departmentList,
            'department' => $request->department,
            'department_kpis' => $department_kpis,
            'selectedMonth' => $request->filled('month') 
                ? $request->month 
                : $selectedMonth,
            'selectedYear' => $request->filled('year') 
                ? $request->year 
                : $selectedYear,
        ]);
    }

    // department kpi list
    public function list(Request $request)
    {
        $selectedMonth = $request->input('month', date('m'));
        $selectedYear = $request->input('year', date('Y'));
        $selectedDepartment = $request->department;

        // Show fill-up department column
        $departmentList = Department::select('id', 'name', 'code')
            ->where('status', 'Active')
            ->get();

        $department_kpis = DepartmentKpi::with('mdr_group', 'department')
            ->when($selectedDepartment, function ($query, $selectedDepartment) {
                $query->where('department_id', $selectedDepartment);
            }, function ($query) {
                return $query->whereRaw('1 = 0');
            })
            ->when($request->filled('month'), function ($query) use ($request) {
                $query->where('month', $request->month);
            })
            ->when($request->filled('year'), function ($query) use ($request) {
                $query->where('year', $request->year);
            })
            ->orderBy('department_id', 'asc')
            ->get();

        return view('admin.department_kpi_list', [
            'departmentList' => $departmentList,
            'department' => $request->department,
            'department_kpis' => $department_kpis,
            'selectedMonth' => $request->filled('month') ? $request->month : $selectedMonth,
            'selectedYear' => $request->filled('year') ? $request->year : $selectedYear,
        ]);
    }
    public function addBulkDepartmentKpi(Request $request)
    {
        $departmentId = $request->query('department');
        $year = $request->query('year');
        $month = $request->query('month');

        if ($request->has('name')) {
            foreach ($request->name as $index => $name) {
                $kpiId = $request->id[$index] ?? null;

                // Find existing record by ID or create a new instance
                $mdrSetup = $kpiId ? DepartmentKpi::find($kpiId) : new DepartmentKpi;

                if (!$mdrSetup) {
                    $mdrSetup = new DepartmentKpi;
                }

                // Assign URL parameters
                $mdrSetup->department_id = $departmentId;
                $mdrSetup->year = $year;
                $mdrSetup->month = $month;

                // Assign field inputs from the row
                $mdrSetup->mdr_group_id = 1;
                $mdrSetup->name = $name;
                $mdrSetup->target = $request->target[$index] ?? null;
                $mdrSetup->weight = $request->weight[$index] ?? null;
                $mdrSetup->attachment_description = $request->attachment_description[$index] ?? null;
                
                if (isset($request->status[$index])) {
                    $mdrSetup->status = $request->status[$index];
                }

                $mdrSetup->save();
            }
        }

        Alert::success('Successfully Added')->persistent('Dismiss');
        return back();
    }

    public function duplicateBulkDepartmentKpi(Request $request)
    {
        $departmentId = $request->query('department');

        $targetMonth = $request->input('target_month');
        $targetYear = $request->input('target_year');

        // Check if KPIs already exist for the same department, year, and month
        $exists = DepartmentKpi::where('department_id', $departmentId)
            ->where('year', $targetYear)
            ->where('month', $targetMonth)
            ->exists();

        if ($exists) {
            Alert::warning('Already exists')->persistent('Dismiss');

            return redirect()->route('kpi.view', [
                'department' => $departmentId,
                'month' => str_pad($targetMonth, 2, '0', STR_PAD_LEFT),
                'year' => $targetYear,
            ]);
        }

        if ($request->has('selected_kpis') && is_array($request->selected_kpis)) {

            foreach ($request->selected_kpis as $kpiId) {

                $originalKpi = DepartmentKpi::find($kpiId);

                if ($originalKpi) {

                    $newKpi = new DepartmentKpi();

                    // Assign target period
                    $newKpi->department_id = $departmentId;
                    $newKpi->year = $targetYear;
                    $newKpi->month = $targetMonth;

                    // Copy KPI attributes
                    $newKpi->mdr_group_id = $originalKpi->mdr_group_id ?? 1;
                    $newKpi->name = $originalKpi->name;
                    $newKpi->target = $originalKpi->target;
                    $newKpi->weight = $originalKpi->weight;
                    $newKpi->attachment_description = $originalKpi->attachment_description;
                    // $newKpi->status = $originalKpi->status ?? 'Active';
                    $newKpi->status ='For Approval';

                    $newKpi->save();
                }
            }

            Alert::success('Successfully Duplicated')->persistent('Dismiss');

        } else {

            Alert::warning('No KPIs selected for duplication')->persistent('Dismiss');
        }

        return redirect()->route('kpi.view', [
            'department' => $departmentId,
            'month' => str_pad($targetMonth, 2, '0', STR_PAD_LEFT),
            'year' => $targetYear,
        ]);
    }

    public function addDepartmentKpi(Request $request) {

        $request->validate([
            'department' => 'required',
            'attachment_description' => 'nullable|string|max:50',
        ]);

        $mdrSetup = new DepartmentKpi;
        $mdrSetup->department_id = $request->department;
        $mdrSetup->mdr_group_id = 1;
        $mdrSetup->name = $request->kpiName;
        $mdrSetup->target = $request->target;
        $mdrSetup->attachment_description = $request->attachment_description;
        // $mdrSetup->status = "Active";
        $mdrSetup->status = "For Approval";
        $mdrSetup->month = $request->month;
        $mdrSetup->year = $request->year;
        $mdrSetup->weight = $request->weight;
        $mdrSetup->save();

        Alert::success('Successfully Added')->persistent('Dismiss');
        return back();
    }

    public function updateDepartmentKpi(Request $request, $id) {
    
        $request->validate([
            'department' => 'required',
            'attachment_description' => 'nullable|string|max:50',
        ]);

        $mdrSetup = DepartmentKpi::findOrFail($id);
        $mdrSetup->department_id = $request->department;
        $mdrSetup->mdr_group_id = 1;
        $mdrSetup->name = $request->kpiName;
        $mdrSetup->target = $request->target;
        $mdrSetup->attachment_description = $request->attachment_description;
        $mdrSetup->month = $request->month;
        $mdrSetup->year = $request->year;
        $mdrSetup->weight = $request->weight;
        $mdrSetup->save();

        Alert::success('Successfully Updated')->persistent('Dismiss');
        return back();
    }

    public function duplicateDepartmentKpiSave(Request $request, $id)
    {
        $original = DepartmentKpi::findOrFail($id);

        $duplicate = new DepartmentKpi;
        $duplicate->department_id = $request->department;
        $duplicate->mdr_group_id = $original->mdr_group_id;
        $duplicate->name = $request->kpiName;
        $duplicate->target = $request->target;
        $duplicate->attachment_description = $request->attachment_description;
        $duplicate->month = $request->month;
        $duplicate->year = $request->year;
        $duplicate->status = 'Active';
        $duplicate->save();

        Alert::success('Successfully duplicated for next month!')->persistent('Dismiss');
        return back();
    }


    public function deactivate($id) {
        $mdrSetup = DepartmentKpi::findOrFail($id);
        $mdrSetup->status = "Deactivation Approval";
        $mdrSetup->save();
        
        Alert::success("For Deactivation Request")->persistent('Dismiss');
        return back();
    }

    public function activate($id) {
        $mdrSetup = DepartmentKpi::findOrFail($id);
        $mdrSetup->status = "Activation Approval";
        $mdrSetup->save();
        
        Alert::success("For Activation Request")->persistent('Dismiss');
        return back();
    }

    public function disapprove_request($id)
    {
        $mdrSetup = DepartmentKpi::findOrFail($id);

        if ($mdrSetup->status == "Deactivation Approval") {
            $mdrSetup->status = "Active";
        } else {
            $mdrSetup->status = "Inactive";
        }

        $mdrSetup->save();

        Alert::success("Declined")->persistent('Dismiss');

        return back();
    }

    public function approve_request($id)
    {
        $mdrSetup = DepartmentKpi::findOrFail($id);

        if ($mdrSetup->status == "Deactivation Approval") {
            $mdrSetup->status = "Inactive";
        } else {
            $mdrSetup->status = "Active";
        }

        $mdrSetup->save();

        Alert::success("Approved")->persistent('Dismiss');

        return back();
    }

    public function department_kpi_approval(Request $request) 
    {
        $departmentList = Department::select('id', 'name', 'code')
            ->where('status', 'Active')
            ->get();

        $department_kpis = DB::table('departments as dept')
            ->join('department_kpis as kpi', 'dept.id', '=', 'kpi.department_id')
            ->select(
                'dept.id as department_id',
                'dept.name as department_name',
                'dept.code as department_code',
                'kpi.year',
                'kpi.month',
                DB::raw('COUNT(kpi.id) as total_kpi')
            )
            ->where('kpi.status', 'For Approval')
            ->orWhere('kpi.status', 'Activation Approval')
            ->orWhere('kpi.status', 'Deactivation Approval')
            ->groupBy(
                'dept.id',
                'dept.name',
                'dept.code',
                'kpi.year',
                'kpi.month'
            )
            // ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.kpi_setup_approval', [
            'departmentList' => $departmentList,
            'department' => $request->department,
            'department_kpis' => $department_kpis,
        ]);
    }

    public function department_kpi_approval_view(Request $request)
    {
        $selectedMonth = $request->input('month', date('m'));
        $selectedYear = $request->input('year', date('Y'));
        $selectedDepartment = $request->department;

        // Show fill-up department column
        $departmentList = Department::select('id', 'name', 'code')
            ->where('status', 'Active')
            ->get();

        $department_kpis = DepartmentKpi::with('mdr_group', 'department')
            ->whereIn('status', ['For Approval', 'Deactivation Approval', 'Activation Approval'])
            ->when($selectedDepartment, function ($query, $selectedDepartment) {
                $query->where('department_id', $selectedDepartment);
            }, function ($query) {
                return $query->whereRaw('1 = 0');
            })
            ->when($request->filled('month'), function ($query) use ($request) {
                $query->where('month', $request->month);
            })
            ->when($request->filled('year'), function ($query) use ($request) {
                $query->where('year', $request->year);
            })
            ->orderBy('department_id', 'asc')
            ->get();

        return view('admin.kpi_setup_approval_view', [
            'departmentList' => $departmentList,
            'department' => $request->department,
            'department_kpis' => $department_kpis,
            'selectedMonth' => $request->filled('month') ? $request->month : $selectedMonth,
            'selectedYear' => $request->filled('year') ? $request->year : $selectedYear,
        ]);
    }

    public function approve_all_request(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            Alert::warning('No pending KPI requests found.')->persistent('Dismiss');
            return back();
        }

        DB::transaction(function () use ($ids) {

            $departmentKpis = DepartmentKpi::whereIn('id', $ids)
                ->whereIn('status', [
                    'For Approval',
                    'Activation Approval',
                    'Deactivation Approval'
                ])
                ->get();

            foreach ($departmentKpis as $kpi) {

                if (in_array($kpi->status, ['For Approval', 'Activation Approval'])) {
                    $kpi->status = 'Active';
                } elseif ($kpi->status == 'Deactivation Approval') {
                    $kpi->status = 'Inactive';
                }

                $kpi->save();
            }
        });

        Alert::success('All selected KPI requests have been approved.')->persistent('Dismiss');

        return back();
    }

    public function disapprove_all_request(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            Alert::warning('No pending KPI requests found.')->persistent('Dismiss');
            return back();
        }

        DB::transaction(function () use ($ids) {

            $departmentKpis = DepartmentKpi::whereIn('id', $ids)
                ->whereIn('status', [
                    'For Approval',
                    'Activation Approval',
                    'Deactivation Approval'
                ])
                ->get();

            foreach ($departmentKpis as $kpi) {

                if (in_array($kpi->status, ['For Approval', 'Activation Approval'])) {
                    $kpi->status = 'Inactive';
                } elseif ($kpi->status == 'Deactivation Approval') {
                    $kpi->status = 'Active';
                }

                $kpi->save();
            }
        });

        Alert::success('All selected KPI requests have been disapproved.')->persistent('Dismiss');

        return back();
    }
}
