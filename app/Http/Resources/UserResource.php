<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *   schema="UserResource",
 *   type="object",
 *   @OA\Property(property="id", type="integer", example=1),
 *   @OA\Property(property="first_name", type="string", example="Иван"),
 *   @OA\Property(property="last_name", type="string", example="Иванов"),
 *   @OA\Property(property="middle_name", type="string", nullable=true, example="Иванович"),
 *   @OA\Property(property="email", type="string", format="email", example="ivan@example.com"),
 *   @OA\Property(property="phone", type="string", nullable=true, example="+79990000000"),
 *   @OA\Property(property="role", type="string", enum={"Журналист", "Пресс служба", "Служба безопасности", "Администратор"}, example="Журналист"),
 *   @OA\Property(property="is_verified", type="boolean", example=true),
 *   @OA\Property(property="created_at", type="string", format="date-time"),
 *   @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class UserResource extends JsonResource
{
    /**
     * Преобразование ресурса пользователя в массив для API.
     * Возвращает безопасный набор полей без чувствительных данных.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'middle_name' => $this->middle_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'is_verified' => (bool) $this->is_verified,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
