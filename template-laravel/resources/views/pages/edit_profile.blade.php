@extends('layouts.app')

@section('inline_errors', true)

@section('title',$user->name.' | Edit Profile')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('users.update',$user) }}">
    @csrf
    @method('PUT')
    <div class="px-4 sm:px-8 lg:px-32 py-14">
        <h1 class="mb-4 font-bold text-5xl">Edit Profile</h1>
        <div class="border-black border-2 flex flex-col xl:flex-row xl:justify-between gap-10 px-6 sm:px-10 xl:px-20 py-10">
            <div class="grid grid-cols-1 gap-6 w-full max-w-md">
                <div >
                <label for="name">Name:</label>
                    <input class="border border-black pl-1 w-full"
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name',$user->name)}}"
                        autofocus
                        autocomplete="name"
                        placeholder="e.g. Maria Silva"
                    >
                    @error('name')
                    <span class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div>
                    <label for="email">E-Mail Address:</label>
                    <input class=" border border-black pl-1 w-full"
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email',$user->email)}}"
                        autocomplete="email"
                        inputmode="email"
                        placeholder="name@example.com"
                    >
                    @error('email')
                    <span class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div>
                    <label for="bio">Biography:</label>
                    <textarea class="border border-black pl-1 w-full" id="bio" name="bio" rows="4" maxlength="1000" placeholder="Tell other users something about you (optional)">{{old('bio',$user->bio)}}</textarea>
                    @error('bio')
                        <span class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div> 
                <label for="password">Password:</label>
                <x-help text="Leave it empty to keep your current password. A new password needs at least 8 characters." />
                    <input class="border border-black pl-1 w-full"
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        placeholder="New password (optional)"
                    >
                    @error('password')
                        <span class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div> 
                    <label for="password-confirm">Confirm Password:</label>
                    <input class="border border-black pl-1 w-full"
                        id="password-confirm"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        placeholder="Write the new password again"
                    >
                </div>
                <div>
                    <x-button variant='secondary' type="submit">Confirm</x-button>
                    <x-button :href="route('users.show',$user)" variant='danger'>Cancel</x-button>
                </div>
            </div>
            <div class="flex flex-col gap-2 w-full max-w-md xl:w-80">
                <img class="mb-4 w-60 h-60 xl:w-80 xl:h-80 border rounded-full object-cover" alt="Profile picture" src="{{ $user->profile_picture ? asset('storage/' . $user->profile_picture) : asset('images/default-avatar.webp') }}">
                <div>
                    <label for="profile_picture">Upload new image:</label>
                    <x-help text="An image file (JPG, PNG...) of up to 4 MB." />
                </div>
                <input class="border border-black pl-1 w-full"
                        id="profile_picture"
                        type="file"
                        name="profile_picture"
                        accept="image/*"
                >
                @error('profile_picture')
                    <span class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</form>

{{-- delete account --}}
<form method="POST" action="{{ route('users.destroy', $user) }}">
    @csrf
    @method('DELETE')
    <div class="px-4 sm:px-8 lg:px-32 pb-14">
        <div class="border-red-600 border-2 px-6 sm:px-10 xl:px-20 py-10">
            <h2 class="mb-2 font-bold text-2xl text-red-600">Delete Account</h2>
            <p class="mb-4">
                This action cannot be undone. Your personal data will be removed.
                You cannot delete your account if you have active auctions, winning bids or open escrows.
            </p>
            <div class="grid grid-cols-1 gap-4 w-full max-w-md">
            <div>
                @if ($user->google_id)
                    <label for="delete-email">Confirm with your email:</label>
                    <x-help text="You log in with Google, so we do not ask for a password. Write your email to be sure that it is really you." />
                    <input class="border border-black pl-1 w-full"
                        id="delete-email"
                        type="email"
                        name="email"
                        autocomplete="email"
                        placeholder="Your email"
                        required
                    >
                @else
                    <label for="delete-password">Confirm with your password:</label>
                    <x-help text="We ask for your password again to be sure that it is really you." />
                    <input class="border border-black pl-1 w-full"
                        id="delete-password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Your current password"
                        required
                    >
                @endif
                    {{-- the errors of this form are shown here --}}
                    @if ($errors->deleteAccount->any())
                        <span class="mt-1 block text-sm text-red-600" role="alert">{{ $errors->deleteAccount->first() }}</span>
                    @endif
                </div>
            
                <div>
                    <x-button variant='danger' type="submit">Delete my account</x-button>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection