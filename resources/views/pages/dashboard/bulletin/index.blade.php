<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Illuminate\Support\Collection;

name('bulletin.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $sequences;
    public $showDetailModal = false;
    public $selectedSequence;

    public function mount()
    {
        \Log::info('mount appelé pour bulletin.index à ' . now()->toDateTimeString());
        $this->loadData();
    }

    private function loadData()
    {
        \Log::info('Chargement des données statiques pour les séquences');
        $this->sequences = collect([
            (object) [
                'sequence_id' => 1,
                'title' => '1er Trimestre 2025',
                'date' => '2025-09-25',
                'status' => 'Success',
                'pdf_url' => asset('storage/bulletins/bulletin_1er_trimestre_2025.pdf'),
                'notes' => [
                    ['matiere' => 'Mathématiques', 'note' => 85],
                    ['matiere' => 'Français', 'note' => 90],
                    ['matiere' => 'Sciences Physiques', 'note' => 78],
                    ['matiere' => 'Anglais', 'note' => 92],
                    ['matiere' => 'Histoire-Géographie', 'note' => 80],
                ],
                'moyenne' => 85,
                'commentaires' => 'Excellent travail ce trimestre. Continuez à maintenir ce niveau de performance !',
            ],
            (object) [
                'sequence_id' => 2,
                'title' => '2ème Trimestre 2025',
                'date' => '2025-12-15',
                'status' => 'Success',
                'pdf_url' => asset('storage/bulletins/bulletin_2eme_trimestre_2025.pdf'),
                'notes' => [
                    ['matiere' => 'Mathématiques', 'note' => 88],
                    ['matiere' => 'Français', 'note' => 87],
                    ['matiere' => 'Sciences Physiques', 'note' => 82],
                    ['matiere' => 'Anglais', 'note' => 90],
                    ['matiere' => 'Histoire-Géographie', 'note' => 85],
                ],
                'moyenne' => 86.4,
                'commentaires' => 'Très bon progrès ce trimestre. Continuez à travailler sur les sciences physiques pour atteindre l’excellence.',
            ],
        ])->where('status', 'Success')->sortByDesc('sequence_id');

        \Log::info('Données statiques chargées', ['sequences_count' => $this->sequences->count()]);
    }

    public function openDetailModal($sequenceId)
    {
        try {
            \Log::info('openDetailModal appelé avec sequence ID: ' . $sequenceId);
            $this->selectedSequence = $this->sequences->firstWhere('sequence_id', $sequenceId);
            if (!$this->selectedSequence) {
                throw new \Exception('Séquence non trouvée.');
            }
            $this->showDetailModal = true;
            $this->dispatch('detail-modal-opened', id: $sequenceId);
        } catch (\Exception $e) {
            \Log::error('Erreur dans openDetailModal : ' . $e->getMessage());
        }
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Bulletins Scolaires</h1>
                <p class="mt-2 text-lg text-gray-500">Consultez et téléchargez vos bulletins par séquence.</p>
            </header>

            <!-- Modal Détails de la Séquence -->
            @if ($showDetailModal)
                <div class="fixed inset-0 bg-gray-900 bg-opacity-60 flex items-center justify-center z-50">
                    <div class="bg-white rounded-2xl p-8 w-full max-w-lg shadow-2xl transform transition-all duration-300 ease-in-out">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4">{{ $selectedSequence->title }}</h2>
                        <p class="text-sm text-gray-500 mb-4">Publié le {{ \Carbon\Carbon::parse($selectedSequence->date)->format('d/m/Y') }}</p>
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 mb-2">Notes</h3>
                            <table class="w-full text-left">
                                <thead>
                                    <tr>
                                        <th class="text-gray-700 font-medium">Matière</th>
                                        <th class="text-gray-700 font-medium">Note (/100)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($selectedSequence->notes as $note)
                                        <tr>
                                            <td class="text-gray-600">{{ $note['matiere'] }}</td>
                                            <td class="text-gray-600">{{ $note['note'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="text-gray-700 mt-2">Moyenne générale : {{ $selectedSequence->moyenne }}/100</p>
                            <p class="text-gray-600 mt-2">{{ $selectedSequence->commentaires }}</p>
                        </div>
                        <a href="{{ $selectedSequence->pdf_url }}" download class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-200 inline-block mb-4">
                            Télécharger le bulletin
                        </a>
                        <div class="flex justify-end">
                            <button wire:click="$set('showDetailModal', false)" class="bg-gray-500 text-white py-2 px-6 rounded-xl hover:bg-gray-600 transition duration-300 shadow-md">
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Bulletins par Séquence</h2>
                <div class="space-y-6">
                    @forelse ($sequences as $sequence)
                        <div class="bg-white border-4 border-l-blue-600 shadow-sm rounded-md p-4 flex items-start space-x-4">
                            <div class="flex-1">
                                <h3 class="text-lg text-blue-600 font-medium">{{ $sequence->title }}</h3>
                                <p class="text-gray-600">Moyenne générale : {{ $sequence->moyenne }}/100</p>
                                <span class="text-sm text-gray-500">Publié le {{ \Carbon\Carbon::parse($sequence->date)->format('d/m/Y') }}</span>
                                <div class="mt-2 flex space-x-4">
                                    <button wire:click="openDetailModal({{ $sequence->sequence_id }})" class="text-indigo-600 hover:underline">
                                        Voir détails
                                    </button>
                                    <a href="{{ $sequence->pdf_url }}" download class="text-indigo-600 hover:underline">
                                        Télécharger le bulletin
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-600">Aucun bulletin disponible pour le moment.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endvolt
</x-layouts.app>