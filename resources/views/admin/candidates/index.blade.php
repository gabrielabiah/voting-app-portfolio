@extends('layouts.admin')

@section('title', 'Candidates')

@section('content')
    <div class="candidates-page">
        <div class="candidates-page__layout">
            <aside class="candidates-page__form">
                <h2 class="candidates-page__section-title">{{ $candidate ? 'Edit candidate' : 'Add candidate' }}</h2>
                @if ($errors->any())
                    <div class="alert alert--danger">{{ $errors->first() }}</div>
                @endif
                <form method="post" action="{{ route('admin.candidates.store') }}" enctype="multipart/form-data" class="panel panel--flat">
                    @csrf
                    <input type="hidden" name="candidate_id" value="{{ $candidate?->id }}">
                    <input type="hidden" name="old_picture" id="old_picture" value="{{ old('old_picture', $candidate?->picture) }}">
                    <div class="form-group">
                        <label class="form-label" for="position_id">Position</label>
                        <select name="position_id" id="position_id" class="form-select" required>
                            @foreach ($positions as $position)
                                <option value="{{ $position->id }}" @selected(old('position_id', $candidate?->position_id) == $position->id)>{{ $position->name }}</option>
                            @endforeach
                        </select>
                        @error('position_id')<p class="text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="candidate_name">Candidate name</label>
                        <input type="text" name="candidate_name" id="candidate_name" class="form-control" value="{{ old('candidate_name', $candidate?->name) }}" required>
                        @error('candidate_name')<p class="text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="ballot_position">Ballot order</label>
                        <input type="number" name="ballot_position" id="ballot_position" class="form-control" value="{{ old('ballot_position', $candidate?->ballot_position ?? 0) }}" required min="0">
                        @error('ballot_position')<p class="text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="picture">Picture</label>
                        @php
                            $existingPictureUrl = $candidate?->picture
                                ? asset('storage/uploads/'.$candidate->picture)
                                : '';
                        @endphp
                        <div
                            class="picture-dropzone @if ($existingPictureUrl) is-filled @endif"
                            id="picture-dropzone"
                            data-existing-url="{{ $existingPictureUrl }}"
                            tabindex="0"
                            role="button"
                            aria-label="Upload candidate picture"
                        >
                            <input type="file" name="picture" id="picture" class="picture-dropzone__input" accept="image/*">
                            <div class="picture-dropzone__content">
                                <div class="picture-dropzone__preview" id="picture-preview" @if (! $existingPictureUrl) hidden @endif>
                                    <img src="{{ $existingPictureUrl }}" alt="" id="picture-preview-img" class="picture-dropzone__image">
                                </div>
                                <div class="picture-dropzone__placeholder" id="picture-placeholder" @if ($existingPictureUrl) hidden @endif>
                                    <svg class="picture-dropzone__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"></path>
                                        <circle cx="12" cy="13" r="3"></circle>
                                    </svg>
                                    <p class="picture-dropzone__text">Drag &amp; drop a photo here</p>
                                    <p class="picture-dropzone__hint">or click to browse</p>
                                </div>
                            </div>
                        </div>
                        <div class="picture-dropzone__clear-wrap" id="picture-clear-wrap">
                            <button type="button" class="picture-dropzone__clear btn btn--outline btn--sm" id="picture-clear">
                                Remove photo
                            </button>
                        </div>
                        @error('picture')<p class="text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="candidates-page__form-actions">
                        <button type="submit" class="btn btn--primary">{{ $candidate ? 'Save' : 'Add' }} candidate</button>
                        @if ($candidate)
                            <a href="{{ route('admin.candidates.index') }}" class="btn btn--success">New candidate</a>
                        @endif
                    </div>
                </form>
            </aside>

            <section class="candidates-page__table">
                <h2 class="candidates-page__section-title">All candidates</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Order</th>
                                <th>Photo</th>
                                <th class="table-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($candidates as $c)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $c->name }}</td>
                                    <td>{{ $c->position->name }}</td>
                                    <td>{{ $c->ballot_position }}</td>
                                    <td>
                                        @if ($c->picture)
                                            <img src="{{ asset('storage/uploads/'.$c->picture) }}" alt="" class="candidate-thumb">
                                        @endif
                                    </td>
                                    <td class="table-actions">
                                        <div class="cell-flex">
                                            <a href="{{ route('admin.candidates.index', ['edit' => $c->id]) }}" class="btn btn--warning btn--sm">Edit</a>
                                            <form action="{{ route('admin.candidates.destroy', $c) }}" method="post" class="inline-form" onsubmit="return confirm('Delete this candidate?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-muted">No candidates added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
