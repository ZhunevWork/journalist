<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\EventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    /**
     * Список событий.
     *
     * Поддерживает пагинацию через query-параметры: page, per_page.
     * Журналисты видят все активные события, администраторы — все события.
     *
     * @OA\Get(
     *     path="/api/events",
     *     tags={"Events"},
     *     summary="Список событий",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Список событий"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен")
     * )
     */
    public function index()
    {
        $this->authorize('viewAny', Event::class);
        
        /** @var UserModel $user */
        $user = Auth::user();
        $perPage = (int) request('per_page', 15);
        
        $query = Event::query();

        // Журналисты видят только активные события (прием заявок ещё идёт)
        if (Gate::forUser($user)->check('isJournalist', Event::class)) {
            $query->where('applications_end_at', '>=', now());
        }

        $events = $query->orderBy('starts_at', 'desc')->paginate($perPage);
        return EventResource::collection($events);
    }

    /**
     * Создать событие.
     *
     * Только администраторы и сотрудники пресс-службы.
     *
     * @OA\Post(
     *     path="/api/events",
     *     tags={"Events"},
     *     summary="Создать событие",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title", "location", "type", "starts_at", "applications_end_at", "fan_card_required"},
     *             @OA\Property(property="title", type="string", maxLength=255),
     *             @OA\Property(property="location", type="string", maxLength=255),
     *             @OA\Property(property="type", type="string", maxLength=100),
     *             @OA\Property(property="starts_at", type="string", format="date-time"),
     *             @OA\Property(property="applications_end_at", type="string", format="date-time"),
     *             @OA\Property(property="link_text", type="string", maxLength=255),
     *             @OA\Property(property="link", type="string", format="uri", maxLength=500),
     *             @OA\Property(property="fan_card_required", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Событие создано"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(EventRequest $request)
    {
        $this->authorize('create', Event::class);

        $data = $request->safe()->only([
            'title',
            'location',
            'type',
            'starts_at',
            'applications_end_at',
            'link_text',
            'link',
            'fan_card_required',
        ]);

        $event = Event::create($data);

        return (new EventResource($event))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Показать событие по ID.
     *
     * @OA\Get(
     *     path="/api/events/{id}",
     *     tags={"Events"},
     *     summary="Показать событие",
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
        $event = Event::findOrFail($id);
        $this->authorize('view', $event);
        return new EventResource($event);
    }

    /**
     * Обновить событие.
     *
     * Только администраторы и сотрудники пресс-службы.
     *
     * @OA\Put(
     *     path="/api/events/{id}",
     *     tags={"Events"},
     *     summary="Обновить событие",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="title", type="string", maxLength=255),
     *             @OA\Property(property="location", type="string", maxLength=255),
     *             @OA\Property(property="type", type="string", maxLength=100),
     *             @OA\Property(property="starts_at", type="string", format="date-time"),
     *             @OA\Property(property="applications_end_at", type="string", format="date-time"),
     *             @OA\Property(property="link_text", type="string", maxLength=255),
     *             @OA\Property(property="link", type="string", format="uri", maxLength=500),
     *             @OA\Property(property="fan_card_required", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Событие обновлено"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function update(EventRequest $request, string $id)
    {
        $event = Event::findOrFail($id);
        $this->authorize('update', $event);

        $data = $request->safe()->only([
            'title',
            'location',
            'type',
            'starts_at',
            'applications_end_at',
            'link_text',
            'link',
            'fan_card_required',
        ]);

        $event->update($data);

        return new EventResource($event->fresh());
    }

    /**
     * Удалить событие.
     *
     * Только администраторы.
     *
     * @OA\Delete(
     *     path="/api/events/{id}",
     *     tags={"Events"},
     *     summary="Удалить событие",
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
        $event = Event::findOrFail($id);
        $this->authorize('delete', $event);

        $event->delete();

        return response()->noContent();
    }
}
