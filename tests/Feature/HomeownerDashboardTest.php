<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeownerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_community_totals_and_only_the_homeowners_records(): void
    {
        $owner = User::factory()->create(['role' => 'homeowner']);
        $other = User::factory()->create(['role' => 'homeowner']);
        $president = User::factory()->create(['role' => 'president']);
        ModuleAccess::ensureFor($owner);
        DB::table('user_access')->where('user_id', $owner->id)->update(['dashboard' => false]);

        foreach ([[$owner, 'paid', 500, '2026-07-01'], [$other, 'paid', 700, '2026-07-01'], [$owner, 'unpaid', 200, '2026-08-01'], [$owner, 'overdue', 100, '2026-09-01'], [$other, 'unpaid', 900, '2026-08-01']] as [$user, $status, $amount, $month]) {
            DB::table('tbl_monthly_fee')->insert(['user_id' => $user->id, 'billing_month' => $month, 'amount' => $amount, 'due_date' => $month, 'status' => $status, 'recorded_by' => $president->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('president_activities')->insert(['title' => 'Cleanup', 'activity_date' => '2026-09-01', 'cost' => 250, 'created_by' => $president->id, 'created_at' => now(), 'updated_at' => now()]);
        foreach (['tbl_neigbor_complaint', 'complaints'] as $table) {
            foreach ([$owner, $other] as $user) {
                DB::table($table)->insert(['complaint_no' => 'REF-'.$user->id, 'requester_id' => $user->id, 'title' => $user->id === $owner->id ? 'My issue' : 'Private other issue', 'location' => 'Block A', 'description' => 'Details', 'status' => 'submitted', 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        $this->assertSame('dashboard', ModuleAccess::firstRoute($owner));
        $this->actingAs($owner)->get(route('dashboard', ['requester_id' => $other->id]))
            ->assertOk()->assertViewIs('homeowner.dashboard')
            ->assertViewHas('collected', 1200.0)->assertViewHas('activityCosts', 250.0)
            ->assertViewHas('availableFunds', 950.0)->assertViewHas('pendingFees', 300.0)
            ->assertSee('My Submitted Complaints')->assertSee('My Maintenance Complaints')
            ->assertSee('My issue')->assertDontSee('Private other issue');
    }

    public function test_empty_dashboard_displays_zero_totals_and_empty_lists(): void
    {
        $owner = User::factory()->create(['role' => 'homeowner']);
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertSee('₱0.00')->assertSee('No submitted homeowner complaints yet.')
            ->assertSee('No maintenance complaints yet.');
    }
}
