<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use App\Models\Examen;
use App\Models\Cycle;
use App\Models\Section;
use App\Models\Cours;
use App\Models\Salle;

name('admin.examens');
middleware(['auth', 'verified']);

new class extends Component {
    public $examens;
    public $cycles;
    public $sections;
    public $cours;
    public $salles;
    public $showAddModal = false;
    public $showEditModal = false;
    public $showDeleteModal = false;
    public $showActivateModal = false;
    public $showDeactivateModal = false;
    public $examenElement;
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = '';
    public $formErrors = [];

    public $cours_id = '';
    public $date = '';
    public $section_id = '';
    public $cycle_id = '';
    public $heure = '';
    public $salle_id = '';

    public function mount()
    {
        $this->loadData();
    }

    private function loadData()
    {
        try {
            \Log::info('loadData appelé');
            $this->examens = Examen::with(['cours', 'section', 'cycle', 'salle'])
                ->where('status', '!=', 'suspended')
                ->get();
            $this->cycles = Cycle::where('status', 'Success')->get();
            $this->sections = Section::where('status', 'Success')->get();
            $this->cours = Cours::all();
            $this->salles = Salle::where('status', 'Success')->get();
            \Log::info('Données chargées : ', [
                'examens' => $this->examens->count(),
                'cycles' => $this->cycles->count(),
                'sections' => $this->sections->count(),
                'cours' => $this->cours->count(),
                'salles' => $this->salles->count(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur loadData: ' . $e->getMessage());
            $this->examens = collect();
            $this->cycles = collect();
            $this->sections = collect();
            $this->cours = collect();
            $this->salles = collect();
            $this->showNotification('Erreur lors du chargement des données', 'error');
        }
    }

    public function save()
    {
        \Log::info('Méthode save appelée', [
            'cours_id' => $this->cours_id,
            'date' => $this->date,
            'section_id' => $this->section_id,
            'cycle_id' => $this->cycle_id,
            'heure' => $this->heure,
            'salle_id' => $this->salle_id,
        ]);

        try {
            $this->validate([
                'cours_id' => 'required|exists:cours,id',
                'date' => 'required|date',
                'section_id' => 'required|exists:sections,id',
                'cycle_id' => 'nullable|exists:cycles,id',
                'heure' => 'required|date_format:H:i',
                'salle_id' => 'required|exists:salles,id',
            ]);

            Examen::create([
                'cours_id' => $this->cours_id,
                'date' => $this->date,
                'section_id' => $this->section_id,
                'cycle_id' => $this->cycle_id,
                'heure' => $this->heure,
                'salle_id' => $this->salle_id,
                'status' => 'pending',
            ]);

            \Log::info('Examen créé avec succès');
            $this->resetForm();
            $this->showAddModal = false;
            $this->loadData();
            $this->showNotification('Examen ajouté avec succès !', 'success');
            $this->formErrors = [];
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Erreur de validation dans save : ', $e->errors());
            $this->formErrors = $e->errors();
            $this->showNotification('Veuillez corriger les erreurs dans le formulaire.', 'error');
        } catch (\Exception $e) {
            \Log::error('Erreur dans save : ' . $e->getMessage());
            $this->showNotification('Erreur lors de l\'ajout de l\'examen : ' . $e->getMessage(), 'error');
        }
    }

    public function functionShowAddModal()
    {
        \Log::info('functionShowAddModal appelé');
        $this->resetForm();
        $this->showAddModal = true;
        $this->formErrors = [];
    }

    public function functionShowEditModal($id)
    {
        try {
            \Log::info('functionShowEditModal appelé avec ID: ' . $id);
            $this->examenElement = Examen::with(['cours', 'section', 'cycle', 'salle'])->findOrFail($id);
            $this->cours_id = $this->examenElement->cours_id;
            $this->date = $this->examenElement->date->format('Y-m-d');
            $this->section_id = $this->examenElement->section_id;
            $this->cycle_id = $this->examenElement->cycle_id;
            $this->heure = $this->examenElement->heure ? \Carbon\Carbon::parse($this->examenElement->heure)->format('H:i') : '';
            $this->salle_id = $this->examenElement->salle_id;
            $this->showEditModal = true;
            $this->formErrors = [];
            $this->dispatch('edit-modal-opened', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans functionShowEditModal : ' . $e->getMessage());
            $this->showNotification('Erreur lors de l\'ouverture du modal d\'édition : ' . $e->getMessage(), 'error');
        }
    }

    public function update()
    {
        \Log::info('Méthode update appelée', [
            'cours_id' => $this->cours_id,
            'date' => $this->date,
            'section_id' => $this->section_id,
            'cycle_id' => $this->cycle_id,
            'heure' => $this->heure,
            'salle_id' => $this->salle_id,
        ]);

        try {
            $this->validate([
                'cours_id' => 'required|exists:cours,id',
                'date' => 'required|date',
                'section_id' => 'required|exists:sections,id',
                'cycle_id' => 'nullable|exists:cycles,id',
                'heure' => 'required|date_format:H:i',
                'salle_id' => 'required|exists:salles,id',
            ]);

            $this->examenElement->update([
                'cours_id' => $this->cours_id,
                'date' => $this->date,
                'section_id' => $this->section_id,
                'cycle_id' => $this->cycle_id,
                'heure' => $this->heure,
                'salle_id' => $this->salle_id,
            ]);

            \Log::info('Examen mis à jour avec succès');
            $this->resetForm();
            $this->showEditModal = false;
            $this->examenElement = null;
            $this->loadData();
            $this->showNotification('Examen mis à jour avec succès !', 'success');
            $this->formErrors = [];
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Erreur de validation dans update : ', $e->errors());
            $this->formErrors = $e->errors();
            $this->showNotification('Veuillez corriger les erreurs dans le formulaire.', 'error');
        } catch (\Exception $e) {
            \Log::error('Erreur dans update : ' . $e->getMessage());
            $this->showNotification('Erreur lors de la mise à jour de l\'examen : ' . $e->getMessage(), 'error');
        }
    }

    public function functionShowActivateModal($id)
    {
        try {
            \Log::info('functionShowActivateModal appelé avec ID: ' . $id);
            $this->examenElement = Examen::findOrFail($id);
            $this->showActivateModal = true;
            $this->dispatch('activate-modal-opened', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans functionShowActivateModal : ' . $e->getMessage());
            $this->showNotification('Erreur lors de l\'ouverture du modal d\'activation : ' . $e->getMessage(), 'error');
        }
    }

    public function functionShowDeactivateModal($id)
    {
        try {
            \Log::info('functionShowDeactivateModal appelé avec ID: ' . $id);
            $this->examenElement = Examen::findOrFail($id);
            $this->showDeactivateModal = true;
            $this->dispatch('deactivate-modal-opened', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans functionShowDeactivateModal : ' . $e->getMessage());
            $this->showNotification('Erreur lors de l\'ouverture du modal de désactivation : ' . $e->getMessage(), 'error');
        }
    }

    public function functionShowDeleteModal($id)
    {
        try {
            \Log::info('functionShowDeleteModal appelé avec ID: ' . $id);
            $this->examenElement = Examen::findOrFail($id);
            $this->showDeleteModal = true;
            $this->dispatch('delete-modal-opened', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans functionShowDeleteModal : ' . $e->getMessage());
            $this->showNotification('Erreur lors de l\'ouverture du modal de suppression : ' . $e->getMessage(), 'error');
        }
    }

    public function activateExamen($id)
    {
        try {
            \Log::info('activateExamen appelé avec ID: ' . $id);
            $examen = Examen::findOrFail($id);
            $examen->update(['status' => 'Success']);
            \Log::info('Examen activé avec succès');
            $this->showActivateModal = false;
            $this->examenElement = null;
            $this->loadData();
            $this->showNotification('Examen activé avec succès !', 'success');
            $this->dispatch('examen-activated', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans activateExamen : ' . $e->getMessage());
            $this->showNotification('Erreur lors de l\'activation de l\'examen : ' . $e->getMessage(), 'error');
        }
    }

    public function deactivateExamen($id)
    {
        try {
            \Log::info('deactivateExamen appelé avec ID: ' . $id);
            $examen = Examen::findOrFail($id);
            $examen->update(['status' => 'pending']);
            \Log::info('Examen désactivé avec succès');
            $this->showDeactivateModal = false;
            $this->examenElement = null;
            $this->loadData();
            $this->showNotification('Examen désactivé avec succès !', 'success');
            $this->dispatch('examen-deactivated', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans deactivateExamen : ' . $e->getMessage());
            $this->showNotification('Erreur lors de la désactivation de l\'examen : ' . $e->getMessage(), 'error');
        }
    }

    public function deleteExamen($id)
    {
        try {
            \Log::info('deleteExamen appelé avec ID: ' . $id);
            $examen = Examen::findOrFail($id);
            $examen->update(['status' => 'suspended']);
            \Log::info('Examen marqué comme suspendu avec succès');
            $this->showDeleteModal = false;
            $this->examenElement = null;
            $this->loadData();
            $this->showNotification('Examen marqué comme suspendu avec succès !', 'success');
            $this->dispatch('examen-deleted', id: $id);
        } catch (\Exception $e) {
            \Log::error('Erreur dans deleteExamen : ' . $e->getMessage());
            $this->showNotification('Erreur lors de la suppression de l\'examen : ' . $e->getMessage(), 'error');
        }
    }

    public function closeModal()
    {
        \Log::info('closeModal appelé');
        $this->showAddModal = false;
        $this->showEditModal = false;
        $this->showDeleteModal = false;
        $this->showActivateModal = false;
        $this->showDeactivateModal = false;
        $this->resetForm();
        $this->examenElement = null;
        $this->formErrors = [];
    }

    private function resetForm()
    {
        \Log::info('resetForm appelé');
        $this->reset(['cours_id', 'date', 'section_id', 'cycle_id', 'heure', 'salle_id']);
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
            <header class="mb-12 text-center">
                <h1 class="text-4xl font-bold text-gray-900 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent tracking-tight">
                    Gestion des Examens
                </h1>
                <p class="mt-3 text-base text-gray-600">Créez, modifiez, activez, désactivez ou supprimez des examens avec date, section, cycle et salle</p>
                <button wire:click="functionShowAddModal"
                    class="mt-6 bg-indigo-600 text-white py-3 px-8 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
                    x-on:click="console.log('Bouton Ajouter un examen cliqué')">
                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Ajouter un examen
                </button>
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

            <!-- Modal Ajouter Examen -->
            @if ($showAddModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl transform transition-all duration-300 ease-in-out scale-100 hover:scale-[1.02]">
                        <h2 class="text-3xl font-bold text-gray-800 mb-6 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent">Ajouter un Examen</h2>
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
                        <form wire:submit.prevent="save">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cours <b class="text-red-600">*</b></label>
                                    <select wire:model.defer="cours_id" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Sélectionner un cours</option>
                                        @foreach ($cours as $cour)
                                            <option value="{{ $cour->id }}">{{ $cour->name }}</option>
                                        @endforeach
                                    </select>
                                    @if(count($cours) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cours.</p>
                                    @endif
                                    @error('cours_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Section <b class="text-red-600">*</b></label>
                                    <select wire:model.defer="section_id" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Sélectionner une section</option>
                                        @foreach ($sections as $section)
                                            <option value="{{ $section->id }}">{{ $section->name }} ({{ $section->abbreviation }})</option>
                                        @endforeach
                                    </select>
                                    @if(count($sections) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une section.</p>
                                    @endif
                                    @error('section_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cycle</label>
                                    <select wire:model.defer="cycle_id" class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Aucun</option>
                                        @foreach ($cycles as $cycle)
                                            <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                                        @endforeach
                                    </select>
                                    @if(count($cycles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cycle.</p>
                                    @endif
                                    @error('cycle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Date <b class="text-red-600">*</b></label>
                                    <input type="date" wire:model.defer="date" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                    @error('date') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Heure <b class="text-red-600">*</b></label>
                                    <input type="time" wire:model.defer="heure" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                    @error('heure') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Salle <b class="text-red-600">*</b></label>
                                    <select wire:model.defer="salle_id" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Sélectionner une salle</option>
                                        @foreach ($salles as $salle)
                                            <option value="{{ $salle->id }}">{{ $salle->name }} (Capacité: {{ $salle->capacite }})</option>
                                        @endforeach
                                    </select>
                                    @if(count($salles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une salle.</p>
                                    @endif
                                    @error('salle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit"
                                    class="bg-indigo-600 text-white py-3 px-6 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1"
                                    x-on:click="console.log('Bouton Enregistrer cliqué')">
                                    Enregistrer
                                </button>
                                <button wire:click="closeModal"
                                    class="bg-gray-500 text-white py-3 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Modifier Examen -->
            @if ($showEditModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl transform transition-all duration-300 ease-in-out scale-100 hover:scale-[1.02]">
                        <h2 class="text-3xl font-bold text-gray-800 mb-6 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent">Modifier un Examen</h2>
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
                        <form wire:submit.prevent="update">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cours <b class="text-red-600">*</b></label>
                                    <select wire:model.defer="cours_id" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Sélectionner un cours</option>
                                        @foreach ($cours as $cour)
                                            <option value="{{ $cour->id }}">{{ $cour->name }}</option>
                                        @endforeach
                                    </select>
                                    @if(count($cours) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cours.</p>
                                    @endif
                                    @error('cours_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Section <b class="text-red-600">*</b></label>
                                    <select wire:model.defer="section_id" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Sélectionner une section</option>
                                        @foreach ($sections as $section)
                                            <option value="{{ $section->id }}">{{ $section->name }} ({{ $section->abbreviation }})</option>
                                        @endforeach
                                    </select>
                                    @if(count($sections) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une section.</p>
                                    @endif
                                    @error('section_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cycle</label>
                                    <select wire:model.defer="cycle_id" class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Aucun</option>
                                        @foreach ($cycles as $cycle)
                                            <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                                        @endforeach
                                    </select>
                                    @if(count($cycles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cycle.</p>
                                    @endif
                                    @error('cycle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Date <b class="text-red-600">*</b></label>
                                    <input type="date" wire:model.defer="date" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                    @error('date') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Heure <b class="text-red-600">*</b></label>
                                    <input type="time" wire:model.defer="heure" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                    @error('heure') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Salle <b class="text-red-600">*</b></label>
                                    <select wire:model.defer="salle_id" required class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                        <option value="">Sélectionner une salle</option>
                                        @foreach ($salles as $salle)
                                            <option value="{{ $salle->id }}">{{ $salle->name }} (Capacité: {{ $salle->capacite }})</option>
                                        @endforeach
                                    </select>
                                    @if(count($salles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une salle.</p>
                                    @endif
                                    @error('salle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit"
                                    class="bg-indigo-600 text-white py-3 px-6 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1"
                                    x-on:click="console.log('Bouton Mettre à jour cliqué')">
                                    Mettre à jour
                                </button>
                                <button wire:click="closeModal"
                                    class="bg-gray-500 text-white py-3 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Activer -->
            @if ($showActivateModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Activer l'examen</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous activer l'examen pour {{ $examenElement->cours->name ?? 'N/A' }} ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="activateExamen({{ $examenElement->id }})"
                                class="bg-green-600 text-white py-2 px-4 rounded-xl hover:bg-green-700 transition duration-300 shadow-md"
                                x-on:click="console.log('Bouton Oui (Activer) cliqué pour examen ID: {{ $examenElement->id }}')">
                                Oui
                            </button>
                            <button wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Désactiver -->
            @if ($showDeactivateModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Désactiver l'examen</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous désactiver l'examen pour {{ $examenElement->cours->name ?? 'N/A' }} ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deactivateExamen({{ $examenElement->id }})"
                                class="bg-yellow-600 text-white py-2 px-4 rounded-xl hover:bg-yellow-700 transition duration-300 shadow-md"
                                x-on:click="console.log('Bouton Oui (Désactiver) cliqué pour examen ID: {{ $examenElement->id }}')">
                                Oui
                            </button>
                            <button wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Supprimer -->
            @if ($showDeleteModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Supprimer l'examen</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous marquer l'examen pour {{ $examenElement->cours->name ?? 'N/A' }} comme suspendu ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deleteExamen({{ $examenElement->id }})"
                                class="bg-red-600 text-white py-2 px-4 rounded-xl hover:bg-red-700 transition duration-300 shadow-md"
                                x-on:click="console.log('Bouton Oui (Supprimer) cliqué pour examen ID: {{ $examenElement->id }}')">
                                Oui
                            </button>
                            <button wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Liste des Examens -->
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Liste des Examens</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-2">
                        <thead>
                            <tr class="bg-gray-100 rounded-lg">
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tl-lg">Examen</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Section</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Cycle</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Date et Heure</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Salle</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tr-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($examens as $examen)
                                <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                    <td class="p-4 rounded-l-lg">{{ $examen->cours->name ?? 'Non défini' }}</td>
                                    <td class="p-4">{{ $examen->section->name ?? 'Non défini' }}</td>
                                    <td class="p-4">{{ $examen->cycle->name ?? 'Aucun' }}</td>
                                    <td class="p-4">
                                        {{ \Carbon\Carbon::parse($examen->date->format('Y-m-d') . ' ' . ($examen->heure ? \Carbon\Carbon::parse($examen->heure)->format('H:i') : '00:00'))->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="p-4">{{ $examen->salle->name ?? 'Non défini' }}</td>
                                    <td class="p-4">
                                        <span class="inline-block px-3 py-1 text-xs font-medium rounded-full
                                            {{ $examen->status === 'Success' ? 'bg-green-100 text-green-800' : ($examen->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                            {{ ucfirst($examen->status) }}
                                        </span>
                                    </td>
                                    <td class="p-4 rounded-r-lg flex space-x-2">
                                        @if ($examen->status === 'pending')
                                            <button wire:click="functionShowActivateModal({{ $examen->id }})"
                                                class="inline-flex items-center px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 transition duration-200"
                                                x-on:click="console.log('Bouton Activer cliqué pour examen ID: {{ $examen->id }}')">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Activer
                                            </button>
                                        @else
                                            <button wire:click="functionShowDeactivateModal({{ $examen->id }})"
                                                class="inline-flex items-center px-3 py-1 bg-yellow-600 text-white text-sm rounded hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500 transition duration-200"
                                                x-on:click="console.log('Bouton Désactiver cliqué pour examen ID: {{ $examen->id }}')">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                Désactiver
                                            </button>
                                        @endif
                                        <button wire:click="functionShowEditModal({{ $examen->id }})"
                                            class="inline-flex items-center px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition duration-200"
                                            x-on:click="console.log('Bouton Modifier cliqué pour examen ID: {{ $examen->id }}')">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Modifier
                                        </button>
                                        <button wire:click="functionShowDeleteModal({{ $examen->id }})"
                                            class="inline-flex items-center px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition duration-200"
                                            x-on:click="console.log('Bouton Supprimer cliqué pour examen ID: {{ $examen->id }}')">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                            Supprimer
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endvolt
</x-layouts.app>
