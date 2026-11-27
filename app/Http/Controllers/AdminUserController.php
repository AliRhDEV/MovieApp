<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim($validated['q'] ?? '');

        $users = User::query()
            ->with('role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function block(Request $request, User $user): RedirectResponse
    {
        abort_if(
            $request->user()->is($user),
            403,
            __('You cannot block your own account.')
        );

        if (! $user->is_blocked) {
            $user->is_blocked = true;
            $user->remember_token = Str::random(60);
            $user->save();
        }

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('The account has been blocked.'));
    }

    public function unblock(User $user): RedirectResponse
    {
        if ($user->is_blocked) {
            $user->is_blocked = false;
            $user->save();
        }

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('The account has been unblocked.'));
    }

    public function destroy(Request $request, User $user, AccountDeletionService $accounts): RedirectResponse
    {
        abort_if(
            $request->user()->is($user),
            403,
            __('You cannot delete your own account.')
        );

        $request->validate([
            'confirm_delete' => ['required', 'accepted'],
        ]);

        $accounts->delete($user);

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('The account and its related records have been deleted.'));
    }
}
