<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BuildingScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_president_bills_only_homeowners_in_their_assigned_building(): void
    {
        $president = User::factory()->create(['role' => 'president']);
        $inBuilding = User::factory()->create(['role' => 'homeowner']);
        $outsideBuilding = User::factory()->create(['role' => 'homeowner']);
        $this->assignRoom($president, $inBuilding, 'Tower A', '101');
        $otherBuilding = DB::table('residential_buildings')->insertGetId(['name' => 'Tower B', 'created_at' => now(), 'updated_at' => now()]);
        $otherFloor = DB::table('building_floors')->insertGetId(['building_id' => $otherBuilding, 'floor_number' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $otherRoom = DB::table('building_rooms')->insertGetId(['floor_id' => $otherFloor, 'room_no' => '101', 'created_at' => now(), 'updated_at' => now()]);
        $outsideBuilding->update(['room_id' => $otherRoom]);

        $this->actingAs($president)->post(route('monthly-fees.store'), ['billing_month' => '2026-10', 'amount' => 500, 'due_date' => '2026-10-31'])->assertRedirect();

        $this->assertDatabaseHas('tbl_monthly_fee', ['user_id' => $inBuilding->id, 'billing_month' => '2026-10-01']);
        $this->assertDatabaseMissing('tbl_monthly_fee', ['user_id' => $outsideBuilding->id, 'billing_month' => '2026-10-01']);
    }

    public function test_president_announcement_is_visible_only_to_homeowners_in_their_building(): void
    {
        $president = User::factory()->create(['role' => 'president']);
        $resident = User::factory()->create(['role' => 'homeowner']);
        $otherResident = User::factory()->create(['role' => 'homeowner']);
        $this->assignRoom($president, $resident, 'Tower A', '101');
        $otherBuilding = DB::table('residential_buildings')->insertGetId(['name' => 'Tower B', 'created_at' => now(), 'updated_at' => now()]);
        $otherFloor = DB::table('building_floors')->insertGetId(['building_id' => $otherBuilding, 'floor_number' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $otherRoom = DB::table('building_rooms')->insertGetId(['floor_id' => $otherFloor, 'room_no' => '101', 'created_at' => now(), 'updated_at' => now()]);
        $otherResident->update(['room_id' => $otherRoom]);

        $this->actingAs($president)->post(route('announcements.store'), ['title' => 'Water interruption', 'message' => 'Tower A only.'])->assertRedirect();
        $this->actingAs($resident)->get(route('announcements.index'))->assertOk()->assertSee('Water interruption');
        $this->actingAs($otherResident)->get(route('announcements.index'))->assertOk()->assertDontSee('Water interruption');
    }

    private function assignRoom(User $president, User $resident, string $buildingName, string $roomNo): void
    {
        $buildingId = DB::table('residential_buildings')->insertGetId(['name' => $buildingName, 'president_id' => $president->id, 'created_at' => now(), 'updated_at' => now()]);
        $floorId = DB::table('building_floors')->insertGetId(['building_id' => $buildingId, 'floor_number' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $roomId = DB::table('building_rooms')->insertGetId(['floor_id' => $floorId, 'room_no' => $roomNo, 'created_at' => now(), 'updated_at' => now()]);
        $resident->update(['room_id' => $roomId]);
    }
}
