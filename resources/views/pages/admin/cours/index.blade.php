
<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use App\Models\Cour;
use App\Models\User;
use App\Models\Cycle;
use App\Models\Section;
use App\Models\Ue;
use Illuminate\Support\Str;

name('admin.cours-calendrier');
middleware(['auth', 'verified']);

new class extends Component {
    public $cours;
    public $cycles;
    public $sections;
    public $ues;
    public $enseignants;
    public $name = '';
    public $section_id = null;
    public $cycle_id = null;
    public $ue_id = null;
    public $responsable_id = '';
    public $start = '';
    public $end = '';
    public $credit = '';
    public $hour_number = '';
    public $status = 'pending';
    public $showCreateModal = false;
    public $showEditModal = false;
    public $showDeleteModal = false;
    public $showActivateModal = false;
    public $showDeactivateModal = false;
    public $showDetailsModal = false;
    public $courElement;
    public bool $showNotification = false;
    public string $notificationMessage = '';
    public string $notificationType = '';
    public array $formErrors = [];

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        try {
            $this->cours = Cour::with(['section', 'cycle', 'responsable', 'ue'])
                ->where('status', '!=', 'failed')
                ->get();
            $this->cycles = collect();
            $this->sections = Section::where('status', 'Success')->get();
            $this->ues = collect();
            $this->enseignants = User::where('role', 'enseignant')->where('status', 'Success')->get();

            logger('Données chargées', [
                'cours_count' => $this->cours->count(),
                'cycles_count' => $this->cycles->count(),
                'sections_count' => $this->sections->count(),
                'ues_count' => $this->ues->count(),
                'enseignants_count' => $this->enseignants->count(),
            ]);
        } catch (\Exception $e) {
            logger('Erreur loadData: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors du chargement des données';
            $this->cours = collect();
            $this->cycles = collect();
            $this->sections = collect();
            $this->ues = collect();
            $this->enseignants = collect();
        }
    }

    public function updatedSectionId()
    {
        $this->cycle_id = null;
        $this->ue_id = null;
        $this->cycles = Cycle::where('status', 'Success')->get();
        $this->ues = $this->section_id ? Ue::where('status', 'Success')->where('section_id', $this->section_id)->get() : collect();
        logger('Section ID mis à jour: ' . $this->section_id . ', cycles count: ' . $this->cycles->count() . ', ues count: ' . $this->ues->count());
    }

    public function functionShowCreateModal()
    {
        $this->resetForm();
        $this->showCreateModal = true;
        $this->formErrors = [];
        logger('Modal création ouvert');
    }

    public function functionShowEditModal($id)
    {
        try {
            $this->courElement = Cour::with(['section', 'cycle', 'responsable', 'ue'])->findOrFail($id);
            $this->name = $this->courElement->name;
            $this->section_id = $this->courElement->section_id;
            $this->cycle_id = $this->courElement->cycle_id;
            $this->ue_id = $this->courElement->ue_id;
            $this->responsable_id = $this->courElement->responsable_id;
            $this->start = $this->courElement->start;
            $this->end = $this->courElement->end;
            $this->credit = $this->courElement->credit;
            $this->hour_number = $this->courElement->hour_number;
            $this->status = $this->courElement->status;
            $this->cycles = Cycle::where('status', 'Success')->get();
            $this->ues = $this->section_id ? Ue::where('status', 'Success')->where('section_id', $this->section_id)->get() : collect();
            $this->showEditModal = true;
            $this->formErrors = [];
            logger('Modal édition ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur functionShowEditModal: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de l\'ouverture du modal d\'édition';
        }
    }

    public function functionShowDetailsModal($id)
    {
        try {
            $this->courElement = Cour::with(['section', 'cycle', 'responsable', 'ue'])->findOrFail($id);
            $this->showDetailsModal = true;
            logger('Modal détails ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur functionShowDetailsModal: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de l\'ouverture du modal de détails';
        }
    }

    public function functionShowDeleteModal($id)
    {
        try {
            $this->courElement = Cour::findOrFail($id);
            $this->showDeleteModal = true;
            logger('Modal suppression ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur functionShowDeleteModal: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de l\'ouverture du modal';
        }
    }

    public function functionShowActivateModal($id)
    {
        try {
            $this->courElement = Cour::findOrFail($id);
            $this->showActivateModal = true;
            logger('Modal activation ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur functionShowActivateModal: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de l\'ouverture du modal';
        }
    }

    public function functionShowDeactivateModal($id)
    {
        try {
            $this->courElement = Cour::findOrFail($id);
            $this->showDeactivateModal = true;
            logger('Modal désactivation ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur functionShowDeactivateModal: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de l\'ouverture du modal';
        }
    }

    public function save()
    {
        try {
            $rules = [
                'name' => 'required|string|max:255',
                'section_id' => 'required|exists:sections,id',
                'cycle_id' => 'nullable|exists:cycles,id',
                'ue_id' => count($this->ues) > 0 ? 'required|exists:ues,id' : 'nullable',
                'responsable_id' => 'required|exists:users,id',
                'start' => 'required|date|after_or_equal:2025-08-23',
                'end' => 'required|date|after:start',
                'credit' => 'required|integer|min:1',
                'hour_number' => 'required|integer|min:1',
                'status' => 'required|in:pending,Success,completed',
            ];

            $validated = $this->validate($rules);

            $code = 'COURS-' . Str::random(5);

            Cour::create([
                'name' => $validated['name'],
                'code' => $code,
                'section_id' => $validated['section_id'],
                'cycle_id' => $validated['cycle_id'],
                'ue_id' => $validated['ue_id'],
                'responsable_id' => $validated['responsable_id'],
                'start' => $validated['start'],
                'end' => $validated['end'],
                'credit' => $validated['credit'],
                'hour_number' => $validated['hour_number'],
                'status' => $validated['status'],
            ]);

            $this->resetForm();
            $this->showCreateModal = false;
            $this->loadData();
            $this->showSuccessNotification('Cours ajouté avec succès !');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->formErrors = $e->errors();
            logger('Erreur de validation: ' . json_encode($e->errors()));
        } catch (\Exception $e) {
            logger('Erreur save: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de la sauvegarde';
        }
    }

    public function update()
    {
        try {
            $rules = [
                'name' => 'required|string|max:255',
                'section_id' => 'required|exists:sections,id',
                'cycle_id' => 'nullable|exists:cycles,id',
                'ue_id' => count($this->ues) > 0 ? 'required|exists:ues,id' : 'nullable',
                'responsable_id' => 'required|exists:users,id',
                'start' => 'required|date|after_or_equal:2025-08-23',
                'end' => 'required|date|after:start',
                'credit' => 'required|integer|min:1',
                'hour_number' => 'required|integer|min:1',
                'status' => 'required|in:pending,Success,completed',
            ];

            $validated = $this->validate($rules);

            $code = 'COURS-' . Str::random(5);

            $this->courElement->update([
                'name' => $validated['name'],
                'code' => $code,
                'section_id' => $validated['section_id'],
                'cycle_id' => $validated['cycle_id'],
                'ue_id' => $validated['ue_id'],
                'responsable_id' => $validated['responsable_id'],
                'start' => $validated['start'],
                'end' => $validated['end'],
                'credit' => $validated['credit'],
                'hour_number' => $validated['hour_number'],
                'status' => $validated['status'],
            ]);

            $this->resetForm();
            $this->showEditModal = false;
            $this->courElement = null;
            $this->loadData();
            $this->showSuccessNotification('Cours mis à jour avec succès !');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->formErrors = $e->errors();
            logger('Erreur de validation: ' . json_encode($e->errors()));
        } catch (\Exception $e) {
            logger('Erreur update: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de la mise à jour';
        }
    }

    public function activateCour()
    {
        try {
            $this->courElement->update(['status' => 'Success']);
            $this->showActivateModal = false;
            $this->courElement = null;
            $this->loadData();
            $this->showSuccessNotification('Cours activé avec succès !');
        } catch (\Exception $e) {
            logger('Erreur activateCour: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de l\'activation';
        }
    }

    public function deactivateCour()
    {
        try {
            $this->courElement->update(['status' => 'pending']);
            $this->showDeactivateModal = false;
            $this->courElement = null;
            $this->loadData();
            $this->showSuccessNotification('Cours désactivé avec succès !');
        } catch (\Exception $e) {
            logger('Erreur deactivateCour: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de la désactivation';
        }
    }

    public function deleteCour()
    {
        try {
            $this->courElement->update(['status' => 'failed']);
            $this->showDeleteModal = false;
            $this->courElement = null;
            $this->loadData();
            $this->showSuccessNotification('Cours supprimé avec succès !');
        } catch (\Exception $e) {
            logger('Erreur deleteCour: ' . $e->getMessage());
            $this->formErrors['general'] = 'Erreur lors de la suppression';
        }
    }

    public function closeModal()
    {
        $this->showCreateModal = false;
        $this->showEditModal = false;
        $this->showDeleteModal = false;
        $this->showActivateModal = false;
        $this->showDeactivateModal = false;
        $this->showDetailsModal = false;
        $this->courElement = null;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->name = '';
        $this->section_id = null;
        $this->cycle_id = null;
        $this->ue_id = null;
        $this->responsable_id = '';
        $this->start = '';
        $this->end = '';
        $this->credit = '';
        $this->hour_number = '';
        $this->status = 'pending';
        $this->formErrors = [];
        $this->cycles = collect();
        $this->ues = collect();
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
                    Gestion des Cours et Calendrier
                </h1>
                <p class="mt-3 text-lg text-gray-600">Configurez les cours, le calendrier et affectez un personnel aux cours.</p>
                <button wire:click="functionShowCreateModal" class="mt-6 bg-indigo-600 text-white py-3 px-8 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                    Ajouter un cours
                </button>
            </header>

            <!-- Erreurs générales -->
            @if (!empty($formErrors['general']))
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg border-l-4 border-red-500">
                    {{ $formErrors['general'] }}
                </div>
            @endif

            <!-- Modal Créer Cours -->
            @if ($showCreateModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl">
                        <h2 class="text-2xl font-semibold text-gray-800 mb-6">Ajouter un Cours</h2>
                        @if (!empty($formErrors))
                            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl border-l-4 border-red-500">
                                <strong>Erreurs :</strong>
                                <ul class="list-disc ml-5 mt-2">
                                    @foreach ($formErrors as $field => $errors)
                                        @foreach ((array) $errors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form wire:submit="save">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Section <b class="text-red-600">*</b></label>
                                    <select wire:model.live="section_id" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner une section</option>
                                        @if (count($sections) > 0)
                                            @foreach ($sections as $section)
                                                <option value="{{ $section->id }}">{{ $section->name }} ({{ $section->abbreviation }})</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune section disponible</option>
                                        @endif
                                    </select>
                                    @if (count($sections) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une section.</p>
                                    @endif
                                    @error('section_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Cycle</label>
                                    <select wire:model.live="cycle_id" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un cycle</option>
                                        @if (count($cycles) > 0)
                                            @foreach ($cycles as $cycle)
                                                <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun cycle disponible</option>
                                        @endif
                                    </select>
                                    @if (count($cycles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cycle.</p>
                                    @endif
                                    @error('cycle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Unité d'Enseignement <b class="text-red-600">*</b></label>
                                    <select wire:model="ue_id" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" @if (count($ues) == 0) disabled @endif>
                                        <option value="">Sélectionner une UE</option>
                                        @if (count($ues) > 0)
                                            @foreach ($ues as $ue)
                                                <option value="{{ $ue->id }}">{{ $ue->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune UE disponible</option>
                                        @endif
                                    </select>
                                    @if (count($ues) == 0 && $section_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une UE pour cette section.</p>
                                    @endif
                                    @error('ue_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Nom du Cours <b class="text-red-600">*</b></label>
                                    <input wire:model="name" type="text" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                    @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Responsable <b class="text-red-600">*</b></label>
                                    <select wire:model="responsable_id" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un enseignant</option>
                                        @foreach ($enseignants as $enseignant)
                                            <option value="{{ $enseignant->id }}">{{ $enseignant->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('responsable_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date de Début <b class="text-red-600">*</b></label>
                                    <input wire:model="start" type="date" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" min="2025-08-23">
                                    @error('start') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date de Fin <b class="text-red-600">*</b></label>
                                    <input wire:model="end" type="date" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" min="2025-08-23">
                                    @error('end') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Crédits <b class="text-red-600">*</b></label>
                                    <input wire:model="credit" type="number" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                    @error('credit') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Nombre d'heures <b class="text-red-600">*</b></label>
                                    <input wire:model="hour_number" type="number" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                    @error('hour_number') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Statut <b class="text-red-600">*</b></label>
                                    <select wire:model="status" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="pending">En attente</option>
                                        <option value="Success">Actif</option>
                                        <option value="completed">Terminé</option>
                                    </select>
                                    @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit" class="bg-green-600 text-white py-2 px-6 rounded-lg hover:bg-green-700 transition duration-300" @if (count($ues) == 0 && $section_id) disabled @endif>
                                    Valider
                                </button>
                                <button wire:click="closeModal" type="button" class="bg-gray-600 text-white py-2 px-6 rounded-lg hover:bg-gray-700 transition duration-300">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Modifier Cours -->
            @if ($showEditModal && $courElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl">
                        <h2 class="text-2xl font-semibold text-gray-800 mb-6">Modifier un Cours</h2>
                        @if (!empty($formErrors))
                            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl border-l-4 border-red-500">
                                <strong>Erreurs :</strong>
                                <ul class="list-disc ml-5 mt-2">
                                    @foreach ($formErrors as $field => $errors)
                                        @foreach ((array) $errors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form wire:submit="update">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Section <b class="text-red-600">*</b></label>
                                    <select wire:model.live="section_id" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner une section</option>
                                        @if (count($sections) > 0)
                                            @foreach ($sections as $section)
                                                <option value="{{ $section->id }}" {{ $section_id == $section->id ? 'selected' : '' }}>{{ $section->name }} ({{ $section->abbreviation }})</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune section disponible</option>
                                        @endif
                                    </select>
                                    @if (count($sections) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une section.</p>
                                    @endif
                                    @error('section_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Cycle</label>
                                    <select wire:model.live="cycle_id" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un cycle</option>
                                        @if (count($cycles) > 0)
                                            @foreach ($cycles as $cycle)
                                                <option value="{{ $cycle->id }}" {{ $cycle_id == $cycle->id ? 'selected' : '' }}>{{ $cycle->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun cycle disponible</option>
                                        @endif
                                    </select>
                                    @if (count($cycles) == 0)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un cycle.</p>
                                    @endif
                                    @error('cycle_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Unité d'Enseignement <b class="text-red-600">*</b></label>
                                    <select wire:model="ue_id" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" @if (count($ues) == 0) disabled @endif>
                                        <option value="">Sélectionner une UE</option>
                                        @if (count($ues) > 0)
                                            @foreach ($ues as $ue)
                                                <option value="{{ $ue->id }}" {{ $ue_id == $ue->id ? 'selected' : '' }}>{{ $ue->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune UE disponible</option>
                                        @endif
                                    </select>
                                    @if (count($ues) == 0 && $section_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une UE pour cette section.</p>
                                    @endif
                                    @error('ue_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Nom du Cours <b class="text-red-600">*</b></label>
                                    <input wire:model="name" type="text" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                    @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Responsable <b class="text-red-600">*</b></label>
                                    <select wire:model="responsable_id" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un enseignant</option>
                                        @foreach ($enseignants as $enseignant)
                                            <option value="{{ $enseignant->id }}" {{ $responsable_id == $enseignant->id ? 'selected' : '' }}>{{ $enseignant->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('responsable_id') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date de Début <b class="text-red-600">*</b></label>
                                    <input wire:model="start" type="date" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" min="2025-08-23">
                                    @error('start') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date de Fin <b class="text-red-600">*</b></label>
                                    <input wire:model="end" type="date" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" min="2025-08-23">
                                    @error('end') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Crédits <b class="text-red-600">*</b></label>
                                    <input wire:model="credit" type="number" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                    @error('credit') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Nombre d'heures <b class="text-red-600">*</b></label>
                                    <input wire:model="hour_number" type="number" class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                    @error('hour_number') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Statut <b class="text-red-600">*</b></label>
                                    <select wire:model="status" required class="mt-1 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                        <option value="pending">En attente</option>
                                        <option value="Success">Actif</option>
                                        <option value="completed">Terminé</option>
                                    </select>
                                    @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @endif
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit" class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-300" @if (count($ues) == 0 && $section_id) disabled @endif>
                                    Mettre à jour
                                </button>
                                <button wire:click="closeModal" type="button" class="bg-gray-600 text-white py-2 px-6 rounded-lg hover:bg-gray-700 transition duration-300">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Détails Cours -->
            @if ($showDetailsModal && $courElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-3xl max-h-[90vh] overflow-y-auto shadow-2xl">
                        <h2 class="text-2xl font-semibold text-gray-800 mb-6">Détails du Cours</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Nom du Cours</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Code</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->code ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Section</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->section->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Cycle</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->cycle->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Unité d'Enseignement</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->ue->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Responsable</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->responsable->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Période</label>
                                <p class="mt-1 text-gray-800">
                                    {{ \Carbon\Carbon::parse($courElement->start)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($courElement->end)->format('d/m/Y') }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Crédits</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->credit ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Nombre d'heures</label>
                                <p class="mt-1 text-gray-800">{{ $courElement->hour_number ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut</label>
                                <p class="mt-1 text-gray-800">
                                    @if ($courElement->status == 'pending')
                                        <span class="text-yellow-600">En attente</span>
                                    @elseif ($courElement->status == 'Success')
                                        <span class="text-green-600">Actif</span>
                                    @else
                                        <span class="text-gray-600">Terminé</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="mt-8 flex justify-end">
                            <button wire:click="closeModal" type="button" class="bg-gray-600 text-white py-2 px-6 rounded-lg hover:bg-gray-700 transition duration-300">
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Activer Cours -->
            @if ($showActivateModal && $courElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Activer un Cours</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous activer le cours "{{ $courElement->name ?? 'N/A' }}" ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="activateCour" class="bg-green-600 text-white py-2 px-4 rounded-xl hover:bg-green-700 transition duration-300">Oui</button>
                            <button wire:click="closeModal" class="bg-gray-600 text-white py-2 px-4 rounded-xl hover:bg-gray-700 transition duration-300">Annuler</button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Désactiver Cours -->
            @if ($showDeactivateModal && $courElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Désactiver un Cours</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous désactiver le cours "{{ $courElement->name ?? 'N/A' }}" ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deactivateCour" class="bg-yellow-600 text-white py-2 px-4 rounded-xl hover:bg-yellow-700 transition duration-300">Oui</button>
                            <button wire:click="closeModal" class="bg-gray-600 text-white py-2 px-4 rounded-xl hover:bg-gray-700 transition duration-300">Annuler</button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Modal Supprimer Cours -->
            @if ($showDeleteModal && $courElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Supprimer un Cours</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous supprimer le cours "{{ $courElement->name ?? 'N/A' }}" ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deleteCour" class="bg-red-600 text-white py-2 px-4 rounded-xl hover:bg-red-700 transition duration-300">Oui</button>
                            <button wire:click="closeModal" class="bg-gray-600 text-white py-2 px-4 rounded-xl hover:bg-gray-700 transition duration-300">Annuler</button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Liste des Cours -->
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Liste des Cours</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-2">
                        <thead>
                            <tr class="bg-gray-100 rounded-lg">
                                <th class="p-4 text-sm font-medium text-gray-600">Cours</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Code</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Section</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Cycle</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Responsable</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Période</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cours as $cour)
                                <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                    <td class="p-4">{{ $cour->name }}</td>
                                    <td class="p-4">{{ $cour->code ?? '-' }}</td>
                                    <td class="p-4">{{ $cour->section->name ?? '-' }}</td>
                                    <td class="p-4">{{ $cour->cycle->name ?? '-' }}</td>
                                    <td class="p-4">{{ $cour->responsable->name ?? '-' }}</td>
                                    <td class="p-4">{{ \Carbon\Carbon::parse($cour->start)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($cour->end)->format('d/m/Y') }}</td>
                                    <td class="p-4">
                                        @if ($cour->status == 'pending')
                                            <span class="inline-block px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">En attente</span>
                                        @elseif ($cour->status == 'Success')
                                            <span class="inline-block px-3 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">Actif</span>
                                        @else
                                            <span class="inline-block px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">Terminé</span>
                                        @endif
                                    </td>
                                    <td class="p-4 flex space-x-2">
                                        <button wire:click="functionShowDetailsModal({{ $cour->id }})" class="inline-flex items-center px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Détails
                                        </button>
                                        @if ($cour->status == 'pending')
                                            <button wire:click="functionShowActivateModal({{ $cour->id }})" class="inline-flex items-center px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Activer
                                            </button>
                                        @elseif ($cour->status == 'Success')
                                            <button wire:click="functionShowDeactivateModal({{ $cour->id }})" class="inline-flex items-center px-3 py-1 bg-yellow-600 text-white text-sm rounded hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                Désactiver
                                            </button>
                                        @endif
                                        @if ($cour->status !== 'failed')
                                            <button wire:click="functionShowEditModal({{ $cour->id }})" class="inline-flex items-center px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Modifier
                                            </button>
                                            <button wire:click="functionShowDeleteModal({{ $cour->id }})" class="inline-flex items-center px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                                Supprimer
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (count($cours) == 0)
                    <p class="text-center text-gray-500 mt-6">Aucun cours trouvé.</p>
                @endif
            </div>

            <!-- Notification -->
            @if ($showNotification)
                <div class="fixed top-6 right-6 z-50 max-w-sm w-full" x-data="{ show: true }" x-init="setTimeout(() => { show = false; $wire.set('showNotification', false); }, 3000)" x-show="show">
                    <div class="{{ $notificationType === 'success' ? 'bg-green-100 text-green-700 border-green-500' : 'bg-red-100 text-red-700 border-red-500' }} p-4 rounded-xl shadow-md border-l-4">
                        {{ $notificationMessage }}
                    </div>
                </div>
            @endif
        </div>
    @endvolt
</x-layouts.app>

