<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JobOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_order_page_displays_maintenance_complaints_and_modal_fields(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        ModuleAccess::ensureFor($admin);
        DB::table('complaints')->insert([
            'complaint_no'=>'MC-260826190000','requester_id'=>$admin->id,'location'=>'Lobby',
            'title'=>'Maintenance complaint','description'=>'Aircon is not cooling','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get(route('jobs.index'))
            ->assertOk()
            ->assertSeeInOrder(['<th>#</th>','<th>Job Order #</th>','<th>Requester</th>','<th>Location</th>','<th>Description</th>','<th>Photo</th>','<th>Action</th>','<th>Job Order</th>','<th>JO Status</th>','<th>Maintenance Technician</th>','<th>View Attachment</th>'],false)
            ->assertSee('Create Job Order')
            ->assertSee('Aircon Technician')
            ->assertSee('Plumbing Technician')
            ->assertSee('Electrical Technician')
            ->assertSee('Target Date / Schedule');
    }

    public function test_job_order_is_created_from_a_complaint_without_a_title_field(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $maintenance=User::factory()->create(['role'=>'maintenance','name'=>'Aircon Technician']);
        ModuleAccess::ensureFor($admin);
        ModuleAccess::ensureFor($maintenance);
        $complaintId=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826191000','requester_id'=>$admin->id,'location'=>'Function Hall',
            'title'=>'Maintenance complaint','description'=>'Aircon repair','status'=>'approved','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->post(route('jobs.store'),[
            'complaint_id'=>$complaintId,
            'technician_type'=>'aircon',
            'instructions'=>'Inspect and repair the air-conditioning unit.',
            'scheduled_date'=>'2026-08-30',
        ])->assertRedirect();

        $this->assertDatabaseHas('job_orders',[
            'complaint_id'=>$complaintId,
            'assigned_to'=>$maintenance->id,
            'technician_type'=>'aircon',
            'instructions'=>'Inspect and repair the air-conditioning unit.',
            'scheduled_date'=>'2026-08-30',
            'title'=>'Maintenance - Function Hall',
        ]);
        $this->assertMatchesRegularExpression('/^JO-\d{12}$/',DB::table('job_orders')->where('complaint_id',$complaintId)->value('job_no'));
        $this->assertDatabaseHas('complaints',['id'=>$complaintId,'status'=>'in_progress']);
    }

    public function test_job_order_filters_work_together(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $otherRequester=User::factory()->create(['role'=>'homeowner']);
        $maintenance=User::factory()->create(['role'=>'maintenance']);
        ModuleAccess::ensureFor($admin);
        $matchingComplaint=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826200000','requester_id'=>$otherRequester->id,'location'=>'North Tower',
            'title'=>'Maintenance complaint','description'=>'Matching complaint','created_at'=>'2026-08-20 10:00:00','updated_at'=>now(),
        ]);
        $otherComplaint=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826200001','requester_id'=>$admin->id,'location'=>'South Lobby',
            'title'=>'Maintenance complaint','description'=>'Other complaint','created_at'=>'2026-08-10 10:00:00','updated_at'=>now(),
        ]);
        DB::table('job_orders')->insert([
            'job_no'=>'JO-260826200000','complaint_id'=>$matchingComplaint,'assigned_to'=>$maintenance->id,'assigned_by'=>$admin->id,
            'technician_type'=>'electrical','title'=>'Maintenance - North Tower','status'=>'completed','created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('job_orders')->insert([
            'job_no'=>'JO-260826200001','complaint_id'=>$otherComplaint,'assigned_to'=>$maintenance->id,'assigned_by'=>$admin->id,
            'technician_type'=>'plumbing','title'=>'Maintenance - South Lobby','status'=>'assigned','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get(route('jobs.index',[
            'date_from'=>'2026-08-15','date_to'=>'2026-08-25','status'=>'completed',
            'requester_id'=>$otherRequester->id,'location'=>'North',
        ]))->assertOk()->assertViewHas('complaints',fn($complaints)=>$complaints->total()===1 && $complaints->first()->id===$matchingComplaint);

        $this->actingAs($admin)->get(route('jobs.index',['status'=>'job_order']))
            ->assertOk()->assertViewHas('complaints',fn($complaints)=>$complaints->total()===1 && $complaints->first()->id===$otherComplaint);
    }

    public function test_maintenance_receives_a_separate_dashboard_with_active_jobs_first(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $maintenance=User::factory()->create(['role'=>'maintenance','name'=>'Electrical Technician']);
        $otherMaintenance=User::factory()->create(['role'=>'maintenance']);
        ModuleAccess::ensureFor($maintenance);
        $complaintOne=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260827080000','requester_id'=>$admin->id,'location'=>'North Wing',
            'title'=>'Maintenance complaint','description'=>'Active assigned job','created_at'=>now(),'updated_at'=>now(),
        ]);
        $complaintTwo=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260827080001','requester_id'=>$admin->id,'location'=>'South Wing',
            'title'=>'Maintenance complaint','description'=>'Completed assigned job','created_at'=>now(),'updated_at'=>now(),
        ]);
        $complaintThree=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260827080002','requester_id'=>$admin->id,'location'=>'East Wing',
            'title'=>'Maintenance complaint','description'=>'Other technician job','created_at'=>now(),'updated_at'=>now(),
        ]);
        $activeJob=DB::table('job_orders')->insertGetId([
            'job_no'=>'JO-260827080000','complaint_id'=>$complaintOne,'assigned_to'=>$maintenance->id,'assigned_by'=>$admin->id,
            'technician_type'=>'electrical','title'=>'Active job','status'=>'assigned','created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('job_orders')->insert([
            'job_no'=>'JO-260827080001','complaint_id'=>$complaintTwo,'assigned_to'=>$maintenance->id,'assigned_by'=>$admin->id,
            'technician_type'=>'electrical','title'=>'Completed job','status'=>'completed','completed_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('job_orders')->insert([
            'job_no'=>'JO-260827080002','complaint_id'=>$complaintThree,'assigned_to'=>$otherMaintenance->id,'assigned_by'=>$admin->id,
            'technician_type'=>'plumbing','title'=>'Other technician job','status'=>'assigned','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($maintenance)->get(route('jobs.index'))
            ->assertOk()
            ->assertViewIs('jobs.maintenance-dashboard')
            ->assertViewHas('jobs',fn($jobs)=>$jobs->perPage()===20 && $jobs->total()===3 && $jobs->first()->status==='assigned' && $jobs->last()->status==='completed')
            ->assertSee('Job Order Dashboard')
            ->assertSeeInOrder(['<th>#</th>','<th>Job Order</th>','<th>JO Status</th>','<th>Location</th>','<th>Description</th>','<th>View Attachment</th>','<th>Maintenance Technician</th>','<th>View Attachment</th>','<th>Date Completed</th>','<th>Action</th>'],false)
            ->assertSee('JO-260827080002');
    }

    public function test_assigned_maintenance_user_can_complete_a_job_with_required_details(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $maintenance=User::factory()->create(['role'=>'maintenance']);
        ModuleAccess::ensureFor($maintenance);
        $complaintId=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260827090000','requester_id'=>$admin->id,'location'=>'Lobby',
            'title'=>'Maintenance complaint','description'=>'Repair light','status'=>'in_progress','created_at'=>now(),'updated_at'=>now(),
        ]);
        $jobId=DB::table('job_orders')->insertGetId([
            'job_no'=>'JO-260827090000','complaint_id'=>$complaintId,'assigned_to'=>$maintenance->id,'assigned_by'=>$admin->id,
            'technician_type'=>'electrical','title'=>'Repair light','status'=>'assigned','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($maintenance)->patch(route('jobs.complete',$jobId),[
            'date_completed'=>'2026-08-27',
            'action_taken'=>'Replaced the defective light fixture.',
            'evidence'=>UploadedFile::fake()->image('completed.jpg',20,20),
        ])->assertRedirect();

        $this->assertDatabaseHas('job_orders',['id'=>$jobId,'status'=>'completed','completion_notes'=>'Replaced the defective light fixture.']);
        $this->assertDatabaseHas('complaints',['id'=>$complaintId,'status'=>'completed']);
        $this->assertDatabaseHas('tbl_evidence',['record_type'=>'job_order','record_id'=>$jobId,'uploaded_by'=>$maintenance->id]);
        $evidenceId=DB::table('tbl_evidence')->where('record_type','job_order')->where('record_id',$jobId)->value('id');
        $this->actingAs($maintenance)->get(route('jobs.index'))->assertOk()->assertSee(route('evidence.show',$evidenceId));
        $this->actingAs($admin)->get(route('jobs.index'))->assertOk()->assertSee(route('evidence.show',$evidenceId));
        $this->actingAs($admin)->get(route('complaints.index'))->assertOk()->assertSee(route('evidence.show',$evidenceId));
    }
}
