@extends('layouts.ec')

@section('title', 'List of votes cast')

@section('content')
    <h1>List of votes cast</h1>
    <p class="text-muted mb-4">Tokens that have completed voting, with the time and device used.</p>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Token</th>
                    <th>Voted at</th>
                    <th>Device used</th>
                </tr>
            </thead>
            <tbody
                id="ec-votes-tbody"
                data-live-feed="{{ route('ec.voted-lists.feed') }}"
                data-live-type="ec-votes"
                data-live-interval="3000"
            >
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><code style="font-size: 0.85em;">{{ $row->ref_number }}</code></td>
                        <td class="text-muted">{{ $row->voted_at?->format('F j, Y, g:i a') ?? '—' }}</td>
                        <td>{{ $row->voted_device ?? 'Unknown device' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-muted">No votes have been cast yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
