<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NeighbourhoodComplaintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_uses_nc_timestamp_format(): void
    {
        Carbon::setTestNow('2026-08-26 16:45:12');
        $user=User::factory()->create(['role'=>'homeowner']);
        ModuleAccess::ensureFor($user);

        $this->actingAs($user)->post(route('neighbourhood-complaints.store'),[
            'location'=>'Block C',
            'description'=>'Noise after midnight',
        ])->assertRedirect();

        $this->assertDatabaseHas('tbl_neigbor_complaint',[
            'requester_id'=>$user->id,
            'complaint_no'=>'NC-260826164512',
        ]);
    }

    public function test_table_is_paginated_and_sorted_by_recorded_date_descending(): void
    {
        $user=User::factory()->create(['role'=>'homeowner']);
        ModuleAccess::ensureFor($user);

        foreach(range(1,21) as $number) {
            DB::table('tbl_neigbor_complaint')->insert([
                'complaint_no'=>sprintf('NC-2608261700%02d',$number),
                'requester_id'=>$user->id,
                'title'=>'Homeowner complaint',
                'location'=>'Location '.$number,
                'description'=>'Complaint '.$number,
                'created_at'=>Carbon::parse('2026-08-01')->addMinutes($number),
                'updated_at'=>now(),
            ]);
        }

        $response=$this->actingAs($user)->get(route('neighbourhood-complaints.index'));
        $response->assertOk()->assertViewHas('complaints',function($complaints){
            return $complaints->perPage()===20
                && $complaints->count()===20
                && $complaints->first()->id===21
                && $complaints->last()->id===2;
        });
        $response->assertSeeInOrder(['<th>#</th>','<th>Reference</th>','<th>Location</th>','<th>Description</th>','<th>View Attachment</th>','<th>Status</th>','<th>View Attachment</th>'],false);
    }

    public function test_evidence_button_is_enabled_for_a_completed_complaint(): void
    {
        $user=User::factory()->create(['role'=>'homeowner']);
        ModuleAccess::ensureFor($user);
        $complaintId=DB::table('tbl_neigbor_complaint')->insertGetId([
            'complaint_no'=>'NC-260826180000',
            'requester_id'=>$user->id,
            'title'=>'Homeowner complaint',
            'location'=>'Block D',
            'description'=>'Resolved complaint',
            'status'=>'completed',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
        $evidenceId=DB::table('tbl_evidence')->insertGetId([
            'record_type'=>'neighbour_complaint',
            'record_id'=>$complaintId,
            'uploaded_by'=>$user->id,
            'original_name'=>'evidence.jpg',
            'mime_type'=>'image/jpeg',
            'file_size'=>4,
            'file_data'=>'test',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);

        $this->actingAs($user)->get(route('neighbourhood-complaints.index'))
            ->assertOk()
            ->assertSee('Completed')
            ->assertSee(route('evidence.show',$evidenceId));
    }

    public function test_neighbourhood_filters_and_two_status_workflow(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $requester=User::factory()->create(['role'=>'homeowner']);
        ModuleAccess::ensureFor($admin);
        DB::table('user_access')->where('user_id',$admin->id)->update(['neighbourhood_complaint'=>true]);
        $completedId=DB::table('tbl_neigbor_complaint')->insertGetId([
            'complaint_no'=>'NC-260826220000','requester_id'=>$requester->id,'title'=>'Homeowner complaint',
            'location'=>'North Park','description'=>'Completed complaint','status'=>'completed',
            'created_at'=>'2026-08-20 12:00:00','updated_at'=>now(),
        ]);
        $submittedId=DB::table('tbl_neigbor_complaint')->insertGetId([
            'complaint_no'=>'NC-260826220001','requester_id'=>$admin->id,'title'=>'Homeowner complaint',
            'location'=>'South Park','description'=>'Submitted complaint','status'=>'under_review',
            'created_at'=>'2026-08-10 12:00:00','updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get(route('neighbourhood-complaints.index',[
            'date_from'=>'2026-08-15','date_to'=>'2026-08-25','location'=>'North',
            'requester_id'=>$requester->id,'status'=>'completed',
        ]))->assertOk()->assertViewHas('complaints',fn($complaints)=>$complaints->total()===1 && $complaints->first()->id===$completedId);

        $this->actingAs($admin)->get(route('neighbourhood-complaints.index',['status'=>'submitted']))
            ->assertOk()->assertViewHas('complaints',fn($complaints)=>$complaints->total()===1 && $complaints->first()->id===$submittedId);
    }
}
