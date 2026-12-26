<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    /** One till per restaurant: locking the restaurant prevents two openings at once. */
    public function open(Restaurant $restaurant, User $user, int $openingFloat): CashSession
    {
        return DB::transaction(function () use ($restaurant, $user, $openingFloat) {
            Restaurant::lockForUpdate()->findOrFail($restaurant->id);

            if ($restaurant->openCashSession()) {
                throw ValidationException::withMessages(['opening_float' => 'La caisse est déjà ouverte.']);
            }

            $session = $restaurant->cashSessions()->create([
                'opened_by' => $user->id,
                'opening_float' => $openingFloat,
                'opened_at' => now(),
            ]);
            ActivityLog::record('cash.opened', "Caisse ouverte avec $openingFloat FCFA", $restaurant->id);

            return $session;
        });
    }

    public function close(Restaurant $restaurant, User $user, int $countedAmount, ?string $note = null): CashSession
    {
        return DB::transaction(function () use ($restaurant, $user, $countedAmount, $note) {
            Restaurant::lockForUpdate()->findOrFail($restaurant->id);
            $session = $restaurant->openCashSession();

            if (! $session) {
                throw ValidationException::withMessages(['counted_amount' => "Aucune caisse n'est ouverte."]);
            }

            $session->update([
                'closed_by' => $user->id,
                'expected_amount' => $session->currentAmount(),
                'counted_amount' => $countedAmount,
                'note' => $note,
                'closed_at' => now(),
            ]);
            ActivityLog::record('cash.closed', "Caisse clôturée, écart de {$session->difference()} FCFA", $restaurant->id);

            return $session;
        });
    }
}
