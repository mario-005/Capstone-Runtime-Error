<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Menu;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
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
            'order_type' => ['required', 'string', Rule::in(['DIRECT', 'CATERING'])],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'target_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'delivery' => ['nullable', 'array:address,recipient_contact'],
            'delivery.address' => ['required_with:delivery', 'string', 'max:500'],
            'delivery.recipient_contact' => ['required_with:delivery', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'string', Rule::exists('menus', 'id')->where('active', true)],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $items = $this->array('items');
            $menus = Menu::query()->findMany(array_column($items, 'menu_id'))->keyBy('id');

            foreach ($items as $index => $item) {
                $menu = $menus->get($item['menu_id']);

                if ($menu->price === null) {
                    $validator->errors()->add("items.{$index}.menu_id", "Harga menu '{$menu->name}' belum diatur oleh pengelola.");
                } elseif (isset($item['unit_price']) && (float) $item['unit_price'] !== (float) $menu->price) {
                    $validator->errors()->add("items.{$index}.unit_price", "Harga menu '{$menu->name}' sudah berubah. Periksa total terbaru, lalu simpan lagi.");
                }
            }
        }];
    }
}
