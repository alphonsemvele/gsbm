<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use App\Models\Ue;
use App\Models\Cycle;
use App\Models\Section;
use Illuminate\Support\Str;

name('admin.ue.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $ues = [];
    public $cycles = [];
    public $sections = [];
    public bool $showAddModal = false;
    public bool $showEditModal = false;
    public bool $showDeleteModal = false;
    public bool $showActivateModal = false;
    public bool $showDeactivateModal = false;
    public $ueElement = null;
    public bool $showNotification = false;
    public string $notificationMessage = '';
    public string $notificationType = '';
    public array $formErrors = [];

    public string $name = '';
    public $section_id = null;
    public $cycle_id = null;
    public string $status = 'Success';

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        try {
            $this->ues = Ue::with(['section', 'cycle'])
                ->where('status', '!=', 'failed')
                ->get();
            $this->cycles = Cycle::where('status', 'Success')->get();
            $this->sections = Section::where('status', 'Success')->get();

            logger('Données chargées', [
                'ues_count' => $this->ues->count(),
                'cycles_count' => $this->cycles->count(),
                'sections_count' => $this->sections->count(),
            ]);
        } catch (\Exception $e) {
            logger('Erreur loadData: ' . $e->getMessage());
            $this->ues = collect();
            $this->cycles = collect();
            $this->sections = collect();
            $this->addError('general', 'Erreur lors du chargement des données');
        }
    }

    public function updatedSectionId()
    {
        $this->cycle_id = null;
        $this->cycles = Cycle::where('status', 'Success')->get();
        logger('Section ID mis à jour: ' . ($this->section_id ?? 'null') . ', cycles count: ' . $this->cycles->count());
    }

    public function openAddModal()
    {
        $this->resetForm();
        $this->showAddModal = true;
        $this->formErrors = [];
        logger('Modal ajouter ouvert');
    }

    public function openEditModal($id)
    {
        try {
            $this->ueElement = Ue::with(['section', 'cycle'])->findOrFail($id);
            $this->name = $this->ueElement->name ?? '';
            $this->section_id = $this->ueElement->section_id;
            $this->cycle_id = $this->ueElement->cycle_id;
            $this->status = $this->ueElement->status ?? 'Success';
            $this->cycles = Cycle::where('status', 'Success')->get();
            $this->showEditModal = true;
            $this->formErrors = [];
            logger('Modal édition ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openEditModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal d\'édition');
        }
    }

    public function openActivateModal($id)
    {
        try {
            $this->ueElement = Ue::findOrFail($id);
            $this->showActivateModal = true;
            logger('Modal activation ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openActivateModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function openDeactivateModal($id)
    {
        try {
            $this->ueElement = Ue::findOrFail($id);
            $this->showDeactivateModal = true;
            logger('Modal désactivation ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openDeactivateModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function openDeleteModal($id)
    {
        try {
            $this->ueElement = Ue::findOrFail($id);
            $this->showDeleteModal = true;
            logger('Modal suppression ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openDeleteModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function save()
    {
        try {
            $rules = [
                'name' => 'required|string|max:255',
                'section_id' => 'required|exists:sections,id',
                'cycle_id' => 'nullable|exists:cycles,id',
                'status' => 'required|in:Success,pending,failed',
            ];

            $validated = $this->validate($rules);

            $code = 'UE-' . Str::random(5);

            Ue::create([
                'name' => $validated['name'],
                'code' => $code,
                'section_id' => $validated['section_id'],
                'cycle_id' => $validated['cycle_id'],
                'status' => $validated['status'],
            ]);

            $this->resetForm();
            $this->showAddModal = false;
            $this->loadData();
            $this->showSuccessNotification('Unité d\'enseignement ajoutée avec succès !');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->formErrors = $e->errors();
            logger('Validation error: ' . json_encode($e->errors()));
        } catch (\Exception $e) {
            logger('Erreur save: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la sauvegarde');
        }
    }

    public function update()
    {
        try {
            $rules = [
                'name' => 'required|string|max:255',
                'section_id' => 'required|exists:sections,id',
                'cycle_id' => 'nullable|exists:cycles,id',
                'status' => 'required|in:Success,pending,failed',
            ];

            $validated = $this->validate($rules);

            $code = 'UE-' . Str::random(5);

            $this->ueElement->update([
                'name' => $validated['name'],
                'code' => $code,
                'section_id' => $validated['section_id'],
                'cycle_id' => $validated['cycle_id'],
                'status' => $validated['status'],
            ]);

            $this->resetForm();
            $this->showEditModal = false;
            $this->ueElement = null;
            $this->loadData();
            $this->showSuccessNotification('Unité d\'enseignement mise à jour avec succès !');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->formErrors = $e->errors();
            logger('Validation error: ' . json_encode($e->errors()));
        } catch (\Exception $e) {
            logger('Erreur update: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la mise à jour');
        }
    }

    public function activate($id)
    {
        try {
            $ue = Ue::findOrFail($id);
            $ue->update(['status' => 'Success']);
            $this->closeModal();
            $this->loadData();
            $this->showSuccessNotification('Unité d\'enseignement activée avec succès !');
        } catch (\Exception $e) {
            logger('Erreur activate: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'activation');
        }
    }

    public function deactivate($id)
    {
        try {
            $ue = Ue::findOrFail($id);
            $ue->update(['status' => 'pending']);
            $this->closeModal();
            $this->loadData();
            $this->showSuccessNotification('Unité d\'enseignement désactivée avec succès !');
        } catch (\Exception $e) {
            logger('Erreur deactivate: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la désactivation');
        }
    }

    public function delete($id)
    {
        try {
            $ue = Ue::findOrFail($id);
            $ue->update(['status' => 'failed']);
            $this->closeModal();
            $this->loadData();
            $this->showSuccessNotification('Unité d\'enseignement supprimée avec succès !');
        } catch (\Exception $e) {
            logger('Erreur delete: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la suppression');
        }
    }

    public function closeModal()
    {
        $this->showAddModal = false;
        $this->showEditModal = false;
        $this->showDeleteModal = false;
        $this->showActivateModal = false;
        $this->showDeactivateModal = false;
        $this->ueElement = null;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->name = '';
        $this->section_id = null;
        $this->cycle_id = null;
        $this->status = 'Success';
        $this->formErrors = [];
        $this->cycles = collect();
    }

    private function showSuccessNotification($message)
    {
        $this->notificationMessage = $message;
        $this->notificationType = 'success';
        $this->showNotification = true;
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <!-- Header -->
            <header class="mb-12 text-center">
                <h1 class="text-4xl font-bold text-gray-900 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent tracking-tight">
                    Gestion des Unités d'Enseignement
                </h1>
                <p class="mt-3 text-base text-gray-600">Créez, modifiez, activez, désactivez ou supprimez des unités d'enseignement</p>
            </header>

            <!-- Bouton Ajouter -->
            <div class="mb-8 text-center">
                <button wire:click="openAddModal" type="button"
                    class="bg-indigo-600 text-white py-3 px-8 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-lg">
                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Ajouter une UE
                </button>
            </div>

            <!-- Erreurs générales -->
            @error('general')
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg border-l-4 border-red-500">
                    {{ $message }}
                </div>
            @enderror

            <!-- Statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-white rounded-2xl shadow-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-800">Total UE</h3>
                    <p class="text-3xl font-bold text-indigo-600">{{ count($ues) }}</p>
                </div>
                <div class="bg-white rounded-2xl shadow-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-800">UE Actives</h3>
                    <p class="text-3xl font-bold text-green-600">
                        {{ collect($ues)->where('status', 'Success')->count() }}
                    </p>
                </div>
            </div>

            <!-- Liste des UE -->
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Liste des Unités d'Enseignement</h2>

                @if(count($ues) > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-separate border-spacing-y-2">
                            <thead>
                                <tr class="bg-gray-100 rounded-lg">
                                    <th class="p-4 text-sm font-medium text-gray-600">Nom</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Code</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Section</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Cycle</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ues as $ue)
                                    <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                        <td class="p-4">{{ $ue->name ?? 'Non défini' }}</td>
                                        <td class="p-4">{{ $ue->code ?? 'Non défini' }}</td>
                                        <td class="p-4">{{ $ue->section->name ?? 'Non défini' }}</td>
                                        <td class="p-4">{{ $ue->cycle->name ?? 'Non défini' }}</td>
                                        <td class="p-4">
                                            <span class="inline-block px-3 py-1 text-xs font-medium rounded-full
                                                {{ $ue->status === 'Success' ? 'bg-green-100 text-green-800' : ($ue->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                                {{ $ue->status === 'Success' ? 'Actif' : ($ue->status === 'pending' ? 'En attente' : 'Supprimé') }}
                                            </span>
                                        </td>
                                        <td class="p-4 flex space-x-2">
                                            @if ($ue->status === 'pending')
                                                <button wire:click="openActivateModal({{ $ue->id }})" type="button"
                                                    class="px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700">
                                                    Activer
                                                </button>
                                            @elseif ($ue->status === 'Success')
                                                <button wire:click="openDeactivateModal({{ $ue->id }})" type="button"
                                                    class="px-3 py-1 bg-yellow-600 text-white text-sm rounded hover:bg-yellow-700">
                                                    Désactiver
                                                </button>
                                            @endif
                                            @if ($ue->status !== 'failed')
                                                <button wire:click="openEditModal({{ $ue->id }})" type="button"
                                                    class="px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700">
                                                    Modifier
                                                </button>
                                                <button wire:click="openDeleteModal({{ $ue->id }})" type="button"
                                                    class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                                                    Supprimer
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-gray-500">Aucune unité d'enseignement trouvée.</p>
                @endif
            </div>

            <!-- Modal Ajouter -->
            @if ($showAddModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl">
                        <h2 class="text-3xl font-bold text-gray-800 mb-6">Ajouter une Unité d'Enseignement</h2>

                        @if (!empty($formErrors))
                            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl border-l-4 border-red-500">
                                <strong>Erreurs :</strong>
                                <ul class="list-disc ml-5 mt-2">
                                    @foreach ($formErrors as $field => $errors)
                                        @foreach ((array)$errors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form wire:submit="save">
                            <div class="grid grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Section <b class="text-red-600">*</b></label>
                                    <select wire:model.live="section_id" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner une section</option>
                                        @if(count($sections) > 0)
                                            @foreach ($sections as $section)
                                                <option value="{{ $section->id }}">{{ $section->name }} ({{ $section->abbreviation }})</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune section disponible</option>
                                        @endif
                                    </select>
                                    @if(count($sections) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une section.</p>
                                    @endif
                                    @error('section_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cycle</label>
                                    <select wire:model.live="cycle_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un cycle</option>
                                        @if(count($cycles) > 0)
                                            @foreach ($cycles as $cycle)
                                                <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun cycle disponible</option>
                                        @endif
                                    </select>
                                    @if(count($cycles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cycle.</p>
                                    @endif
                                    @error('cycle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom <b class="text-red-600">*</b></label>
                                    <input type="text" wire:model="name" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                    @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Statut <b class="text-red-600">*</b></label>
                                    <select wire:model="status" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="Success">Actif</option>
                                        <option value="pending">En attente</option>
                                        <option value="failed">Supprimé</option>
                                    </select>
                                    @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit"
                                    class="bg-indigo-600 text-white py-3 px-6 rounded-xl hover:bg-indigo-700">
                                    Enregistrer
                                </button>
                                <button type="button" wire:click="closeModal"
                                    class="bg-gray-500 text-white py-3 px-6 rounded-xl hover:bg-gray-600">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Modifier -->
            @if ($showEditModal && $ueElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl">
                        <h2 class="text-3xl font-bold text-gray-800 mb-6">Modifier une Unité d'Enseignement</h2>

                        @if (!empty($formErrors))
                            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl border-l-4 border-red-500">
                                <strong>Erreurs :</strong>
                                <ul class="list-disc ml-5 mt-2">
                                    @foreach ($formErrors as $field => $errors)
                                        @foreach ((array)$errors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form wire:submit="update">
                            <div class="grid grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Section <b class="text-red-600">*</b></label>
                                    <select wire:model.live="section_id" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner une section</option>
                                        @if(count($sections) > 0)
                                            @foreach ($sections as $section)
                                                <option value="{{ $section->id }}" {{ $section_id == $section->id ? 'selected' : '' }}>{{ $section->name }} ({{ $section->abbreviation }})</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune section disponible</option>
                                        @endif
                                    </select>
                                    @if(count($sections) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une section.</p>
                                    @endif
                                    @error('section_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cycle</label>
                                    <select wire:model.live="cycle_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un cycle</option>
                                        @if(count($cycles) > 0)
                                            @foreach ($cycles as $cycle)
                                                <option value="{{ $cycle->id }}" {{ $cycle_id == $cycle->id ? 'selected' : '' }}>{{ $cycle->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun cycle disponible</option>
                                        @endif
                                    </select>
                                    @if(count($cycles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cycle.</p>
                                    @endif
                                    @error('cycle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom <b class="text-red-600">*</b></label>
                                    <input type="text" wire:model="name" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                    @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Statut <b class="text-red-600">*</b></label>
                                    <select wire:model="status" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="Success" {{ $status === 'Success' ? 'selected' : '' }}>Actif</option>
                                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>En attente</option>
                                        <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Supprimé</option>
                                    </select>
                                    @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit"
                                    class="bg-indigo-600 text-white py-3 px-6 rounded-xl hover:bg-indigo-700">
                                    Mettre à jour
                                </button>
                                <button type="button" wire:click="closeModal"
                                    class="bg-gray-500 text-white py-3 px-6 rounded-xl hover:bg-gray-600">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Activer -->
            @if ($showActivateModal && $ueElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Activer l'unité d'enseignement</h3>
                        <p class="mb-6 text-gray-600">Voulez-vous activer l'unité d'enseignement "{{ $ueElement->name }}" ?</p>
                        <div class="flex justify-end space-x-4">
                            <button type="button" wire:click="activate({{ $ueElement->id }})"
                                class="bg-green-600 text-white py-2 px-4 rounded-xl hover:bg-green-700">
                                Oui
                            </button>
                            <button type="button" wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Désactiver -->
            @if ($showDeactivateModal && $ueElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Désactiver l'unité d'enseignement</h3>
                        <p class="mb-6 text-gray-600">Voulez-vous désactiver l'unité d'enseignement "{{ $ueElement->name }}" ?</p>
                        <div class="flex justify-end space-x-4">
                            <button type="button" wire:click="deactivate({{ $ueElement->id }})"
                                class="bg-yellow-600 text-white py-2 px-4 rounded-xl hover:bg-yellow-700">
                                Oui
                            </button>
                            <button type="button" wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Supprimer -->
            @if ($showDeleteModal && $ueElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Supprimer l'unité d'enseignement</h3>
                        <p class="mb-6 text-gray-600">Voulez-vous supprimer l'unité d'enseignement "{{ $ueElement->name }}" ? Cette action est irréversible.</p>
                        <div class="flex justify-end space-x-4">
                            <button type="button" wire:click="delete({{ $ueElement->id }})"
                                class="bg-red-600 text-white py-2 px-4 rounded-xl hover:bg-red-700">
                                Oui
                            </button>
                            <button type="button" wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Notification -->
            @if ($showNotification)
                <div class="fixed top-6 right-6 z-50 max-w-sm w-full"
                    x-data="{ show: true }"
                    x-init="setTimeout(() => { show = false; $wire.set('showNotification', false); }, 3000)"
                    x-show="show">
                    <div class="{{ $notificationType === 'success' ? 'bg-green-100 text-green-700 border-green-500' : 'bg-red-100 text-red-700 border-red-500' }} p-4 rounded-xl shadow-md border-l-4">
                        {{ $notificationMessage }}
                    </div>
                </div>
            @endif
        </div>
    @endvolt
</x-layouts.app>
