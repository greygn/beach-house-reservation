<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users)
    {
    }

    // GET /admin/users
    public function index(): JsonResponse
    {
        return response()->json(User::paginate());
    }

    // GET /admin/users/{user}
    public function show(User $user): JsonResponse
    {
        return response()->json($user);
    }

    // PUT/PATCH /admin/users/{user}
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'sometimes|string|max:20',
            'password' => 'sometimes|string|min:8',
            'is_admin' => 'sometimes|boolean',
        ]);

        return response()->json($this->users->update($user, $request->user(), $data));
    }

    // DELETE /admin/users/{user}
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->users->delete($user, $request->user());

        return response()->json(null, 204);
    }
}
