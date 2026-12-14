<?php

namespace App\Http\Controllers;

use App\Models\Organ;
use App\Models\OrganUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrganController extends Controller
{
    public function __construct(private readonly PermissionService $permissionService)
    {
    }

    private function queryForActor(Request $request): Builder
    {
        $query = Organ::query();
        if (!$request->user()->is_super_admin) {
            $organId = $this->permissionService->organId($request->user());
            abort_unless($organId, 403, 'عضویت سازمانی معتبر ندارید.');
            $query->whereKey($organId);
        }
        return $query;
    }

    public function index(Request $request)
    {
        $organs = $this->queryForActor($request)->with('manager:id,name,family,email')
            ->withCount('users')->when($request->filled('search'), fn(Builder $q) => $q->where('name', 'like', '%' . $request->input('search') . '%'))
            ->latest()->paginate(15);
        return ApiResponse::success($organs, 'لیست سازمان‌ها دریافت شد.');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->is_super_admin, 403, 'فقط سوپر ادمین می‌تواند سازمان ایجاد کند.');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'manager_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'code' => ['nullable', 'string', 'max:50', 'unique:organs,code'],
            'type' => ['nullable', 'string', 'max:100'],
            'national_id' => ['nullable', 'string', 'max:20', 'unique:organs,national_id'],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'economic_code' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:20'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $organ = DB::transaction(function () use ($validated) {
            $manager = User::query()->lockForUpdate()->findOrFail($validated['manager_id']);
            abort_if($manager->organMembership()->exists(), 422, 'مدیر انتخاب‌شده عضو سازمان دیگری است.');
            $organ = Organ::create($validated + ['is_active' => true]);

            $managerRole = Role::create(['organ_id' => $organ->id, 'name' => 'مدیر سازمان', 'slug' => 'organ-manager', 'description' => 'مدیریت کامل سازمان', 'is_system' => true]);
            $memberRole = Role::create(['organ_id' => $organ->id, 'name' => 'کاربر سازمان', 'slug' => 'member', 'description' => 'دسترسی پایه سازمان', 'is_system' => true]);
            $managerRole->permissions()->sync(Permission::query()->pluck('id')->all());
            $viewUsers = Permission::where('slug', 'users.view')->value('id');
            if ($viewUsers)
                $memberRole->permissions()->sync([$viewUsers]);

            $organ->manager_id = $manager->id;
            $organ->save();
            OrganUser::create(['organ_id' => $organ->id, 'user_id' => $manager->id, 'role_id' => $managerRole->id]);
            return $organ;
        });

        return ApiResponse::success($organ->load('manager:id,name,family,email')->loadCount('users'), 'سازمان ایجاد شد.', 201);
    }

    public function show(Request $request, string $id)
    {
        $organ = $this->queryForActor($request)->with(['manager:id,name,family,email,phone,is_active', 'users:id,name,family,email,phone,is_active'])
            ->withCount('users')->findOrFail($id);
        return ApiResponse::success($organ, 'اطلاعات سازمان دریافت شد.');
    }

    public function update(Request $request, string $id)
    {
        $organ = $this->queryForActor($request)->findOrFail($id);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'manager_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'code' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('organs', 'code')->ignore($organ->id)],
            'type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('organs', 'national_id')->ignore($organ->id)],
            'registration_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'economic_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'website' => ['sometimes', 'nullable', 'url', 'max:255'],
            'province' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        abort_if(isset($validated['manager_id']) && !$request->user()->is_super_admin, 403, 'تغییر مدیر سازمان فقط توسط سوپر ادمین انجام می‌شود.');
        abort_if(array_key_exists('is_active', $validated) && !$request->user()->is_super_admin, 403, 'تغییر وضعیت فعال بودن سازمان فقط توسط سوپر ادمین انجام می‌شود.');

        DB::transaction(function () use ($organ, $validated) {
            if (isset($validated['manager_id']) && (int) $validated['manager_id'] !== (int) $organ->manager_id) {
                $newManager = User::lockForUpdate()->findOrFail($validated['manager_id']);
                $membership = $newManager->organMembership()->first();
                abort_if($membership && (int) $membership->organ_id !== (int) $organ->id, 422, 'مدیر جدید عضو سازمان دیگری است.');
                $managerRole = $organ->roles()->where('slug', 'organ-manager')->firstOrFail();
                $memberRole = $organ->roles()->where('slug', 'member')->firstOrFail();
                OrganUser::where('organ_id', $organ->id)->where('user_id', $organ->manager_id)->update(['role_id' => $memberRole->id]);
                if ($membership)
                    $membership->update(['role_id' => $managerRole->id]);
                else
                    OrganUser::create(['organ_id' => $organ->id, 'user_id' => $newManager->id, 'role_id' => $managerRole->id]);
                $organ->manager_id = $newManager->id;
            }
            $organ->fill(collect($validated)->except('manager_id')->all());
            $organ->save();
        });
        return ApiResponse::success($organ->fresh()->load('manager:id,name,family,email')->loadCount('users'), 'سازمان ویرایش شد.');
    }

    public function destroy(Request $request, string $id)
    {
        abort_unless($request->user()->is_super_admin, 403, 'فقط سوپر ادمین می‌تواند سازمان را حذف کند.');
        $organ = Organ::findOrFail($id);
        DB::transaction(function () use ($organ) {
            $organ->users()->detach();
            $organ->delete();
        });
        return ApiResponse::success(null, 'سازمان حذف شد.');
    }

    public function addUser(Request $request, string $id)
    {
        $organ = $this->queryForActor($request)->findOrFail($id);
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('organ_id', $organ->id)],
        ]);
        $user = User::findOrFail($validated['user_id']);
        abort_if($user->organMembership()->exists(), 422, 'کاربر قبلاً عضو یک سازمان شده است.');
        OrganUser::create(['organ_id' => $organ->id, 'user_id' => $user->id, 'role_id' => $validated['role_id']]);
        return ApiResponse::success($user->load('organMembership.role'), 'کاربر به سازمان اضافه شد.', 201);
    }

    public function removeUser(Request $request, string $id, string $userId)
    {
        $organ = $this->queryForActor($request)->findOrFail($id);
        $membership = OrganUser::where('organ_id', $organ->id)->where('user_id', $userId)->firstOrFail();
        abort_if((int) $organ->manager_id === (int) $userId, 422, 'ابتدا مدیر سازمان را تغییر دهید.');
        $membership->delete();
        return ApiResponse::success(null, 'کاربر از سازمان خارج شد.');
    }

    public function availableUsers(Request $request)
    {
        abort_unless($request->user()->is_super_admin, 403, 'این فهرست فقط در دسترس سوپر ادمین است.');
        $users = User::query()->whereDoesntHave('organMembership')
            ->select(['id', 'name', 'family', 'email', 'phone', 'is_active'])->latest()->paginate(15);
        return ApiResponse::success($users, 'کاربران بدون سازمان دریافت شدند.');
    }
}
