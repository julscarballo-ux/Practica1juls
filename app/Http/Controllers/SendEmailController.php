<?php

namespace App\Http\Controllers;

use App\Mail\PurchaseDetailsMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SendEmailController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer' => ['required', 'string'],
            'email' => ['required', 'email'],
            'payment_method' => ['required', 'in:1,2,3'],
            'recipient_email' => ['required', 'email'],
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
            'company_name' => config('mail.company_name', 'Mi Empresa'),
            'privacy_url' => config('mail.privacy_url', '#'),
            'support_url' => config('mail.support_url', '#'),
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

        try {
            Mail::to($validated['recipient_email'])->send(new PurchaseDetailsMail($data));
            return response()->json([
                'message' => 'Correo enviado correctamente a ' . $validated['recipient_email'],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Error al enviar el correo.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
