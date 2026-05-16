<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Illuminate\Support\Collection;

name('barbillard.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $annonces;
    public $showDetailModal = false;
    public $showPaymentModal = false;
    public $selectedAnnonce;
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = '';

    public function mount()
    {
        \Log::info('mount appelé pour barbillard.index à ' . now()->toDateTimeString());
        $this->loadData();
    }

    private function loadData()
    {
        \Log::info('Chargement des données statiques pour les annonces');
        $this->annonces = collect([
            (object) [
                'id' => 1,
                'title' => 'Journée Culturelle 2025',
                'content' => 'Rejoignez-nous pour la Journée Culturelle le 15 octobre 2025 ! Danses traditionnelles, expositions et concours de talents au programme.',
                'date' => '2025-09-27',
                'status' => 'Success',
                'image_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ2B79xEWrWDDzXn-yXcf60eP9hU-xNpgxz0A&s',
                'participation_fee' => 5000, // Prix en FCFA
            ],
            (object) [
                'id' => 2,
                'title' => 'Publication des Résultats du 1er Trimestre',
                'content' => 'Les résultats du 1er trimestre sont disponibles sur le portail étudiant. Consultez vos notes avant le 30 septembre 2025.',
                'date' => '2025-09-25',
                'status' => 'Success',
                'image_url' => 'https://images.pexels.com/photos/669619/pexels-photo-669619.jpeg',
            ],
        ])->where('status', 'Success')->sortByDesc('id');

        \Log::info('Données statiques chargées', ['annonces_count' => $this->annonces->count()]);
    }

    public function openDetailModal($annonceId)
    {
        try {
            \Log::info('openDetailModal appelé avec annonce ID: ' . $annonceId);
            $this->selectedAnnonce = $this->annonces->firstWhere('id', $annonceId);
            if (!$this->selectedAnnonce) {
                throw new \Exception('Annonce non trouvée.');
            }
            $this->showDetailModal = true;
            $this->dispatch('detail-modal-opened', id: $annonceId);
        } catch (\Exception $e) {
            \Log::error('Erreur dans openDetailModal : ' . $e->getMessage());
            $this->showNotification('Erreur : ' . $e->getMessage(), 'error');
        }
    }

    public function openPaymentModal()
    {
        \Log::info('openPaymentModal appelé pour la Journée Culturelle');
        $this->showPaymentModal = true;
        $this->dispatch('payment-modal-opened');
    }

    public function payWithOrangeMoney()
    {
        \Log::info('Paiement simulé via Orange Money pour la Journée Culturelle');
        $this->showNotification('Paiement de ' . number_format($this->selectedAnnonce->participation_fee, 0, ',', ' ') . ' FCFA initié via Orange Money.', 'success');
        $this->showPaymentModal = false;
    }

    public function payWithMTNMobileMoney()
    {
        \Log::info('Paiement simulé via MTN Mobile Money pour la Journée Culturelle');
        $this->showNotification('Paiement de ' . number_format($this->selectedAnnonce->participation_fee, 0, ',', ' ') . ' FCFA initié via MTN Mobile Money.', 'success');
        $this->showPaymentModal = false;
    }

    private function showNotification($message, $type)
    {
        \Log::info('showNotification appelé', ['message' => $message, 'type' => $type]);
        $this->notificationMessage = $message;
        $this->notificationType = $type;
        $this->showNotification = true;
        $this->dispatch('auto-hide-notification');
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Barbillard Numérique</h1>
                <p class="mt-2 text-lg text-gray-500">Restez informé des dernières annonces et communications officielles.</p>
            </header>

            <!-- Notification -->
            @if ($showNotification)
                <div class="fixed top-6 right-6 z-50 max-w-sm w-full" x-data="{ show: true }" x-init="setTimeout(() => show = false, 3000)"
                    x-show="show" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-4">
                    <div class="{{ $notificationType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }} p-4 rounded-xl shadow-md border-l-4 {{ $notificationType === 'success' ? 'border-green-500' : 'border-red-500' }} animate-pulse">
                        {{ $notificationMessage }}
                    </div>
                </div>
            @endif

            <!-- Modal Détails de l'Annonce -->
            @if ($showDetailModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-lg shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4">{{ $selectedAnnonce->title }}</h2>
                        <img src="{{ $selectedAnnonce->image_url }}" alt="{{ $selectedAnnonce->title }}" class="w-full h-48 object-cover rounded-lg mb-4">
                        <p class="text-gray-600 mb-4">{{ $selectedAnnonce->content }}</p>
                        <p class="text-sm text-gray-500 mb-4">Publié le {{ \Carbon\Carbon::parse($selectedAnnonce->date)->format('d/m/Y') }}</p>
                        @if ($selectedAnnonce->id === 1)
                            <p class="text-gray-700 mb-4">Frais de participation : {{ number_format($selectedAnnonce->participation_fee, 0, ',', ' ') }} FCFA par élève</p>
                            <div class="mb-4">
                                <button wire:click="openPaymentModal" class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200">
                                    Payer
                                </button>
                            </div>
                        @endif
                        @if ($selectedAnnonce->id === 2)
                            <a href="{{ asset('storage/results/releve_notes_1er_trimestre_2025.pdf') }}" download class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200 inline-block mb-4">
                                Télécharger les résultats
                            </a>
                        @endif
                        <div class="flex justify-end">
                            <button wire:click="$set('showDetailModal', false)" class="bg-gray-500 text-white py-2 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Choix du Mode de Paiement -->
            @if ($showPaymentModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4">Choisir un mode de paiement</h2>
                        <p class="text-gray-600 mb-4">Veuillez sélectionner un mode de paiement pour les frais de participation de {{ number_format($selectedAnnonce->participation_fee, 0, ',', ' ') }} FCFA.</p>
                        <div class="flex space-x-4 mb-4">
                            <button wire:click="payWithOrangeMoney" class="bg-orange-500 text-white py-2 px-6 rounded-lg hover:bg-orange-600 transition duration-200">
                                Orange Money
                            </button>
                            <button wire:click="payWithMTNMobileMoney" class="bg-blue-500 text-white py-2 px-6 rounded-lg hover:bg-blue-600 transition duration-200">
                                MTN Mobile Money
                            </button>
                        </div>
                        <div class="flex justify-end">
                            <button wire:click="$set('showPaymentModal', false)" class="bg-gray-500 text-white py-2 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Annonces Récentes</h2>
                <div class="space-y-6">
                    @forelse ($annonces as $data)
                        <div class="bg-white border-4 border-l-blue-600 shadow-sm rounded-md p-4 flex items-start space-x-4">
                            <img src="{{ $data->image_url }}" alt="{{ $data->title }}" class="w-24 h-24 object-cover rounded-lg">
                            <div class="flex-1">
                                <h3 class="text-lg text-blue-600 font-medium">{{ $data->title }}</h3>
                                <p class="text-gray-600">{{ $data->content }}</p>
                                <span class="text-sm text-gray-500">Publié le {{ \Carbon\Carbon::parse($data->date)->format('d/m/Y') }}</span>
                                @if ($data->id === 1)
                                    <p class="text-gray-700 mt-2">Frais de participation : {{ number_format($data->participation_fee, 0, ',', ' ') }} FCFA par élève</p>
                                @endif
                                <div class="mt-2">
                                    <button wire:click="openDetailModal({{ $data->id }})" class="text-indigo-600 hover:underline">
                                        Voir plus
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-600">Aucune annonce disponible pour le moment.</p>
                    @endforelse
                </div>
                <div class="mt-8 flex justify-center">
                    <button class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200">
                        Charger plus d'annonces
                    </button>
                </div>
            </div>
        </div>
    @endvolt
</x-layouts.app>