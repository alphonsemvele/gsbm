<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

name('finance.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $payments;

    public function mount()
    {
        \Log::info('mount appelé pour finance.index à ' . now()->toDateTimeString());
        $user = auth()->user();
        \Log::info('Utilisateur chargé', [
            'user_id' => $user->id,
        ]);

        // Données statiques pour les paiements
        $this->payments = collect([
            (object) [
                'id' => 1,
                'date' => '2025-06-01',
                'amount' => '500,000 FCFA',
                'type' => 'Frais de scolarité',
                'status' => 'Payé',
                'invoice_file' => 'invoices/payment_1.pdf',
            ],
            (object) [
                'id' => 2,
                'date' => '2025-09-01',
                'amount' => '250,000 FCFA',
                'type' => 'Frais annexes',
                'status' => 'En attente',
                'invoice_file' => 'invoices/payment_2.pdf',
            ],
        ]);
    }

    public function downloadInvoice($paymentId)
    {
        try {
            \Log::info('Tentative de téléchargement de la facture', [
                'user_id' => auth()->user()->id,
                'payment_id' => $paymentId,
            ]);

            // Trouver le paiement
            $payment = $this->payments->firstWhere('id', $paymentId);

            if (!$payment) {
                \Log::warning('Paiement non trouvé', ['payment_id' => $paymentId]);
                $this->dispatch('show-notification', message: 'Paiement non trouvé.', type: 'error');
                return;
            }

            // Vérifier si le champ invoice_file n'est pas vide
            if (empty($payment->invoice_file)) {
                \Log::warning('Aucun fichier de facture associé au paiement', ['payment_id' => $paymentId]);
                $this->dispatch('show-notification', message: 'Aucune facture disponible pour ce paiement.', type: 'error');
                return;
            }

            // Normaliser le chemin du fichier
            $filePath = ltrim($payment->invoice_file, '/');
            $fullPath = 'public/' . $filePath;

            // Vérifier si le fichier existe dans le storage
            if (!Storage::disk('public')->exists($filePath)) {
                \Log::warning('Fichier de facture non trouvé dans le storage', [
                    'file_path' => $filePath,
                    'full_path' => $fullPath,
                    'storage_path' => storage_path('app/public/' . $filePath),
                ]);
                $this->dispatch('show-notification', message: 'Le fichier de la facture est introuvable.', type: 'error');
                return;
            }

            // Télécharger le fichier
            return Storage::disk('public')->download($filePath, 'facture-' . Str::slug($payment->type) . '-' . now()->format('YmdHis') . '.pdf');
        } catch (\Exception $e) {
            \Log::error('Erreur lors du téléchargement de la facture : ' . $e->getMessage());
            $this->dispatch('show-notification', message: 'Erreur lors du téléchargement de la facture : ' . $e->getMessage(), type: 'error');
        }
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Gestion Financière</h1>
                <p class="mt-2 text-lg text-gray-500">Suivez et gérez vos frais de scolarité en toute transparence.</p>
            </header>

            <!-- Notification -->
            <div x-data="{ showNotification: false, notificationMessage: '', notificationType: '' }" x-on:show-notification.window="showNotification = true; notificationMessage = $event.detail.message; notificationType = $event.detail.type; setTimeout(() => showNotification = false, 3000)">
                <div x-show="showNotification" class="fixed top-6 right-6 z-50 max-w-sm w-full" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-4">
                    <div :class="notificationType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'" class="p-4 rounded-xl shadow-md border-l-4" :class="notificationType === 'success' ? 'border-green-500' : 'border-red-500'">
                        <span x-text="notificationMessage"></span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">État des Paiements</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-2">
                        <thead>
                            <tr class="bg-gray-100 rounded-lg">
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tl-lg">Date</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Montant</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Type</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tr-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                    <td class="p-4 rounded-l-lg">{{ \Carbon\Carbon::parse($payment->date)->translatedFormat('d/m/Y') }}</td>
                                    <td class="p-4">{{ $payment->amount }}</td>
                                    <td class="p-4">{{ $payment->type }}</td>
                                    <td class="p-4">
                                        <span class="{{ $payment->status === 'Payé' ? 'text-green-600' : 'text-red-600' }}">{{ $payment->status }}</span>
                                    </td>
                                    <td class="p-4 rounded-r-lg">
                                        <button wire:click="downloadInvoice({{ $payment->id }})" class="bg-blue-600 text-white py-1 px-3 rounded-lg hover:bg-blue-700 transition duration-200">
                                            <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            Facture
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Effectuer un Paiement</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Montant</label>
                        <input type="number" value="0" class="mt-1 w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Méthode de Paiement</label>
                        <select class="mt-1 w-full p-3 border border-gray-300 rounded-lg">
                            <option value="mobile">Mobile Money</option>
                            <option value="bank">Virement Bancaire</option>
                        </select>
                    </div>
                </div>
                <div class="mt-8 flex justify-end">
                    <button class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200">Effectuer le paiement</button>
                </div>
            </div>
        </div>
    @endvolt
</x-layouts.app>