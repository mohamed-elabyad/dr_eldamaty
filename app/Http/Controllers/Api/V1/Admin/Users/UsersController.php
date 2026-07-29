<?php

namespace App\Http\Controllers\Api\V1\Admin\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\Users\StoreUserRequest;
use App\Http\Requests\V1\Admin\Users\UpdateUserRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UsersController extends Controller
{
    public function __construct(private readonly UserRepository $userRepository) {}

    public function index(Request $request)
    {
        $users = User::query()
            ->filter($request->only(['name', 'email', 'phone', 'is_active']))
            ->latest()
            ->paginate(perPage: $request->integer('per_page', 15));

        return CustomJsonResponse::success(
            data: [
                'users' => UserResource::collection($users),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ]
        );
    }

    public function show(User $user)
    {
        return CustomJsonResponse::success(
            data: [
                'user' => $user->toResource(),
            ]
        );
    }

    public function store(StoreUserRequest $request)
    {
        $userData = $request->safe()->except('image');

        $user = $this->userRepository->create($userData);

        if ($request->hasFile('image')) {
            $user
                ->addMedia($request->file('image'))
                ->toMediaCollection('user_profile');
        }

        return CustomJsonResponse::success(
            message: __('users.created'),
            data: ['user' => $user->toResource()],
            statusCode: Response::HTTP_CREATED
        );
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $userData = $request->safe()->except('image');

        $user = $this->userRepository->update($user, $userData);

        if ($request->hasFile('image')) {
            $user
                ->addMedia($request->file('image'))
                ->toMediaCollection('user_profile');
        }

        return CustomJsonResponse::success(
            message: __('users.updated'),
            data: ['user' => $user->toResource()]
        );
    }

    public function destroy(User $user)
    {
        $this->userRepository->delete($user);

        return CustomJsonResponse::success(
            statusCode: Response::HTTP_NO_CONTENT
        );
    }
}
