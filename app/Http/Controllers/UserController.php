<?php

namespace App\Http\Controllers;

use App\Models\Organ;
use App\Models\OrganUser;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly PermissionService $permissionService)
    {
    }

    private function scopedQuery(Request $request, bool $trashed = false): Builder
    {
        $query = $trashed ? User::onlyTrashed() : User::query();
        if (!$request->user()->is_super_admin) {
            $organId = $this->permissionService->organId($request->user());
            abort_unless($organId, 403, 'عضویت سازمانی معتبر ندارید.');
            $query->whereHas('organs', fn(Builder $q) => $q->where('organs.id', $organId));
        }
        return $query;
    }

    public function index(Request $request)
    {
        $users = $this->scopedQuery($request)
            ->select(['id', 'username', 'name', 'family', 'email', 'phone', 'is_active', 'created_at'])
            ->with(['organMembership.role:id,name,slug', 'organMembership.organ:id,name'])
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn(Builder $q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('family', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%"));
            })
            ->when($request->has('is_active'), fn(Builder $q) => $q->where('is_active', $request->boolean('is_active')))
            ->latest()->paginate(15);

        return ApiResponse::success([
            'users' => $users->items(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ], 'لیست کاربران دریافت شد.');
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $actorOrganId = $this->permissionService->organId($actor);
        abort_if(!$actor->is_super_admin && $request->filled('organ_id'), 403, 'تعیین سازمان توسط کاربر سازمانی مجاز نیست.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'family' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'organ_id' => ['sometimes', 'integer', 'exists:organs,id'],
            'role_id' => ['required_with:organ_id', 'nullable', 'integer', 'exists:roles,id'],
        ]);

        $organId = $actor->is_super_admin ? ($validated['organ_id'] ?? null) : $actorOrganId;
        abort_if(!$actor->is_super_admin && !$organId, 403, 'عضویت سازمانی معتبر ندارید.');

        if ($organId) {
            $roleId = $validated['role_id'] ?? null;
            if (!$actor->is_super_admin && !$roleId) {
                return ApiResponse::error('انتخاب نقش برای کاربر جدید الزامی است.', 422);
            }
            if ($roleId) {
                abort_unless(Role::where('id', $roleId)->where('organ_id', $organId)->exists(), 422, 'نقش انتخاب‌شده متعلق به این سازمان نیست.');
            }
        }

        $user = DB::transaction(function () use ($validated, $organId) {
            $user = User::create([
                'name' => $validated['name'],
                'family' => $validated['family'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);
            if ($organId) {
                OrganUser::create(['organ_id' => $organId, 'user_id' => $user->id, 'role_id' => $validated['role_id'] ?? null]);
            }
            return $user;
        });

        return ApiResponse::success($user->load('organMembership.role'), 'کاربر با موفقیت ایجاد شد.', 201);
    }

    public function show(Request $request, string $id)
    {
        $user = $this->scopedQuery($request)->with(['organMembership.organ', 'organMembership.role.permissions'])->findOrFail($id);
        return ApiResponse::success($user, 'اطلاعات کاربر دریافت شد.');
    }

    public function update(Request $request, string $id)
    {
        $user = $this->scopedQuery($request)->findOrFail($id);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'family' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['sometimes', 'required', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if (empty($validated['password'] ?? null))
            unset($validated['password']);
        elseif (isset($validated['password']))
            $validated['password'] = Hash::make($validated['password']);
        $user->update($validated);
        return ApiResponse::success($user->fresh(), 'اطلاعات کاربر ویرایش شد.');
    }

    public function destroy(Request $request, string $id)
    {
        $user = $this->scopedQuery($request)->findOrFail($id);
        abort_if((int) $request->user()->id === (int) $user->id, 422, 'امکان حذف حساب کاربری خودتان وجود ندارد.');
        abort_if($user->managedOrgan()->exists(), 422, 'ابتدا مدیر سازمان را تغییر دهید.');
        $user->delete();
        return ApiResponse::success(null, 'کاربر حذف شد.');
    }

    public function trashed(Request $request)
    {
        return ApiResponse::success($this->scopedQuery($request, true)->latest('deleted_at')->paginate(15), 'کاربران حذف‌شده دریافت شدند.');
    }

    public function restore(Request $request, string $id)
    {
        $user = $this->scopedQuery($request, true)->findOrFail($id);
        $user->restore();
        return ApiResponse::success($user->fresh(), 'کاربر بازیابی شد.');
    }

    public function forceDestroy(Request $request, string $id)
    {
        $user = $this->scopedQuery($request, true)->findOrFail($id);
        abort_if($user->managedOrgan()->exists(), 422, 'ابتدا مدیر سازمان را تغییر دهید.');
        $user->forceDelete();
        return ApiResponse::success(null, 'کاربر برای همیشه حذف شد.');
    }

    public function assignRole(Request $request, string $id)
    {
        $user = $this->scopedQuery($request)->findOrFail($id);
        $membership = $user->organMembership()->firstOrFail();
        $validated = $request->validate(['role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('organ_id', $membership->organ_id)]]);
        abort_if((int) $request->user()->id === (int) $user->id && !$request->user()->is_super_admin, 422, 'امکان تغییر نقش خودتان وجود ندارد.');
        $membership->update(['role_id' => $validated['role_id']]);
        return ApiResponse::success($membership->fresh()->load('role.permissions'), 'نقش کاربر تغییر کرد.');
    }
}
