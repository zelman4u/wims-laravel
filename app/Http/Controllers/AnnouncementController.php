<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $building = $this->assignedBuilding($user->id, $user->role);
        $query = DB::table('announcements as a')->leftJoin('residential_buildings as b', 'b.id', '=', 'a.building_id')
            ->join('users as u', 'u.id', '=', 'a.created_by')->select('a.*', 'b.name as building_name', 'u.name as author');
        if ($user->hasRole('president')) $query->where('a.building_id', $building?->id ?? 0);
        if ($user->hasRole('homeowner')) $query->where(fn ($q) => $q->whereNull('a.building_id')->orWhere('a.building_id', $building?->id ?? 0));

        return view('announcements.index', ['announcements' => $query->latest('a.id')->get(), 'building' => $building,
            'buildings' => $user->hasRole('admin') ? DB::table('residential_buildings')->orderBy('name')->get() : collect()]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['title' => 'required|string|max:255', 'message' => 'required|string|max:5000', 'building_id' => 'nullable|exists:residential_buildings,id']);
        if ($user->hasRole('president')) {
            $building = $this->assignedBuilding($user->id, 'president');
            if (! $building) throw ValidationException::withMessages(['building_id' => 'Your President account is not assigned to a building.']);
            $data['building_id'] = $building->id;
        }
        DB::table('announcements')->insert($data + ['created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Announcement published.');
    }

    private function assignedBuilding(int $userId, string $role): ?object
    {
        if ($role === 'president') return DB::table('residential_buildings')->where('president_id', $userId)->first();
        if ($role === 'homeowner') return DB::table('users as u')->join('building_rooms as r', 'r.id', '=', 'u.room_id')
            ->join('building_floors as f', 'f.id', '=', 'r.floor_id')->join('residential_buildings as b', 'b.id', '=', 'f.building_id')
            ->where('u.id', $userId)->select('b.*')->first();
        return null;
    }
}
