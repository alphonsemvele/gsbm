<?php
use function Laravel\Folio\{name,middleware};
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use App\Models\Article;

name('admin.articles');
middleware(['auth','verified']);

new class extends Component {
    use WithFileUploads;
    
    public $title = '';
    public $content = '';
    public $image_1;
    public $image_2;
    public $image_3;
    public $status = 'pending';
    public $articles = [];
    public $editingArticleId = null;
    public $showModal = false;
    
    public function mount()
    {
        $this->loadArticles();
    }
    
    public function loadArticles()
    {
        $this->articles = Article::latest()->get();
    }
    
    public function openModal()
    {
        $this->showModal = true;
    }
    
    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['title', 'content', 'image_1', 'image_2', 'image_3', 'status', 'editingArticleId']);
    }
    
    public function saveArticle()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'image_1' => 'nullable|image|max:2048',
            'image_2' => 'nullable|image|max:2048',
            'image_3' => 'nullable|image|max:2048',
            'status' => 'required|in:pending,success,failed'
        ]);
        
        $data = [
            'title' => $this->title,
            'content' => $this->content,
            'status' => $this->status,
        ];
        
        // Sauvegarder les images
        if ($this->image_1) {
            $data['image_1'] = $this->image_1->store('articles', 'public');
        }
        if ($this->image_2) {
            $data['image_2'] = $this->image_2->store('articles', 'public');
        }
        if ($this->image_3) {
            $data['image_3'] = $this->image_3->store('articles', 'public');
        }
        
        if ($this->editingArticleId) {
            $article = Article::find($this->editingArticleId);
            $article->update($data);
            session()->flash('message', 'Article mis à jour avec succès!');
        } else {
            Article::create($data);
            session()->flash('message', 'Article créé avec succès!');
        }
        
        $this->closeModal();
        $this->loadArticles();
    }
    
    public function editArticle($id)
    {
        $article = Article::find($id);
        $this->editingArticleId = $article->id;
        $this->title = $article->title;
        $this->content = $article->content;
        $this->status = $article->status;
        $this->showModal = true;
    }
    
    public function deleteArticle($id)
    {
        Article::find($id)->delete();
        session()->flash('message', 'Article supprimé avec succès!');
        $this->loadArticles();
    }
}
?>

<x-layouts.app header="true">
    @volt
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <header class="mb-12 text-center">
                <h1 class="text-4xl font-bold text-gray-900 bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent tracking-tight">
                    Gestion des Articles
                </h1>
                <p class="mt-3 text-lg text-gray-600">Créez et gérez les articles de l'établissement.</p>
            </header>

            @if (session()->has('message'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                    {{ session('message') }}
                </div>
            @endif

            <!-- Bouton Créer Article -->
            <div class="mb-8 flex justify-end">
                <button 
                    wire:click="openModal"
                    class="bg-indigo-600 text-white py-3 px-6 rounded-lg hover:bg-indigo-700 transition duration-300 flex items-center space-x-2"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Créer un Article</span>
                </button>
            </div>

            <!-- Liste des Articles -->
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Liste des Articles</h2>
                <div class="space-y-4">
                    @forelse($articles as $article)
                        <div class="bg-gray-50 rounded-lg p-6 flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <h3 class="text-lg font-semibold text-gray-800">{{ $article->title }}</h3>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full 
                                        @if($article->status === 'success') bg-green-100 text-green-800
                                        @elseif($article->status === 'pending') bg-yellow-100 text-yellow-800
                                        @else bg-red-100 text-red-800
                                        @endif">
                                        @if($article->status === 'success') Publié
                                        @elseif($article->status === 'pending') En attente
                                        @else Échoué
                                        @endif
                                    </span>
                                </div>
                                <p class="text-gray-600 mb-3">{{ Str::limit($article->content, 150) }}</p>
                                <div class="flex space-x-2">
                                    @if($article->image_1)
                                        <img src="{{ Storage::url($article->image_1) }}" class="w-20 h-20 object-cover rounded-lg">
                                    @endif
                                    @if($article->image_2)
                                        <img src="{{ Storage::url($article->image_2) }}" class="w-20 h-20 object-cover rounded-lg">
                                    @endif
                                    @if($article->image_3)
                                        <img src="{{ Storage::url($article->image_3) }}" class="w-20 h-20 object-cover rounded-lg">
                                    @endif
                                </div>
                                <p class="text-sm text-gray-500 mt-2">Créé le {{ $article->created_at->format('d/m/Y à H:i') }}</p>
                            </div>
                            <div class="flex space-x-2 ml-4">
                                <button 
                                    wire:click="editArticle({{ $article->id }})"
                                    class="text-indigo-600 hover:text-indigo-800 font-medium"
                                >
                                    Modifier
                                </button>
                                <button 
                                    wire:click="deleteArticle({{ $article->id }})"
                                    onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet article ?')"
                                    class="text-red-600 hover:text-red-800 font-medium"
                                >
                                    Supprimer
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-500 text-center py-8">Aucun article pour le moment.</p>
                    @endforelse
                </div>
            </div>

            <!-- Modal Créer/Modifier Article -->
            @if($showModal)
                <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <!-- Overlay -->
                        <div 
                            class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" 
                            aria-hidden="true"
                            wire:click="closeModal"
                        ></div>

                        <!-- Modal Panel -->
                        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">
                            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                <!-- Header -->
                                <div class="flex justify-between items-center mb-6">
                                    <h3 class="text-2xl font-semibold text-gray-800">
                                        {{ $editingArticleId ? 'Modifier l\'Article' : 'Créer un Article' }}
                                    </h3>
                                    <button 
                                        wire:click="closeModal"
                                        class="text-gray-400 hover:text-gray-600 transition"
                                    >
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>

                                <!-- Formulaire -->
                                <form wire:submit.prevent="saveArticle">
                                    <div class="grid grid-cols-1 gap-6 max-h-[70vh] overflow-y-auto pr-2">
                                        <!-- Titre -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-600 mb-2">Titre *</label>
                                            <input 
                                                type="text" 
                                                wire:model="title"
                                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                                placeholder="Entrez le titre de l'article"
                                            >
                                            @error('title') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                        </div>

                                        <!-- Contenu -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-600 mb-2">Contenu *</label>
                                            <textarea 
                                                wire:model="content"
                                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                                                rows="8"
                                                placeholder="Rédigez le contenu de l'article..."
                                            ></textarea>
                                            @error('content') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                        </div>

                                        <!-- Statut -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-600 mb-2">Statut *</label>
                                            <select 
                                                wire:model="status"
                                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                            >
                                                <option value="pending">En attente</option>
                                                <option value="success">Publié</option>
                                                <option value="failed">Échoué</option>
                                            </select>
                                            @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                        </div>

                                        <!-- Images -->
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                            <!-- Image 1 -->
                                            <div>
                                                <label class="block text-sm font-medium text-gray-600 mb-2">Image 1</label>
                                                <input 
                                                    type="file" 
                                                    wire:model="image_1"
                                                    accept="image/*"
                                                    class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                                >
                                                @error('image_1') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                                @if ($image_1)
                                                    <div class="mt-2">
                                                        <img src="{{ $image_1->temporaryUrl() }}" class="w-full h-32 object-cover rounded-lg">
                                                    </div>
                                                @endif
                                            </div>

                                            <!-- Image 2 -->
                                            <div>
                                                <label class="block text-sm font-medium text-gray-600 mb-2">Image 2</label>
                                                <input 
                                                    type="file" 
                                                    wire:model="image_2"
                                                    accept="image/*"
                                                    class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                                >
                                                @error('image_2') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                                @if ($image_2)
                                                    <div class="mt-2">
                                                        <img src="{{ $image_2->temporaryUrl() }}" class="w-full h-32 object-cover rounded-lg">
                                                    </div>
                                                @endif
                                            </div>

                                            <!-- Image 3 -->
                                            <div>
                                                <label class="block text-sm font-medium text-gray-600 mb-2">Image 3</label>
                                                <input 
                                                    type="file" 
                                                    wire:model="image_3"
                                                    accept="image/*"
                                                    class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                                >
                                                @error('image_3') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                                @if ($image_3)
                                                    <div class="mt-2">
                                                        <img src="{{ $image_3->temporaryUrl() }}" class="w-full h-32 object-cover rounded-lg">
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Boutons d'action -->
                                    <div class="mt-8 flex justify-end space-x-4 border-t pt-4">
                                        <button 
                                            type="button"
                                            wire:click="closeModal"
                                            class="bg-gray-600 text-white py-2 px-6 rounded-lg hover:bg-gray-700 transition duration-300"
                                        >
                                            Annuler
                                        </button>
                                        <button 
                                            type="submit"
                                            class="bg-indigo-600 text-white py-2 px-6 rounded-lg hover:bg-indigo-700 transition duration-300"
                                        >
                                            {{ $editingArticleId ? 'Mettre à jour' : 'Publier l\'Article' }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endvolt
</x-layouts.app>