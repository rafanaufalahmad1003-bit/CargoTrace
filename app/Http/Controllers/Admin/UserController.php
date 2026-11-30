<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditService;

class UserController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    public function index()
    {
        return view('admin.users', [
            'users' => User::withCount('shipments')->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $user = User::create($data);

        $this->audit->log('user.created', 'user', $user->id, ['email' => $user->email, 'role' => $user->role]);

        return back()->with('success', 'User account created.');
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $data['is_active'] = $request->boolean('is_active', $user->is_active);
        $user->update($data);

        $this->audit->log('user.updated', 'user', $user->id, ['email' => $user->email, 'role' => $user->role]);

        return back()->with('success', 'User account updated.');
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot deactivate your own account.');

        $user->update(['is_active' => false]);

        $this->audit->log('user.updated', 'user', $user->id, ['deactivated' => true]);

        return back()->with('success', 'User account deactivated.');
    }
}
