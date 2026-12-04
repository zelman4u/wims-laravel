<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BuildingManagementController extends Controller
{
    public function index(Request $request)
    {
        $buildings = DB::table('residential_buildings as b')
            ->leftJoin('users as p', 'p.id', '=', 'b.president_id')
            ->select('b.*', 'p.name as president_name')
            ->when($request->user()->hasRole('president'), fn ($query) => $query->where('b.president_id', $request->user()->id))
            ->orderBy('b.name')->get();
        $selectedId = (int) $request->query('building_id', $buildings->first()->id ?? 0);
        $selected = $buildings->firstWhere('id', $selectedId);
        $floors = $selected ? DB::table('building_floors')->where('building_id', $selected->id)->orderBy('floor_number')->get() : collect();
        $rooms = $selected ? DB::table('building_rooms as r')->join('building_floors as f', 'f.id', '=', 'r.floor_id')
            ->where('f.building_id', $selected->id)->select('r.*', 'f.floor_number')->orderBy('f.floor_number')->orderBy('r.room_no')->get() : collect();

        return view('buildings.index', compact('buildings', 'selected', 'floors', 'rooms') + [
            'presidents' => $request->user()->hasRole('admin') ? User::where('role', 'president')->where('is_active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    public function storeBuilding(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate(['name' => 'required|string|max:120|unique:residential_buildings,name', 'president_id' => 'nullable|exists:users,id']);
        if ($data['president_id'] ?? null) {
            $isPresident = User::whereKey($data['president_id'])->where('role', 'president')->where('is_active', true)->exists();
            if (! $isPresident) throw ValidationException::withMessages(['president_id' => 'Choose an active President account.']);
        }
        DB::table('residential_buildings')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Building created.');
    }

    public function updatePresident(Request $request, int $id)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate(['president_id' => 'nullable|exists:users,id']);
        abort_unless(DB::table('residential_buildings')->where('id', $id)->exists(), 404);
        if ($data['president_id'] ?? null) {
            $isPresident = User::whereKey($data['president_id'])->where('role', 'president')->where('is_active', true)->exists();
            if (! $isPresident) throw ValidationException::withMessages(['president_id' => 'Choose an active President account.']);
        }
        DB::table('residential_buildings')->where('id', $id)->update($data + ['updated_at' => now()]);
        return redirect()->route('buildings.index', ['building_id' => $id])->with('success', 'Building President updated.');
    }

    public function storeFloor(Request $request)
    {
        $data = $request->validate(['building_id' => 'required|exists:residential_buildings,id', 'floor_number' => 'required|integer|min:0|max:999', 'name' => 'nullable|string|max:120']);
        $this->assertCanManageBuilding($request, (int) $data['building_id']);
        $exists = DB::table('building_floors')->where('building_id', $data['building_id'])->where('floor_number', $data['floor_number'])->exists();
        if ($exists) throw ValidationException::withMessages(['floor_number' => 'This floor already exists in the building.']);
        DB::table('building_floors')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('buildings.index', ['building_id' => $data['building_id']])->with('success', 'Floor added.');
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate(['floor_id' => 'required|exists:building_floors,id', 'room_no' => 'required|string|max:30']);
        $floor = DB::table('building_floors')->find($data['floor_id']);
        $this->assertCanManageBuilding($request, (int) $floor->building_id);
        $exists = DB::table('building_rooms')->where('floor_id', $data['floor_id'])->where('room_no', $data['room_no'])->exists();
        if ($exists) throw ValidationException::withMessages(['room_no' => 'This room already exists on the selected floor.']);
        DB::table('building_rooms')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('buildings.index', ['building_id' => $floor->building_id])->with('success', 'Room added.');
    }

    private function assertCanManageBuilding(Request $request, int $buildingId): void
    {
        if ($request->user()->hasRole('admin')) return;
        abort_unless(DB::table('residential_buildings')->where('id', $buildingId)->where('president_id', $request->user()->id)->exists(), 403);
    }
}
