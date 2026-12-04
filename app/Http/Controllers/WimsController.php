<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\InventoryReportExporter;
use App\Services\StockService;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\ModuleAccess;
use Symfony\Component\HttpFoundation\Response;

class WimsController extends Controller
{
    private function saveNotifiedRecord(string $table,array $data): int {
        return DB::transaction(function()use($table,$data){
            $id=DB::table($table)->insertGetId($data);
            app(\App\Services\RecordEmailNotifications::class)->send($table,DB::table($table)->find($id),null,auth()->user());
            return $id;
        });
    }
    private function updateNotifiedRecord(string $table,int $id,array $data): void {
        DB::transaction(function()use($table,$id,$data){
            $before=DB::table($table)->lockForUpdate()->find($id);
            abort_unless($before,404);
            DB::table($table)->where('id',$id)->update($data);
            if(isset($data['status']) && $before->status!==$data['status']){
                app(\App\Services\RecordEmailNotifications::class)->send($table,DB::table($table)->find($id),$before->status,auth()->user());
            }
        });
    }
    private function ref(string $prefix): string { return $prefix.'-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)),0,6)); }
    private function maintenanceComplaintRef(): string {
        $timestamp=now()->copy();
        do {
            $reference='MC-'.$timestamp->format('ymdHis');
            $timestamp->addSecond();
        } while(DB::table('complaints')->where('complaint_no',$reference)->exists());
        return $reference;
    }
    private function neighbourhoodComplaintRef(): string {
        $timestamp=now()->copy();
        do {
            $reference='NC-'.$timestamp->format('ymdHis');
            $timestamp->addSecond();
        } while(DB::table('tbl_neigbor_complaint')->where('complaint_no',$reference)->exists());
        return $reference;
    }
    private function jobOrderRef(): string {
        $timestamp=now()->copy();
        do {
            $reference='JO-'.$timestamp->format('ymdHis');
            $timestamp->addSecond();
        } while(DB::table('job_orders')->where('job_no',$reference)->exists());
        return $reference;
    }
    public function dashboard(Request $r) {
        if($r->user()->role==='president')return $this->presidentDashboard($r);
        if($r->user()->role==='homeowner')return $this->homeownerDashboard($r);
        $complaints=DB::table('complaints'); if($r->user()->role==='homeowner')$complaints->where('requester_id',$r->user()->id);
        return view('dashboard',['stats'=>['Open maintenance complaints'=>(clone $complaints)->whereNotIn('status',['closed','rejected','cancelled'])->count(),'Active jobs'=>DB::table('job_orders')->whereNotIn('status',['completed','verified','cancelled'])->count(),'Inventory items'=>DB::table('inventory_items')->where('is_active',1)->count(),'Low stock'=>DB::table('inventory_items')->whereColumn('quantity','<=','reorder_level')->count()],'recent'=>$complaints->latest()->get()]);
    }
    private function homeownerDashboard(Request $r) {
        $filters=$r->validate(['submitted_search'=>'nullable|string|max:255','maintenance_search'=>'nullable|string|max:255']);
        $submittedSearch=trim($filters['submitted_search'] ?? '');
        $maintenanceSearch=trim($filters['maintenance_search'] ?? '');
        $collected=(float)DB::table('tbl_monthly_fee')->whereRaw('LOWER(status) = ?',['paid'])->sum('amount');
        $activityCosts=(float)DB::table('president_activities')->sum('cost');
        $pendingFees=(float)DB::table('tbl_monthly_fee')->where('user_id',$r->user()->id)
            ->whereIn(DB::raw('LOWER(status)'),['unpaid','overdue'])->sum('amount');
        $submittedComplaints=DB::table('tbl_neigbor_complaint')->where('requester_id',$r->user()->id)
            ->when($submittedSearch !== '',fn($query)=>$query->where(function($search)use($submittedSearch){
                $search->where('complaint_no','like','%'.$submittedSearch.'%')->orWhere('title','like','%'.$submittedSearch.'%')->orWhere('location','like','%'.$submittedSearch.'%');
            }))
            ->latest('id')->paginate(10,['*'],'submitted_page')->withQueryString();
        $maintenanceComplaints=DB::table('complaints as c')->where('c.requester_id',$r->user()->id)
            ->when($maintenanceSearch !== '',fn($query)=>$query->where(function($search)use($maintenanceSearch){
                $search->where('c.complaint_no','like','%'.$maintenanceSearch.'%')->orWhere('c.title','like','%'.$maintenanceSearch.'%')->orWhere('c.location','like','%'.$maintenanceSearch.'%');
            }))
            ->select('c.*')->addSelect(['job_status'=>DB::table('job_orders as j')->select('j.status')
                ->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1)])
            ->latest('c.id')->paginate(10,['*'],'maintenance_page')->withQueryString();
        return view('homeowner.dashboard',compact('collected','activityCosts','pendingFees','submittedComplaints','maintenanceComplaints','submittedSearch','maintenanceSearch')
            +['availableFunds'=>$collected-$activityCosts]);
    }
    private function presidentDashboard(Request $r) {
        $building=$this->presidentBuilding($r->user());
        $paidFees=DB::table('tbl_monthly_fee as f')->join('users as u','u.id','=','f.user_id')->join('building_rooms as br','br.id','=','u.room_id')->join('building_floors as bf','bf.id','=','br.floor_id')->where('bf.building_id',$building?->id ?? 0);
        $collected=(float)(clone $paidFees)->whereRaw('LOWER(f.status) = ?',['paid'])->sum('f.amount');
        $activityCosts=(float)DB::table('president_activities')->sum('cost');
        $complaintCount=DB::table('tbl_neigbor_complaint')->count();
        $complaints=DB::table('tbl_neigbor_complaint as c')->join('users as u','u.id','=','c.requester_id')
            ->select('c.*','u.name as requester')
            ->addSelect([
                'evidence_id'=>$this->latestEvidenceId('neighbour_complaint','c.id'),
                'completion_evidence_id'=>$this->latestEvidenceId('neighbour_complaint_completion','c.id'),
            ])
            ->latest('c.id')->get();
        $unpaidFees=DB::table('tbl_monthly_fee as f')->join('users as u','u.id','=','f.user_id')->join('building_rooms as br','br.id','=','u.room_id')->join('building_floors as bf','bf.id','=','br.floor_id')->where('bf.building_id',$building?->id ?? 0)
            ->whereIn(DB::raw('LOWER(f.status)'),['unpaid','overdue'])
            ->select('f.id','f.billing_month','f.amount','f.due_date','f.status','u.name as homeowner','u.unit_no')
            ->orderBy('f.due_date')->get();
        $activities=DB::table('president_activities as a')->join('users as u','u.id','=','a.created_by')
            ->select('a.*','u.name as created_by_name')->orderByDesc('a.activity_date')->orderByDesc('a.id')->get();
        return view('president.dashboard',compact('collected','activityCosts','complaintCount','complaints','unpaidFees','activities','building')+['availableFunds'=>$collected-$activityCosts]);
    }
    public function complaints(Request $r) {
        $dateToRules=['nullable','date'];
        if($r->filled('date_from'))$dateToRules[]='after_or_equal:date_from';
        $filters=$r->validate([
            'date_from'=>'nullable|date',
            'date_to'=>$dateToRules,
            'location'=>'nullable|string|max:255',
            'requester_id'=>'nullable|integer|exists:users,id',
            'status'=>['nullable',Rule::in(['submitted','job_order','completed'])],
        ]);
        $q=DB::table('complaints as c')->join('users as u','u.id','=','c.requester_id')->leftJoin('categories as x','x.id','=','c.category_id')->select('c.*','u.name as requester','x.name as category')
            ->addSelect([
                'photo_id'=>$this->latestEvidenceId('complaint','c.id'),
                'job_id'=>DB::table('job_orders as j')->select('j.id')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1),
                'job_status'=>DB::table('job_orders as j')->select('j.status')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1),
                'completion_evidence_id'=>DB::table('tbl_evidence as e')->select('e.id')
                    ->join('job_orders as j','j.id','=','e.record_id')
                    ->where('e.record_type','job_order')
                    ->whereColumn('j.complaint_id','c.id')
                    ->whereIn('j.status',['completed','verified'])
                    ->latest('e.id')->limit(1),
            ]);
        if($r->user()->role==='homeowner')$q->where('c.requester_id',$r->user()->id);
        if(!empty($filters['date_from']))$q->whereDate('c.created_at','>=',$filters['date_from']);
        if(!empty($filters['date_to']))$q->whereDate('c.created_at','<=',$filters['date_to']);
        if(!empty($filters['location']))$q->where('c.location','like','%'.trim($filters['location']).'%');
        if(!empty($filters['requester_id']))$q->where('c.requester_id',$filters['requester_id']);
        if(!empty($filters['status'])){
            if($filters['status']==='submitted')$q->whereNotExists(fn($job)=>$job->selectRaw('1')->from('job_orders as filtered_job')->whereColumn('filtered_job.complaint_id','c.id'));
            elseif($filters['status']==='completed')$q->whereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as filtered_job')->whereColumn('filtered_job.complaint_id','c.id')->whereIn('filtered_job.status',['completed','verified']));
            else $q->whereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as filtered_job')->whereColumn('filtered_job.complaint_id','c.id')->whereNotIn('filtered_job.status',['completed','verified']));
        }
        $requesters=DB::table('users as u')->join('complaints as c','c.requester_id','=','u.id')->select('u.id','u.name')->distinct()->orderBy('u.name');
        if($r->user()->role==='homeowner')$requesters->where('u.id',$r->user()->id);
        return view('complaints.index',[
            'complaints'=>$q->orderByDesc('c.created_at')->orderByDesc('c.id')->paginate(20)->withQueryString(),
            'requesters'=>$requesters->get(),
        ]);
    }
    public function storeComplaint(Request $r) {
        $d=$r->validate(['location'=>'required|max:255','description'=>'required|max:5000','evidence'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120'],['evidence.max'=>'Photo evidence must not exceed 5 MB.']);
        $file=$r->file('evidence'); unset($d['evidence']);
        DB::transaction(function()use($d,$file,$r){
            $id=$this->saveNotifiedRecord('complaints',[...$d,'title'=>'Maintenance complaint','complaint_no'=>$this->maintenanceComplaintRef(),'requester_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
            if($file)$this->storeEvidence($file,'complaint',$id,$r->user()->id);
        });
        return back()->with('success','Maintenance complaint submitted.');
    }
    public function reviewComplaint(Request $r,int $id) {
        $d=$r->validate(['status'=>'required|in:under_review,approved,rejected,closed','review_notes'=>'nullable|max:1000']); $this->updateNotifiedRecord('complaints',$id,[...$d,'reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]); return back()->with('success','Complaint reviewed.');
    }
    public function neighbourhoodComplaints(Request $r) {
        $dateToRules=['nullable','date'];
        if($r->filled('date_from'))$dateToRules[]='after_or_equal:date_from';
        $filters=$r->validate([
            'date_from'=>'nullable|date',
            'date_to'=>$dateToRules,
            'location'=>'nullable|string|max:255',
            'requester_id'=>'nullable|integer|exists:users,id',
            'status'=>['nullable',Rule::in(['submitted','completed'])],
        ]);
        $q=DB::table('tbl_neigbor_complaint as c')->join('users as u','u.id','=','c.requester_id')->select('c.*','u.name as requester')
            ->addSelect([
                'evidence_id'=>$this->latestEvidenceId('neighbour_complaint','c.id'),
                'completion_evidence_id'=>$this->latestEvidenceId('neighbour_complaint_completion','c.id'),
            ]);
        if($r->user()->role==='homeowner')$q->where('c.requester_id',$r->user()->id);
        if(!empty($filters['date_from']))$q->whereDate('c.created_at','>=',$filters['date_from']);
        if(!empty($filters['date_to']))$q->whereDate('c.created_at','<=',$filters['date_to']);
        if(!empty($filters['location']))$q->where('c.location','like','%'.trim($filters['location']).'%');
        if(!empty($filters['requester_id']))$q->where('c.requester_id',$filters['requester_id']);
        if(!empty($filters['status'])){
            if($filters['status']==='completed')$q->whereIn('c.status',['completed','resolved']);
            else $q->whereNotIn('c.status',['completed','resolved']);
        }
        $requesters=DB::table('users as u')->join('tbl_neigbor_complaint as c','c.requester_id','=','u.id')->select('u.id','u.name')->distinct()->orderBy('u.name');
        if($r->user()->role==='homeowner')$requesters->where('u.id',$r->user()->id);
        return view('neighbourhood-complaints.index',[
            'complaints'=>$q->orderByDesc('c.created_at')->orderByDesc('c.id')->paginate(20)->withQueryString(),
            'requesters'=>$requesters->get(),
        ]);
    }
    public function storeNeighbourhoodComplaint(Request $r) {
        $d=$r->validate(['location'=>'required|max:255','description'=>'required|max:5000','evidence'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120'],['evidence.max'=>'Photo evidence must not exceed 5 MB.']);
        $file=$r->file('evidence'); unset($d['evidence']);
        DB::transaction(function()use($d,$file,$r){
            $id=$this->saveNotifiedRecord('tbl_neigbor_complaint',[...$d,'title'=>'Homeowner complaint','complaint_no'=>$this->neighbourhoodComplaintRef(),'requester_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
            if($file)$this->storeEvidence($file,'neighbour_complaint',$id,$r->user()->id);
        });
        return back()->with('success','Homeowner complaint submitted.');
    }
    public function reviewNeighbourhoodComplaint(Request $r,int $id) {
        $d=$r->validate(['status'=>'required|in:under_review,rejected','review_notes'=>'nullable|max:2000']);
        $this->updateNotifiedRecord('tbl_neigbor_complaint',$id,[...$d,'reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Homeowner complaint updated.');
    }
    public function completeNeighbourhoodComplaint(Request $r,int $id) {
        $d=$r->validate(['review_notes'=>'nullable|string|max:2000','evidence'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120'],['evidence.max'=>'Photo evidence must not exceed 5 MB.']);
        $complaint=DB::table('tbl_neigbor_complaint')->find($id);
        abort_unless($complaint,404);
        if(in_array(strtolower((string)$complaint->status),['completed','resolved'],true))throw ValidationException::withMessages(['status'=>'This homeowner complaint is already completed.']);
        $file=$r->file('evidence');
        DB::transaction(function()use($d,$file,$id,$r){
            $this->updateNotifiedRecord('tbl_neigbor_complaint',$id,['status'=>'completed','review_notes'=>$d['review_notes']??null,'reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);
            $this->storeEvidence($file,'neighbour_complaint_completion',$id,$r->user()->id);
        });
        return back()->with('success','Homeowner complaint completed.');
    }
    public function storePresidentActivity(Request $r) {
        $d=$r->validate(['title'=>'required|string|max:255','description'=>'nullable|string|max:2000','activity_date'=>'required|date','cost'=>'required|numeric|min:0.01']);
        DB::transaction(function()use($d,$r){
            $collected=(float)DB::table('tbl_monthly_fee')->whereRaw('LOWER(status) = ?',['paid'])->lockForUpdate()->get(['amount'])->sum('amount');
            $spent=(float)DB::table('president_activities')->lockForUpdate()->get(['cost'])->sum('cost');
            if((float)$d['cost']>$collected-$spent)throw ValidationException::withMessages(['cost'=>'Activity cost cannot exceed the available funds.']);
            DB::table('president_activities')->insert([...$d,'created_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('success','President activity created and its cost deducted from available funds.');
    }
    public function jobs(Request $r) {
        if($r->user()->role==='maintenance')return $this->maintenanceJobDashboard($r);
        $dateToRules=['nullable','date'];
        if($r->filled('date_from'))$dateToRules[]='after_or_equal:date_from';
        $filters=$r->validate([
            'date_from'=>'nullable|date',
            'date_to'=>$dateToRules,
            'status'=>['nullable',Rule::in(['job_order','completed'])],
            'requester_id'=>'nullable|integer|exists:users,id',
            'location'=>'nullable|string|max:255',
        ]);
        $latestJobId=fn()=>DB::table('job_orders as j')->select('j.id')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1);
        $q=DB::table('complaints as c')->join('users as requester','requester.id','=','c.requester_id')
            ->select('c.id','c.complaint_no','c.location','c.description','c.status','c.created_at','requester.name as requester')
            ->addSelect([
                'photo_id'=>$this->latestEvidenceId('complaint','c.id'),
                'job_id'=>$latestJobId(),
                'job_no'=>DB::table('job_orders as j')->select('j.job_no')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1),
                'job_status'=>DB::table('job_orders as j')->select('j.status')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1),
                'technician_type'=>DB::table('job_orders as j')->select('j.technician_type')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1),
                'assigned_technician'=>DB::table('job_orders as j')->join('users as technician','technician.id','=','j.assigned_to')->select('technician.name')->whereColumn('j.complaint_id','c.id')->latest('j.id')->limit(1),
                'completion_evidence_id'=>DB::table('tbl_evidence as e')->select('e.id')
                    ->join('job_orders as j','j.id','=','e.record_id')
                    ->where('e.record_type','job_order')->whereColumn('j.complaint_id','c.id')
                    ->whereIn('j.status',['completed','verified'])->latest('e.id')->limit(1),
            ]);
        if($r->user()->role==='maintenance')$q->whereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as assigned_job')->whereColumn('assigned_job.complaint_id','c.id')->where('assigned_job.assigned_to',$r->user()->id));
        if(!empty($filters['date_from']))$q->whereDate('c.created_at','>=',$filters['date_from']);
        if(!empty($filters['date_to']))$q->whereDate('c.created_at','<=',$filters['date_to']);
        if(!empty($filters['requester_id']))$q->where('c.requester_id',$filters['requester_id']);
        if(!empty($filters['location']))$q->where('c.location','like','%'.trim($filters['location']).'%');
        if(!empty($filters['status'])){
            if($filters['status']==='completed')$q->whereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as filtered_job')->whereColumn('filtered_job.complaint_id','c.id')->whereIn('filtered_job.status',['completed','verified']));
            else $q->whereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as filtered_job')->whereColumn('filtered_job.complaint_id','c.id')->whereNotIn('filtered_job.status',['completed','verified']));
        }
        return view('jobs.index',[
            'complaints'=>$q->orderByDesc('c.created_at')->orderByDesc('c.id')->paginate(20)->withQueryString(),
            'requesters'=>DB::table('users as u')->join('complaints as c','c.requester_id','=','u.id')->select('u.id','u.name')->distinct()->orderBy('u.name')->get(),
        ]);
    }
    private function maintenanceJobDashboard(Request $r) {
        $dateToRules=['nullable','date'];
        if($r->filled('date_from'))$dateToRules[]='after_or_equal:date_from';
        $filters=$r->validate([
            'date_from'=>'nullable|date',
            'date_to'=>$dateToRules,
            'status'=>['nullable',Rule::in(['job_order','completed'])],
            'location'=>'nullable|string|max:255',
        ]);
        $q=DB::table('job_orders as j')->join('complaints as c','c.id','=','j.complaint_id')->join('users as technician','technician.id','=','j.assigned_to')
            ->select('j.id','j.job_no','j.status','j.assigned_to','j.technician_type','j.created_at','j.completed_at','j.completion_notes','c.status as complaint_status','c.location','c.description','technician.name as assigned_technician')
            ->addSelect([
                'photo_id'=>$this->latestEvidenceId('complaint','c.id'),
                'completion_evidence_id'=>$this->latestEvidenceId('job_order','j.id'),
            ]);
        if(!empty($filters['date_from']))$q->whereDate('j.created_at','>=',$filters['date_from']);
        if(!empty($filters['date_to']))$q->whereDate('j.created_at','<=',$filters['date_to']);
        if(!empty($filters['location']))$q->where('c.location','like','%'.trim($filters['location']).'%');
        if(!empty($filters['status'])){
            if($filters['status']==='completed')$q->whereIn('j.status',['completed','verified']);
            else $q->whereNotIn('j.status',['completed','verified','cancelled']);
        }
        return view('jobs.maintenance-dashboard',[
            'jobs'=>$q->orderByRaw("CASE WHEN j.status IN ('completed','verified','cancelled') THEN 1 ELSE 0 END")
                ->orderByDesc('j.id')->paginate(20)->withQueryString(),
        ]);
    }
    public function storeJob(Request $r) {
        $d=$r->validate(['complaint_id'=>'required|exists:complaints,id','technician_type'=>['required',Rule::in(['aircon','plumbing','electrical'])],'instructions'=>'required|max:2000','scheduled_date'=>'required|date|after_or_equal:today']);
        if(DB::table('job_orders')->where('complaint_id',$d['complaint_id'])->exists())throw ValidationException::withMessages(['complaint_id'=>'A job order already exists for this maintenance complaint.']);
        $complaint=DB::table('complaints')->find($d['complaint_id']);
        $technician=$this->technicianFor($d['technician_type']);
        if(!$technician)throw ValidationException::withMessages(['technician_type'=>'No active maintenance technician is available.']);
        DB::transaction(function()use($d,$complaint,$technician,$r){
            $this->saveNotifiedRecord('job_orders',[...$d,'assigned_to'=>$technician->id,'title'=>'Maintenance - '.$complaint->location,'job_no'=>$this->jobOrderRef(),'assigned_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
            $this->updateNotifiedRecord('complaints',$d['complaint_id'],['status'=>'in_progress','updated_at'=>now()]);
        });
        return back()->with('success','Job order created.');
    }
    private function technicianFor(string $type): ?User {
        $keywords=match($type){'aircon'=>['aircon','air con','hvac'],'plumbing'=>['plumb'],'electrical'=>['elect'],'default'=>[]};
        $technicians=User::where('role','maintenance')->where('is_active',1);
        $specialist=(clone $technicians)->where(function($q)use($keywords){foreach($keywords as $keyword)$q->orWhere('name','like','%'.$keyword.'%');})->first();
        return $specialist??$technicians->orderBy('name')->first();
    }
    public function updateJob(Request $r,int $id) {
        $existingJob=DB::table('job_orders')->find($id);
        abort_unless($existingJob,404);
        abort_if($r->user()->role==='maintenance' && (int)$existingJob->assigned_to!==$r->user()->id,403);
        $d=$r->validate(['status'=>'required|in:accepted,in_progress,on_hold,completed,verified,cancelled','completion_notes'=>'nullable|max:2000','evidence'=>'required_if:status,completed|image|mimes:jpg,jpeg,png,webp|max:5120'],['evidence.max'=>'Photo evidence must not exceed 5 MB.']);
        $file=$r->file('evidence'); unset($d['evidence']);
        $extra=[]; if($d['status']==='in_progress')$extra['started_at']=now(); if($d['status']==='completed')$extra['completed_at']=now();
        DB::transaction(function()use($d,$extra,$id,$r,$file){
            $job=DB::table('job_orders')->select('complaint_id')->find($id);
            abort_unless($job,404);
            $this->updateNotifiedRecord('job_orders',$id,[...$d,...$extra,'updated_at'=>now()]);
            DB::table('maintenance_logs')->insert(['job_order_id'=>$id,'user_id'=>$r->user()->id,'status'=>$d['status'],'notes'=>$d['completion_notes']??null,'created_at'=>now(),'updated_at'=>now()]);
            if($file)$this->storeEvidence($file,'job_order',$id,$r->user()->id);
            if($job->complaint_id && in_array($d['status'],['completed','verified'],true))$this->updateNotifiedRecord('complaints',$job->complaint_id,['status'=>'completed','updated_at'=>now()]);
        });
        return back()->with('success','Job status updated.');
    }
    public function completeJob(Request $r,int $id) {
        $job=DB::table('job_orders')->find($id);
        abort_unless($job,404);
        abort_unless((int)$job->assigned_to===$r->user()->id,403);
        if(in_array(strtolower((string)$job->status),['completed','verified'],true))throw ValidationException::withMessages(['status'=>'This job order is already completed.']);
        $d=$r->validate([
            'date_completed'=>'required|date|before_or_equal:today',
            'action_taken'=>'required|string|max:2000',
            'evidence'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ],['evidence.max'=>'Photo evidence must not exceed 5 MB.']);
        $file=$r->file('evidence');
        DB::transaction(function()use($job,$id,$r,$d,$file){
            $this->updateNotifiedRecord('job_orders',$id,['status'=>'completed','completed_at'=>$d['date_completed'],'completion_notes'=>$d['action_taken'],'updated_at'=>now()]);
            DB::table('maintenance_logs')->insert(['job_order_id'=>$id,'user_id'=>$r->user()->id,'status'=>'completed','notes'=>$d['action_taken'],'created_at'=>now(),'updated_at'=>now()]);
            $this->storeEvidence($file,'job_order',$id,$r->user()->id);
            if($job->complaint_id)$this->updateNotifiedRecord('complaints',$job->complaint_id,['status'=>'completed','updated_at'=>now()]);
        });
        return back()->with('success','Job order completed.');
    }
    public function showEvidence(Request $r,int $id): Response {
        $evidence=DB::table('tbl_evidence')->find($id);
        abort_unless($evidence,404);
        abort_unless($this->canViewEvidence($r,$evidence),403);
        return response($evidence->file_data,200,[
            'Content-Type'=>$evidence->mime_type,
            'Content-Length'=>(string)$evidence->file_size,
            'Content-Disposition'=>'inline; filename="'.addcslashes(basename($evidence->original_name),'"\\').'"',
            'X-Content-Type-Options'=>'nosniff',
            'Cache-Control'=>'private, max-age=3600',
        ]);
    }
    private function latestEvidenceId(string $recordType,string $recordColumn) {
        return DB::table('tbl_evidence')->select('id')->where('record_type',$recordType)->whereColumn('record_id',$recordColumn)->latest('id')->limit(1);
    }
    private function storeEvidence($file,string $recordType,int $recordId,int $userId): void {
        $originalName=preg_replace('/[\x00-\x1F\x7F]/','',basename($file->getClientOriginalName()))?:'evidence';
        DB::table('tbl_evidence')->insert(['record_type'=>$recordType,'record_id'=>$recordId,'uploaded_by'=>$userId,'original_name'=>$originalName,'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize(),'file_data'=>$file->get(),'created_at'=>now(),'updated_at'=>now()]);
    }
    private function canViewEvidence(Request $r,object $evidence): bool {
        $user=$r->user();
        if($user->hasRole('admin','president'))return true;
        if($user->role==='maintenance')return match($evidence->record_type){
            'complaint'=>DB::table('complaints as c')->where('c.id',$evidence->record_id)->whereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as j')->whereColumn('j.complaint_id','c.id'))->exists(),
            'job_order'=>DB::table('job_orders')->where('id',$evidence->record_id)->exists(),
            default=>false,
        };
        return match($evidence->record_type){
            'complaint'=>DB::table('complaints as c')->where('c.id',$evidence->record_id)
                ->where(fn($q)=>$q->where('c.requester_id',$user->id)->orWhereExists(fn($job)=>$job->selectRaw('1')->from('job_orders as j')->whereColumn('j.complaint_id','c.id')->where('j.assigned_to',$user->id)))->exists(),
            'neighbour_complaint'=>DB::table('tbl_neigbor_complaint')->where('id',$evidence->record_id)->where('requester_id',$user->id)->exists(),
            'neighbour_complaint_completion'=>DB::table('tbl_neigbor_complaint')->where('id',$evidence->record_id)->where('requester_id',$user->id)->exists(),
            'job_order'=>DB::table('job_orders as j')->leftJoin('complaints as c','c.id','=','j.complaint_id')->where('j.id',$evidence->record_id)
                ->where(fn($q)=>$q->where('j.assigned_to',$user->id)->orWhere('c.requester_id',$user->id))->exists(),
            default=>false,
        };
    }
    public function inventory(Request $r) {
        $categories=DB::table('categories')->where('type','inventory')->orderBy('name')->get();
        $categories->each(function($category){
            $category->sku_prefix=$this->skuPrefix($category);
            $category->next_sku=$this->nextSku($category->sku_prefix);
        });
        $itemsQuery=DB::table('inventory_items as i')->leftJoin('categories as c','c.id','=','i.category_id')->select('i.*','c.name as category')->where('i.is_active',1);
        if($r->filled('category'))$itemsQuery->where('i.category_id',$r->integer('category'));
        if($r->filled('item')){
            $search=trim($r->string('item')->toString());
            $itemsQuery->where(fn($q)=>$q->where('i.name','like',"%{$search}%")->orWhere('i.sku','like',"%{$search}%")->orWhere('i.brand','like',"%{$search}%"));
        }
        $items=$itemsQuery->orderBy('i.name')->paginate(20)->withQueryString();
        $categorySummary=DB::table('inventory_items as i')->leftJoin('categories as c','c.id','=','i.category_id')
            ->selectRaw("COALESCE(c.name, 'Uncategorized') as category, COALESCE(SUM(i.quantity),0) as on_hand, COALESCE(SUM(i.reorder_level),0) as reorder")
            ->where('i.is_active',1)->groupBy('c.id','c.name')->orderBy('category')->get();
        return view('inventory.index',[
            'items'=>$items,
            'categories'=>$categories,
            'categorySummary'=>$categorySummary,
            'stockItems'=>DB::table('inventory_items')->where('is_active',1)->orderBy('name')->get(),
        ]);
    }
    public function inventoryHistory(int $id) {
        $item=DB::table('inventory_items')->where('is_active',1)->find($id);
        abort_unless($item,404);
        $transactions=DB::table('stock_transactions as s')->leftJoin('users as u','u.id','=','s.performed_by')
            ->where('s.item_id',$id)->select('s.reference_no','s.transaction_type','s.quantity','s.unit_cost','s.remarks','s.created_at','u.name as performed_by')
            ->latest('s.id')->get();
        return response()->json(['item'=>['sku'=>$item->sku,'name'=>$item->name,'unit'=>$item->unit],'transactions'=>$transactions]);
    }
    public function storeItem(Request $r) {
        $d=$r->validate(['name'=>'required|max:255','brand'=>'required|max:100','category_id'=>['required',Rule::exists('categories','id')->where(fn($q)=>$q->where('type','inventory'))],'unit'=>'required|max:30','location'=>'nullable|max:255','reorder_level'=>'required|numeric|min:0','unit_cost'=>'required|numeric|min:0']);
        DB::transaction(function()use(&$d,$r){
            $category=DB::table('categories')->find($d['category_id']);
            if(!$category)throw ValidationException::withMessages(['category_id'=>'Selected category was not found.']);
            $d['sku']=$this->nextSku($this->skuPrefix($category),true);
            $id=DB::table('inventory_items')->insertGetId([...$d,'created_at'=>now(),'updated_at'=>now()]);
            app(\App\Services\LowStockNotifications::class)->send(DB::table('inventory_items')->find($id),null,$r->user()->id);
        });
        return back()->with('success','Item created.');
    }
    private function skuPrefix(object $category): string {
        return match(strtolower($category->type.'|'.$category->name)){
            'inventory|nails'=>'NAI',
            'inventory|cement'=>'CEM',
            'inventory|halloblacks'=>'HAL',
            'inventory|wires'=>'WIR',
            'inventory|fillets'=>'FIL',
            'maintenance|common area'=>'MCA',
            'maintenance|electrical'=>'MEL',
            'maintenance|plumbing'=>'MPL',
            'maintenance|structural'=>'MST',
            default=>throw ValidationException::withMessages(['category_id'=>'Selected category does not have an SKU prefix configured.']),
        };
    }
    private function nextSku(string $prefix,bool $lock=false): string {
        $query=DB::table('inventory_items')->where('sku','like',$prefix.'-%');
        if($lock)$query->lockForUpdate();
        $highest=$query->pluck('sku')->reduce(function($max,$sku)use($prefix){
            return preg_match('/^'.preg_quote($prefix,'/').'-(\d+)$/',$sku,$matches)?max($max,(int)$matches[1]):$max;
        },0);
        return sprintf('%s-%04d',$prefix,$highest+1);
    }
    public function stock(Request $r,StockService $stock) { $d=$r->validate(['item_id'=>'required|exists:inventory_items,id','transaction_type'=>'required|in:receive,issue,return,adjust_in,adjust_out','quantity'=>'required|numeric|min:0.01','unit_cost'=>'nullable|numeric|min:0','remarks'=>'nullable|max:255']); $stock->transact($d,$r->user()->id); return back()->with('success','Stock transaction recorded.'); }
    public function reports(Request $r) { return view('reports.index',$this->inventoryReport($r)); }
    public function exportInventoryReport(Request $r,string $format,InventoryReportExporter $exporter) {
        abort_unless(in_array($format,['pdf','excel'],true),404);
        $report=$this->inventoryReport($r);
        $filename='inventory-report-'.$report['period'].'-'.$report['reportDate'];
        if($format==='pdf')return response($exporter->pdf($report),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.$filename.'.pdf"']);
        return response($exporter->excel($report),200,['Content-Type'=>'application/vnd.ms-excel; charset=UTF-8','Content-Disposition'=>'attachment; filename="'.$filename.'.xls"']);
    }
    private function inventoryReport(Request $r): array {
        $filters=$r->validate(['period'=>['nullable',Rule::in(['daily','weekly','monthly'])],'report_date'=>'nullable|regex:/^\d{4}-\d{2}(-\d{2})?$/']);
        $period=$filters['period'] ?? 'daily';
        $inputDate=$filters['report_date'] ?? now()->format($period==='monthly'?'Y-m':'Y-m-d');
        if($period==='monthly' && preg_match('/^\d{4}-\d{2}$/',$inputDate))$inputDate.='-01';
        try {$anchor=Carbon::createFromFormat('Y-m-d',$inputDate);} catch(\Throwable) { throw ValidationException::withMessages(['report_date'=>'Choose a valid report date.']); }
        [$start,$end]=match($period){
            'weekly'=>[$anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),$anchor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay()],
            'monthly'=>[$anchor->copy()->startOfMonth()->startOfDay(),$anchor->copy()->endOfMonth()->endOfDay()],
            default=>[$anchor->copy()->startOfDay(),$anchor->copy()->endOfDay()],
        };
        $transactions=DB::table('stock_transactions as s')->join('inventory_items as i','i.id','=','s.item_id')->leftJoin('categories as c','c.id','=','i.category_id')->leftJoin('users as u','u.id','=','s.performed_by')
            ->whereBetween('s.created_at',[$start,$end])->select('s.reference_no','s.transaction_type','s.quantity','s.unit_cost','s.remarks','s.created_at','i.sku','i.name as item_name','i.unit','c.name as category','u.name as performed_by')
            ->orderByDesc('s.created_at')->orderByDesc('s.id')->get();
        $incoming=['opening','receive','return','adjust_in'];
        $transactions->each(function($transaction)use($incoming){
            $transaction->quantity=(float)$transaction->quantity;
            $transaction->unit_cost=(float)$transaction->unit_cost;
            $transaction->total=$transaction->quantity*$transaction->unit_cost;
            $transaction->is_incoming=in_array($transaction->transaction_type,$incoming,true);
        });
        $movementSummary=$transactions->groupBy(fn($transaction)=>$transaction->category ?: 'Uncategorized')->map(function($rows,$category){
            return (object)['category'=>$category,'received'=>$rows->where('is_incoming',true)->sum('quantity'),'issued'=>$rows->where('is_incoming',false)->sum('quantity')];
        })->values();
        $trend=$transactions->groupBy(fn($transaction)=>Carbon::parse($transaction->created_at)->format('Y-m-d'))->sortKeys()->map(function($rows,$day){
            return (object)['date'=>$day,'received'=>$rows->where('is_incoming',true)->sum('quantity'),'issued'=>$rows->where('is_incoming',false)->sum('quantity')];
        })->values();
        $summary=[
            'transactions'=>$transactions->count(),
            'received'=>$transactions->where('is_incoming',true)->sum('quantity'),
            'issued'=>$transactions->where('is_incoming',false)->sum('quantity'),
            'on_hand'=>(float)DB::table('inventory_items')->where('is_active',1)->sum('quantity'),
        ];
        $labels=['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'];
        return ['period'=>$period,'periodLabel'=>$labels[$period],'reportDate'=>$anchor->format('Y-m-d'),'reportInput'=>$period==='monthly'?$anchor->format('Y-m'):$anchor->format('Y-m-d'),'reportRange'=>$start->isSameDay($end)?$start->format('F j, Y'):$start->format('F j, Y').' - '.$end->format('F j, Y'),'transactions'=>$transactions,'movementSummary'=>$movementSummary,'trend'=>$trend,'summary'=>$summary];
    }
    public function users() {
        $users=User::query()->leftJoin('building_rooms as r','r.id','=','users.room_id')->leftJoin('building_floors as f','f.id','=','r.floor_id')->leftJoin('residential_buildings as b','b.id','=','f.building_id')
            ->select('users.*','b.name as resident_building')->latest('users.id')->get();
        $presidentBuildings=DB::table('residential_buildings')->whereNotNull('president_id')->orderBy('name')->get()->groupBy('president_id')
            ->map(fn($buildings)=>$buildings->pluck('name')->unique()->join(', '));
        foreach($users as $user) {
            ModuleAccess::ensureFor($user);
            $user->assigned_building=$presidentBuildings->get($user->id) ?: $user->resident_building;
        }
        return view('users.index',['users'=>$users]);
    }
    public function createUser() {
        return view('users.create',['rooms'=>$this->roomChoices()]);
    }
    public function storeUser(Request $r) {
        $d=$r->validate(['name'=>'required|max:255','email'=>'required|email|max:255|unique:users,email','password'=>'required|min:8','role'=>['required',Rule::in(['admin','president','homeowner','maintenance','inventory'])],'phone'=>'nullable|max:30','unit_no'=>'nullable|max:30','room_id'=>'nullable|exists:building_rooms,id']);
        if($r->user()->hasRole('president'))unset($d['room_id']);
        $d['email']=strtolower($d['email']);
        $d['password']=Hash::make($d['password']);
        DB::transaction(function()use($d,$r){$user=User::create($d);ModuleAccess::ensureFor($user);$this->saveAccess($r,$user);});
        return redirect()->route('users.index')->with('success','User account created.');
    }
    public function editUser(User $user) {
        return view('users.edit',['account'=>$user,'rooms'=>$this->roomChoices()]);
    }
    public function updateUser(Request $r,User $user) {
        $d=$r->validate(['name'=>'required|max:255','email'=>['required','email','max:255',Rule::unique('users','email')->ignore($user->id)],'password'=>'nullable|min:8','role'=>['required',Rule::in(['admin','president','homeowner','maintenance','inventory'])],'phone'=>'nullable|max:30','unit_no'=>'nullable|max:30','room_id'=>'nullable|exists:building_rooms,id']);
        if($r->user()->hasRole('president'))unset($d['room_id']);
        $d['email']=strtolower($d['email']);
        if(empty($d['password']))unset($d['password']); else $d['password']=Hash::make($d['password']);
        DB::transaction(function()use($d,$r,$user){$user->update($d);$this->saveAccess($r,$user);});
        return redirect()->route('users.index')->with('success','User account updated.');
    }
    public function updateUserAccess(Request $r,User $user) {
        abort(403,'Module access cannot be changed manually.');
    }
    private function saveAccess(Request $r,User $user): void {
        $access=ModuleAccess::ensureFor($user);
        $values=$user->wasChanged('role') ? ModuleAccess::defaultsFor($user->role) : array_intersect_key((array)$access,array_flip(ModuleAccess::keys()));
        DB::table('user_access')->where('user_id',$user->id)->update([...$values,'updated_at'=>now()]);
    }
    private function roomChoices() {
        return DB::table('building_rooms as r')->join('building_floors as f','f.id','=','r.floor_id')->join('residential_buildings as b','b.id','=','f.building_id')
            ->select('r.id','r.room_no','f.floor_number','b.name as building_name')->orderBy('b.name')->orderBy('f.floor_number')->orderBy('r.room_no')->get();
    }
    private function presidentBuilding(User $user): ?object {
        return DB::table('residential_buildings')->where('president_id',$user->id)->first();
    }
    private function assertPresidentCanManageFee(User $user, object $fee): void {
        if(!$user->hasRole('president'))return;
        $building=$this->presidentBuilding($user);
        abort_unless($building && DB::table('users as u')->join('building_rooms as r','r.id','=','u.room_id')->join('building_floors as f','f.id','=','r.floor_id')->where('u.id',$fee->user_id)->where('f.building_id',$building->id)->exists(),403);
    }
    public function monthlyFees(Request $r) {
        $q=DB::table('tbl_monthly_fee as f')->join('users as u','u.id','=','f.user_id')->select('f.*','u.name as homeowner','u.unit_no');
        if($r->user()->role==='homeowner')$q->where('f.user_id',$r->user()->id);
        $building=$r->user()->hasRole('president')?$this->presidentBuilding($r->user()):null;
        if($r->user()->hasRole('president'))$q->join('building_rooms as br','br.id','=','u.room_id')->join('building_floors as bf','bf.id','=','br.floor_id')->where('bf.building_id',$building?->id ?? 0);
        $homeowners=User::where('is_active',1)
            ->whereNotNull('unit_no')
            ->where('unit_no','<>','')
            ->when($r->user()->hasRole('president'),fn($query)=>$query->whereIn('room_id',DB::table('building_rooms as br')->join('building_floors as bf','bf.id','=','br.floor_id')->where('bf.building_id',$building?->id ?? 0)->select('br.id')))
            ->orderBy('name')
            ->get();
        return view('monthly-fees.index',['fees'=>$q->orderByRaw('CASE WHEN f.gcash_reference IS NOT NULL AND f.payment_approved_at IS NULL THEN 0 ELSE 1 END')->orderByDesc('f.billing_month')->get(),'homeowners'=>$homeowners,'presidentBuilding'=>$building]);
    }
    public function storeMonthlyFee(Request $r) {
        if ($r->user()->hasRole('president')) {
            $d=$r->validate(['billing_month'=>'required|date_format:Y-m','amount'=>'required|numeric|min:0','due_date'=>'required|date','notes'=>'nullable|max:2000']);
            $d['billing_month'].='-01';
            $building=$this->presidentBuilding($r->user());
            if(!$building)throw ValidationException::withMessages(['billing_month'=>'Your President account is not assigned to a building.']);
            [$created,$skipped]=DB::transaction(function()use($d,$r){
                $building=$this->presidentBuilding($r->user());
                $homeowners=User::where('role','homeowner')->whereIn('room_id',DB::table('building_rooms as br')->join('building_floors as bf','bf.id','=','br.floor_id')->where('bf.building_id',$building->id)->select('br.id'))->orderBy('id')->lockForUpdate()->get();
                if($homeowners->isEmpty())throw ValidationException::withMessages(['billing_month'=>'No homeowners are available to bill.']);
                $existing=DB::table('tbl_monthly_fee')->where('billing_month',$d['billing_month'])->pluck('user_id')->all();
                $created=0;
                foreach($homeowners as $homeowner){
                    if(in_array($homeowner->id,$existing))continue;
                    $this->saveNotifiedRecord('tbl_monthly_fee',[...$d,'user_id'=>$homeowner->id,'status'=>'unpaid','recorded_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
                    $created++;
                }
                return [$created,$homeowners->count()-$created];
            });
            return back()->with('success',"Billing created for {$created} homeowners. {$skipped} existing entries preserved.");
        }
        $d=$r->validate(['user_id'=>'required|exists:users,id','billing_month'=>'required|date_format:Y-m','amount'=>'required|numeric|min:0','due_date'=>'required|date','notes'=>'nullable|max:2000']);
        $d['billing_month']=$d['billing_month'].'-01';
        $exists=DB::table('tbl_monthly_fee')->where('user_id',$d['user_id'])->where('billing_month',$d['billing_month'])->exists();
        if($exists)return back()->withErrors(['billing_month'=>'A Homeowners Fee already exists for this homeowner and month.'])->withInput();
        $this->saveNotifiedRecord('tbl_monthly_fee',[...$d,'recorded_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Homeowners Fee created.');
    }
    public function submitFeePayment(Request $r,int $id) {
        $r->merge(['gcash_reference'=>trim((string)$r->input('gcash_reference'))]);
        $d=$r->validate(['gcash_reference'=>['required','string','max:64','regex:/^[0-9]+$/',Rule::unique('tbl_monthly_fee','gcash_reference')]]);
        try {
            DB::transaction(function()use($r,$id,$d){
                $fee=DB::table('tbl_monthly_fee')->where('id',$id)->lockForUpdate()->first();
                abort_unless($fee,404);
                abort_unless((int)$fee->user_id===(int)$r->user()->id,403);
                if(!in_array($fee->status,['unpaid','overdue']) || $fee->gcash_reference)throw ValidationException::withMessages(['gcash_reference'=>'This fee is already settled or awaiting approval.']);
                DB::table('tbl_monthly_fee')->where('id',$id)->update($d+['payment_submitted_at'=>now(),'updated_at'=>now()]);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['gcash_reference'=>'This GCash reference number has already been submitted.']);
        }
        return back()->with('success','GCash reference submitted. Payment is awaiting President approval.');
    }
    public function approveFeePayment(Request $r,int $id) {
        DB::transaction(function()use($r,$id){
            $fee=DB::table('tbl_monthly_fee')->where('id',$id)->lockForUpdate()->first();
            abort_unless($fee,404);
            $this->assertPresidentCanManageFee($r->user(),$fee);
            if($fee->payment_approved_at)return;
            if(!$fee->gcash_reference || !in_array($fee->status,['unpaid','overdue']))throw ValidationException::withMessages(['payment'=>'There is no pending GCash payment to approve.']);
            DB::table('tbl_monthly_fee')->where('id',$id)->update(['status'=>'paid','paid_at'=>now(),'payment_approved_by'=>$r->user()->id,'payment_approved_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('success','GCash payment approved. The fee is now paid.');
    }
    public function updateMonthlyFee(Request $r,int $id) {
        $d=$r->validate(['status'=>'required|in:unpaid,paid,overdue,waived']);
        DB::transaction(function()use($r,$id,$d){
            $fee=DB::table('tbl_monthly_fee')->where('id',$id)->lockForUpdate()->first();
            abort_unless($fee,404);
            $this->assertPresidentCanManageFee($r->user(),$fee);
            if($fee->gcash_reference)throw ValidationException::withMessages(['status'=>'GCash submissions must be finalized through President approval.']);
            $this->updateNotifiedRecord('tbl_monthly_fee',$id,[...$d,'paid_at'=>$d['status']==='paid'?now():null,'updated_at'=>now()]);
        });
        return back()->with('success','Homeowners Fee status updated.');
    }
}
