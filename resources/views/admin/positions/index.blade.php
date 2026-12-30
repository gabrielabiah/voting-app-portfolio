@extends('layouts.admin')

@section('title', 'Positions')

@section('content')
    <div class="candidates-page">
        <div class="candidates-page__layout">
            <aside class="candidates-page__form">
                <h2 class="candidates-page__section-title">{{ $position ? 'Edit position' : 'Add position' }}</h2>
                <form method="post" action="{{ route('admin.positions.store') }}" class="panel panel--flat">
                    @csrf
                    <input type="hidden" name="position_id" value="{{ $position?->id }}">
                    <div class="form-group">
                        <label class="form-label" for="name">Position name</label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $position?->name) }}" required>
                        @error('name')<p class="text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="candidates-page__form-actions">
                        <button type="submit" class="btn btn--primary">{{ $position ? 'Save' : 'Add' }} position</button>
                        @if ($position)
                            <a href="{{ route('admin.positions.index') }}" class="btn btn--success">New position</a>
                        @endif
                    </div>
                </form>
            </aside>

            <section class="candidates-page__table">
                <h2 class="candidates-page__section-title">All positions</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th class="table-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($positions as $p)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $p->name }}</td>
                                    <td class="table-actions">
                                        <div class="cell-flex">
                                            <a href="{{ route('admin.positions.index', ['edit' => $p->id]) }}" class="btn btn--warning btn--sm">Edit</a>
                                            <form action="{{ route('admin.positions.destroy', $p) }}" method="post" class="inline-form" onsubmit="return confirm('Delete this position?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-muted">No positions added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
