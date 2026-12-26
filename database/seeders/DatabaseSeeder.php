<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Dish;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\QrCodeService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for local development only: one large fictional restaurant with a year of sales, four small ones.
 * People, phone numbers, plans and prices are examples.
 */
class DatabaseSeeder extends Seeder
{
    private string $password;

    /** @var array<string, string|null> photo number => stored path */
    private array $photos = [];

    public function __construct(private FileUploadService $files, private QrCodeService $qrCodes) {}

    public function run(): void
    {
        $demo = config('app.demo');

        if (app()->isProduction() && ! $demo) {
            $this->command?->error('Demo data must not be loaded in production.');

            return;
        }

        if ($demo) {
            // A whole day of sales, whatever the hour of the build. The demo:refresh command cuts it at the real hour.
            Carbon::setTestNow(today()->setTime(22, 45));
        }

        mt_srand(2026);
        $this->password = Hash::make('password');

        $starter = Plan::create(['name' => 'Maquis', 'price_monthly' => 5000, 'max_tables' => 10, 'max_menus' => 1]);
        $pro = Plan::create(['name' => 'Restaurant', 'price_monthly' => 15000, 'max_tables' => 30, 'max_menus' => 3]);
        $large = Plan::create(['name' => 'Grande maison', 'price_monthly' => 35000, 'max_tables' => 100, 'max_menus' => 10]);

        // The passwords are public in the demo: nobody may enter the platform side.
        if (! $demo) {
            $this->person('Awa Koné', 'admin@example.test', Role::SuperAdmin);
            $this->person('Marc Kouadio', 'support@example.test', Role::Support);
        }

        $this->largeRestaurant($large);
        $this->smallRestaurants($starter, $pro);
        Carbon::setTestNow();
    }

    private function largeRestaurant(Plan $plan): void
    {
        $restaurant = Restaurant::create([
            'user_id' => $this->person('Mariam Coulibaly', 'proprietaire@example.test', Role::Owner)->id,
            'plan_id' => $plan->id,
            'name' => 'La Cour des Braises',
            'slug' => 'la-cour-des-braises',
            'description' => 'Grillades au charbon, sauces du village et poisson du jour, sous les manguiers de la Riviera.',
            'story' => "Tout a commencé avec un seul foyer et six tables en bois. Aujourd'hui, la braise s'allume à dix heures et les canaris mijotent dès le matin.\n\nLe poisson arrive de Vridi, l'attiéké de Dabou et les légumes du marché de Cocody. Le foutou se pile sur place, à la commande.",
            'address' => 'Riviera Palmeraie, rue des Manguiers',
            'city' => 'Abidjan',
            'phone' => '07 00 00 00 10',
            'opening_hours' => 'Tous les jours, 7 h à 23 h',
            'cover' => $this->photo('013', 'covers'),
            'accepts_takeaway' => true,
            'accepts_delivery' => true,
            'accepts_reservations' => true,
            'subscription_expires_at' => now()->addMonths(2),
        ]);

        $manager = $this->person('Serge N\'Guessan', 'gerant@example.test', Role::Manager, $restaurant);
        $cashiers = [
            $this->person('Fatou Diabaté', 'caisse@example.test', Role::Cashier, $restaurant),
            $this->person('Estelle Yao', 'caisse2@example.test', Role::Cashier, $restaurant),
            $this->person('Ibrahim Traoré', 'caisse3@example.test', Role::Cashier, $restaurant),
        ];
        $waiters = [];

        foreach (['Adjoua Kouamé', 'Moussa Ouattara', 'Prisca Aka', 'Yves Koffi', 'Salimata Bamba', 'Didier Gnahoré', 'Rokia Touré', 'Hervé Assi'] as $index => $name) {
            $waiters[] = $this->person($name, 'serveur'.($index ? $index + 1 : '').'@example.test', Role::Waiter, $restaurant);
        }

        foreach (['Tantie Rose Amani', 'Karim Sanogo', 'Bertine Zadi', 'Lamine Cissé', 'Joël Tapé'] as $index => $name) {
            $this->person($name, 'cuisine'.($index ? $index + 1 : '').'@example.test', Role::Kitchen, $restaurant);
        }

        $this->tables($restaurant, ['Salle' => 16, 'Terrasse' => 14, 'Paillote' => 10]);

        foreach (['Riviera' => 500, 'Cocody' => 1000, 'Angré' => 1000, 'Marcory' => 1500, 'Yopougon' => 2000] as $name => $fee) {
            $restaurant->deliveryZones()->create(compact('name', 'fee'));
        }

        $this->menu($restaurant, DemoMenu::CARD);
        $this->subscriptions($restaurant, $plan, 12);
        (new DemoSales($restaurant, [$manager, ...$cashiers], $waiters))->year(80);
        $this->reservations($restaurant);
    }

    private function smallRestaurants(Plan $starter, Plan $pro): void
    {
        $places = [
            ['Garba du Carrefour', 'Treichville, avenue 16', 'Abidjan', 'Attiéké, thon frit et piment, servis en cinq minutes.', '032', $starter, 20, ['Poissons', 'Accompagnements', 'Boissons'], 6, 7],
            ['Chez Mah Foutou', 'Quartier Commerce', 'Bouaké', 'Foutou pilé à la commande et sauces de la semaine.', '008', $pro, 25, ['Sauces et mijotés', 'Accompagnements', 'Boissons'], 12, 9],
            ['Le Kiosque de la Lagune', 'Quartier France', 'Grand-Bassam', 'Poisson braisé face à la lagune, le week-end surtout.', '038', $pro, 5, ['Poissons', 'Grillades', 'Boissons'], 14, 8],
            ['Maquis Le Fromager', 'Yopougon, rue Princesse', 'Abidjan', 'Choukouya, poulet braisé et musique du pays.', '012', $starter, -4, ['Grillades', 'Accompagnements', 'Boissons'], 10, 10],
        ];

        foreach ($places as $index => [$name, $address, $city, $description, $photo, $plan, $daysLeft, $categories, $tables, $perDay]) {
            $restaurant = Restaurant::create([
                'user_id' => $this->person(['Aminata Sylla', 'Mah Koné', 'Paul Ezan', 'Roger Séri'][$index], 'proprietaire'.($index + 2).'@example.test', Role::Owner)->id,
                'plan_id' => $plan->id,
                'name' => $name,
                'description' => $description,
                'address' => $address,
                'city' => $city,
                'phone' => '07 00 00 00 '.(20 + $index),
                'opening_hours' => $index === 2 ? 'Du mercredi au dimanche, 11 h à 22 h' : 'Tous les jours, 10 h à 22 h',
                'cover' => $this->photo($photo, 'covers') ?? $this->photo(['085', '008', '009', '012'][$index], 'covers'),
                'accepts_takeaway' => $index !== 1,
                'accepts_reservations' => $index === 2,
                'subscription_expires_at' => now()->addDays($daysLeft),
            ]);
            $this->tables($restaurant, ['Salle' => $tables]);
            $this->menu($restaurant, array_intersect_key(DemoMenu::CARD, array_flip($categories)));
            $this->subscriptions($restaurant, $plan, 5 + $index);
            $waiter = $this->person(['Kady', 'Alain', 'Grâce', 'Seydou'][$index].' (service)', "service{$index}@example.test", Role::Waiter, $restaurant);
            (new DemoSales($restaurant, [$restaurant->user], [$waiter]))->year($perDay, 90);
        }
    }

    private function person(string $name, string $email, Role $role, ?Restaurant $restaurant = null): User
    {
        $user = (new User)->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $this->password,
            'role' => $role,
            'restaurant_id' => $restaurant?->id,
            'email_verified_at' => now(),
        ]);
        $user->save();

        return $user;
    }

    /** @param array<string, int> $zones */
    private function tables(Restaurant $restaurant, array $zones): void
    {
        $number = 0;

        foreach ($zones as $zone => $count) {
            for ($index = 0; $index < $count; $index++) {
                $table = $restaurant->tables()->create(['number' => (string) ++$number, 'zone' => $zone]);
                $this->qrCodes->storeForTable($table, $restaurant);
            }
        }
    }

    private function menu(Restaurant $restaurant, array $card): void
    {
        $menu = $restaurant->menus()->create(['name' => 'Carte']);
        $position = 0;

        foreach ($card as $name => $dishes) {
            $category = $menu->categories()->create(['name' => $name, 'sort_order' => ++$position]);

            foreach ($dishes as $order => [$dishName, $price, , $photo, $author, $description]) {
                $image = $photo ? $this->photo($photo, 'dishes') : null;
                $dish = $category->dishes()->create([
                    'name' => $dishName,
                    'price' => $price,
                    'description' => $description,
                    'image' => $image,
                    'image_credit' => $image ? $author : null,
                    'is_featured' => in_array($dishName, config('app.demo') ? DemoMenu::FEATURED_IN_PUBLIC_DEMO : DemoMenu::FEATURED, true),
                    'is_available' => ! ($dishName === 'Soupe du pêcheur' && $restaurant->slug === 'la-cour-des-braises'),
                    'sort_order' => $order,
                ]);
                $this->options($dish, $name);
            }
        }
    }

    private function options(Dish $dish, string $category): void
    {
        if (in_array($category, ['Grillades', 'Poissons', 'Sauces et mijotés'], true)) {
            $dish->optionGroups()->create(['name' => 'Piment', 'min_choices' => 1, 'max_choices' => 1, 'sort_order' => 1])
                ->options()->createMany([['name' => 'Sans piment'], ['name' => 'Un peu de piment'], ['name' => 'Très pimenté']]);
        }

        if ($category === 'Grillades') {
            $dish->optionGroups()->create(['name' => 'Avec', 'min_choices' => 0, 'max_choices' => 2, 'sort_order' => 2])
                ->options()->createMany([
                    ['name' => 'Attiéké', 'extra_price' => 500],
                    ['name' => 'Alloco', 'extra_price' => 1000],
                    ['name' => 'Frites', 'extra_price' => 1000],
                ]);
        }
    }

    private function subscriptions(Restaurant $restaurant, Plan $plan, int $months): void
    {
        $end = CarbonImmutable::parse($restaurant->subscription_expires_at);

        for ($back = $months; $back >= 1; $back--) {
            $start = $end->subMonthsNoOverflow($back);

            if ($start->isFuture()) {
                continue;
            }

            (new Subscription)->forceFill([
                'restaurant_id' => $restaurant->id,
                'plan_id' => $plan->id,
                'starts_at' => $start,
                'expires_at' => $start->addMonthNoOverflow(),
                'status' => $start->addMonthNoOverflow()->isFuture() ? 'active' : 'expired',
                'payment_ref' => sprintf('DEMO-%d-%02d', $restaurant->id, $back),
                'amount_paid' => $plan->price_monthly,
                'created_at' => $start,
                'updated_at' => $start,
            ])->save();
        }
    }

    private function reservations(Restaurant $restaurant): void
    {
        $bookings = [
            ['Famille Kouassi', 8, 0, '20:00', 'confirmed', 'Anniversaire, table au calme'],
            ['Nadège Brou', 4, 0, '21:00', 'pending', null],
            ['Entreprise Lagune Services', 22, 1, '12:30', 'confirmed', 'Déjeuner d\'équipe, menu à prévoir'],
            ['Olivier Dago', 2, 1, '20:30', 'pending', 'Paillote si possible'],
            ['Aïcha Fofana', 6, 2, '19:30', 'pending', null],
            ['Chorale Saint-Jean', 30, 4, '13:00', 'confirmed', null],
            ['Gérard Loukou', 5, 6, '20:00', 'declined', null],
        ];

        foreach ($bookings as $index => [$name, $guests, $days, $time, $status, $note]) {
            $restaurant->reservations()->create([
                'name' => $name,
                'phone' => '05 00 00 00 '.(30 + $index),
                'guests' => $guests,
                'reserved_at' => today()->addDays($days)->setTimeFromTimeString($time),
                'status' => $status,
                'note' => $note,
            ]);
        }
    }

    /** Without the photo folder the demo still works, only without pictures. */
    private function photo(string $number, string $folder): ?string
    {
        if (! array_key_exists("$folder/$number", $this->photos)) {
            // The public demo only shows the photos of the repository, which carry nobody's signature.
            $source = (config('app.demo') ? [] : glob(storage_path("app/demo-photos/$number.*")))[0] ?? glob(database_path("demo-photos/$number.webp"))[0] ?? null;
            $this->photos["$folder/$number"] = $source && ! app()->runningUnitTests()
                ? $this->files->storeFrom($source, $folder, "demo-$number")
                : null;
        }

        return $this->photos["$folder/$number"];
    }
}
