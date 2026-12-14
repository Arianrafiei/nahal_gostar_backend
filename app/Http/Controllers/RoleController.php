<?php

namespace App\Http\Controllers;

use App\Models\Organ;
use App\Models\Permission;
use App\Models\Role;
use App\Services\PermissionService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct(private readonly PermissionService $permissionService)
    {
    }

    private function organId(Request $request): ?int
    {
        $user = $request->user();
        if ($user->is_super_admin) {
            return $request->integer('organ_id') ?: null;
        }
        return $this->permissionService->organId($user);
    }

    public function permissions()
    {
        return ApiResponse::success(
            Permission::query()->orderBy('group')->orderBy('id')->get(),
            'فهرست مجوزها دریافت شد.'
        );
    }

    public function index(Request $request)
    {
        $organId = $this->organId($request);
        abort_unless($organId, 422, 'برای مشاهده نقش‌ها باید سازمان مشخص باشد.');

        $roles = Role::query()->where('organ_id', $organId)
            ->with('permissions:id,name,slug,group')
            ->withCount('memberships')->orderBy('id')->paginate(15);

        return ApiResponse::success($roles, 'فهرست نقش‌ها دریافت شد.');
    }

    public function store(Request $request)
    {
        $organId = $this->organId($request);
        abort_unless($organId, 422, 'سازمان مقصد مشخص نشده است.');

        if ($request->user()->is_super_admin) {
            abort_unless(Organ::whereKey($organId)->exists(), 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('roles')->where('organ_id', $organId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        $role = Role::create([
            'organ_id' => $organId,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
        ]);
        $role->permissions()->sync($validated['permission_ids'] ?? []);

        return ApiResponse::success($role->load('permissions'), 'نقش با موفقیت ایجاد شد.', 201);
    }

    public function show(Request $request, string $id)
    {
        $role = $this->findRoleForActor($request, $id);
        return ApiResponse::success($role->load('permissions:id,name,slug,group'), 'اطلاعات نقش دریافت شد.');
    }

    public function update(Request $request, string $id)
    {
        $role = $this->findRoleForActor($request, $id);
        abort_if($role->is_system, 422, 'نقش سیستمی قابل ویرایش نیست.');

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'slug' => ['sometimes', 'required', 'string', 'max:100', 'alpha_dash', Rule::unique('roles')->where('organ_id', $role->organ_id)->ignore($role->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        $role->fill(collect($validated)->only(['name', 'slug', 'description'])->all())->save();
        if (array_key_exists('permission_ids', $validated)) {
            $role->permissions()->sync($validated['permission_ids']);
        }

        return ApiResponse::success($role->fresh()->load('permissions'), 'نقش با موفقیت ویرایش شد.');
    }

    public function destroy(Request $request, string $id)
    {
        $role = $this->findRoleForActor($request, $id);
        abort_if($role->is_system, 422, 'نقش سیستمی قابل حذف نیست.');
        abort_if($role->memberships()->exists(), 422, 'ابتدا نقش را از کاربران بردارید.');
        $role->delete();

        return ApiResponse::success(null, 'نقش با موفقیت حذف شد.');
    }

    private function findRoleForActor(Request $request, string $id): Role
    {
        $query = Role::query();
        if (!$request->user()->is_super_admin) {
            $organId = $this->permissionService->organId($request->user());
            abort_unless($organId, 403, 'عضویت سازمانی معتبر ندارید.');
            $query->where('organ_id', $organId);
        } elseif ($request->filled('organ_id')) {
            $query->where('organ_id', $request->integer('organ_id'));
        }

        return $query->findOrFail($id);
    }
}
