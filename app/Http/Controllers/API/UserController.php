<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        abort_if(!Auth::user()->isAPI(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $users = User::all();

        return response()->json($users);
    }

    public function store(Request $request)
    {
        abort_if(!Auth::user()->isAPI(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $user = User::create($this->attributes($request));

        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        abort_if(!Auth::user()->isAPI(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        abort_if(!Auth::user()->isAPI(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $user->update($this->attributes($request));

        return response()->json();
    }

    public function destroy(User $user)
    {
        abort_if(!Auth::user()->isAPI(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $user->delete();

        return response()->json();
    }

    /**
     * Request attributes, with the password hashed. Clients may also send
     * a password that is already hashed: it is kept as is.
     *
     * @return array<string, mixed>
     */
    private function attributes(Request $request): array
    {
        $attributes = $request->all();

        if (is_string($attributes['password'] ?? null) && ! Hash::isHashed($attributes['password'])) {
            $attributes['password'] = Hash::make($attributes['password']);
        }

        return $attributes;
    }
}
