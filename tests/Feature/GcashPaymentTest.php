<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GcashPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Only the payment dependencies: unrelated legacy migrations require MySQL.
        foreach (['0001_01_01_000000_create_users_table.php', '2026_08_21_000001_create_access_neighbourhood_and_monthly_fee_tables.php', '2026_09_15_000001_add_gcash_payment_review.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }

    public function test_submission_is_private_and_only_president_can_finalize_payment(): void
    {
        $owner=User::factory()->create(['role'=>'homeowner']);
        $other=User::factory()->create(['role'=>'homeowner']);
        $president=User::factory()->create(['role'=>'president']);
        $admin=User::factory()->create(['role'=>'admin']);
        $id=DB::table('tbl_monthly_fee')->insertGetId(['user_id'=>$owner->id,'billing_month'=>'2026-09-01','amount'=>500,'due_date'=>'2026-09-30','status'=>'unpaid','recorded_by'=>$president->id]);
        $this->actingAs($other)->post(route('monthly-fees.payment',$id,false),['gcash_reference'=>'1234567890123'])->assertForbidden();
        $this->actingAs($owner)->post(route('monthly-fees.payment',$id,false),['gcash_reference'=>'1234567890123'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_monthly_fee',['id'=>$id,'status'=>'unpaid','paid_at'=>null,'gcash_reference'=>'1234567890123']);
        $this->get(route('monthly-fees.index',[],false))->assertOk()->assertSee('Awaiting President approval');
        $this->post(route('monthly-fees.approve',$id,false))->assertForbidden();
        $this->actingAs($admin)->post(route('monthly-fees.approve',$id,false))->assertForbidden();
        $this->patch(route('monthly-fees.update',$id,false),['status'=>'paid'])->assertSessionHasErrors('status');
        $this->actingAs($president)->get(route('monthly-fees.index',[],false))->assertOk()->assertSee('1234567890123')->assertSee('Approve Payment');
        $this->post(route('monthly-fees.approve',$id,false))->assertRedirect();
        $this->assertDatabaseHas('tbl_monthly_fee',['id'=>$id,'status'=>'paid','payment_approved_by'=>$president->id]);
        $approved=DB::table('tbl_monthly_fee')->find($id)->payment_approved_at;
        $this->post(route('monthly-fees.approve',$id,false))->assertRedirect();
        $this->assertSame($approved,DB::table('tbl_monthly_fee')->find($id)->payment_approved_at);
        $second=DB::table('tbl_monthly_fee')->insertGetId(['user_id'=>$owner->id,'billing_month'=>'2026-10-01','amount'=>500,'due_date'=>'2026-10-31','status'=>'unpaid','recorded_by'=>$president->id]);
        $this->actingAs($owner)->post(route('monthly-fees.payment',$second,false),['gcash_reference'=>'1234567890123'])->assertSessionHasErrors('gcash_reference');
        $this->assertDatabaseHas('tbl_monthly_fee',['id'=>$second,'status'=>'unpaid','gcash_reference'=>null]);
    }
}
