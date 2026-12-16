<?php

namespace Database\Seeders;

use App\Models\AidRequest;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (AidRequest::count() > 0) {
            return;
        }

        $requesters = User::where('role', 'requester')->get();
        $providers = User::where('role', 'provider')->where('account_status', 'VERIFIED')->get();
        $categories = Category::all();

        // A spread of synthetic requests in different states and categories.
        $requests = [
            ['title' => 'Drinking water for 20 families', 'category' => 'food', 'quantity' => 20, 'urgency_level' => 'critical', 'location' => 'Kampung Pasir Mas, Kelantan', 'status' => 'OPEN'],
            ['title' => 'Infant formula and diapers', 'category' => 'baby supplies', 'quantity' => 15, 'urgency_level' => 'high', 'location' => 'Taman Sri Muda, Shah Alam, Selangor', 'status' => 'OPEN'],
            ['title' => 'Blankets and dry clothing', 'category' => 'clothing', 'quantity' => 50, 'urgency_level' => 'medium', 'location' => 'Kuala Krai, Kelantan', 'status' => 'OPEN'],
            ['title' => 'Hygiene kits for evacuation centre', 'category' => 'hygiene', 'quantity' => 30, 'urgency_level' => 'high', 'location' => 'Dewan Orang Ramai, Mentakab, Pahang', 'status' => 'COMMITTED'],
            ['title' => 'Cooked meals for 40 people', 'category' => 'food', 'quantity' => 40, 'urgency_level' => 'critical', 'location' => 'Kota Tinggi, Johor', 'status' => 'COMMITTED'],
            ['title' => 'Prescription medication refill', 'category' => 'medicine', 'quantity' => 5, 'urgency_level' => 'critical', 'location' => 'Tumpat, Kelantan', 'status' => 'FULFILLED'],
        ];

        foreach ($requests as $i => $data) {
            $requester = $requesters[$i % $requesters->count()];
            $category = $categories->firstWhere('name', $data['category']);

            $request = AidRequest::create([
                'requester_id' => $requester->user_id,
                'category_id' => $category->category_id,
                'title' => $data['title'],
                'quantity' => $data['quantity'],
                'urgency_level' => $data['urgency_level'],
                'location' => $data['location'],
                'request_status' => $data['status'],
            ]);

            if (in_array($data['status'], ['COMMITTED', 'FULFILLED'])) {
                $provider = $providers[$i % $providers->count()];
                $fulfilled = $data['status'] === 'FULFILLED';

                Commitment::create([
                    'provider_id' => $provider->user_id,
                    'request_id' => $request->request_id,
                    'commitment_status' => $fulfilled ? 'DELIVERED' : 'IN_TRANSIT',
                    'committed_at' => now()->subDays(2),
                    'in_transit_at' => now()->subDay(),
                    'delivered_at' => $fulfilled ? now()->subHours(6) : null,
                ]);
            }
        }
    }
}
