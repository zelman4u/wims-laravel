<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_access_matches_requested_matrix(): void
    {
        $expected = [
            'admin' => [true,true,true,true,true,true,true,true,true,true],
            'president' => [true,false,true,false,false,false,true,true,true,true],
            'homeowner' => [true,true,true,false,false,false,true,false,true,false],
            'maintenance' => [false,false,false,true,false,false,false,false,false,false],
            'inventory' => [false,false,false,false,true,false,false,false,false,false],
        ];

        foreach ($expected as $role => $flags) {
            $user=User::factory()->create(['role'=>$role]);
            $access=ModuleAccess::ensureFor($user);
            $this->assertSame($flags,array_map(fn($key)=>(bool)$access->{$key},ModuleAccess::keys()));
        }
    }

    public function test_access_cannot_be_updated_manually(): void
    {
        $admin=User::factory()->create(['role'=>'admin']); ModuleAccess::ensureFor($admin);
        $homeowner=User::factory()->create(['role'=>'homeowner']); ModuleAccess::ensureFor($homeowner);

        $this->actingAs($admin)->patch(route('users.access.update',$homeowner),['dashboard'=>1,'monthly_fee'=>1])->assertForbidden();
        $access=DB::table('user_access')->where('user_id',$homeowner->id)->first();
        $this->assertTrue((bool)$access->dashboard);
        $this->assertTrue((bool)$access->neighbourhood_complaint);
        $this->assertTrue((bool)$access->monthly_fee);
    }

    public function test_user_list_shows_assigned_building_without_module_access_columns(): void
    {
        $admin=User::factory()->create(['role'=>'admin']);
        $president=User::factory()->create(['role'=>'president']);
        ModuleAccess::ensureFor($admin);
        ModuleAccess::ensureFor($president);
        DB::table('residential_buildings')->insert([
            'name'=>'Tower A',
            'president_id'=>$president->id,
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Assigned Building')
            ->assertSee('Tower A')
            ->assertDontSee('<th class="text-center">Dashboard</th>',false);
    }

    public function test_required_access_overrides_existing_denials_and_cannot_be_removed(): void
    {
        foreach (['admin', 'president'] as $role) {
            $user=User::factory()->create(['role'=>$role]);
            ModuleAccess::ensureFor($user);
            DB::table('user_access')->where('user_id',$user->id)->update(array_fill_keys(ModuleAccess::keys(),false));

            $this->actingAs($user)->get(route('users.index'))->assertOk();
            foreach (ModuleAccess::requiredFor($role) as $module => $enabled) {
                $this->assertTrue($user->canAccess($module));
            }

            $this->actingAs($user)->patch(route('users.access.update',$user),[])->assertForbidden();
            $saved=DB::table('user_access')->where('user_id',$user->id)->first();
            foreach (ModuleAccess::requiredFor($role) as $module => $enabled) {
                $this->assertTrue($user->canAccess($module));
            }

            $this->actingAs($user)->patch(route('users.update',$user),[
                'name'=>$user->name,'email'=>$user->email,'role'=>$role,'access_present'=>1,
            ])->assertRedirect();
            $saved=DB::table('user_access')->where('user_id',$user->id)->first();
            foreach (ModuleAccess::requiredFor($role) as $module => $enabled) {
                $this->assertTrue($user->canAccess($module));
            }
        }
    }

    public function test_homeowner_can_submit_neighbourhood_complaint(): void
    {
        $user=User::factory()->create(['role'=>'homeowner']); ModuleAccess::ensureFor($user);
        $this->actingAs($user)->post(route('neighbourhood-complaints.store'),['location'=>'Block A','description'=>'Loud noise after midnight.'])->assertRedirect();
        $this->assertDatabaseHas('tbl_neigbor_complaint',['requester_id'=>$user->id,'location'=>'Block A','description'=>'Loud noise after midnight.']);
    }

    public function test_president_can_create_monthly_fee_for_homeowner(): void
    {
        $president=User::factory()->create(['role'=>'president']); ModuleAccess::ensureFor($president);
        $homeowner=User::factory()->create(['role'=>'homeowner']); ModuleAccess::ensureFor($homeowner);
        $this->actingAs($president)->post(route('monthly-fees.store'),['user_id'=>$homeowner->id,'billing_month'=>'2026-08','amount'=>'500.00','due_date'=>'2026-08-31'])->assertRedirect();
        $this->assertDatabaseHas('tbl_monthly_fee',['user_id'=>$homeowner->id,'billing_month'=>'2026-08-01','amount'=>500]);
    }
}
