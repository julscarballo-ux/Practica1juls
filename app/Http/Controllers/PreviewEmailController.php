<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PreviewEmailController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'customer' => ['required', 'string'],
            'email' => ['required', 'email'],
            'payment_method' => ['required', 'in:1,2,3'],
            'products' => ['required', 'array'],
            'products.*.name' => ['required', 'string', 'max:50'],
            'products.*.price' => ['required', 'numeric', 'gt:0'],
            'products.*.quantity' => ['required', 'integer', 'gte:1'],
        ]);

        $data = [
            'customer' => $validated['customer'],
            'created_at' => now()->format('Y-m-d H:i'),
            'email' => $validated['email'],
            'order_number' => 'RB' . now()->format('Y') . now()->format('m') . '-' . rand(1, 999),
            'payment_method' => match ((int) $validated['payment_method']) {
                1 => 'Transferencia bancaria',
                2 => 'Contra entrega',
                3 => 'Tarjeta de crédito',
                default => '',
            },
            'order_status' => match ((int) $validated['payment_method']) {
                1 => 'Pendiente de revisión',
                2 => 'Procesando orden',
                3 => 'Procesando orden',
                default => '',
            },
        ];

        $total = 0;
        foreach ($validated['products'] as $product) {
            $subtotal = $product['price'] * $product['quantity'];
            $data['products'][] = [
                'name' => $product['name'],
                'price' => number_format($product['price'], 2),
                'quantity' => $product['quantity'],
                'subtotal' => number_format($subtotal, 2),
            ];
            $total += $subtotal;
        }
        $data['total'] = number_format($total, 2);
        $data['company_name'] = config('mail.company_name', 'Mi Empresa');
        $data['privacy_url'] = config('mail.privacy_url', '#');
        $data['support_url'] = config('mail.support_url', '#');

        return view('email-template', $data);
    }
}
