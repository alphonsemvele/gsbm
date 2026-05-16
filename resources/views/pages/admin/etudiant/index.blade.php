<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use App\Models\User;
use App\Models\Filiere;
use App\Models\Specialite;
use App\Models\Region;
use App\Models\Department;
use App\Models\Arrondissement;
use App\Models\Cycle;
use Illuminate\Support\Str;

name('admin.etudiants');
middleware(['auth', 'verified']);

new class extends Component {
    public $users;
    public $filieres;
    public $specialites;
    public $regions;
    public $departments;
    public $arrondissements;
    public $cycles;
    public $showAddModal = false;
    public $showEditModal = false;
    public $showActivateModal = false;
    public $showDeactivateModal = false;
    public $showDetailsModal = false;
    public $showDeleteModal = false;
    public $userElement;
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = '';
    public array $formErrors = [];

    public $name = '';
    public $lastname = '';
    public $matricule = '';
    public $email = '';
    public $contact = '';
    public $whatsapp = '';
    public $filiere_id = null;
    public $specialite_id = null;
    public $region_id = null;
    public $department_id = null;
    public $arrondissement_id = null;
    public $cycle_id = null;
    public string $formation_type = '';
    public $father_name = '';
    public $father_contact = '';
    public $mother_name = '';
    public $mother_contact = '';

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        try {
            $this->users = User::with(['filiere', 'specialite', 'region', 'department', 'arrondissement', 'cycle'])
                ->where('role', 'student')
                ->where('status', '!=', 'failed')
                ->get();
            $this->filieres = collect();
            $this->specialites = collect();
            $this->regions = Region::all();
            $this->departments = collect();
            $this->arrondissements = collect();
            $this->cycles = Cycle::where('status', 'Success')->get();

            logger('Données chargées', [
                'users_count' => $this->users->count(),
                'filieres_count' => $this->filieres->count(),
                'specialites_count' => $this->specialites->count(),
                'regions_count' => $this->regions->count(),
                'departments_count' => $this->departments->count(),
                'arrondissements_count' => $this->arrondissements->count(),
                'cycles_count' => $this->cycles->count(),
            ]);
        } catch (\Exception $e) {
            logger('Erreur loadData: ' . $e->getMessage());
            $this->users = collect();
            $this->filieres = collect();
            $this->specialites = collect();
            $this->regions = collect();
            $this->departments = collect();
            $this->arrondissements = collect();
            $this->cycles = collect();
        }
    }

    public function updatedFormationType()
    {
        $this->cycle_id = null;
        $this->filiere_id = null;
        $this->specialite_id = null;
        $this->filieres = collect();
        $this->specialites = collect();
        if ($this->formation_type) {
            $this->filieres = Filiere::where('status', 'Success')
                ->where('institution', $this->formation_type)
                ->get();
            logger('Formation type mis à jour: ' . $this->formation_type . ', filieres count: ' . $this->filieres->count());
        }
    }

    public function updatedCycleId()
    {
        $this->filiere_id = null;
        $this->specialite_id = null;
        $this->filieres = collect();
        $this->specialites = collect();
        if ($this->formation_type === 'ISM' && $this->cycle_id) {
            $this->filieres = Filiere::where('status', 'Success')
                ->where('institution', 'ISM')
                ->where('cycle_id', $this->cycle_id)
                ->get();
            logger('Cycle ID mis à jour: ' . $this->cycle_id . ', filieres count: ' . $this->filieres->count());
        }
    }

    public function updatedFiliereId()
    {
        $this->specialite_id = null;
        $this->specialites = collect();
        if ($this->filiere_id) {
            $this->specialites = Specialite::where('status', 'Success')
                ->where('filiere_id', $this->filiere_id)
                ->get();
            logger('Filiere_id mis à jour: ' . $this->filiere_id . ', specialites count: ' . $this->specialites->count());
        }
    }

    public function updatedRegionId()
    {
        $this->department_id = null;
        $this->arrondissement_id = null;
        $this->departments = collect();
        $this->arrondissements = collect();
        if ($this->region_id) {
            $this->departments = Department::where('region_id', $this->region_id)->get();
            logger('Region ID mis à jour: ' . $this->region_id . ', departments count: ' . $this->departments->count());
        }
    }

    public function updatedDepartmentId()
    {
        $this->arrondissement_id = null;
        $this->arrondissements = collect();
        if ($this->department_id) {
            $this->arrondissements = Arrondissement::where('department_id', $this->department_id)->get();
            logger('Department ID mis à jour: ' . $this->department_id . ', arrondissements count: ' . $this->arrondissements->count());
        }
    }

    public function functionShowAddModal()
    {
        $this->reset([
            'name', 'lastname', 'matricule', 'email', 'contact', 'whatsapp',
            'filiere_id', 'specialite_id', 'region_id', 'department_id',
            'arrondissement_id', 'cycle_id', 'formation_type',
            'father_name', 'father_contact', 'mother_name', 'mother_contact'
        ]);
        $this->filieres = collect();
        $this->specialites = collect();
        $this->departments = collect();
        $this->arrondissements = collect();
        $this->formErrors = [];
        $this->showAddModal = true;
    }

    public function functionShowEditModal($id)
    {
        try {
            $this->userElement = User::with(['filiere', 'specialite', 'region', 'department', 'arrondissement', 'cycle'])->findOrFail($id);
            $this->name = $this->userElement->name;
            $this->lastname = $this->userElement->lastname;
            $this->matricule = $this->userElement->matricule;
            $this->email = $this->userElement->email;
            $this->contact = $this->userElement->contact;
            $this->whatsapp = $this->userElement->whatsapp;
            $this->filiere_id = $this->userElement->filiere_id;
            $this->specialite_id = $this->userElement->specialite_id;
            $this->region_id = $this->userElement->region_id;
            $this->department_id = $this->userElement->department_id;
            $this->arrondissement_id = $this->userElement->arrondissement_id;
            $this->cycle_id = $this->userElement->cycle_id;
            $this->formation_type = $this->userElement->formation_type ?? '';
            $this->father_name = $this->userElement->father_name ?? '';
            $this->father_contact = $this->userElement->father_contact ?? '';
            $this->mother_name = $this->userElement->mother_name ?? '';
            $this->mother_contact = $this->userElement->mother_contact ?? '';
            $this->filieres = Filiere::where('status', 'Success')
                ->where('institution', $this->formation_type)
                ->when($this->cycle_id, fn($query) => $query->where('cycle_id', $this->cycle_id))
                ->get();
            $this->specialites = Specialite::where('status', 'Success')
                ->where('filiere_id', $this->filiere_id)
                ->get();
            $this->departments = Department::where('region_id', $this->region_id)->get();
            $this->arrondissements = Arrondissement::where('department_id', $this->department_id)->get();
            $this->showEditModal = true;
            $this->formErrors = [];
            logger('Modal édition ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openEditModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal d\'édition');
        }
    }

    public function save()
    {
        try {
            $rules = [
                'name' => 'required|string|max:255',
                'lastname' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'contact' => 'required|string|max:20',
                'whatsapp' => 'nullable|string|max:20',
                'formation_type' => 'required|in:ISM,IFPM',
                'cycle_id' => $this->formation_type === 'ISM' ? 'required|exists:cycles,id' : 'nullable',
                'filiere_id' => count($this->filieres) > 0 ? 'required|exists:filieres,id' : 'nullable',
                'specialite_id' => count($this->specialites) > 0 ? 'required|exists:specialites,id' : 'nullable',
                'region_id' => 'nullable|exists:regions,id',
                'department_id' => 'nullable|exists:departments,id',
                'arrondissement_id' => 'nullable|exists:arrondissements,id',
                'father_name' => 'nullable|string|max:255',
                'father_contact' => 'nullable|string|max:20',
                'mother_name' => 'nullable|string|max:255',
                'mother_contact' => 'nullable|string|max:20',
            ];

            $validated = $this->validate($rules);

            $matricule = $this->formation_type === 'ISM' ? 'ISM-' . Str::random(5) : 'IFPM-' . Str::random(5);

            User::create([
                'name' => $validated['name'],
                'lastname' => $validated['lastname'],
                'matricule' => $matricule,
                'email' => $validated['email'],
                'contact' => $validated['contact'],
                'whatsapp' => $validated['whatsapp'],
                'filiere_id' => $validated['filiere_id'],
                'specialite_id' => $validated['specialite_id'],
                'region_id' => $validated['region_id'],
                'department_id' => $validated['department_id'],
                'arrondissement_id' => $validated['arrondissement_id'],
                'cycle_id' => $this->formation_type === 'ISM' ? $validated['cycle_id'] : null,
                'formation_type' => $validated['formation_type'],
                'father_name' => $validated['father_name'],
                'father_contact' => $validated['father_contact'],
                'mother_name' => $validated['mother_name'],
                'mother_contact' => $validated['mother_contact'],
                'role' => 'student',
                'status' => 'pending',
                'password' => bcrypt('password'),
            ]);

            $this->reset([
                'name', 'lastname', 'matricule', 'email', 'contact', 'whatsapp',
                'filiere_id', 'specialite_id', 'region_id', 'department_id',
                'arrondissement_id', 'cycle_id', 'formation_type',
                'father_name', 'father_contact', 'mother_name', 'mother_contact'
            ]);
            $this->filieres = collect();
            $this->specialites = collect();
            $this->departments = collect();
            $this->arrondissements = collect();
            $this->showAddModal = false;
            $this->loadData();
            $this->showNotification = true;
            $this->notificationMessage = 'Étudiant ajouté avec succès !';
            $this->notificationType = 'success';
            $this->dispatch('auto-hide-notification');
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
                'lastname' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $this->userElement->id,
                'contact' => 'required|string|max:20',
                'whatsapp' => 'nullable|string|max:20',
                'formation_type' => 'required|in:ISM,IFPM',
                'cycle_id' => $this->formation_type === 'ISM' ? 'required|exists:cycles,id' : 'nullable',
                'filiere_id' => count($this->filieres) > 0 ? 'required|exists:filieres,id' : 'nullable',
                'specialite_id' => count($this->specialites) > 0 ? 'required|exists:specialites,id' : 'nullable',
                'region_id' => 'nullable|exists:regions,id',
                'department_id' => 'nullable|exists:departments,id',
                'arrondissement_id' => 'nullable|exists:arrondissements,id',
                'father_name' => 'nullable|string|max:255',
                'father_contact' => 'nullable|string|max:20',
                'mother_name' => 'nullable|string|max:255',
                'mother_contact' => 'nullable|string|max:20',
            ];

            $validated = $this->validate($rules);

            $matricule = $this->formation_type === 'ISM' ? 'ISM-' . Str::random(5) : 'IFPM-' . Str::random(5);

            $this->userElement->update([
                'name' => $validated['name'],
                'lastname' => $validated['lastname'],
                'matricule' => $matricule,
                'email' => $validated['email'],
                'contact' => $validated['contact'],
                'whatsapp' => $validated['whatsapp'],
                'filiere_id' => $validated['filiere_id'],
                'specialite_id' => $validated['specialite_id'],
                'region_id' => $validated['region_id'],
                'department_id' => $validated['department_id'],
                'arrondissement_id' => $validated['arrondissement_id'],
                'cycle_id' => $this->formation_type === 'ISM' ? $validated['cycle_id'] : null,
                'formation_type' => $validated['formation_type'],
                'father_name' => $validated['father_name'],
                'father_contact' => $validated['father_contact'],
                'mother_name' => $validated['mother_name'],
                'mother_contact' => $validated['mother_contact'],
            ]);

            $this->reset([
                'name', 'lastname', 'matricule', 'email', 'contact', 'whatsapp',
                'filiere_id', 'specialite_id', 'region_id', 'department_id',
                'arrondissement_id', 'cycle_id', 'formation_type',
                'father_name', 'father_contact', 'mother_name', 'mother_contact'
            ]);
            $this->filieres = collect();
            $this->specialites = collect();
            $this->departments = collect();
            $this->arrondissements = collect();
            $this->showEditModal = false;
            $this->userElement = null;
            $this->loadData();
            $this->showNotification = true;
            $this->notificationMessage = 'Étudiant mis à jour avec succès !';
            $this->notificationType = 'success';
            $this->dispatch('auto-hide-notification');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->formErrors = $e->errors();
            logger('Validation error: ' . json_encode($e->errors()));
        } catch (\Exception $e) {
            logger('Erreur update: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la mise à jour');
        }
    }

    public function functionShowActivateModal($id)
    {
        try {
            $this->userElement = User::findOrFail($id);
            $this->showActivateModal = true;
            logger('Modal activation ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openActivateModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function functionShowDeactivateModal($id)
    {
        try {
            $this->userElement = User::findOrFail($id);
            $this->showDeactivateModal = true;
            logger('Modal désactivation ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openDeactivateModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function functionShowDetailsModal($id)
    {
        try {
            $this->userElement = User::with(['filiere', 'specialite', 'region', 'department', 'arrondissement', 'cycle'])
                ->where('role', 'student')
                ->where('status', '!=', 'failed')
                ->findOrFail($id);
            $this->showDetailsModal = true;
            logger('Modal détails ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openDetailsModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function functionShowDeleteModal($id)
    {
        try {
            $this->userElement = User::findOrFail($id);
            $this->showDeleteModal = true;
            logger('Modal suppression ouvert pour ID: ' . $id);
        } catch (\Exception $e) {
            logger('Erreur openDeleteModal: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'ouverture du modal');
        }
    }

    public function activateUser($id)
    {
        try {
            User::findOrFail($id)->update(['status' => 'Success']);
            $this->showActivateModal = false;
            $this->loadData();
            $this->showNotification = true;
            $this->notificationMessage = 'Étudiant activé avec succès !';
            $this->notificationType = 'success';
            $this->dispatch('auto-hide-notification');
        } catch (\Exception $e) {
            logger('Erreur activate: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de l\'activation');
        }
    }

    public function deactivateUser($id)
    {
        try {
            User::findOrFail($id)->update(['status' => 'pending']);
            $this->showDeactivateModal = false;
            $this->loadData();
            $this->showNotification = true;
            $this->notificationMessage = 'Étudiant désactivé avec succès !';
            $this->notificationType = 'success';
            $this->dispatch('auto-hide-notification');
        } catch (\Exception $e) {
            logger('Erreur deactivate: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la désactivation');
        }
    }

    public function deleteUser($id)
    {
        try {
            User::findOrFail($id)->update(['status' => 'failed']);
            $this->showDeleteModal = false;
            $this->loadData();
            $this->showNotification = true;
            $this->notificationMessage = 'Étudiant marqué comme échoué avec succès !';
            $this->notificationType = 'success';
            $this->dispatch('auto-hide-notification');
        } catch (\Exception $e) {
            logger('Erreur delete: ' . $e->getMessage());
            $this->addError('general', 'Erreur lors de la suppression');
        }
    }

    public function closeModal()
    {
        $this->showAddModal = false;
        $this->showEditModal = false;
        $this->showActivateModal = false;
        $this->showDeactivateModal = false;
        $this->showDetailsModal = false;
        $this->showDeleteModal = false;
        $this->userElement = null;
        $this->reset([
            'name', 'lastname', 'matricule', 'email', 'contact', 'whatsapp',
            'filiere_id', 'specialite_id', 'region_id', 'department_id',
            'arrondissement_id', 'cycle_id', 'formation_type',
            'father_name', 'father_contact', 'mother_name', 'mother_contact'
        ]);
        $this->filieres = collect();
        $this->specialites = collect();
        $this->departments = collect();
        $this->arrondissements = collect();
        $this->formErrors = [];
    }

    public function hideNotification()
    {
        $this->showNotification = false;
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <!-- Header -->
            <header class="mb-12 text-center">
                <h1
                    class="text-4xl font-bold text-gray-900 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent tracking-tight">
                    Gestion des Étudiants</h1>
                <p class="mt-3 text-base text-gray-600">Gérez les étudiants, leurs filières et spécialités</p>
                <button wire:click="functionShowAddModal"
                    class="mt-6 bg-indigo-600 text-white py-3 px-8 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                    Ajouter un étudiant
                </button>
            </header>

            <!-- Erreurs générales -->
            @error('general')
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg border-l-4 border-red-500">
                    {{ $message }}
                </div>
            @enderror

            <!-- Notification -->
            @if ($showNotification)
                <div class="fixed top-6 right-6 z-50 max-w-sm w-full" x-data="{ show: true }"
                    x-init="setTimeout(() => { show = false; $wire.set('showNotification', false); }, 3000)"
                    x-show="show" x-transition>
                    <div
                        class="{{ $notificationType === 'success' ? 'bg-green-100 text-green-700 border-green-500' : 'bg-red-100 text-red-700 border-red-500' }} p-4 rounded-xl shadow-md border-l-4 animate-pulse">
                        {{ $notificationMessage }}
                    </div>
                </div>
            @endif

            <!-- Modal Ajouter Étudiant -->
            @if ($showAddModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div
                        class="bg-white rounded-2xl p-8 w-full max-w-4xl max-h-[90vh] overflow-y-auto shadow-2xl transform transition-all duration-300 ease-in-out scale-100 hover:scale-[1.02]">
                        {{-- <h2 class="text-3xl font-bold text-gray-800 mb-6 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent">
                            Ajouter un Étudiant</h2> --}}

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
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom</label>
                                    <input type="text" wire:model="name" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Prénom</label>
                                    <input type="text" wire:model="lastname" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email</label>
                                    <input type="email" wire:model="email" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Téléphone</label>
                                    <input type="text" wire:model="contact" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">WhatsApp (optionnel)</label>
                                    <input type="text" wire:model="whatsapp"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Type de Formation</label>
                                    <select wire:model.live="formation_type" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un type</option>
                                        <option value="ISM">ISM</option>
                                        <option value="IFPM">IFPM</option>
                                    </select>
                                </div>
                                @if($formation_type === 'ISM' && count($cycles) > 0)
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Cycle</label>
                                        <select wire:model.live="cycle_id" required
                                            class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                            <option value="">Sélectionner un cycle</option>
                                            @foreach ($cycles as $cycle)
                                                <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div></div>
                                @endif
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Filière</label>
                                    <select wire:model.live="filiere_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($filieres) == 0) disabled @endif>
                                        <option value="">Sélectionner une filière</option>
                                        @if(count($filieres) > 0)
                                            @foreach ($filieres as $filiere)
                                                <option value="{{ $filiere->id }}">{{ $filiere->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune filière disponible</option>
                                        @endif
                                    </select>
                                    @if(count($filieres) == 0 && $formation_type)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une filière pour ce type de formation{{ $formation_type === 'ISM' && $cycle_id ? ' et ce cycle' : '' }}.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Spécialité</label>
                                    <select wire:model="specialite_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($specialites) == 0) disabled @endif>
                                        <option value="">Sélectionner une spécialité</option>
                                        @if(count($specialites) > 0)
                                            @foreach ($specialites as $specialite)
                                                <option value="{{ $specialite->id }}">{{ $specialite->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune spécialité disponible</option>
                                        @endif
                                    </select>
                                    @if(count($specialites) == 0 && $filiere_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une spécialité pour cette filière.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Région</label>
                                    <select wire:model.live="region_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner une région</option>
                                        @foreach ($regions as $region)
                                            <option value="{{ $region->id }}">{{ $region->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Département</label>
                                    <select wire:model.live="department_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($departments) == 0) disabled @endif>
                                        <option value="">Sélectionner un département</option>
                                        @if(count($departments) > 0)
                                            @foreach ($departments as $department)
                                                <option value="{{ $department->id }}">{{ $department->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun département disponible</option>
                                        @endif
                                    </select>
                                    @if(count($departments) == 0 && $region_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un département pour cette région.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Arrondissement</label>
                                    <select wire:model="arrondissement_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($arrondissements) == 0) disabled @endif>
                                        <option value="">Sélectionner un arrondissement</option>
                                        @if(count($arrondissements) > 0)
                                            @foreach ($arrondissements as $arrondissement)
                                                <option value="{{ $arrondissement->id }}">{{ $arrondissement->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun arrondissement disponible</option>
                                        @endif
                                    </select>
                                    @if(count($arrondissements) == 0 && $department_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un arrondissement pour ce département.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom du père (optionnel)</label>
                                    <input type="text" wire:model="father_name"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Contact du père (optionnel)</label>
                                    <input type="text" wire:model="father_contact"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom de la mère (optionnel)</label>
                                    <input type="text" wire:model="mother_name"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Contact de la mère (optionnel)</label>
                                    <input type="text" wire:model="mother_contact"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit"
                                    class="bg-indigo-600 text-white py-3 px-6 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1"
                                    @if(count($filieres) == 0 || (count($specialites) == 0 && $filiere_id)) disabled @endif>
                                    Enregistrer
                                </button>
                                <button type="button" wire:click="closeModal"
                                    class="bg-gray-500 text-white py-3 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Modifier Étudiant -->
            @if ($showEditModal && $userElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div
                        class="bg-white rounded-2xl p-8 w-full max-w-4xl max-h-[90vh] overflow-y-auto shadow-2xl transform transition-all duration-300 ease-in-out scale-100 hover:scale-[1.02]">
                        <h2
                            class="text-3xl font-bold text-gray-800 mb-6 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent">
                            Modifier un Étudiant</h2>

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
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom</label>
                                    <input type="text" wire:model="name" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Prénom</label>
                                    <input type="text" wire:model="lastname" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email</label>
                                    <input type="email" wire:model="email" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Téléphone</label>
                                    <input type="text" wire:model="contact" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">WhatsApp (optionnel)</label>
                                    <input type="text" wire:model="whatsapp"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Type de Formation</label>
                                    <select wire:model.live="formation_type" required
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un type</option>
                                        <option value="ISM" {{ $formation_type === 'ISM' ? 'selected' : '' }}>ISM</option>
                                        <option value="IFPM" {{ $formation_type === 'IFPM' ? 'selected' : '' }}>IFPM</option>
                                    </select>
                                </div>
                                @if($formation_type === 'ISM' && count($cycles) > 0)
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Cycle</label>
                                        <select wire:model.live="cycle_id" required
                                            class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                            <option value="">Sélectionner un cycle</option>
                                            @foreach ($cycles as $cycle)
                                                <option value="{{ $cycle->id }}" {{ $cycle_id == $cycle->id ? 'selected' : '' }}>{{ $cycle->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div></div>
                                @endif
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Filière</label>
                                    <select wire:model.live="filiere_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($filieres) == 0) disabled @endif>
                                        <option value="">Sélectionner une filière</option>
                                        @if(count($filieres) > 0)
                                            @foreach ($filieres as $filiere)
                                                <option value="{{ $filiere->id }}" {{ $filiere_id == $filiere->id ? 'selected' : '' }}>{{ $filiere->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune filière disponible</option>
                                        @endif
                                    </select>
                                    @if(count($filieres) == 0 && $formation_type)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une filière pour ce type de formation{{ $formation_type === 'ISM' && $cycle_id ? ' et ce cycle' : '' }}.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Spécialité</label>
                                    <select wire:model="specialite_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($specialites) == 0) disabled @endif>
                                        <option value="">Sélectionner une spécialité</option>
                                        @if(count($specialites) > 0)
                                            @foreach ($specialites as $specialite)
                                                <option value="{{ $specialite->id }}" {{ $specialite_id == $specialite->id ? 'selected' : '' }}>{{ $specialite->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucune spécialité disponible</option>
                                        @endif
                                    </select>
                                    @if(count($specialites) == 0 && $filiere_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer une spécialité pour cette filière.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Région</label>
                                    <select wire:model.live="region_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner une région</option>
                                        @foreach ($regions as $region)
                                            <option value="{{ $region->id }}" {{ $region_id == $region->id ? 'selected' : '' }}>{{ $region->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Département</label>
                                    <select wire:model.live="department_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($departments) == 0) disabled @endif>
                                        <option value="">Sélectionner un département</option>
                                        @if(count($departments) > 0)
                                            @foreach ($departments as $department)
                                                <option value="{{ $department->id }}" {{ $department_id == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun département disponible</option>
                                        @endif
                                    </select>
                                    @if(count($departments) == 0 && $region_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un département pour cette région.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Arrondissement</label>
                                    <select wire:model="arrondissement_id"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500"
                                        @if(count($arrondissements) == 0) disabled @endif>
                                        <option value="">Sélectionner un arrondissement</option>
                                        @if(count($arrondissements) > 0)
                                            @foreach ($arrondissements as $arrondissement)
                                                <option value="{{ $arrondissement->id }}" {{ $arrondissement_id == $arrondissement->id ? 'selected' : '' }}>{{ $arrondissement->name }}</option>
                                            @endforeach
                                        @else
                                            <option value="" disabled>Aucun arrondissement disponible</option>
                                        @endif
                                    </select>
                                    @if(count($arrondissements) == 0 && $department_id)
                                        <p class="mt-1 text-sm text-red-600">Veuillez créer un arrondissement pour ce département.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom du père (optionnel)</label>
                                    <input type="text" wire:model="father_name"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Contact du père (optionnel)</label>
                                    <input type="text" wire:model="father_contact"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom de la mère (optionnel)</label>
                                    <input type="text" wire:model="mother_name"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Contact de la mère (optionnel)</label>
                                    <input type="text" wire:model="mother_contact"
                                        class="mt-2 w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50 transition-all duration-200">
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="submit"
                                    class="bg-indigo-600 text-white py-3 px-6 rounded-xl hover:bg-indigo-700 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1"
                                    @if(count($filieres) == 0 || (count($specialites) == 0 && $filiere_id)) disabled @endif>
                                    Mettre à jour
                                </button>
                                <button type="button" wire:click="closeModal"
                                    class="bg-gray-500 text-white py-3 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Liste des Étudiants -->
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Liste des Étudiants</h2>
                @if(count($users) > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-separate border-spacing-y-2">
                            <thead>
                                <tr class="bg-gray-100 rounded-lg">
                                    <th class="p-4 text-sm font-medium text-gray-600 rounded-tl-lg">Nom</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Matricule</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Filière</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Spécialité</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Type Formation</th>
                                    <th class="p-4 text-sm font-medium text-gray-600">Statut</th>
                                    <th class="p-4 text-sm font-medium text-gray-600 rounded-tr-lg">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                        <td class="p-4 rounded-l-lg">{{ $user->name }} {{ $user->lastname }}</td>
                                        <td class="p-4">{{ $user->matricule ?? 'Non défini' }}</td>
                                        <td class="p-4">{{ $user->filiere->name ?? 'Non défini' }}</td>
                                        <td class="p-4">{{ $user->specialite->name ?? 'Non défini' }}</td>
                                        <td class="p-4">{{ $user->formation_type ?? 'Non défini' }}</td>
                                        <td class="p-4">
                                            <span class="inline-block px-3 py-1 text-xs font-medium rounded-full
                                                {{ $user->status === 'Success' ? 'bg-green-100 text-green-800' : ($user->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                                {{ $user->status === 'Success' ? 'Actif' : ($user->status === 'pending' ? 'En attente' : 'Supprimé') }}
                                            </span>
                                        </td>
                                        <td class="p-4 rounded-r-lg flex space-x-2">
                                            <button wire:click="functionShowDetailsModal({{ $user->id }})"
                                                class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">
                                                Détails
                                            </button>
                                            @if ($user->status === 'pending')
                                                <button wire:click="functionShowActivateModal({{ $user->id }})"
                                                    class="px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700">
                                                    Activer
                                                </button>
                                            @else
                                                <button wire:click="functionShowDeactivateModal({{ $user->id }})"
                                                    class="px-3 py-1 bg-yellow-600 text-white text-sm rounded hover:bg-yellow-700">
                                                    Désactiver
                                                </button>
                                            @endif
                                            <button wire:click="functionShowEditModal({{ $user->id }})"
                                                class="px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700">
                                                Modifier
                                            </button>
                                            <button wire:click="functionShowDeleteModal({{ $user->id }})"
                                                class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                                                Supprimer
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-gray-500">Aucun étudiant trouvé.</p>
                @endif
            </div>

            <!-- Modal Activer -->
            @if ($showActivateModal && $userElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div
                        class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Activer l'étudiant</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous activer {{ $userElement->name ?? 'N/A' }}
                            {{ $userElement->lastname ?? '' }} ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="activateUser({{ $userElement->id }})"
                                class="bg-green-600 text-white py-2 px-4 rounded-xl hover:bg-green-700 transition duration-300 shadow-md">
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
            @if ($showDeactivateModal && $userElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div
                        class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Désactiver l'étudiant</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous désactiver {{ $userElement->name ?? 'N/A' }}
                            {{ $userElement->lastname ?? '' }} ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deactivateUser({{ $userElement->id }})"
                                class="bg-yellow-600 text-white py-2 px-4 rounded-xl hover:bg-yellow-700 transition duration-300 shadow-md">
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
            @if ($showDeleteModal && $userElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div
                        class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Supprimer l'étudiant</h3>
                        <p class="mb-4 text-gray-600">Voulez-vous marquer {{ $userElement->name ?? 'N/A' }}
                            {{ $userElement->lastname ?? '' }} comme échoué ?</p>
                        <div class="flex justify-end space-x-4">
                            <button wire:click="deleteUser({{ $userElement->id }})"
                                class="bg-red-600 text-white py-2 px-4 rounded-xl hover:bg-red-700 transition duration-300 shadow-md">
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

            <!-- Modal Détails -->
            @if ($showDetailsModal && $userElement)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div
                        class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Détails de l'étudiant</h3>
                        <div class="space-y-3">
                            <p><span class="font-medium text-gray-700">Nom :</span> {{ $userElement->name ?? 'N/A' }}
                                {{ $userElement->lastname ?? '' }}</p>
                            <p><span class="font-medium text-gray-700">Matricule :</span>
                                {{ $userElement->matricule ?? 'N/A' }}</p>
                            <p><span class="font-medium text-gray-700">Email :</span> {{ $userElement->email ?? 'N/A' }}
                            </p>
                            <p><span class="font-medium text-gray-700">Contact :</span>
                                {{ $userElement->contact ?? 'N/A' }}</p>
                            <p><span class="font-medium text-gray-700">WhatsApp :</span>
                                {{ $userElement->whatsapp ?? 'N/A' }}</p>
                            <p><span class="font-medium text-gray-700">Type de Formation :</span>
                                {{ $userElement->formation_type ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Filière :</span>
                                {{ $userElement->filiere->name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Spécialité :</span>
                                {{ $userElement->specialite->name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Cycle :</span>
                                {{ $userElement->cycle->name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Région :</span>
                                {{ $userElement->region->name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Département :</span>
                                {{ $userElement->department->name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Arrondissement :</span>
                                {{ $userElement->arrondissement->name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Nom du père :</span>
                                {{ $userElement->father_name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Contact du père :</span>
                                {{ $userElement->father_contact ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Nom de la mère :</span>
                                {{ $userElement->mother_name ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Contact de la mère :</span>
                                {{ $userElement->mother_contact ?? 'Non défini' }}</p>
                            <p><span class="font-medium text-gray-700">Statut :</span>
                                {{ $userElement->status === 'Success' ? 'Actif' : ($userElement->status === 'pending' ? 'En attente' : 'Supprimé') }}</p>
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button wire:click="closeModal"
                                class="bg-gray-500 text-white py-2 px-4 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endvolt
</x-layouts.app>
