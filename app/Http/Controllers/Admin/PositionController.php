<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(Request $request): View
    {
        $positions = Position::query()->orderBy('id')->get();
        $edit = $request->query('edit');
        $position = $edit ? Position::find($edit) : null;

        return view('admin.positions.index', compact('positions', 'position'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'position_id' => ['nullable', 'exists:positions,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($request->filled('position_id')) {
            Position::findOrFail($request->position_id)->update([
                'name' => $data['name'],
            ]);

            return redirect()
                ->route('admin.positions.index')
                ->with('status', 'Position updated.');
        }

        Position::create(['name' => $data['name']]);

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Position added.');
    }

    public function destroy(Position $position): RedirectResponse
    {
        if ($position->candidates()->exists() || $position->votes()->exists()) {
            return back()->with('error', 'Cannot delete a position that has candidates or votes.');
        }

        $position->delete();

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Position deleted.');
    }
}
