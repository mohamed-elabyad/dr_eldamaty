<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ApiBaseController extends Controller
{
    use AuthorizesRequests;
    use ValidatesRequests;

    public ?User $authUser;

    public function __construct()
    {
        $this->middleware(function (Request $request, callable $next) {
            /** @var User $user */
            $user = $request->user('sanctum');

            $this->authUser = $user;

            return $next($request);
        });
    }
}
