<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaintenanceComplaintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_complaint_reference_uses_mc_timestamp_format(): void
    {
        Carbon::setTestNow('2026-08-26 14:35:42');
        $user=User::factory()->create(['role'=>'admin']);
        ModuleAccess::ensureFor($user);

        $this->actingAs($user)->post(route('complaints.store'),[
            'location'=>'Clubhouse',
            'description'=>'Leaking pipe',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints',[
            'requester_id'=>$user->id,
            'complaint_no'=>'MC-260826143542',
        ]);
    }

    public function test_complaints_are_paginated_twenty_per_page_in_descending_order(): void
    {
        $user=User::factory()->create(['role'=>'admin']);
        ModuleAccess::ensureFor($user);

        foreach(range(1,21) as $number) {
            DB::table('complaints')->insert([
                'complaint_no'=>sprintf('MC-2608261200%02d',$number),
                'requester_id'=>$user->id,
                'location'=>'Location '.$number,
                'title'=>'Maintenance complaint',
                'description'=>'Complaint '.$number,
                'created_at'=>now(),
                'updated_at'=>now(),
            ]);
        }

        $response=$this->actingAs($user)->get(route('complaints.index'));
        $response->assertOk()->assertViewHas('complaints',function($complaints){
            return $complaints->perPage()===20
                && $complaints->count()===20
                && $complaints->first()->id===21
                && $complaints->last()->id===2;
        });
        $response->assertSeeInOrder(['<th>#</th>','<th>Reference</th>','<th>Requester</th>','<th>Location</th>','<th>Description</th>','<th>View Attachment</th>','<th>Status</th>','<th>View Attachment</th>'],false);
    }

    public function test_maintenance_completion_updates_complaint_and_exposes_its_evidence(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $homeowner=User::factory()->create(['role'=>'homeowner']);
        $maintenance=User::factory()->create(['role'=>'maintenance']);
        ModuleAccess::ensureFor($admin);
        ModuleAccess::ensureFor($homeowner);
        ModuleAccess::ensureFor($maintenance);
        DB::table('user_access')->where('user_id',$homeowner->id)->update(['maintenance_complaints'=>true]);
        DB::table('user_access')->where('user_id',$maintenance->id)->update(['job_order'=>true]);

        $complaintId=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826150000',
            'requester_id'=>$homeowner->id,
            'location'=>'Lobby',
            'title'=>'Maintenance complaint',
            'description'=>'Broken light',
            'status'=>'in_progress',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
        $jobId=DB::table('job_orders')->insertGetId([
            'job_no'=>'JOB-20260826-ABC123',
            'complaint_id'=>$complaintId,
            'assigned_to'=>$maintenance->id,
            'assigned_by'=>$admin->id,
            'title'=>'Replace light',
            'status'=>'in_progress',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);

        $this->actingAs($maintenance)->patch(route('jobs.update',$jobId),[
            'status'=>'completed',
            'completion_notes'=>'Light replaced',
            'evidence'=>UploadedFile::fake()->image('completed.jpg',20,20),
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints',['id'=>$complaintId,'status'=>'completed']);
        $evidence=DB::table('tbl_evidence')->where('record_type','job_order')->where('record_id',$jobId)->first();
        $this->assertNotNull($evidence);
        $this->assertSame($maintenance->id,$evidence->uploaded_by);

        $this->actingAs($homeowner)->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('View Evidence')
            ->assertSee(route('evidence.show',$evidence->id));
        $this->actingAs($homeowner)->get(route('evidence.show',$evidence->id))->assertOk();
    }

    public function test_reference_uses_jo_prefix_when_complaint_is_a_job_order(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $maintenance=User::factory()->create(['role'=>'maintenance']);
        ModuleAccess::ensureFor($admin);

        $complaintId=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826153000',
            'requester_id'=>$admin->id,
            'location'=>'Lobby',
            'title'=>'Maintenance complaint',
            'description'=>'Broken light',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
        DB::table('job_orders')->insert([
            'job_no'=>'JO-260826153001',
            'complaint_id'=>$complaintId,
            'assigned_to'=>$maintenance->id,
            'assigned_by'=>$admin->id,
            'title'=>'Maintenance - Lobby',
            'status'=>'in_progress',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('JO-260826153000')
            ->assertDontSee('MC-260826153000');
    }

    public function test_uppercase_completed_status_displays_completion_evidence(): void
    {
        $user=User::factory()->create(['role'=>'admin']);
        ModuleAccess::ensureFor($user);
        $complaintId=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826151620',
            'requester_id'=>$user->id,
            'location'=>'Test area',
            'title'=>'Maintenance complaint',
            'description'=>'Completed work',
            'status'=>'COMPLETED',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
        $jobId=DB::table('job_orders')->insertGetId([
            'job_no'=>'JO-260826155556',
            'complaint_id'=>$complaintId,
            'assigned_to'=>$user->id,
            'assigned_by'=>$user->id,
            'title'=>'Maintenance - Test area',
            'status'=>'COMPLETED',
            'completed_at'=>now(),
            'completion_notes'=>'Completed',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
        $evidenceId=DB::table('tbl_evidence')->insertGetId([
            'record_type'=>'job_order',
            'record_id'=>$jobId,
            'uploaded_by'=>$user->id,
            'original_name'=>'completed.jpg',
            'mime_type'=>'image/jpeg',
            'file_size'=>4,
            'file_data'=>'test',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);

        $this->actingAs($user)->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Completed')
            ->assertSee(route('evidence.show',$evidenceId))
            ->assertSee('data-bs-target="#evidenceModal"',false)
            ->assertSee('data-image-url="'.route('evidence.show',$evidenceId).'"',false);
    }

    public function test_workflow_status_and_complaint_filters_work_together(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $requester=User::factory()->create(['role'=>'homeowner']);
        $maintenance=User::factory()->create(['role'=>'maintenance']);
        ModuleAccess::ensureFor($admin);
        $completedComplaint=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826210000','requester_id'=>$requester->id,'location'=>'North Lobby',
            'title'=>'Maintenance complaint','description'=>'Completed work','created_at'=>'2026-08-20 09:00:00','updated_at'=>now(),
        ]);
        $submittedComplaint=DB::table('complaints')->insertGetId([
            'complaint_no'=>'MC-260826210001','requester_id'=>$admin->id,'location'=>'South Lobby',
            'title'=>'Maintenance complaint','description'=>'Submitted work','created_at'=>'2026-08-10 09:00:00','updated_at'=>now(),
        ]);
        DB::table('job_orders')->insert([
            'job_no'=>'JO-260826210000','complaint_id'=>$completedComplaint,'assigned_to'=>$maintenance->id,'assigned_by'=>$admin->id,
            'title'=>'Maintenance - North Lobby','status'=>'completed','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get(route('complaints.index',[
            'date_from'=>'2026-08-15','date_to'=>'2026-08-25','location'=>'North',
            'requester_id'=>$requester->id,'status'=>'completed',
        ]))->assertOk()->assertViewHas('complaints',fn($complaints)=>$complaints->total()===1 && $complaints->first()->id===$completedComplaint);

        $this->actingAs($admin)->get(route('complaints.index',['status'=>'submitted']))
            ->assertOk()->assertViewHas('complaints',fn($complaints)=>$complaints->total()===1 && $complaints->first()->id===$submittedComplaint);
    }
}
