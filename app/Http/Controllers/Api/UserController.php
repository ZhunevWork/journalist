<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;

/**
 * Контроллер для управления пользователями.
 * Предоставляет API для CRUD операций с пользователями с учетом ролей и политик доступа.
 */
class UserController extends Controller
{
    /**
     * Список пользователей.
     *
     * Администраторы видят всех пользователей, сотрудники пресс-службы и службы безопасности - 
     * только журналистов, журналисты не могут получать список пользователей.
     *
     * @OA\Get(
     *     path="/api/users",
     *     tags={"Users"},
     *     summary="Список пользователей",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="role", in="query", required=false, @OA\Schema(type="string", enum={"Журналист", "Пресс служба", "Служба безопасности", "Администратор"})),
     *     @OA\Response(
     *         response=200, 
     *         description="Список пользователей",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/UserResource")),
     *             @OA\Property(property="meta", type="object"),
     *             @OA\Property(property="links", type="object")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен")
     * )
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        
        /** @var User $user */
        $user = Auth::user();
        $perPage = (int) $request->get('per_page', 15);
        
        $query = User::query();

        // Фильтрация по роли для не-администраторов
        if (!$user->hasRole(User::ROLE_ADMIN)) {
            // Сотрудники пресс-службы и службы безопасности видят только журналистов
            $query->where('role', User::ROLE_JOURNALIST);
        } else {
            // Администраторы могут фильтровать по роли
            if ($request->has('role')) {
                $query->where('role', $request->get('role'));
            }
        }

        $users = $query->orderBy('created_at', 'desc')->paginate($perPage);
        return UserResource::collection($users);
    }

    /**
     * Показать пользователя по ID.
     *
     * Доступ к просмотру зависит от роли и политики доступа.
     *
     * @OA\Get(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Показать пользователя",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200, 
     *         description="OK",
     *         @OA\JsonContent(ref="#/components/schemas/UserResource")
     *     ),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function show(string $id)
    {
        $targetUser = User::findOrFail($id);
        $this->authorize('view', $targetUser);
        
        return new UserResource($targetUser);
    }

    /**
     * Обновить пользователя.
     *
     * Администраторы могут редактировать любые поля,
     * обычные пользователи - только свои основные данные.
     *
     * @OA\Put(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Обновить пользователя",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="first_name", type="string", maxLength=255),
     *             @OA\Property(property="last_name", type="string", maxLength=255),
     *             @OA\Property(property="middle_name", type="string", maxLength=255),
     *             @OA\Property(property="email", type="string", format="email", maxLength=255),
     *             @OA\Property(property="phone", type="string", maxLength=20),
     *             @OA\Property(property="role", type="string", enum={"Журналист", "Пресс служба", "Служба безопасности", "Администратор"}),
     *             @OA\Property(property="is_verified", type="boolean"),
     *             @OA\Property(property="password", type="string", minLength=8)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200, 
     *         description="Пользователь обновлен",
     *         @OA\JsonContent(ref="#/components/schemas/UserResource")
     *     ),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function update(UserRequest $request, string $id)
    {
        $targetUser = User::findOrFail($id);
        $this->authorize('update', $targetUser);

        /** @var User $currentUser */
        $currentUser = Auth::user();
        
        // Определяем доступные поля в зависимости от роли
        $allowedFields = ['first_name', 'last_name', 'middle_name', 'email', 'phone'];
        
        if ($currentUser->hasRole(User::ROLE_ADMIN)) {
            // Администраторы могут изменять дополнительные поля
            $allowedFields = array_merge($allowedFields, ['role', 'is_verified']);
        }
        
        // Получаем только разрешенные поля из валидированных данных
        $data = $request->safe()->only($allowedFields);
        
        // Обработка пароля отдельно (если передан) — разрешено только администратору или владельцу
        if ($request->has('password') && $request->filled('password')) {
            if ($currentUser->hasRole(User::ROLE_ADMIN) || $currentUser->id === $targetUser->id) {
                $data['password'] = bcrypt($request->password);
            }
        }

        $targetUser->update($data);

        return new UserResource($targetUser->fresh());
    }

    /**
     * Удалить пользователя (мягкое удаление).
     *
     * Только администраторы могут удалять пользователей.
     *
     * @OA\Delete(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Удалить пользователя",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=204, description="Удалено"),
     *     @OA\Response(response=400, description="Нельзя удалить собственную учетную запись"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function destroy(string $id)
    {
        $targetUser = User::findOrFail($id);
        $this->authorize('delete', $targetUser);

        /** @var User $currentUser */
        $currentUser = Auth::user();
        
        // Предотвращаем самоудаление
        if ($currentUser->id === $targetUser->id) {
            return response()->json([
                'message' => 'Нельзя удалить собственную учетную запись'
            ], 400);
        }

        $targetUser->delete();

        return response()->noContent();
    }
}