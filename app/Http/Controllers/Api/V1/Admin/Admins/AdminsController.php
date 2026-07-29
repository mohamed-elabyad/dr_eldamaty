<?php

namespace App\Http\Controllers\Api\V1\Admin\Admins;

use App\Http\Controllers\Api\V1\ApiBaseController;
use App\Http\Requests\V1\Admin\Admins\IndexAdminRequest;
use App\Http\Requests\V1\Admin\Admins\StoreAdminRequest;
use App\Http\Requests\V1\Admin\Admins\UpdateAdminRequest;
use App\Http\Resources\V1\Admin\AdminResource;
use App\Models\Admin;
use App\Repositories\AdminRepository;
use App\Responses\CustomJsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AdminsController extends ApiBaseController
{
    public function __construct(
        private readonly AdminRepository $adminRepository
    ) {
        return parent::__construct();
    }

    public function index(IndexAdminRequest $request)
    {
        $admins = Admin::query()
            ->filter($request->only(['name', 'email', 'phone', 'role', 'is_active']))
            ->with('roles')
            ->latest()
            ->paginate(perPage: $request->integer('per_page', 15));

        return CustomJsonResponse::success(
            data: [
                'admins' => AdminResource::collection($admins),
                'pagination' => [
                    'current_page' => $admins->currentPage(),
                    'last_page' => $admins->lastPage(),
                    'per_page' => $admins->perPage(),
                    'total' => $admins->total(),
                ],
            ],
        );
    }

    public function store(StoreAdminRequest $request)
    {
        $adminData = $request->safe()->except(['image', 'role']);

        $admin = $this->adminRepository->create($adminData);

        $admin->assignRole($request->role);

        if ($request->hasFile('image')) {
            $admin
                ->addMedia($request->file('image'))
                ->toMediaCollection('user_profile');
        }

        $admin = $admin->load('roles');

        return CustomJsonResponse::success(
            message: __('admins.created'),
            data: ['admin' => $admin->toResource()],
            statusCode: Response::HTTP_CREATED
        );
    }

    public function update(UpdateAdminRequest $request, Admin $admin)
    {
        $adminData = $request->safe()->except(['image', 'role', 'is_active']);

        if ($request->has('is_active')) {
            $adminData['is_active'] = $request->boolean('is_active');
        }

        $admin = $this->adminRepository->findByEmail($request->str('email')->toString());

        $admin = $this->adminRepository->update($admin, $adminData);

        if ($request->has('role')) {
            $admin->syncRoles($request->validated('role'));
        }

        if ($request->hasFile('image')) {
            $admin
                ->addMedia($request->file('image'))
                ->toMediaCollection('user_profile');
        }

        $admin = $admin->load('roles');

        return CustomJsonResponse::success(
            message: __('admins.updated'),
            data: ['admin' => $admin->toResource()],
        );
    }

    public function destroy(Admin $admin)
    {
        if ($admin->id === 1) {
            return CustomJsonResponse::success(
                message: __('admins.cant_delete')
            );
        }

        $this->adminRepository->delete($admin);

        return CustomJsonResponse::success(
            statusCode: Response::HTTP_NO_CONTENT
        );
    }
}
