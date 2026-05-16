<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use App\Models\Cycle;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

name('cours.index');
middleware(['auth', 'verified']);

new class extends Component {
    public $courses;
    public $calendarEvents;

    public function mount()
    {
        \Log::info('mount appelé pour cours.index à ' . now()->toDateTimeString());
        $user = auth()->user();
        \Log::info('Utilisateur chargé', [
            'user_id' => $user->id,
            'section_id' => $user->section_id,
            'cycle_id' => $user->cycle_id,
        ]);

        // Données statiques pour les cours (converties en objets)
        $this->courses = collect([
            (object) [
                'id' => 1,
                'name' => 'Français',
                'responsable' => (object) ['name' => 'Mme Ngo Mbe'],
                'start' => '2025-10-01 08:00:00',
                'end' => '2025-10-01 10:00:00',
                'section' => (object) ['name' => 'Lettres'],
                'cycle' => (object) ['name' => 'CMI'],
                'credit' => 3,
                'status' => 'Success',
            ],
            (object) [
                'id' => 2,
                'name' => 'Anglais',
                'responsable' => (object) ['name' => 'M. Tiku'],
                'start' => '2025-10-01 10:30:00',
                'end' => '2025-10-01 12:30:00',
                'section' => (object) ['name' => 'Lettres'],
                'cycle' => (object) ['name' => 'CMI'],
                'credit' => 3,
                'status' => 'Success',
            ],
            (object) [
                'id' => 3,
                'name' => 'Géographie',
                'responsable' => (object) ['name' => 'Dr. Mbarga'],
                'start' => '2025-10-02 09:00:00',
                'end' => '2025-10-02 11:00:00',
                'section' => (object) ['name' => 'Sciences Sociales'],
                'cycle' => (object) ['name' => 'CMI'],
                'credit' => 4,
                'status' => 'Success',
            ],
            (object) [
                'id' => 4,
                'name' => 'Mathématiques',
                'responsable' => (object) ['name' => 'Prof. MVELE'],
                'start' => '2025-10-02 13:00:00',
                'end' => '2025-10-02 15:00:00',
                'section' => (object) ['name' => 'Sciences'],
                'cycle' => (object) ['name' => 'CMI'],
                'credit' => 4,
                'status' => 'Success',
            ],
            (object) [
                'id' => 5,
                'name' => 'Histoire',
                'responsable' => (object) ['name' => 'Mme Ndzie'],
                'start' => '2025-10-03 08:00:00',
                'end' => '2025-10-03 10:00:00',
                'section' => (object) ['name' => 'Sciences Sociales'],
                'cycle' => (object) ['name' => 'CMI'],
                'credit' => 3,
                'status' => 'Success',
            ],
        ]);

        // Générer les événements pour le calendrier
        $this->calendarEvents = $this->courses->map(function ($course) {
            try {
                return [
                    'title' => $course->name,
                    'start' => \Carbon\Carbon::parse($course->start)->toIso8601String(),
                    'end' => \Carbon\Carbon::parse($course->end)->toIso8601String(),
                    'backgroundColor' => '#4f46e5',
                    'borderColor' => '#4f46e5',
                ];
            } catch (\Exception $e) {
                \Log::error('Erreur lors de la génération de l\'événement pour le cours ID: ' . ($course->id ?? 'inconnu'), ['error' => $e->getMessage()]);
                return null;
            }
        })->filter()->toArray();

        \Log::info('Cours et événements statiques chargés', [
            'courses_count' => $this->courses->count(),
            'events_count' => count($this->calendarEvents),
        ]);
    }

    public function showCourseDetail($id)
    {
        try {
            \Log::info('showCourseDetail appelé avec ID: ' . $id . ' à ' . now()->toDateTimeString());
            $course = $this->courses->firstWhere('id', $id);

            if (!$course) {
                throw new \Exception('Cours non trouvé pour l\'ID: ' . $id);
            }

            $details = [
                'name' => $course->name ?? 'Non défini',
                'teacher' => $course->responsable->name ?? 'Non défini',
                'section' => $course->section->name ?? 'Non défini',
                'cycle' => $course->cycle->name ?? 'Non défini',
                'start' => $course->start ? \Carbon\Carbon::parse($course->start)->translatedFormat('d/m/Y H:i') : 'Non défini',
                'end' => $course->end ? \Carbon\Carbon::parse($course->end)->translatedFormat('d/m/Y H:i') : 'Non défini',
                'credit' => $course->credit ?? 'Non défini',
                'status' => $course->status ?? 'Non défini',
            ];

            \Log::info('Détails du cours dispatchés', $details);

            $this->dispatch('show-course-detail', $details)->then(function () {
                \Log::info('Événement show-course-detail dispatché avec succès');
            })->catch(function ($error) {
                \Log::error('Erreur lors du dispatch de l\'événement : ' . $error->getMessage());
            });
        } catch (\Exception $e) {
            \Log::error('Erreur dans showCourseDetail : ' . $e->getMessage());
            $this->dispatch('show-notification', message: 'Erreur lors de l\'affichage des détails : ' . $e->getMessage(), type: 'error');
        }
    }

    public function downloadProgram()
    {
        try {
            $user = auth()->user();
            \Log::info('Tentative de téléchargement du programme', [
                'user_id' => $user->id,
                'cycle_id' => $user->cycle_id,
            ]);

            // Vérifier si l'utilisateur a un cycle_id
            if (!$user->cycle_id) {
                \Log::warning('Aucun cycle_id défini pour l\'utilisateur', ['user_id' => $user->id]);
                $this->dispatch('show-notification', message: 'Aucun cycle associé à votre compte.', type: 'error');
                return;
            }

            // Récupérer le cycle de l'utilisateur
            $cycle = Cycle::find($user->cycle_id);

            if (!$cycle) {
                \Log::warning('Cycle non trouvé', ['cycle_id' => $user->cycle_id]);
                $this->dispatch('show-notification', message: 'Cycle non trouvé.', type: 'error');
                return;
            }

            // Vérifier si le champ file n'est pas vide
            if (empty($cycle->file)) {
                \Log::warning('Aucun fichier associé au cycle', ['cycle_id' => $user->cycle_id]);
                $this->dispatch('show-notification', message: 'Aucun programme disponible pour votre cycle.', type: 'error');
                return;
            }

            // Normaliser le chemin du fichier
            $filePath = ltrim($cycle->file, '/'); // Supprimer tout slash initial
            $fullPath = 'public/' . $filePath; // Ajouter le préfixe 'public/'

            // Vérifier si le fichier existe dans le storage
            if (!Storage::disk('public')->exists($filePath)) {
                \Log::warning('Fichier non trouvé dans le storage', [
                    'file_path' => $filePath,
                    'full_path' => $fullPath,
                    'storage_path' => storage_path('app/public/' . $filePath),
                ]);
                $this->dispatch('show-notification', message: 'Le fichier du programme est introuvable.', type: 'error');
                return;
            }

            // Télécharger le fichier
            return Storage::disk('public')->download($filePath, 'programme-cours-' . Str::slug($cycle->name) . '-' . now()->format('YmdHis') . '.pdf');
        } catch (\Exception $e) {
            \Log::error('Erreur lors du téléchargement du programme : ' . $e->getMessage());
            $this->dispatch('show-notification', message: 'Erreur lors du téléchargement du programme : ' . $e->getMessage(), type: 'error');
        }
    }
};
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <header class="mb-10">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">Mes Cours & Calendrier</h1>
                <p class="mt-2 text-lg text-gray-500">Planifiez et suivez vos cours avec une vue d'ensemble claire.</p>
                <div class="mt-4">
                    <button wire:click="downloadProgram" class="bg-green-600 text-white py-2 px-6 rounded-xl hover:bg-green-700 transition duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                        <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Télécharger le programme
                    </button>
                </div>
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
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Liste des Cours</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-2">
                        <thead>
                            <tr class="bg-gray-100 rounded-lg">
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tl-lg">Cours</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Enseignant</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Horaire</th>
                                <th class="p-4 text-sm font-medium text-gray-600">Section</th>
                                <th class="p-4 text-sm font-medium text-gray-600 rounded-tr-lg">Cycle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($courses as $course)
                                <tr class="bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                                    <td class="p-4 rounded-l-lg">{{ $course->name ?? 'Non défini' }}</td>
                                    <td class="p-4">{{ $course->responsable->name ?? 'Non défini' }}</td>
                                    <td class="p-4">
                                        {{ \Carbon\Carbon::parse($course->start)->translatedFormat('l H:i') }} - {{ \Carbon\Carbon::parse($course->end)->format('H:i') }}
                                    </td>
                                    <td class="p-4">{{ $course->section->name ?? 'Non défini' }}</td>
                                    <td class="p-4 rounded-r-lg">{{ $course->cycle->name ?? 'Non défini' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Calendrier Académique</h2>
                <div id="calendar" class="w-full h-[600px] bg-gray-50 rounded-lg"></div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.14/index.global.min.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var calendarEl = document.getElementById('calendar');
                    var calendar = new FullCalendar.Calendar(calendarEl, {
                        initialView: 'dayGridMonth',
                        locale: 'fr',
                        headerToolbar: {
                            left: 'prev,next today',
                            center: 'title',
                            right: 'dayGridMonth,timeGridWeek,timeGridDay'
                        },
                        events: @json($calendarEvents),
                        eventClick: function(info) {
                            alert('Événement : ' + info.event.title + '\nDébut : ' + info.event.start.toLocaleString('fr-FR') + '\nFin : ' + (info.event.end ? info.event.end.toLocaleString('fr-FR') : 'Non défini'));
                        }
                    });
                    calendar.render();
                });
            </script>
        </div>
    @endvolt
</x-layouts.app>