<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Services\CashSessionService;
use Illuminate\Http\Request;

class CashController extends Controller
{
    public function __construct(private CashSessionService $cash) {}

    public function index(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        $session = $restaurant->openCashSession();

        return view('gerant.cash', [
            'session' => $session?->load('opener'),
            'totals' => $session ? $session->payments()->selectRaw('method, COUNT(*) as count, SUM(amount) as total')->groupBy('method')->toBase()->get() : collect(),
            'toCollect' => $restaurant->orders()->with('orderItems')->where('payment_status', 'pending')
                ->where('status', '!=', 'cancelled')->oldest()->take(30)->get(),
            'history' => $restaurant->cashSessions()->with('closer:id,name')->whereNotNull('closed_at')->latest('id')->take(14)->get(),
        ]);
    }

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
