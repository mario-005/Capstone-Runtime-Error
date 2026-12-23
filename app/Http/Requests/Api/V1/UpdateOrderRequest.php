<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:0'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'target_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'string', 'distinct', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.max' => 'Nama pelanggan maksimal 120 karakter.',
            'target_at.*' => 'Waktu target wajib diisi dengan tanggal dan jam yang benar.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
            'items.required' => 'Pesanan harus berisi minimal satu menu.',
            'items.*.menu_id.*' => 'Menu tidak ditemukan atau tercantum dua kali.',
            'items.*.quantity.*' => 'Jumlah porsi harus lebih dari nol.',
        ];
    }

    /**
     * Menus already on the order may stay even when they have been deactivated since; newly added menus must be sellable.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Order $order */
            $order = $this->route('order');
            $targetAt = Carbon::parse($this->string('target_at')->toString());

            if (! $targetAt->isSameMinute($order->target_at) && $targetAt->isPast()) {
                $validator->errors()->add('target_at', 'Waktu target yang baru tidak boleh sudah lewat.');
            }

            $existingMenuIds = $order->items()->pluck('menu_id')->all();
            $menus = Menu::query()->findMany(array_column($this->array('items'), 'menu_id'))->keyBy('id');

            foreach ($this->array('items') as $index => $item) {
                $menu = $menus->get($item['menu_id']);

                if (! in_array($menu->id, $existingMenuIds, true) && (! $menu->active || $menu->price === null)) {
                    $validator->errors()->add("items.{$index}.menu_id", "Menu '{$menu->name}' sedang tidak dijual.");
                }
            }
        }];
    }
}
