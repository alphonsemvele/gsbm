<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;

name('compte.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $user;

    public function mount()
    {
        \Log::info('mount appelé pour compte.index');
        $this->user = auth()->user()->load([
            'section',
            'cycle',
            'region',
            'department',
            'arrondissement'
        ]);
        \Log::info('Utilisateur chargé', [
            'user_id' => $this->user->id,
            'name' => $this->user->name,
            'relations' => [
                'section' => $this->user->section ? $this->user->section->name : null,
                'cycle' => $this->user->cycle ? $this->user->cycle->name : null,
            ]
        ]);
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Mon Compte</h1>
                <p class="mt-2 text-lg text-gray-500">Consultez vos informations personnelles et votre parcours académique.</p>
            </header>
           <div class="flex justify-center">
            @if ($user->image)
                                    <img src="{{ asset('storage/' . $user->image) }}" alt="Photo de l'élève"
                                        class="w-40 h-40 object-cover rounded-full mb-4 shadow-lg">
                                @else
                                    <div class="w-40 h-40 bg-gray-200 rounded-full flex items-center justify-center mb-4 shadow-lg">
                                        <svg class="w-16 h-16 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    </div>
                                @endif
          </div>
            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Profil Personnel</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Nom</label>
                        <input type="text" value="{{ $user->lastname ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Prénom</label>
                        <input type="text" value="{{ $user->name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Email</label>
                        <input type="email" value="{{ $user->email ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Numéro de téléphone</label>
                        <input type="text" value="{{ $user->contact ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">WhatsApp</label>
                        <input type="text" value="{{ $user->whatsapp ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Rôle</label>
                        <input type="text" value="{{ $user->role ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Nom du pere</label>
                        <input type="text" value="{{ $user->father_name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">contact du père</label>
                        <input type="text" value="{{ $user->father_contact ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">nom de la mère</label>
                        <input type="text" value="{{ $user->mother_name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">contact de la mère</label>
                        <input type="text" value="{{ $user->mother_contact ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Région</label>
                        <input type="text" value="{{ $user->region->name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Département</label>
                        <input type="text" value="{{ $user->department->name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Arrondissement</label>
                        <input type="text" value="{{ $user->arrondissement->name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Dossier Académique</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Matricule</label>
                        <input type="text" value="{{ $user->matricule ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Section</label>
                        <input type="text" value="{{ $user->section->name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Cycle/Niveau</label>
                        <input type="text" value="{{ $user->cycle->name ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Statut</label>
                        <input type="text" value="{{ $user->status ?? 'Non défini' }}" class="mt-1 w-full p-3 border border-gray-300 rounded-lg bg-gray-50" disabled>
                    </div>
                </div>
            </div>
        </div>
    @endvolt
</x-layouts.app>
