@extends('layouts.admin')

@section('title', 'Voted list')

@section('content')
    <h1>Tokens used to vote</h1>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Token</th>
                    <th>PIN</th>
                    <th>Voted at</th>
                    <th>Device</th>
                </tr>
            </thead>
            <tbody
                id="admin-votes-tbody"
                data-live-feed="{{ route('admin.voted-list.feed') }}"
                data-live-type="admin-votes"
                data-live-interval="3000"
            >
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><code style="font-size: 0.85em;">{{ $row->ref_number }}</code></td>
                        <td>
                            @if ($row->activation_code)
                                <code style="font-size: 0.85em;">{{ $row->activation_code }}</code>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-muted">{{ $row->voted_at?->format('F j, Y, g:i a') ?? '—' }}</td>
                        <td>{{ $row->voted_device ?? 'Unknown device' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-muted">No votes have been cast yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
