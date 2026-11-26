<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\StoreMemberRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $paginator = User::query()
            ->select(['id', 'name', 'email', 'role', 'created_at'])
            ->where('role', 'member')
            ->withCount('activeLoans')
            ->latest('id')
            ->paginate($perPage);

        return ApiResponse::paginated($paginator, 'Members retrieved successfully.');
    }

    public function store(StoreMemberRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $member = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'member',
        ]);

        return ApiResponse::success([
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'role' => $member->role,
        ], 'Member created successfully.', 201);
    }

    public function destroy(User $member): JsonResponse
    {
        if ($member->role !== 'member') {
            return ApiResponse::error('Target user is not a member.', 422);
        }

        if ($member->activeLoans()->exists()) {
            return ApiResponse::error('Cannot delete a member with active loans.', 422);
        }

        $member->delete();

        return ApiResponse::success(null, 'Member deleted successfully.');
    }
}
