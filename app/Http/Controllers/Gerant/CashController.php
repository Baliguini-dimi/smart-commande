<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Services\CashSessionService;
use Illuminate\Http\Request;

class CashController extends Controller
{
    public function __construct(private CashSessionService $cash) {}

    public function open(Request $request)
    {
        $data = $request->validate(['opening_float' => 'required|integer|min:0|max:100000000']);
        $this->cash->open($request->user()->restaurant, $request->user(), (int) $data['opening_float']);

        return back()->with('success', 'Caisse ouverte.');
    }

    public function close(Request $request)
    {
        $data = $request->validate([
            'counted_amount' => 'required|integer|min:0|max:1000000000',
            'note' => 'nullable|string|max:300',
        ]);
        $session = $this->cash->close(
            $request->user()->restaurant, $request->user(), (int) $data['counted_amount'], $data['note'] ?? null,
        );

        return back()->with('success', 'Caisse clôturée, écart de '.number_format($session->difference(), 0, ',', ' ').' FCFA.');
    }
}
