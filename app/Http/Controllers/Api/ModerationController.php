<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\ModerationRequest;
use App\Http\Resources\ModerationResource;
use App\Models\Moderation;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;

class ModerationController extends Controller
{
    /**
     * Список записей модерации.
     *
     * Показывает записи модерации профилей журналистов.
     * Доступ: сотрудники пресс-службы, службы безопасности и администраторы.
     *
     * @OA\Get(
     *     path="/api/moderations",
     *     tags={"Moderations"},
     *     summary="Список записей модерации",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Список записей модерации"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен")
     * )
     */
    public function index()
    {
        /** @var UserModel $user */
        $user = Auth::user();
        
        $this->authorize('viewAny', Moderation::class);

        $perPage = (int) request('per_page', 15);

        $moderations = Moderation::with(['user', 'pressOfficer', 'securityOfficer'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return ModerationResource::collection($moderations);
    }

    /**
     * Создать запись модерации.
     *
     * Создает новую запись модерации для журналиста.
     *
     * @OA\Post(
     *     path="/api/moderations",
     *     tags={"Moderations"},
     *     summary="Создать запись модерации",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id"},
     *             @OA\Property(property="user_id", type="integer", description="ID журналиста для модерации"),
     *             @OA\Property(property="approved_by_press", type="boolean", description="Одобрено пресс-службой"),
     *             @OA\Property(property="approved_by_security", type="boolean", description="Одобрено службой безопасности")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Запись модерации создана"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=409, description="Запись модерации уже существует"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(ModerationRequest $request)
    {
        /** @var UserModel $user */
        $user = Auth::user();
        
        $this->authorize('create', Moderation::class);

        // Проверка на дублирование записи модерации
        $existing = Moderation::where('user_id', $request->user_id)->first();
        if ($existing) {
            return response()->json(['message' => 'Запись модерации для этого пользователя уже существует'], 409);
        }

        $data = $request->safe()->only(['user_id']);

        // Автоматически устанавливаем одобрение в зависимости от роли создателя
        if (Gate::forUser($user)->check('canSetPressApproval', Moderation::class)) {
            $data['approved_by_press'] = true;
            $data['press_officer_id'] = $user->id;
            $data['press_approved_at'] = now();
        } elseif (Gate::forUser($user)->check('canSetSecurityApproval', Moderation::class)) {
            $data['approved_by_security'] = true;
            $data['security_officer_id'] = $user->id;
            $data['security_approved_at'] = now();
        }

        $moderation = Moderation::create($data);

        return (new ModerationResource($moderation->fresh()))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Показать запись модерации по ID.
     *
     * @OA\Get(
     *     path="/api/moderations/{id}",
     *     tags={"Moderations"},
     *     summary="Показать запись модерации",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Запись модерации"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function show(string $id)
    {
        /** @var UserModel $user */
        $user = Auth::user();
        
        $moderation = Moderation::with(['user', 'pressOfficer', 'securityOfficer'])
            ->findOrFail($id);

        $this->authorize('view', $moderation);

        return new ModerationResource($moderation);
    }

    /**
     * Обновить запись модерации.
     *
     * Позволяет сотрудникам пресс-службы и службы безопасности 
     * изменять статусы одобрения.
     *
     * @OA\Put(
     *     path="/api/moderations/{id}",
     *     tags={"Moderations"},
     *     summary="Обновить запись модерации",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="approved_by_press", type="boolean"),
     *             @OA\Property(property="approved_by_security", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Модерация обновлена"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function update(ModerationRequest $request, string $id)
    {
        /** @var UserModel $user */
        $user = Auth::user();
        
        $moderation = Moderation::findOrFail($id);
        $this->authorize('update', $moderation);

        $data = [];

        // Сотрудник пресс-службы может изменить статус одобрения пресс-службой
        if (Gate::forUser($user)->check('canSetPressApproval', Moderation::class) && $request->has('approved_by_press')) {
            $data['approved_by_press'] = $request->approved_by_press;
            $data['press_officer_id'] = $user->id;
            $data['press_approved_at'] = $request->approved_by_press ? now() : null;
        }

        // Сотрудник службы безопасности может изменить статус одобрения службой безопасности
        if (Gate::forUser($user)->check('canSetSecurityApproval', Moderation::class) && $request->has('approved_by_security')) {
            $data['approved_by_security'] = $request->approved_by_security;
            $data['security_officer_id'] = $user->id;
            $data['security_approved_at'] = $request->approved_by_security ? now() : null;
        }

        // Администратор может изменить все поля
        if (Gate::forUser($user)->check('canSetAllFields', Moderation::class)) {
            $data = $request->safe()->only([
                'approved_by_press',
                'approved_by_security',
                'press_officer_id',
                'security_officer_id',
                'press_approved_at',
                'security_approved_at',
            ]);
        }

        $moderation->update($data);

        return new ModerationResource($moderation->fresh());
    }

    /**
     * Удалить запись модерации.
     *
     * Доступно только администраторам.
     *
     * @OA\Delete(
     *     path="/api/moderations/{id}",
     *     tags={"Moderations"},
     *     summary="Удалить запись модерации",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=204, description="Удалено"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function destroy(string $id)
    {
        $moderation = Moderation::findOrFail($id);
        $this->authorize('delete', $moderation);

        $moderation->delete();

        return response()->noContent();
    }
}
