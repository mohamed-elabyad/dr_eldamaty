<?php

namespace App\Http\Controllers\Api\V1\Admin\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\Clinic\StoreClinicRequest;
use App\Http\Requests\V1\Admin\Clinic\UpdateClinicRequest;
use App\Http\Resources\V1\Admin\ClinicResource;
use App\Models\Clinic;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ClinicController extends Controller
{
    public function index(Request $request)
    {
        $clinics = Clinic::query()
            ->with('clinicBookingDays')
            ->latest()
            ->paginate(perPage: $request->integer('per_page', 15));

        return CustomJsonResponse::success(
            data: [
                'clinics' => ClinicResource::collection($clinics->items()),
                'pagination' => [
                    'current_page' => $clinics->currentPage(),
                    'last_page' => $clinics->lastPage(),
                    'per_page' => $clinics->perPage(),
                    'total' => $clinics->total(),
                ],
            ],
        );
    }

    public function store(StoreClinicRequest $request)
    {
        $clinic = DB::transaction(function () use ($request) {
            $clinic = Clinic::query()->create($request->safe()->except('days'));

            $clinic->clinicBookingDays()->createMany($request->validated('days'));

            return $clinic;
        });

        return CustomJsonResponse::success(
            message: __('clinic.created'),
            data: ['clinic' => $clinic->load('clinicBookingDays')->toResource()],
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function update(UpdateClinicRequest $request, Clinic $clinic)
    {
        DB::transaction(function () use ($request, $clinic) {
            $clinic->update($request->safe()->except('days'));

            foreach ($request->validated('days', []) as $day) {
                if (isset($day['id'])) {
                    $clinic->clinicBookingDays()->whereKey($day['id'])->update(Arr::except($day, 'id'));
                } else {
                    $clinic->clinicBookingDays()->create($day);
                }
            }
        });

        return CustomJsonResponse::success(
            message: __('clinic.updated'),
            data: ['clinic' => $clinic->fresh('clinicBookingDays')->toResource()],
        );
    }

    public function destroy(Clinic $clinic)
    {
        DB::transaction(function () use ($clinic) {
            $clinic->clinicBookingDays()->delete();
            $clinic->delete();
        });

        return CustomJsonResponse::success(
            message: __('clinic.deleted'),
            statusCode: Response::HTTP_NO_CONTENT,
        );
    }
}
