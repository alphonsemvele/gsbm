<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use App\Models\Support;

name('support-assistance.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $supports;
    public $subject = '';
    public $description = '';
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = '';
    public $formErrors = [];
    public $showEditModal = false;
    public $showDeleteModal = false;
    public $selectedTicket;
    public $editSubject = '';
    public $editDescription = '';

    public function mount()
    {
        \Log::info('mount appelé pour support-assistance.index à ' . now()->toDateTimeString());
        $this->loadData();
    }

    private function loadData()
    {
        try {
            $user = auth()->user();
            \Log::info('Utilisateur chargé', ['user_id' => $user->id]);

            // Charger les tickets de l'utilisateur connecté
            $this->supports = Support::where('user_id', $user->id)->get();
            \Log::info('Tickets chargés', ['supports_count' => $this->supports->count()]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du chargement des tickets : ' . $e->getMessage());
            $this->supports = collect();
            $this->showNotification('Erreur lors du chargement des tickets : ' . $e->getMessage(), 'error');
        }
    }

    public function submitTicket()
    {
        \Log::info('submitTicket appelé', [
            'subject' => $this->subject,
            'description' => $this->description,
        ]);

        try {
            $this->validate([
                'subject' => 'required|string|min:3|max:255',
                'description' => 'required|string|min:10',
            ]);

            $user = auth()->user();
            // Générer un code unique
            $lastSupport = Support::latest('id')->first();
            $nextId = $lastSupport ? $lastSupport->id + 1 : 1;
            $code = 'TCK-' . now()->format('Y') . '-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

            // Vérifier l'unicité du code
            while (Support::where('code', $code)->exists()) {
                $nextId++;
                $code = 'TCK-' . now()->format('Y') . '-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
            }

            Support::create([
                'user_id' => $user->id,
                'subject' => $this->subject,
                'description' => $this->description,
                'status' => 'pending',
                'code' => $code,
            ]);

            \Log::info('Ticket créé avec succès', ['user_id' => $user->id, 'code' => $code]);
            $this->reset(['subject', 'description']);
            $this->loadData();
            $this->showNotification('Ticket soumis avec succès ! Référence : ' . $code, 'success');
            $this->formErrors = [];
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Erreur de validation dans submitTicket : ', $e->errors());
            $this->formErrors = $e->errors();
            $this->showNotification('Veuillez corriger les erreurs dans le formulaire.', 'error');
        } catch (\Exception $e) {
            \Log::error('Erreur dans submitTicket : ' . $e->getMessage());
            $this->showNotification('Erreur lors de la soumission du ticket : ' . $e->getMessage(), 'error');
        }
    }

    public function editTicket($ticketId)
    {
        try {
            \Log::info('editTicket appelé avec ticket ID: ' . $ticketId);
            $this->selectedTicket = Support::where('user_id', auth()->user()->id)
                ->where('status', 'pending')
                ->findOrFail($ticketId);
            $this->editSubject = $this->selectedTicket->subject;
            $this->editDescription = $this->selectedTicket->description;
            $this->formErrors = [];
            $this->showEditModal = true;
            $this->dispatch('edit-modal-opened', id: $ticketId);
        } catch (\Exception $e) {
            \Log::error('Erreur dans editTicket : ' . $e->getMessage());
            $this->showNotification('Erreur : ' . $e->getMessage(), 'error');
        }
    }

    public function updateTicket()
    {
        try {
            \Log::info('updateTicket appelé pour ticket ID: ' . ($this->selectedTicket->id ?? 'inconnu'));
            $this->validate([
                'editSubject' => 'required|string|min:3|max:255',
                'editDescription' => 'required|string|min:10',
            ]);

            $this->selectedTicket->update([
                'subject' => $this->editSubject,
                'description' => $this->editDescription,
            ]);

            \Log::info('Ticket modifié avec succès', ['ticket_id' => $this->selectedTicket->id]);
            $this->showEditModal = false;
            $this->selectedTicket = null;
            $this->editSubject = '';
            $this->editDescription = '';
            $this->formErrors = [];
            $this->loadData();
            $this->showNotification('Ticket modifié avec succès ! Référence : ' . $this->selectedTicket->code, 'success');
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Erreur de validation dans updateTicket : ', $e->errors());
            $this->formErrors = $e->errors();
            $this->showNotification('Veuillez corriger les erreurs dans le formulaire.', 'error');
        } catch (\Exception $e) {
            \Log::error('Erreur dans updateTicket : ' . $e->getMessage());
            $this->showNotification('Erreur lors de la modification du ticket : ' . $e->getMessage(), 'error');
        }
    }

    public function openDeleteModal($ticketId)
    {
        try {
            \Log::info('openDeleteModal appelé avec ticket ID: ' . $ticketId);
            $this->selectedTicket = Support::where('user_id', auth()->user()->id)
                ->where('status', 'pending')
                ->findOrFail($ticketId);
            $this->showDeleteModal = true;
            $this->dispatch('delete-modal-opened', id: $ticketId);
        } catch (\Exception $e) {
            \Log::error('Erreur dans openDeleteModal : ' . $e->getMessage());
            $this->showNotification('Erreur : ' . $e->getMessage(), 'error');
        }
    }

    public function deleteTicket()
    {
        try {
            \Log::info('deleteTicket appelé pour ticket ID: ' . ($this->selectedTicket->id ?? 'inconnu'));
            $code = $this->selectedTicket->code;
            $this->selectedTicket->delete();
            \Log::info('Ticket supprimé avec succès', ['ticket_id' => $this->selectedTicket->id]);
            $this->showDeleteModal = false;
            $this->selectedTicket = null;
            $this->loadData();
            $this->showNotification('Ticket supprimé avec succès ! Référence : ' . $code, 'success');
        } catch (\Exception $e) {
            \Log::error('Erreur dans deleteTicket : ' . $e->getMessage());
            $this->showNotification('Erreur lors de la suppression du ticket : ' . $e->getMessage(), 'error');
        }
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
            <!-- Header -->
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Support & Assistance</h1>
                <p class="mt-2 text-lg text-gray-500">Obtenez de l'aide pour vos questions administratives et techniques.</p>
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

            <!-- Modal Modifier Ticket -->
            @if ($showEditModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h2 class="text-2xl font-bold text-gray-800 mb-6">Modifier le Ticket</h2>
                        @if (!empty($formErrors))
                            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl border-l-4 border-red-500">
                                Veuillez corriger les erreurs suivantes :
                                <ul class="list-disc ml-5">
                                    @foreach ($formErrors as $field => $errors)
                                        @foreach ($errors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form wire:submit.prevent="updateTicket">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Sujet</label>
                                <input type="text" wire:model.defer="editSubject" class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50" required>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Description</label>
                                <textarea wire:model.defer="editDescription" class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50" rows="4" required></textarea>
                            </div>
                            <div class="flex justify-end space-x-4">
                                <button type="submit" class="bg-indigo-600 text-white py-2 px-6 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-md">
                                    Enregistrer
                                </button>
                                <button wire:click="$set('showEditModal', false)" class="bg-gray-500 text-white py-2 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Supprimer Ticket -->
            @if ($showDeleteModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Supprimer le Ticket</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous supprimer le ticket "{{ $selectedTicket->code ?? 'N/A' }}" ? Cette action est irréversible.</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deleteTicket" class="bg-red-600 text-white py-2 px-4 rounded-xl hover:bg-red-700 transition duration-300 shadow-md">
                                Oui, supprimer
                            </button>
                            <button wire:click="$set('showDeleteModal', false)" class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Mes Tickets -->
            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Mes Tickets</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-2">
                        <thead>
                            <tr class="bg-gray-100 rounded-lg">
                                <th class="p-4 text-sm font-medium text-gray-600">Référence</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Sujet</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Date</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tr-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($supports as $support)
                                <tr class="bg-gray-50 rounded-lg">
                                    <td class="p-4">{{ $support->code ?? 'Non défini' }}</td>
                                    <td class="p-4">{{ $support->subject ?? 'Non défini' }}</td>
                                    <td class="p-4">{{ \Carbon\Carbon::parse($support->created_at)->format('d/m/Y') }}</td>
                                    <td class="p-4 {{ $support->status === 'Success' ? 'text-green-600' : ($support->status === 'pending' ? 'text-yellow-600' : 'text-red-600') }}">
                                        {{ $support->status === 'Success' ? 'Résolu' : ($support->status === 'pending' ? 'En attente' : 'Annulé') }}
                                    </td>
                                    <td class="p-4 rounded-r-lg">
                                        @if ($support->status === 'pending')
                                            <button wire:click="editTicket({{ $support->id }})" class="text-indigo-600 hover:underline mr-4">
                                                Modifier
                                            </button>
                                            <button wire:click="openDeleteModal({{ $support->id }})" class="text-red-600 hover:underline">
                                                Supprimer
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-4 text-gray-600 text-center">Aucun ticket soumis.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-8 flex justify-end">
                    <button class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200">Voir tous les tickets</button>
                </div>
            </div>

            <!-- Nouveau Ticket -->
            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Nouveau Ticket</h2>
                @if (!empty($formErrors))
                    <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl border-l-4 border-red-500">
                        Veuillez corriger les erreurs suivantes :
                        <ul class="list-disc ml-5">
                            @foreach ($formErrors as $field => $errors)
                                @foreach ($errors as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form wire:submit.prevent="submitTicket">
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Sujet</label>
                            <input type="text" wire:model.defer="subject" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Description</label>
                            <textarea wire:model.defer="description" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="mt-8 flex justify-end">
                        <button type="submit" class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200">Soumettre le ticket</button>
                    </div>
                </form>
            </div>
        </div>
    @endvolt
</x-layouts.app>