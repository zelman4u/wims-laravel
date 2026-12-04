<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonthlyFeeBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_president_bills_all_homeowners_and_preserves_existing_bills(): void
    {
        $president=User::factory()->create(['role'=>'president']);
        $first=User::factory()->create(['role'=>'homeowner','unit_no'=>null]);
        $second=User::factory()->create(['role'=>'homeowner','is_active'=>false]);
        $staff=User::factory()->create(['role'=>'maintenance','unit_no'=>'A-1']);
        $payload=['billing_month'=>'2026-09','amount'=>500,'due_date'=>'2026-09-30','notes'=>'Monthly dues','user_id'=>$first->id];

        $this->actingAs($president)->post(route('monthly-fees.store'),$payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tbl_monthly_fee',2);
        foreach([$first,$second] as $homeowner){
            $this->assertDatabaseHas('tbl_monthly_fee',['user_id'=>$homeowner->id,'billing_month'=>'2026-09-01','amount'=>500,'due_date'=>'2026-09-30','status'=>'unpaid','recorded_by'=>$president->id]);
        }
        $this->assertDatabaseMissing('tbl_monthly_fee',['user_id'=>$staff->id]);
        DB::table('tbl_monthly_fee')->where('user_id',$first->id)->update(['status'=>'paid','paid_at'=>now()]);
        $third=User::factory()->create(['role'=>'homeowner']);
        $this->post(route('monthly-fees.store'),array_replace($payload,['amount'=>700]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tbl_monthly_fee',3);
        $this->assertDatabaseHas('tbl_monthly_fee',['user_id'=>$first->id,'status'=>'paid','amount'=>500]);
        $this->assertDatabaseHas('tbl_monthly_fee',['user_id'=>$second->id,'status'=>'unpaid','amount'=>500]);
        $this->assertDatabaseHas('tbl_monthly_fee',['user_id'=>$third->id,'status'=>'unpaid','amount'=>700]);
    }

    public function test_president_gets_validation_error_when_no_homeowners_exist(): void
    {
        $president=User::factory()->create(['role'=>'president']);
        $this->actingAs($president)->post(route('monthly-fees.store'),[
            'billing_month'=>'2026-09','amount'=>500,'due_date'=>'2026-09-30',
        ])->assertSessionHasErrors('billing_month');
        $this->assertDatabaseCount('tbl_monthly_fee',0);
    }
}
