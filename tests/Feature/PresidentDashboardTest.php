<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PresidentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_president_dashboard_displays_funds_unpaid_fees_and_complaints(): void
    {
        $president=User::factory()->create(['role'=>'president']);
        $homeowner=User::factory()->create(['role'=>'homeowner','unit_no'=>'A-101']);
        ModuleAccess::ensureFor($president);
        DB::table('tbl_monthly_fee')->insert([
            ['user_id'=>$homeowner->id,'billing_month'=>'2026-08-01','amount'=>500,'due_date'=>'2026-08-31','status'=>'paid','paid_at'=>now(),'recorded_by'=>$president->id,'created_at'=>now(),'updated_at'=>now()],
            ['user_id'=>$homeowner->id,'billing_month'=>'2026-09-01','amount'=>600,'due_date'=>'2026-09-30','status'=>'unpaid','recorded_by'=>$president->id,'created_at'=>now(),'updated_at'=>now()],
        ]);
        DB::table('tbl_neigbor_complaint')->insert(['complaint_no'=>'NC-260827100000','requester_id'=>$homeowner->id,'title'=>'Homeowner complaint','location'=>'Block A','description'=>'Noise complaint','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($president)->get(route('dashboard'))
            ->assertOk()->assertViewIs('president.dashboard')
            ->assertSee('₱500.00')->assertSee('₱600.00')->assertSee('NC-260827100000');
    }

    public function test_activity_cost_is_deducted_and_cannot_exceed_available_funds(): void
    {
        $president=User::factory()->create(['role'=>'president']);
        $homeowner=User::factory()->create(['role'=>'homeowner']);
        ModuleAccess::ensureFor($president);
        DB::table('tbl_monthly_fee')->insert(['user_id'=>$homeowner->id,'billing_month'=>'2026-08-01','amount'=>500,'due_date'=>'2026-08-31','status'=>'paid','paid_at'=>now(),'recorded_by'=>$president->id,'created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($president)->post(route('president.activities.store'),['title'=>'Community cleanup','activity_date'=>'2026-08-27','cost'=>125,'description'=>'Cleaning supplies'])->assertRedirect();
        $this->assertDatabaseHas('president_activities',['title'=>'Community cleanup','cost'=>125]);
        $this->actingAs($president)->get(route('dashboard'))->assertSee('₱375.00');

        $this->actingAs($president)->post(route('president.activities.store'),['title'=>'Over budget','activity_date'=>'2026-08-27','cost'=>400])->assertSessionHasErrors('cost');
    }

    public function test_only_president_can_complete_a_neighbourhood_complaint(): void
    {
        $president=User::factory()->create(['role'=>'president']);
        $admin=User::factory()->create(['role'=>'admin']);
        $homeowner=User::factory()->create(['role'=>'homeowner']);
        ModuleAccess::ensureFor($president);
        ModuleAccess::ensureFor($admin);
        DB::table('user_access')->where('user_id',$admin->id)->update(['neighbourhood_complaint'=>true]);
        $complaintId=DB::table('tbl_neigbor_complaint')->insertGetId(['complaint_no'=>'NC-260827110000','requester_id'=>$homeowner->id,'title'=>'Homeowner complaint','location'=>'Block B','description'=>'Parking obstruction','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($admin)->patch(route('neighbourhood-complaints.complete',$complaintId),['review_notes'=>'Resolved'])->assertForbidden();
        $this->actingAs($president)->patch(route('neighbourhood-complaints.complete',$complaintId),[
            'review_notes'=>'Resolved',
            'evidence'=>UploadedFile::fake()->image('completion.jpg',20,20),
        ])->assertRedirect();
        $this->assertDatabaseHas('tbl_neigbor_complaint',['id'=>$complaintId,'status'=>'completed','reviewed_by'=>$president->id]);
        $this->assertDatabaseHas('tbl_evidence',['record_type'=>'neighbour_complaint_completion','record_id'=>$complaintId,'uploaded_by'=>$president->id]);
    }
}
