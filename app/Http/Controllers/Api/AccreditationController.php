<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\AccreditationRequest;
use App\Http\Resources\AccreditationResource;
use App\Models\Accreditation;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;

class AccreditationController extends Controller
{
    /**
     * Список заявок на аккредитацию.
     *
     * Журналист видит только свои заявки, сотрудники и администраторы — все заявки.
     * Поддерживает пагинацию через query-параметры: page, per_page.
     *
     * @OA\Get(
     *     path="/api/accreditations",
     *     tags={"Accreditations"},
     *     summary="Список заявок на аккредитацию",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Список заявок"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен")
     * )
     */
    public function index()
    {
        $this->authorize('viewAny', Accreditation::class);
        
        /** @var UserModel $user */
        $user = Auth::user();
        $perPage = (int) request('per_page', 15);

        if (Gate::forUser($user)->check('isJournalist', Accreditation::class)) {
            $query = Accreditation::query()->where('user_id', $user->id);
        } else {
            $query = Accreditation::query();
        }

        $accreditations = $query->with(['user', 'event', 'pressOfficer', 'securityOfficer'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return AccreditationResource::collection($accreditations);
    }

    /**
     * Создать заявку на аккредитацию.
     *
     * Принимает загрузку документов: application_documents[] (files).
     *
     * @OA\Post(
     *     path="/api/accreditations",
     *     tags={"Accreditations"},
     *     summary="Создать заявку на аккредитацию",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"event_id", "agreed_to_terms"},
     *                 @OA\Property(property="event_id", type="integer"),
     *                 @OA\Property(property="agreed_to_terms", type="boolean"),
     *                 @OA\Property(property="application_documents[]", type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Заявка создана"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=409, description="Заявка уже существует"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(AccreditationRequest $request)
    {
        $this->authorize('create', Accreditation::class);
        
        /** @var UserModel $user */
        $user = Auth::user();

        // Проверка на дублирование заявки для того же события
        $existing = Accreditation::where('user_id', $user->id)
            ->where('event_id', $request->event_id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Заявка на это событие уже существует'], 409);
        }

        $data = $request->safe()->only([
            'event_id',
            'agreed_to_terms',
        ]);
        $data['user_id'] = $user->id;

        $accreditation = Accreditation::create($data);

        // Загрузка документов заявки
        if ($request->hasFile('application_documents')) {
            foreach ($request->file('application_documents') as $file) {
                $accreditation->addMedia($file)->toMediaCollection('application_documents');
            }
        }

        return (new AccreditationResource($accreditation->fresh()))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Показать заявку по ID.
     *
     * @OA\Get(
     *     path="/api/accreditations/{id}",
     *     tags={"Accreditations"},
     *     summary="Показать заявку",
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
        $accreditation = Accreditation::with(['user', 'event', 'pressOfficer', 'securityOfficer'])
            ->findOrFail($id);
        
        $this->authorize('view', $accreditation);

        return new AccreditationResource($accreditation);
    }

    /**
     * Обновить заявку (модерация сотрудниками).
     *
     * Журналисты могут обновлять только свои заявки и только до модерации.
     * Сотрудники пресс-службы и безопасности — модерировать заявки.
     *
     * @OA\Put(
     *     path="/api/accreditations/{id}",
     *     tags={"Accreditations"},
     *     summary="Обновить заявку",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="event_id", type="integer"),
     *                 @OA\Property(property="agreed_to_terms", type="boolean"),
     *                 @OA\Property(property="approved_by_press", type="boolean"),
     *                 @OA\Property(property="approved_by_security", type="boolean"),
     *                 @OA\Property(property="application_documents[]", type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Аккредитация обновлена"),
     *     @OA\Response(response=401, description="Неавторизован"),
     *     @OA\Response(response=403, description="Доступ запрещен"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function update(AccreditationRequest $request, string $id)
    {
        $accreditation = Accreditation::findOrFail($id);
        $this->authorize('update', $accreditation);

        /** @var UserModel $user */
        $user = Auth::user();

        if (Gate::forUser($user)->check('isJournalist', Accreditation::class)) {
            // Журналист может обновлять только базовые поля
            $data = $request->safe()->only([
                'event_id',
                'agreed_to_terms',
            ]);
            
            // Обновление документов
            if ($request->hasFile('application_documents')) {
                $accreditation->clearMediaCollection('application_documents');
                foreach ($request->file('application_documents') as $file) {
                    $accreditation->addMedia($file)->toMediaCollection('application_documents');
                }
            }
        } else {
            // Сотрудники могут модерировать заявки
            $data = $request->safe()->only([
                'approved_by_press',
                'approved_by_security',
            ]);

            // Автоматически проставляем ID модератора и дату одобрения
            if (isset($data['approved_by_press']) && Gate::forUser($user)->check('canSetPressApproval', Accreditation::class)) {
                $data['press_officer_id'] = $user->id;
                $data['press_approved_at'] = $data['approved_by_press'] ? now() : null;
            }

            if (isset($data['approved_by_security']) && Gate::forUser($user)->check('canSetSecurityApproval', Accreditation::class)) {
                $data['security_officer_id'] = $user->id;
                $data['security_approved_at'] = $data['approved_by_security'] ? now() : null;
            }
        }

        $accreditation->update($data);

        return new AccreditationResource($accreditation->fresh());
    }

    /**
     * Удалить заявку.
     *
     * Журналист может удалить только свою заявку, администратор — любую.
     *
     * @OA\Delete(
     *     path="/api/accreditations/{id}",
     *     tags={"Accreditations"},
     *     summary="Удалить заявку",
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
        $accreditation = Accreditation::findOrFail($id);
        $this->authorize('delete', $accreditation);

        $accreditation->delete();

        return response()->noContent();
    }
}
