<?php

namespace App\Http\Controllers;

use App\Models\Organ;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrganController extends Controller
{
    /**
     * Standard API response.
     */
    private function apiResponse(
        mixed $data = null,
        string $message = 'عملیات با موفقیت انجام شد.',
        int $status = 200
    ) {
        return ApiResponse::success($data, $message, $status);
    }

    /**
     * Display all organs.
     */
    public function index(Request $request)
    {
        $organs = Organ::query()
            ->with(['manager:id,name,family,email'])
            ->withCount('users')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(15);

        return $this->apiResponse([
            'organs' => $organs->items(),
            'pagination' => [
                'current_page' => $organs->currentPage(),
                'per_page' => $organs->perPage(),
                'total' => $organs->total(),
                'last_page' => $organs->lastPage(),
            ],
        ], 'لیست سازمان‌ها دریافت شد.');
    }

    /**
     * Create a new organ.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'manager_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->whereNull('organ_id'),
            ],
        ], [
            'name.required' => 'نام سازمان الزامی است.',
            'manager_id.required' => 'انتخاب مدیر سازمان الزامی است.',
            'manager_id.exists' => 'مدیر انتخاب‌شده معتبر نیست یا عضو سازمان دیگری است.',
        ]);

        $organ = DB::transaction(function () use ($validated) {

            $manager = User::query()
                ->whereNull('organ_id')
                ->findOrFail($validated['manager_id']);

            $organ = Organ::create([
                'name' => $validated['name'],
                'manager_id' => $manager->id,
            ]);

            // مدیر نیز عضو سازمان خودش خواهد بود.
            $manager->update([
                'organ_id' => $organ->id,
            ]);

            return $organ;
        });

        return $this->apiResponse(
            $organ->load('manager:id,name,family,email')
                ->loadCount('users'),
            'سازمان با موفقیت ایجاد شد.',
            201
        );
    }

    /**
     * Display a specific organ.
     */
    public function show(string $id)
    {
        $organ = Organ::with([
            'manager:id,name,family,email,phone,is_active',
            'users:id,name,family,email,phone,is_active,organ_id',
        ])
            ->withCount('users')
            ->findOrFail($id);

        return $this->apiResponse(
            $organ,
            'اطلاعات سازمان دریافت شد.'
        );
    }

    /**
     * Update an existing organ.
     */
    public function update(Request $request, string $id)
    {
        $organ = Organ::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'manager_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at'),
            ],
        ], [
            'name.required' => 'نام سازمان الزامی است.',
            'manager_id.required' => 'انتخاب مدیر الزامی است.',
            'manager_id.exists' => 'کاربر انتخاب‌شده معتبر نیست.',
        ]);

        DB::transaction(function () use ($organ, $validated) {

            if (isset($validated['name'])) {
                $organ->name = $validated['name'];
            }

            if (isset($validated['manager_id'])) {

                $newManager = User::findOrFail(
                    $validated['manager_id']
                );

                // مدیر جدید نباید عضو سازمان دیگری باشد.
                if (
                    $newManager->organ_id !== null &&
                    (int) $newManager->organ_id !== (int) $organ->id
                ) {
                    abort(422, 'این کاربر عضو سازمان دیگری است.');
                }

                $organ->manager_id = $newManager->id;

                $newManager->update([
                    'organ_id' => $organ->id,
                ]);
            }

            $organ->save();
        });

        return $this->apiResponse(
            $organ->fresh()
                ->load('manager:id,name,family,email')
                ->loadCount('users'),
            'اطلاعات سازمان با موفقیت ویرایش شد.'
        );
    }

    /**
     * Delete an organ.
     */
    public function destroy(string $id)
    {
        $organ = Organ::findOrFail($id);

        DB::transaction(function () use ($organ) {

            // اعضای سازمان حذف نمی‌شوند.
            // فقط ارتباط آن‌ها با سازمان قطع می‌شود.
            $organ->users()->update([
                'organ_id' => null,
            ]);

            $organ->delete();
        });

        return $this->apiResponse(
            null,
            'سازمان با موفقیت حذف شد.'
        );
    }

    /**
     * Add a user to an organ.
     */
    public function addUser(Request $request, string $id)
    {
        $organ = Organ::findOrFail($id);

        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->whereNull('organ_id'),
            ],
        ], [
            'user_id.required' => 'شناسه کاربر الزامی است.',
            'user_id.exists' => 'کاربر معتبر نیست یا عضو سازمان دیگری است.',
        ]);

        $user = User::findOrFail($validated['user_id']);

        $user->update([
            'organ_id' => $organ->id,
        ]);

        return $this->apiResponse(
            $user->fresh()->only([
                'id',
                'name',
                'family',
                'email',
                'organ_id',
            ]),
            'کاربر با موفقیت به سازمان اضافه شد.',
            201
        );
    }

    /**
     * Remove a user from an organ.
     */
    public function removeUser(string $id, string $userId)
    {
        $organ = Organ::findOrFail($id);

        $user = $organ->users()->findOrFail($userId);

        // مدیر سازمان نباید از اعضای سازمان خارج شود.
        if ((int) $organ->manager_id === (int) $user->id) {
            return ApiResponse::error(
                'ابتدا باید مدیر سازمان را تغییر دهید.',
                422
            );
        }

        $user->update([
            'organ_id' => null,
        ]);

        return $this->apiResponse(
            null,
            'کاربر با موفقیت از سازمان خارج شد.'
        );
    }


    /**
     * Display users who are not assigned to any organ.
     */
    public function availableUsers()
    {
        $users = User::query()
            ->whereNull('organ_id')
            ->select([
                'id',
                'name',
                'family',
                'email',
                'phone',
                'is_active',
            ])
            ->latest()
            ->paginate(15);

        return $this->apiResponse(
            $users,
            'لیست کاربران قابل انتخاب دریافت شد.'
        );
    }
}
