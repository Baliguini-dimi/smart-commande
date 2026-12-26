<?php

namespace App\Http\Controllers\Gerant;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        return view('gerant.team', [
            'members' => $request->user()->restaurant->team()->orderByDesc('is_active')->orderBy('name')->get(),
            'roles' => $request->user()->role->manageableRoles(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|lowercase|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::enum(Role::class)->only($request->user()->role->manageableRoles())],
            'password' => ['required', Password::defaults()],
        ]);

        $member = new User($data);
        $member->role = Role::from($data['role']);
        $member->restaurant_id = $request->user()->restaurant_id;
        $member->save();
        ActivityLog::record('team.added', "{$member->name} ajouté comme {$member->role->label()}");

        return back()->with('success', "{$member->name} peut maintenant se connecter.");
    }

    public function update(Request $request, User $member)
    {
        $manager = $request->user();
        $allowed = $manager->role->manageableRoles();
        abort_unless(
            $member->restaurant_id === $manager->restaurant_id && in_array($member->role, $allowed, true),
            403,
            'Vous ne pouvez pas modifier ce compte.',
        );

        $data = $request->validate([
            'role' => ['sometimes', Rule::enum(Role::class)->only($allowed)],
            'is_active' => 'sometimes|boolean',
        ]);

        abort_if($request->boolean('is_active') && $member->platform_blocked_at, 403, 'Ce compte a été bloqué par la plateforme. Contactez le support.');

        $member->forceFill($data)->save();
        ActivityLog::record('team.updated', "{$member->name} : {$member->role->label()}, ".($member->is_active ? 'actif' : 'désactivé'));

        return back()->with('success', "Compte de {$member->name} mis à jour.");
    }
}
