<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Carbon\Carbon;
use Illuminate\Support\Str;

name('commande-plats.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $menuDays;
    public $userOrders;
    public $showOrderModal = false;
    public $selectedMenuDay;
    public $payment_method = '';
    public $notificationMessage = '';
    public $notificationType = '';

    public function mount()
    {
        \Log::info('mount appelé pour commande-plats.index à ' . now()->toDateTimeString());
        $this->loadData();
    }

    private function loadData()
    {
        $currentDate = Carbon::now()->toDateString();
        \Log::info('Chargement des données statiques', ['date' => $currentDate]);

        // Données statiques pour les plats du jour avec URLs d'images
        $this->menuDays = collect([
            (object) [
                'id' => 1,
                'day' => Carbon::now()->format('l'),
                'type' => 'allDay',
                'specialday' => null,
                'status' => 'Success',
                'menu' => (object) [
                    'name' => 'Ndolé aux crevettes',
                    'description' => 'Plat traditionnel camerounais avec feuilles de ndolé et crevettes',
                    'price' => 2000,
                    'delivery_time' => '12:00',
                    'image_url' => 'https://www.afriqueopinion.ch/wp-content/uploads/2021/05/Photo-Ndole%CC%80_1.jpg',
                ],
            ],
            (object) [
                'id' => 2,
                'day' => Carbon::now()->format('l'),
                'type' => 'allDay',
                'specialday' => null,
                'status' => 'Success',
                'menu' => (object) [
                    'name' => 'Poulet DG',
                    'description' => 'Poulet sauté avec légumes et plantains',
                    'price' => 2500,
                    'delivery_time' => '12:30',
                    'image_url' => 'https://www.ma-cuisine-debutante.com/wp-content/uploads/2023/03/cuisses-poulet-extra-crisp-cookeo-500x375.webp',
                ],
            ],
           
        ]);

        // Données statiques pour les commandes de l'utilisateur
        $this->userOrders = collect([
            (object) [
                'id' => 1,
                'user_id' => auth()->id(),
                'menuDay_id' => 1,
                'code' => 'x7k9p2m4',
                'price' => 2000,
                'hours' => '09:00',
                'payment_method' => 'orange',
                'status' => 'pending',
                'menuDay' => (object) [
                    'menu' => (object) [
                        'name' => 'Ndolé aux crevettes',
                    ],
                ],
            ],
        ]);

        \Log::info('Données statiques chargées', [
            'menuDays_count' => $this->menuDays->count(),
            'orders_count' => $this->userOrders->count(),
        ]);
    }

    public function openOrderModal($menuId)
    {
        try {
            \Log::info('openOrderModal appelé avec menu ID: ' . $menuId);
            $this->selectedMenuDay = $this->menuDays->firstWhere('id', $menuId);
            if (!$this->selectedMenuDay) {
                throw new \Exception('Plat non trouvé.');
            }
            if ($this->selectedMenuDay->status !== 'Success') {
                throw new \Exception('Ce plat n\'est pas disponible pour la commande.');
            }
            $this->payment_method = 'orange';
            $this->showOrderModal = true;
            $this->dispatch('order-modal-opened', id: $menuId);
        } catch (\Exception $e) {
            \Log::error('Erreur dans openOrderModal : ' . $e->getMessage());
            $this->notificationMessage = $e->getMessage();
            $this->notificationType = 'error';
            $this->dispatch('show-notification');
        }
    }

    public function placeOrder()
    {
        try {
            \Log::info('placeOrder appelé pour menu ID: ' . ($this->selectedMenuDay->id ?? 'inconnu'));
            $this->validate([
                'payment_method' => 'required|in:orange,mtn',
            ]);

            $code = Str::random(8);
            $this->userOrders->push((object) [
                'id' => $this->userOrders->count() + 1,
                'user_id' => auth()->id(),
                'menuDay_id' => $this->selectedMenuDay->id,
                'code' => $code,
                'price' => $this->selectedMenuDay->menu->price,
                'hours' => Carbon::now()->format('H:i'),
                'payment_method' => $this->payment_method,
                'status' => 'pending',
                'menuDay' => (object) [
                    'menu' => (object) [
                        'name' => $this->selectedMenuDay->menu->name,
                    ],
                ],
            ]);

            $this->selectedMenuDay->status = 'emprunt'; // Marquer le plat comme commandé
            \Log::info('Commande passée avec succès', [
                'menu_id' => $this->selectedMenuDay->id,
                'user_id' => auth()->id(),
                'code' => $code,
            ]);
            $this->showOrderModal = false;
            $this->selectedMenuDay = null;
            $this->payment_method = '';
            $this->notificationMessage = 'Commande passée avec succès ! Code : ' . $code;
            $this->notificationType = 'success';
            $this->dispatch('show-notification');
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Erreur de validation dans placeOrder : ', ['errors' => $e->errors()]);
            $this->notificationMessage = 'Veuillez sélectionner un moyen de paiement valide.';
            $this->notificationType = 'error';
            $this->dispatch('show-notification');
        } catch (\Exception $e) {
            \Log::error('Erreur dans placeOrder : ' . $e->getMessage());
            $this->notificationMessage = 'Erreur lors de la commande : ' . $e->getMessage();
            $this->notificationType = 'error';
            $this->dispatch('show-notification');
        }
    }

    public function cancelOrder($orderId)
    {
        try {
            \Log::info('cancelOrder appelé pour order ID: ' . $orderId);
            $order = $this->userOrders->firstWhere('id', $orderId);
            if (!$order) {
                throw new \Exception('Commande non trouvée.');
            }
            if ($order->user_id !== auth()->id()) {
                throw new \Exception('Vous n\'êtes pas autorisé à annuler cette commande.');
            }
            if ($order->status !== 'pending') {
                throw new \Exception('Cette commande ne peut pas être annulée.');
            }

            $order->status = 'failed';
            $menuDay = $this->menuDays->firstWhere('id', $order->menuDay_id);
            if ($menuDay) {
                $menuDay->status = 'Success';
            }

            \Log::info('Commande annulée avec succès', ['order_id' => $orderId]);
            $this->notificationMessage = 'Commande annulée avec succès ! Code : ' . $order->code;
            $this->notificationType = 'success';
            $this->dispatch('show-notification');
        } catch (\Exception $e) {
            \Log::error('Erreur dans cancelOrder : ' . $e->getMessage());
            $this->notificationMessage = 'Erreur lors de l\'annulation : ' . $e->getMessage();
            $this->notificationType = 'error';
            $this->dispatch('show-notification');
        }
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Commande de Plats</h1>
                <p class="mt-2 text-lg text-gray-500">Choisissez parmi notre sélection de plats camerounais pour une expérience culinaire savoureuse.</p>
            </header>

            <!-- Notification -->
            <div x-data="{ show: false, message: '', type: '' }"
                 x-on:show-notification.window="show = true; message = $event.detail.message; type = $event.detail.type; setTimeout(() => show = false, 3000)"
                 x-show="show" class="fixed top-6 right-6 z-50 max-w-sm w-full"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-4">
                <div :class="type === 'success' ? 'bg-green-100 text-green-700 border-green-500' : 'bg-red-100 text-red-700 border-red-500'"
                     class="p-4 rounded-xl shadow-md border-l-4 animate-pulse">
                    <span x-text="message"></span>
                </div>
            </div>

            <!-- Modal Commander -->
            @if ($showOrderModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h2 class="text-2xl font-bold text-gray-800 mb-6">Commander un Plat</h2>
                        <p class="mb-4 text-gray-600">Vous allez commander "<strong>{{ $selectedMenuDay->menu->name }}</strong>".</p>
                        <img src="{{ $selectedMenuDay->menu->image_url }}" alt="{{ $selectedMenuDay->menu->name }}" class="w-full h-40 object-cover rounded-lg mb-4">
                        <p class="mb-4 text-gray-600">Prix : <strong>{{ $selectedMenuDay->menu->price }} FCFA</strong></p>
                        <p class="mb-4 text-gray-600">Heure de livraison : <strong>{{ $selectedMenuDay->menu->delivery_time }}</strong></p>
                        <form wire:submit.prevent="placeOrder">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Moyen de paiement</label>
                                <select wire:model.defer="payment_method" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50">
                                    <option value="">Sélectionnez un moyen de paiement</option>
                                    <option value="orange">Orange Money</option>
                                    <option value="mtn">MTN Mobile Money</option>
                                </select>
                            </div>
                            <div class="flex justify-end space-x-4">
                                <button type="submit" class="bg-indigo-600 text-white py-2 px-6 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-md">
                                    Confirmer la commande
                                </button>
                                <button wire:click="$set('showOrderModal', false)" class="bg-gray-500 text-white py-2 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Plats Disponibles Aujourd'hui</h2>
                <div class="space-y-6">
                    @forelse ($menuDays as $menuDay)
                        <div class="border-l-4 border-indigo-600 pl-4 flex items-start space-x-4">
                            <img src="{{ $menuDay->menu->image_url }}" alt="{{ $menuDay->menu->name }}" class="w-24 h-24 object-cover rounded-lg">
                            <div>
                                <h3 class="text-lg font-medium text-gray-800">{{ $menuDay->menu->name ?? 'Non défini' }}</h3>
                                <p class="text-gray-600">{{ $menuDay->menu->description ?? 'Aucune description disponible' }}</p>
                                <p class="text-sm text-gray-500">Prix : {{ $menuDay->menu->price ?? 0 }} FCFA</p>
                                <p class="text-sm text-gray-500">Heure de livraison : {{ $menuDay->menu->delivery_time ?? 'Non défini' }}</p>
                                <div class="mt-2">
                                    <button wire:click="openOrderModal({{ $menuDay->id }})"
                                        class="bg-indigo-600 text-white py-2 px-4 rounded-lg hover:bg-indigo-700 transition duration-200">
                                        Commander maintenant
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-600">Aucun plat disponible aujourd'hui.</p>
                    @endforelse
                </div>
                <div class="mt-8 flex justify-end">
                    <a href="#" class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200">Voir tous les plats</a>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Mes Commandes</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-2">
                        <thead>
                            <tr class="bg-gray-100 rounded-lg">
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tl-lg">Code</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Plat</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Prix</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Heure</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Moyen de paiement</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tr-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($userOrders as $order)
                                <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                    <td class="p-4 rounded-l-lg">{{ $order->code ?? 'N/A' }}</td>
                                    <td class="p-4">{{ $order->menuDay->menu->name ?? 'Non défini' }}</td>
                                    <td class="p-4">{{ $order->price }} FCFA</td>
                                    <td class="p-4">{{ $order->hours ?? 'N/A' }}</td>
                                    <td class="p-4">{{ $order->payment_method === 'orange' ? 'Orange Money' : 'MTN Mobile Money' }}</td>
                                    <td class="p-4">
                                        <span class="inline-block px-3 py-1 text-xs font-medium rounded-full
                                            {{ $order->status === 'Success' ? 'bg-green-100 text-green-800' : ($order->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                            {{ $order->status === 'Success' ? 'Actif' : ($order->status === 'pending' ? 'En attente' : 'Annulé') }}
                                        </span>
                                    </td>
                                    <td class="p-4 rounded-r-lg">
                                        @if ($order->status === 'pending')
                                            <button wire:click="cancelOrder({{ $order->id }})"
                                                class="bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition duration-200">
                                                Annuler
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-4 text-center text-gray-600">Aucune commande pour le moment.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endvolt
</x-layouts.app>