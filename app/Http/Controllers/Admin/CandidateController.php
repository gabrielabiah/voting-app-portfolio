<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function index(Request $request): View
    {
        $candidates = Candidate::query()
            ->with('position')
            ->orderBy('ballot_position')
            ->get();
        $positions = Position::orderBy('name')->get();
        $edit = $request->query('edit');
        $candidate = null;
        if ($edit) {
            $candidate = Candidate::find($edit);
        }

        return view('admin.candidates.index', compact('candidates', 'positions', 'candidate'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isUpdate = $request->filled('candidate_id');

        $data = $request->validate([
            'candidate_id' => ['nullable', 'exists:candidates,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'candidate_name' => ['required', 'string', 'max:255'],
            'ballot_position' => ['required', 'integer', 'min:0'],
            'picture' => [
                Rule::requiredIf(! $isUpdate),
                'nullable',
                'image',
                'mimes:jpeg,jpg,png,gif,webp',
                'max:4096',
            ],
            'old_picture' => ['nullable', 'string', 'max:255'],
        ], [
            'position_id.required' => 'Please select a position.',
            'candidate_name.required' => 'Please enter the candidate name.',
            'ballot_position.required' => 'Please enter the ballot order.',
            'picture.required' => 'A picture is required for new candidates.',
            'picture.image' => 'The picture must be an image file.',
            'picture.mimes' => 'The picture must be a JPEG, PNG, GIF, or WebP file.',
            'picture.max' => 'The picture must not be larger than 4 MB.',
        ]);

        $oldPicture = (string) ($data['old_picture'] ?? '');
        $picture = $oldPicture;

        if ($request->hasFile('picture')) {
            if ($oldPicture !== '' && Storage::disk('public')->exists('uploads/'.$oldPicture)) {
                Storage::disk('public')->delete('uploads/'.$oldPicture);
            }
            $picture = $request->file('picture')->hashName();
            $request->file('picture')->storeAs('uploads', $picture, 'public');
        }

        if ($isUpdate) {
            $candidate = Candidate::findOrFail($request->candidate_id);
            if ($picture === '' && $candidate->picture) {
                $picture = $candidate->picture;
            }

            if ($picture === '') {
                return back()->withErrors(['picture' => 'A picture is required.'])->withInput();
            }

            $candidate->update([
                'name' => $data['candidate_name'],
                'position_id' => $data['position_id'],
                'picture' => $picture,
                'ballot_position' => $data['ballot_position'],
            ]);
        } else {
            if ($picture === '') {
                return back()->withErrors(['picture' => 'A picture is required for new candidates.'])->withInput();
            }

            Candidate::create([
                'name' => $data['candidate_name'],
                'position_id' => $data['position_id'],
                'picture' => $picture,
                'ballot_position' => $data['ballot_position'],
            ]);
        }

        return redirect()->route('admin.candidates.index')->with('status', 'Candidate saved.');
    }

    public function destroy(Candidate $candidate): RedirectResponse
    {
        if ($candidate->picture && Storage::disk('public')->exists('uploads/'.$candidate->picture)) {
            Storage::disk('public')->delete('uploads/'.$candidate->picture);
        }
        $candidate->delete();

        return redirect()->route('admin.candidates.index')->with('status', 'Candidate deleted.');
    }
}
