<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\Auction;
use App\Models\Block;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\QueryException;

class UserManagementController extends Controller
{
    private const USERS_PER_PAGE = 20;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,blocked,deleted'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';

        $query = User::query()
            ->select('users.*')
            ->addSelect(['is_blocked' => $this->activeBlocks()->selectRaw('count(*) > 0')]);

        if ($search !== '') {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(function (Builder $q) use ($pattern) {
                $q->where('name', 'ILIKE', $pattern)
                    ->orWhere('email', 'ILIKE', $pattern);
            });
        }

        if ($status === 'deleted') {
            $query->where('is_deleted', true);
        } elseif ($status === 'blocked') {
            $query->where('is_deleted', false)->whereExists($this->activeBlocks());
        } elseif ($status === 'active') {
            $query->where('is_deleted', false)->whereNotExists($this->activeBlocks());
        }

        $users = $query->orderBy('name')
            ->paginate(self::USERS_PER_PAGE)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'status' => $status,
        ]);
    }

    private function activeBlocks(): Builder
    {
        return Block::query()
            ->whereColumn('id_blocked_user', 'users.id')
            ->where(function (Builder $query) {
                $query->whereNull('unblock_date')
                    ->orWhere('unblock_date', '>', now());
            });
    }

    //R503: shows the form where the administrator creates a new user account.
    //only admins can open it (the route uses the 'auth:admin' middleware).
    public function create(): View
    {
        return view('admin.users.create');
    }

    //R504: runs when the administrator sends the form (US51).
    //it checks the data, creates the new user and goes to the user's page.
    public function store(Request $request): RedirectResponse
    {
        //1) check the data before saving it.
        //we use the same rules as the sign up (US13), because a user created by the admin
        //must respect the same conditions. 
        $validated = $request->validate([
            'name' => 'required|string|max:250',
            'email' => ['required', 'email', 'max:250', 'unique:users', Rule::unique('administrator', 'email')],
            'password' => 'required|min:8|confirmed',
            'bio' => 'nullable|string|max:1000',
        ]);

        //2) create the new user in the users table.
        //the password is hashed automatically by the User model ('hashed' cast).
        //no balance: the new user starts with the default balance (0)
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'bio' => $validated['bio'] ?? null,
        ]);

        //3) go to the page of the new user (R505) with a success message.
        //the admin stays logged in as admin (no login as the new user, unlike US13).
        return redirect()->route('admin.user.show', $user)
            ->withSuccess('The user account was created successfully!');
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);
        $block = $this->activeBlock($user);

        $auctions = Auction::where('id_owner', $user->id)
            ->orderByDesc('id')
            ->get();

        return view('admin.users.show', [
            'user' => $user,
            'block' => $block,
            'auctions' => $auctions,
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                Rule::unique('administrator', 'email'),
            ],
            'bio' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.user.show', $user)
            ->withSuccess('User updated.');
    }

    //R1001 (US52): blocks the user, with a reason and an optional end date.
    //while blocked, the triggers refuse bids, auctions, ratings and questions (BR12).
    public function block(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('block', $user);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'unblock_date' => ['nullable', 'date', 'after:now'],
        ]);

        if ($this->activeBlock($user) !== null) {
            return redirect()->route('admin.user.show', $user)
                ->withErrors(['block' => 'This user is already blocked.']);
        }

        Block::create([
            'reason' => $validated['reason'],
            'unblock_date' => $validated['unblock_date'] ?? null,
            'id_admin' => Auth::guard('admin')->id(),
            'id_blocked_user' => $user->id,
        ]);

        return redirect()->route('admin.user.show', $user)
            ->withSuccess('The user was blocked.');
    }

    //R1002 (US52): ends the active block now; the old block stays in the history.
    public function unblock(User $user): RedirectResponse
    {
        Gate::authorize('unblock', $user);

        $block = $this->activeBlock($user);
        abort_if($block === null, 404);

        $block->update(['unblock_date' => now()]);

        return redirect()->route('admin.user.show', $user)
            ->withSuccess('The user was unblocked.');
    }

    //R1003 (US53): the admin deletes a user account.
    //the database trigger (TRG10) checks BR09 and hides the personal data
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        try {
            $user->is_deleted = true;
            $user->save();
        } catch (QueryException $e) {
            
            preg_match('/ERROR:\s+([^\n]+)/', $e->errorInfo[2] ?? '', $matches);
            $message = preg_replace('/^BR\d+:\s*/', '', $matches[1] ?? 'The account could not be deleted.');
            return redirect()->route('admin.user.show', $user)
                ->withErrors(['delete' => $message]);
        }

        return redirect()->route('admin.user.index')
            ->withSuccess('The user account was deleted.');
    }


    //the block without end date or that ends in the future
    private function activeBlock(User $user): ?Block
    {
        return Block::where('id_blocked_user', $user->id)
            ->where(function (Builder $query) {
                $query->whereNull('unblock_date')
                    ->orWhere('unblock_date', '>', now());
            })
            ->orderByDesc('block_date')
            ->first();
    }
}
