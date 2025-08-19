<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\ProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    /**
     * Список профилей.
     *
     * Журналист видит только свой профиль, сотрудники и администраторы — все профили.
     * Поддерживает пагинацию через query-параметры: page, per_page.
     *
     * @OA\Get(
     *     path="/api/profiles",
     *     tags={"Profiles"},
     *     summary="Список профилей",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Список профилей"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен")
     * )
     */
    public function index()
    {
        $this->authorize('viewAny', Profile::class);
        /** @var UserModel $user */
        $user = Auth::user();
        $perPage = (int) request('per_page', 15);

        if (Gate::forUser($user)->check('isJournalist', Profile::class)) {
            $query = Profile::query()->where('user_id', $user->id);
        } else {
            $query = Profile::query();
        }

        $profiles = $query->paginate($perPage);
        return ProfileResource::collection($profiles);
    }

    /**
     * Создать профиль для текущего пользователя.
     *
     * Принимает также загрузку медиа: personal_photo (image) и documents[] (files).
     *
     * @OA\Post(
     *     path="/api/profiles",
     *     tags={"Profiles"},
     *     summary="Создать профиль",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={},
     *                 @OA\Property(property="birth_date", type="string", format="date"),
     *                 @OA\Property(property="passport_series", type="string"),
     *                 @OA\Property(property="passport_number", type="string"),
     *                 @OA\Property(property="passport_issued_date", type="string", format="date"),
     *                 @OA\Property(property="passport_issued_by", type="string"),
     *                 @OA\Property(property="passport_division_code", type="string"),
     *                 @OA\Property(property="birth_place", type="string"),
     *                 @OA\Property(property="type", type="string"),
     *                 @OA\Property(property="accreditation_type", type="string"),
     *                 @OA\Property(property="media_name", type="string"),
     *                 @OA\Property(property="media_link", type="string"),
     *                 @OA\Property(property="fan_card", type="string"),
     *                 @OA\Property(property="personal_photo", type="string", format="binary"),
     *                 @OA\Property(property="documents[]", type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Профиль создан"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=409, description="Профиль уже существует"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(ProfileRequest $request)
    {
        $this->authorize('create', Profile::class);
        
        /** @var UserModel $user */
        $user = Auth::user();

        // Журналист может иметь только один профиль
        $existing = Profile::where('user_id', $user->id)->first();
        if ($existing) {
            return response()->json(['message' => 'Профиль уже существует'], 409);
        }

        $data = $request->safe()->only([
            'birth_date',
            'passport_series',
            'passport_number',
            'passport_issued_date',
            'passport_issued_by',
            'passport_division_code',
            'birth_place',
            'type',
            'accreditation_type',
            'media_name',
            'media_link',
            'fan_card',
        ]);
        $data['user_id'] = $user->id;

        $profile = Profile::create($data);

        // Медиа: личное фото
        if ($request->hasFile('personal_photo')) {
            $profile->clearMediaCollection('personal_photo');
            $profile->addMedia($request->file('personal_photo'))
                ->toMediaCollection('personal_photo');
        }
        // Медиа: документы
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $profile->addMedia($file)->toMediaCollection('documents');
            }
        }

        return (new ProfileResource($profile->fresh()))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Показать профиль по ID.
     *
     * @OA\Get(
     *     path="/api/profiles/{id}",
     *     tags={"Profiles"},
     *     summary="Показать профиль",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function show(string $id)
    {
        $profile = Profile::findOrFail($id);
        $this->authorize('view', $profile);

        return new ProfileResource($profile);
    }

    /**
     * Обновить профиль.
     *
     * Поддерживает обновление медиафайлов: personal_photo и documents[].
     *
     * @OA\Put(
     *     path="/api/profiles/{id}",
     *     tags={"Profiles"},
     *     summary="Обновить профиль",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="birth_date", type="string", format="date"),
     *                 @OA\Property(property="passport_series", type="string"),
     *                 @OA\Property(property="passport_number", type="string"),
     *                 @OA\Property(property="passport_issued_date", type="string", format="date"),
     *                 @OA\Property(property="passport_issued_by", type="string"),
     *                 @OA\Property(property="passport_division_code", type="string"),
     *                 @OA\Property(property="birth_place", type="string"),
     *                 @OA\Property(property="type", type="string"),
     *                 @OA\Property(property="accreditation_type", type="string"),
     *                 @OA\Property(property="media_name", type="string"),
     *                 @OA\Property(property="media_link", type="string"),
     *                 @OA\Property(property="fan_card", type="string"),
     *                 @OA\Property(property="personal_photo", type="string", format="binary"),
     *                 @OA\Property(property="documents[]", type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Профиль обновлен"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function update(ProfileRequest $request, string $id)
    {
        $profile = Profile::findOrFail($id);
        $this->authorize('update', $profile);

        $data = $request->safe()->only([
            'birth_date',
            'passport_series',
            'passport_number',
            'passport_issued_date',
            'passport_issued_by',
            'passport_division_code',
            'birth_place',
            'type',
            'accreditation_type',
            'media_name',
            'media_link',
            'fan_card',
        ]);

        $profile->update($data);

        if ($request->hasFile('personal_photo')) {
            $profile->clearMediaCollection('personal_photo');
            $profile->addMedia($request->file('personal_photo'))
                ->toMediaCollection('personal_photo');
        }
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $profile->addMedia($file)->toMediaCollection('documents');
            }
        }

        return new ProfileResource($profile->fresh());
    }

    /**
     * Удалить профиль.
     *
     * Только администратор.
     *
     * @OA\Delete(
     *     path="/api/profiles/{id}",
     *     tags={"Profiles"},
     *     summary="Удалить профиль",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=204, description="Удалено"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function destroy(string $id)
    {
        $profile = Profile::findOrFail($id);
        $this->authorize('delete', $profile);

        $profile->delete();

        return response()->noContent();
    }
}
