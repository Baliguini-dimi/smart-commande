<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        return view('admin.users', [
            'search' => $search,
            'users' => User::with('restaurant:id,name')
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn ($match) => $match->where('name', 'like', $like)->orWhere('email', 'like', $like));
                })
                ->latest('id')
                ->simplePaginate(30)
                ->withQueryString(),
        ]);
    }

    /** Only support accounts are created here. Administrators come from the command line. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|lowercase|max:255|unique:users',
            'password' => ['required', Password::min(12)],
        ]);
        $user = new User($data);
        $user->role = Role::Support;
        $user->save();
        ActivityLog::record('support.added', "Compte support créé : {$user->email}");

        return back()->with('success', "Compte support de {$user->name} créé.");
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, 'Vous ne pouvez pas bloquer votre propre compte.');
        $user->forceFill(['is_active' => ! $user->is_active, 'platform_blocked_at' => $user->is_active ? now() : null])->save();
        ActivityLog::record('user.toggled', "{$user->email} ".($user->is_active ? 'réactivé' : 'bloqué').' par la plateforme', $user->restaurant_id);

        return back()->with('success', "Compte de {$user->name} ".($user->is_active ? 'réactivé.' : 'bloqué.'));
    }
}
