@extends('layouts.app')

@section('title', 'User: ' . $user->name)

@section('inline_errors', true)

@section('content')
<section id="admin-user">
    <p class="mb-4"><a href="{{ route('admin.user.index') }}" class="underline">Back to users</a></p>

    <h2 class="text-2xl font-semibold mb-6">{{ $user->name }}</h2>

    <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2 mb-6">
        <dt class="font-semibold">Email</dt>
        <dd>{{ $user->email ?? '—' }}</dd>

        <dt class="font-semibold">Bio</dt>
        <dd>{{ $user->bio ?? '—' }}</dd>

        <dt class="font-semibold">Balance</dt>
        <dd>{{ $user->balance }} credits</dd>

        <dt class="font-semibold">Registered</dt>
        <dd>{{ \Illuminate\Support\Carbon::parse($user->registration_date)->format('d/m/Y') }}</dd>

        <dt class="font-semibold">Status</dt>
        <dd>
            @if ($user->is_deleted)
                deleted
            @elseif ($block)
                blocked ({{ $block->reason }}),
                {{ $block->unblock_date ? 'until ' . $block->unblock_date->format('d/m/Y H:i') : 'with no end date' }}
            @else
                active
            @endif
        </dd>
    </dl>

    @unless ($user->is_deleted)
        <p class="mb-8"><a href="{{ route('admin.user.edit', $user) }}" class="underline">Edit user</a></p>

        {{-- US52: com um bloqueio ativo mostra o botão de desbloquear; sem bloqueio, o formulário (R1001) --}}
        @error('block')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        @if ($block)
            <form method="POST" action="{{ route('admin.user.unblock', $user) }}" class="mb-8">
                @csrf
                @method('DELETE')
                <button type="submit">Unblock user</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.user.block', $user) }}" class="flex flex-col gap-2 max-w-md mb-8">
                @csrf
                <h3 class="text-xl font-semibold">Block user</h3>

                <label for="block-reason">Reason</label>
                <x-help text="Explain why the user is blocked. While blocked, the user cannot bid, create auctions, rate or ask questions." />
                <textarea id="block-reason" name="reason" required maxlength="1000"
                    placeholder="e.g. Asked buyers to pay outside the platform"
                    @error('reason') aria-invalid="true" aria-describedby="block-reason-error" @enderror>{{ old('reason') }}</textarea>
                @error('reason')
                    <span id="block-reason-error" class="error" role="alert">{{ $message }}</span>
                @enderror

                <label for="block-until">Blocked until (optional)</label>
                <input id="block-until" type="datetime-local" name="unblock_date" value="{{ old('unblock_date') }}"
                    aria-describedby="block-until-hint @error('unblock_date') block-until-error @enderror"
                    @error('unblock_date') aria-invalid="true" @enderror>
                <small id="block-until-hint">Leave empty to block with no end date.</small>
                @error('unblock_date')
                    <span id="block-until-error" class="error" role="alert">{{ $message }}</span>
                @enderror

                <button type="submit">Block user</button>
            </form>
        @endif


        {{-- US53: the admin deletes the account --}}
        @error('delete')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('admin.user.destroy', $user) }}" class="mb-8"
            onsubmit="return confirm('Delete this account? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit">Delete account</button>
        </form>
    @endunless

    <h3 class="text-xl font-semibold mb-4">Auctions</h3>

    @if ($auctions->isEmpty())
        <p>This user has no auctions.</p>
    @else
        <ul class="space-y-2">
            @foreach ($auctions as $auction)
                <li>
                    <a href="{{ route('auctions.show', $auction) }}" class="underline">{{ $auction->title }}</a>
                    · {{ $auction->status }}
                    · {{ $auction->current_price ?? $auction->starting_price }} credits
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
