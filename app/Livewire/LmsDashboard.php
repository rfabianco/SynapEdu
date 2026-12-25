<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Course;
use App\Models\Institution;
use Illuminate\Support\Facades\Auth;

class LmsDashboard extends Component
{
    use WithPagination, WithFileUploads;

    // Modal Personalizar Área Personal de la Institución
    // (Logo, Banner, Collage, Cuadrícula, Carrusel, Tamaño, Estilo y Colores)
    public bool $showBrandingModal = false;
    public ?int $brandingInstitutionId = null;
    public bool $showLogoInBanner = true;
    public string $bannerTitle = '';
    public string $bannerSubtitle = '';
    public string $bannerMediaType = 'image'; // none, image, gif, video
    public string $bannerMediaUrl = '';
    public string $bannerLayout = 'single'; // single, collage, grid, carousel
    public string $bannerSize = 'medium'; // compact, medium, large, xl
    public string $bannerMediaWidth = '100%';
    public string $bannerMediaHeight = '280px';
    public string $bannerMediaFit = 'contain'; // contain | cover
    public string $bannerStyle = 'gradient_custom'; // gradient_custom, solid_custom, glass_modern, minimal_outline, dark_executive
    public string $bannerBgColor = '#312e81';
    public string $bannerAccentColor = '#7c3aed';
    public string $bannerTextColor = '#ffffff';
    public array $bannerItems = [];

    public $logoUpload = null;
    public $bannerMediaUpload = null;
    public array $bannerGalleryUploads = [];
    public string $newGalleryItemUrl = '';
    public string $newGalleryItemType = 'image'; // image, gif, video

    public function openBrandingModal()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'manager', 'teacher'])) {
            abort(403);
        }

        $inst = $user->isSoftwareOwner()
            ? ($this->brandingInstitutionId ? Institution::find($this->brandingInstitutionId) : Institution::orderBy('id')->first())
            : ($user->institution_id ? Institution::find($user->institution_id) : null);

        if (!$inst) {
            session()->flash('error', '⚠️ Primero debes crear una institución para personalizar su Área Personal.');
            return;
        }

        $this->brandingInstitutionId = $inst->id;
        $this->loadBrandingFields($inst);
        $this->resetErrorBag();
        $this->showBrandingModal = true;
    }

    public function updatedBrandingInstitutionId($value)
    {
        $user = Auth::user();
        if (!$user || !$user->isSoftwareOwner()) {
            return;
        }
        $inst = Institution::find($value);
        if ($inst) {
            $this->loadBrandingFields($inst);
        }
    }

    protected function loadBrandingFields(Institution $inst): void
    {
        $this->showLogoInBanner = $inst->show_logo_in_banner ?? true;
        $this->bannerTitle = $inst->banner_title ?? '';
        $this->bannerSubtitle = $inst->banner_subtitle ?? '';
        $this->bannerMediaType = $inst->banner_media_type ?: 'image';
        $this->bannerMediaUrl = ($inst->banner_media_path && str_starts_with($inst->banner_media_path, 'http'))
            ? $inst->banner_media_path
            : '';
        $this->bannerLayout = $inst->banner_layout ?: 'single';
        $this->bannerSize = $inst->banner_size ?: 'medium';
        $this->bannerMediaWidth = $inst->banner_media_width ?: '100%';
        $this->bannerMediaHeight = $inst->banner_media_height ?: match ($this->bannerSize) {
            'auto'    => 'auto',
            'compact' => '180px',
            'large'   => '360px',
            'xl'      => '440px',
            default   => '280px',
        };
        $this->bannerMediaFit = in_array($inst->banner_media_fit, ['contain', 'cover', 'fill'], true) ? $inst->banner_media_fit : 'contain';
        $this->bannerStyle = $inst->banner_style ?: 'gradient_custom';
        $this->bannerBgColor = $inst->banner_bg_color ?: '#312e81';
        $this->bannerAccentColor = $inst->banner_accent_color ?: '#7c3aed';
        $this->bannerTextColor = $inst->banner_text_color ?: '#ffffff';

        $items = is_array($inst->banner_items) ? $inst->banner_items : [];
        if (empty($items) && $inst->banner_media_path && $inst->banner_media_type !== 'none') {
            $items[] = [
                'type' => $inst->banner_media_type,
                'url'  => $inst->banner_media_path,
            ];
        }
        $this->bannerItems = $items;

        $this->reset(['logoUpload', 'bannerMediaUpload', 'bannerGalleryUploads']);
        $this->newGalleryItemUrl = '';
    }

    public function updatedBannerSize($value)
    {
        $this->bannerMediaHeight = match ($value) {
            'auto'    => 'auto',
            'compact' => '180px',
            'large'   => '360px',
            'xl'      => '440px',
            default   => '280px',
        };
        $this->bannerMediaFit = 'contain';
    }

    public function applyColorPreset(string $bg, string $accent, string $text = '#ffffff')
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'manager', 'teacher'])) {
            abort(403);
        }

        $this->bannerBgColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $bg) ? $bg : '#312e81';
        $this->bannerAccentColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $accent) ? $accent : '#7c3aed';
        $this->bannerTextColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $text) ? $text : '#ffffff';
    }

    public function addGalleryUrlItem()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'manager', 'teacher'])) {
            abort(403);
        }

        $url = trim($this->newGalleryItemUrl);
        if (empty($url) || !preg_match('/^(https?:\/\/|\/storage\/)/i', $url)) {
            return;
        }

        $this->bannerItems[] = [
            'type' => in_array($this->newGalleryItemType, ['image', 'gif', 'video']) ? $this->newGalleryItemType : 'image',
            'url'  => $url,
        ];
        $this->newGalleryItemUrl = '';
    }

    public function removeBannerItem(int $index)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'manager', 'teacher'])) {
            abort(403);
        }

        if (isset($this->bannerItems[$index])) {
            unset($this->bannerItems[$index]);
            $this->bannerItems = array_values($this->bannerItems);
        }
    }

    public function saveBranding()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'manager', 'teacher'])) {
            abort(403);
        }

        $instId = $user->isSoftwareOwner() ? $this->brandingInstitutionId : $user->institution_id;
        $inst = Institution::findOrFail($instId);

        // Normalizar si el usuario escribió solo un número (ej: "350" -> "350px")
        $this->bannerMediaWidth = trim($this->bannerMediaWidth);
        $this->bannerMediaHeight = trim($this->bannerMediaHeight);
        if (preg_match('/^\d{1,4}$/', $this->bannerMediaWidth)) {
            $this->bannerMediaWidth .= 'px';
        }
        if (preg_match('/^\d{1,4}$/', $this->bannerMediaHeight)) {
            $this->bannerMediaHeight .= 'px';
        }

        $rules = [
            'bannerTitle'       => 'nullable|string|max:255',
            'bannerSubtitle'    => 'nullable|string|max:1000',
            'bannerMediaType'   => 'required|in:none,image,gif,video',
            'bannerLayout'      => 'required|in:single,collage,grid,carousel',
            'bannerSize'        => 'required|in:auto,compact,medium,large,xl',
            'bannerMediaWidth'  => ['required', 'string', 'regex:/^(auto|\d{1,4}(px|%|vw))$/i'],
            'bannerMediaHeight' => ['required', 'string', 'regex:/^(auto|\d{1,4}(px|%|vh))$/i'],
            'bannerMediaFit'    => 'required|in:fill,contain,cover',
            'bannerStyle'       => 'required|in:gradient_custom,solid_custom,glass_modern,minimal_outline,dark_executive',
            'bannerBgColor'     => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bannerAccentColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bannerTextColor'   => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];

        if ($this->logoUpload) {
            // Excluir SVG por seguridad Anti-XSS en archivos alojados en /storage
            $rules['logoUpload'] = 'file|mimes:jpg,jpeg,png,gif,webp|max:10240';
        }

        if ($this->bannerMediaUpload) {
            $rules['bannerMediaUpload'] = 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,ogg|max:51200';
        }

        if (!empty($this->bannerGalleryUploads)) {
            $rules['bannerGalleryUploads.*'] = 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,ogg|max:51200';
        }

        $this->validate($rules, [
            'bannerMediaWidth.regex'  => 'El ancho debe tener formato válido (ej: 100%, 800px).',
            'bannerMediaHeight.regex' => 'El alto debe tener formato válido (ej: 280px, 400px).',
        ]);

        try {
            $baseFolder = \App\Support\InstitutionStorageManager::ensureFoldersExist($inst);

            $logoPath = $inst->logo_path;
            if ($this->logoUpload) {
                $stored = $this->logoUpload->store("{$baseFolder}/logos", 'public');
                $logoPath = '/storage/' . $stored;
            }

            $items = $this->bannerItems;

            // Si subió un archivo principal
            $mediaPath = $inst->banner_media_path;
            if ($this->bannerMediaType === 'none') {
                $mediaPath = null;
                $items = [];
            } else {
                if ($this->bannerMediaUpload) {
                    $ext = strtolower($this->bannerMediaUpload->getClientOriginalExtension());
                    $detectedType = in_array($ext, ['mp4', 'webm', 'ogg']) ? 'video' : ($ext === 'gif' ? 'gif' : 'image');
                    $storedMedia = $this->bannerMediaUpload->store("{$baseFolder}/banners", 'public');
                    $mediaPath = '/storage/' . $storedMedia;
                    array_unshift($items, [
                        'type' => $detectedType,
                        'url'  => $mediaPath,
                    ]);
                } elseif (!empty(trim($this->bannerMediaUrl)) && preg_match('/^(https?:\/\/|\/storage\/)/i', trim($this->bannerMediaUrl))) {
                    $mediaPath = trim($this->bannerMediaUrl);
                    $exists = collect($items)->contains(fn($i) => ($i['url'] ?? '') === $mediaPath);
                    if (!$exists) {
                        array_unshift($items, [
                            'type' => $this->bannerMediaType,
                            'url'  => $mediaPath,
                        ]);
                    }
                }

                // Si subió múltiples archivos para Collage / Cuadrícula / Carrusel (se guardan en calidad original sin compresión)
                if (!empty($this->bannerGalleryUploads)) {
                    foreach ($this->bannerGalleryUploads as $gFile) {
                        $ext = strtolower($gFile->getClientOriginalExtension());
                        $gType = in_array($ext, ['mp4', 'webm', 'ogg']) ? 'video' : ($ext === 'gif' ? 'gif' : 'image');
                        $gStored = $gFile->store("{$baseFolder}/banners", 'public');
                        $gUrl = '/storage/' . $gStored;
                        $items[] = [
                            'type' => $gType,
                            'url'  => $gUrl,
                        ];
                    }
                }

                if (empty($mediaPath) && !empty($items)) {
                    $mediaPath = $items[0]['url'];
                }
            }

            $inst->update([
                'logo_path'           => $logoPath,
                'show_logo_in_banner' => $this->showLogoInBanner,
                'banner_title'        => trim($this->bannerTitle) !== '' ? trim($this->bannerTitle) : null,
                'banner_subtitle'     => trim($this->bannerSubtitle) !== '' ? trim($this->bannerSubtitle) : null,
                'banner_media_type'   => $this->bannerMediaType,
                'banner_media_path'   => $mediaPath,
                'banner_layout'       => $this->bannerLayout,
                'banner_size'         => $this->bannerSize,
                'banner_media_width'  => trim($this->bannerMediaWidth) ?: '100%',
                'banner_media_height' => trim($this->bannerMediaHeight) ?: '280px',
                'banner_media_fit'    => $this->bannerMediaFit,
                'banner_style'        => $this->bannerStyle,
                'banner_bg_color'     => $this->bannerBgColor,
                'banner_accent_color' => $this->bannerAccentColor,
                'banner_text_color'   => $this->bannerTextColor,
                'banner_items'        => array_values($items),
            ]);

            $this->reset(['logoUpload', 'bannerMediaUpload', 'bannerGalleryUploads', 'newGalleryItemUrl']);
            $this->bannerItems = array_values($items);
            $this->showBrandingModal = false;
            // Refrescar la relación cached del usuario autenticado
            $user->unsetRelation('institution');

            session()->flash('status', "✅ Área Personal de «{$inst->name}» actualizada correctamente ({$this->bannerMediaWidth} × {$this->bannerMediaHeight}).");
        } catch (\Throwable $e) {
            session()->flash('error', '❌ Error al guardar los cambios del banner: ' . $e->getMessage());
        }
    }

    public function removeLogo()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'manager', 'teacher'])) {
            abort(403);
        }
        $instId = $user->isSoftwareOwner() ? $this->brandingInstitutionId : $user->institution_id;
        $inst = Institution::find($instId);
        if ($inst) {
            $inst->update(['logo_path' => null]);
            $user->unsetRelation('institution');
            session()->flash('status', 'Logo eliminado correctamente.');
        }
    }

    public function render()
    {
        $user = Auth::user();
        $isStaff = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
        // Siempre leer datos frescos de la institución activa para reflejar cambios al instante
        $activeInstitution = $user->isSoftwareOwner()
            ? ($this->brandingInstitutionId ? Institution::find($this->brandingInstitutionId) : Institution::orderBy('id')->first())
            : ($user->institution_id ? Institution::find($user->institution_id) : null);

        // Cursos donde el usuario está matriculado activamente (aislados por institución)
        $enrolledQuery = Course::whereHas('enrollments', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                  ->where('status', 'active');
        })
        ->when(!$user->isSoftwareOwner() && $user->institution_id, function ($q) use ($user) {
            $q->where('institution_id', $user->institution_id);
        })
        ->when(!$isStaff, function ($q) {
            $q->where('is_published', true);
        });

        $enrolledCourseIds = (clone $enrolledQuery)->pluck('id');
        $enrolledTotalCount = $enrolledCourseIds->count();
        $totalActivitiesCount = $enrolledCourseIds->isNotEmpty()
            ? \App\Models\CourseActivity::whereHas('section', fn($q) => $q->whereIn('course_id', $enrolledCourseIds))->count()
            : 0;

        $enrolledCourses = $enrolledQuery
            ->with(['category', 'sections.activities:id,course_section_id,title,type', 'institution'])
            ->paginate(6, pageName: 'misCursosPage');

        // Solo administradores/gestores pueden ver el listado general de su propia institución (o global si es el Super Administrador)
        $allCourses = $user->hasRole(['super_admin', 'admin', 'manager'])
            ? Course::with(['category', 'institution'])
                ->when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
                ->latest()
                ->paginate(6, pageName: 'catalogoPage')
            : null;

        $allInstitutions = $user->isSoftwareOwner() ? Institution::orderBy('name')->get() : collect();

        return view('livewire.lms-dashboard', [
            'user'                 => $user,
            'isStaff'              => $isStaff,
            'activeInstitution'    => $activeInstitution,
            'allInstitutions'      => $allInstitutions,
            'enrolledTotalCount'   => $enrolledTotalCount,
            'totalActivitiesCount' => $totalActivitiesCount,
            'enrolledCourses'      => $enrolledCourses,
            'allCourses'           => $allCourses,
        ]);
    }
}
