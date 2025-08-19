<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Список уведомлений.
     * Доступно всем авторизованным пользователям, поддерживает пагинацию.
     *
     * @OA\Get(
     *     path="/api/notifications",
     *     tags={"Notifications"},
     *     summary="Список уведомлений",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен")
     * )
     */
    public function index()
    {
        // Авторизация на просмотр списка уведомлений по политике
        $this->authorize('viewAny', Notification::class);

        $perPage = (int) request('per_page', 15);
        $notifications = Notification::orderBy('created_at', 'desc')->paginate($perPage);
        return NotificationResource::collection($notifications);
    }

    /**
     * Создать уведомление.
     * Доступно только администраторам.
     *
     * @OA\Post(
     *     path="/api/notifications",
     *     tags={"Notifications"},
     *     summary="Создать уведомление",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title", "text"},
     *             @OA\Property(property="title", type="string"),
     *             @OA\Property(property="text", type="string"),
     *             @OA\Property(property="event_id", type="integer"),
     *             @OA\Property(property="event_starts_at", type="string", format="date-time"),
     *             @OA\Property(property="event_location", type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Создано"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(Request $request)
    {
        $this->authorize('create', Notification::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'text' => ['required', 'string'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'event_starts_at' => ['nullable', 'date'],
            'event_location' => ['nullable', 'string', 'max:255'],
        ]);

        $notification = Notification::create($data);

        return (new NotificationResource($notification))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Показать уведомление.
     *
     * @OA\Get(
     *     path="/api/notifications/{id}",
     *     tags={"Notifications"},
     *     summary="Показать уведомление",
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
        $notification = Notification::findOrFail($id);
        // Авторизация на просмотр конкретного уведомления по политике
        $this->authorize('view', $notification);
        return new NotificationResource($notification);
    }

    /**
     * Обновить уведомление.
     * Доступно только администраторам.
     *
     * @OA\Put(
     *     path="/api/notifications/{id}",
     *     tags={"Notifications"},
     *     summary="Обновить уведомление",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="title", type="string"),
     *             @OA\Property(property="text", type="string"),
     *             @OA\Property(property="event_id", type="integer"),
     *             @OA\Property(property="event_starts_at", type="string", format="date-time"),
     *             @OA\Property(property="event_location", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function update(Request $request, string $id)
    {
        $notification = Notification::findOrFail($id);
        $this->authorize('update', $notification);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'text' => ['sometimes', 'string'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'event_starts_at' => ['nullable', 'date'],
            'event_location' => ['nullable', 'string', 'max:255'],
        ]);

        $notification->update($data);

        return new NotificationResource($notification->fresh());
    }

    /**
     * Удалить уведомление.
     * Доступно только администраторам.
     *
     * @OA\Delete(
     *     path="/api/notifications/{id}",
     *     tags={"Notifications"},
     *     summary="Удалить уведомление",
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
        $notification = Notification::findOrFail($id);
        $this->authorize('delete', $notification);

        $notification->delete();

        return response()->noContent();
    }
}
