<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

trait ResolvesUser
{
    protected function resolveUser(Request $request, $userId): User
    {
        $user = User::find($userId);

        if (! $user) {
            throw new HttpResponseException(
                response()->json(['message' => 'User not found'], 404)
            );
        }

        if ($request->user()->id !== $user->id) {
            throw new HttpResponseException(
                response()->json(['message' => 'Forbidden'], 403)
            );
        }

        return $user;
    }
}