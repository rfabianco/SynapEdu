<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Locked;
use App\Models\CourseCategory;
use Illuminate\Support\Str;

class CategoryManager extends Component
{
    use WithPagination;

    public $allCategories;

    // Formulario de crear / editar
    public bool $showModal = false;
    #[Locked]
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public string $parent_id = '';
    public string $sort_order = '1';

    protected function rules()
    {
        return [
            'name' => 'required|string|min:2|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:course_categories,id',
            'sort_order' => 'required|numeric|min:0',
        ];
    }

    protected function ensureStaff(): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }
    }

    public function mount()
    {
        if (!auth()->user()->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            session()->flash('error', '⚠️ No tienes permisos para acceder al módulo de administración.');
            return $this->redirectRoute('dashboard');
        }
        $this->loadCategories();
    }

    public function loadCategories()
    {
        $user = auth()->user();
        $this->allCategories = CourseCategory::when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function openCreateModal()
    {
        $this->reset(['editingId', 'name', 'description', 'parent_id']);
        $this->sort_order = (string) (($this->allCategories->max('sort_order') ?? 0) + 1);
        $this->showModal = true;
    }

    public function openEditModal(int $id)
    {
        $this->ensureStaff();
        $user = auth()->user();
        $cat = CourseCategory::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($id);
        $this->editingId = $cat->id;
        $this->name = $cat->name;
        $this->description = $cat->description ?? '';
        $this->parent_id = $cat->parent_id ? (string) $cat->parent_id : '';
        $this->sort_order = (string) $cat->sort_order;
        $this->showModal = true;
    }

    public function saveCategory()
    {
        $this->ensureStaff();
        if ($this->parent_id === '') {
            $this->parent_id = '';
        }

        $this->validate([
            'name' => 'required|string|min:2|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'required|numeric|min:0',
        ]);

        $user = auth()->user();
        $parentId = !empty($this->parent_id) ? (int) $this->parent_id : null;
        if ($parentId) {
            $validParent = CourseCategory::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
                ->find($parentId);
            $parentId = $validParent?->id;
        }

        if ($this->editingId) {
            $cat = CourseCategory::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
                ->findOrFail($this->editingId);
            // Evitar que una categoría sea padre de sí misma
            if ($parentId === $cat->id) {
                $parentId = null;
            }
            $cat->update([
                'name' => trim($this->name),
                'description' => $this->description,
                'parent_id' => $parentId,
                'sort_order' => (int) $this->sort_order,
            ]);
            session()->flash('success', "✅ Categoría '{$cat->name}' actualizada correctamente.");
        } else {
            $slugBase = Str::slug($this->name);
            $slug = $slugBase;
            $counter = 1;
            while (CourseCategory::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . $counter++;
            }

            $cat = CourseCategory::create([
                'institution_id' => $user->institution_id,
                'name' => trim($this->name),
                'slug' => $slug,
                'description' => $this->description,
                'parent_id' => $parentId,
                'sort_order' => (int) $this->sort_order,
            ]);
            session()->flash('success', "✅ Categoría '{$cat->name}' creada exitosamente.");
        }

        $this->showModal = false;
        $this->loadCategories();
    }

    public function deleteCategory(int $id)
    {
        $this->ensureStaff();
        $user = auth()->user();
        $cat = CourseCategory::withCount('courses')
            ->when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($id);
        if ($cat->courses_count > 0) {
            session()->flash('error', "⚠️ No se puede eliminar la categoría '{$cat->name}' porque tiene {$cat->courses_count} curso(s) asociados.");
            return;
        }
        $cat->delete();
        $this->loadCategories();
        session()->flash('success', "🗑️ Categoría eliminada correctamente.");
    }

    public function render()
    {
        $user = auth()->user();
        $categories = CourseCategory::with(['parent', 'courses', 'institution'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(8);

        return view('livewire.admin.category-manager', [
            'categories' => $categories,
        ]);
    }
}

