<?php

namespace App\Http\Controllers\Api\V1\Admin\Roles;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\Roles\StoreRoleRequest;
use App\Http\Requests\V1\Admin\Roles\UpdateRoleRequest;
use App\Http\Resources\V1\Admin\RoleResource;
use App\Repositories\RoleRepository;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function __construct(private readonly RoleRepository $roleRepository) {}

    public function index(Request $request)
    {
        $roles = $this->roleRepository->paginate();

        return CustomJsonResponse::success(
            data: [
                'roles' => RoleResource::collection($roles),
            ]
        );
    }

    public function list()
    {
        return CustomJsonResponse::success(
            data: [
                'roles' => Role::query()->pluck('name'),
            ]
        );
    }

    public function store(StoreRoleRequest $request)
    {
        $role = Role::create([
            'name' => $request->validated('name'),
            'guard_name' => 'admin',
        ]);

        $role->syncPermissions($request->validated('permissions'));

        return CustomJsonResponse::success(
            message: __('role.created'),
            data: ['role' => RoleResource::make($role->load('permissions'))],
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        $role->update($request->safe()->except('permissions'));

        if ($request->has('permissions')) {
            $role->syncPermissions($request->validated('permissions'));
        }

        return CustomJsonResponse::success(
            message: __('role.updated'),
            data: ['role' => RoleResource::make($role->fresh('permissions'))],
        );
    }

    public function destroy(Role $role)
    {
        $role->delete();

        return CustomJsonResponse::success(
            message: __('role.deleted'),
            statusCode: Response::HTTP_NO_CONTENT,
        );
    }
}
