<div class="space-y-8">
    @if (session()->has('error'))
        <div class="rounded-xl bg-red-50 p-4 text-sm font-bold text-red-800 border border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if (session()->has('status'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-bold text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    @php
        $rawBg     = $activeInstitution?->banner_bg_color ?: '#312e81';
        $rawAccent = $activeInstitution?->banner_accent_color ?: '#7c3aed';
        $rawText   = $activeInstitution?->banner_text_color ?: '#ffffff';

        $bgColor     = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawBg) ? $rawBg : '#312e81';
        $accentColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawAccent) ? $rawAccent : '#7c3aed';
        $textColor   = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawText) ? $rawText : '#ffffff';
        $bStyle      = $activeInstitution?->banner_style ?: 'gradient_custom';
        $bLayout     = $activeInstitution?->banner_layout ?: 'single';
        $bSize       = $activeInstitution?->banner_size ?: 'medium';
        $rawWidth    = trim((string) ($activeInstitution?->banner_media_width ?: '100%'));
        $rawHeight   = trim((string) ($activeInstitution?->banner_media_height ?: match($bSize) {
            'compact' => '180px',
            'large'   => '360px',
            'xl'      => '440px',
            default   => '280px',
        }));
        $mediaWidth  = preg_match('/^(auto|\d{1,4}(px|%|vw))$/i', $rawWidth) ? $rawWidth : '100%';
        $mediaHeight = preg_match('/^(auto|\d{1,4}(px|%|vh))$/i', $rawHeight) ? $rawHeight : '280px';
        $isAutoHeight = (strtolower($mediaHeight) === 'auto');
        $fitMode      = $activeInstitution?->banner_media_fit ?: 'contain';
        $isCoverFit   = ($fitMode === 'cover');
        $isFillFit    = ($fitMode === 'fill');
        $isTightContain = (!$isAutoHeight && !$isCoverFit && !$isFillFit);

        $mediaFit = $isAutoHeight
            ? 'w-full h-auto object-contain block'
            : ($isFillFit
                ? 'w-full h-full object-fill block'
                : ($isCoverFit ? 'w-full h-full object-cover block' : 'w-auto h-auto max-w-full object-contain block'));

        // Construir lista de elementos multimedia para Individual, Collage, Cuadrícula o Carrusel
        $galleryItems = [];
        if ($activeInstitution && $activeInstitution->banner_media_type !== 'none') {
            if (!empty($activeInstitution->banner_items) && is_array($activeInstitution->banner_items)) {
                $galleryItems = $activeInstitution->banner_items;
            } elseif (!empty($activeInstitution->banner_media_path)) {
                $galleryItems = [[
                    'type' => $activeInstitution->banner_media_type ?: 'image',
                    'url'  => $activeInstitution->banner_media_path,
                ]];
            }
        }
        $hasMedia = count($galleryItems) > 0;

        $bannerPaddingClass = match($bSize) {
            'compact' => 'p-4 sm:p-5',
            'large'   => 'p-7 sm:p-10',
            'xl'      => 'p-8 sm:p-12',
            default   => 'p-6 sm:p-8',
        };

        // Estilo dinámico de fondo y bordes del Banner
        $inlineBannerCss = match($bStyle) {
            'solid_custom'    => "background-color: {$bgColor}; color: {$textColor}; border: 3px solid {$accentColor};",
            'glass_modern'    => "background: linear-gradient(135deg, {$bgColor}ee 0%, {$accentColor}cc 100%); color: {$textColor}; border: 2px solid rgba(255,255,255,0.35);",
            'minimal_outline' => "background-color: {$bgColor}; color: {$textColor}; border-left: 10px solid {$accentColor};",
            'dark_executive'  => "background: linear-gradient(135deg, #0f172a 0%, {$bgColor} 60%, {$accentColor} 100%); color: {$textColor};",
            default           => "background: linear-gradient(135deg, {$bgColor} 0%, {$accentColor} 100%); color: {$textColor};",
        };

        $mediaBoxStyle = $isAutoHeight
            ? "width: {$mediaWidth}; max-width: 100%; height: auto;"
            : ($isTightContain
                ? "width: fit-content; max-width: min(100%, {$mediaWidth}); height: auto;"
                : "width: {$mediaWidth}; max-width: 100%; height: {$mediaHeight};");
        $tightImgStyle = $isTightContain ? "max-height: {$mediaHeight};" : '';
    @endphp

    <!-- ======================================================================================== -->
    <!-- SECCIÓN 1: BANNER PRINCIPAL INTEGRADO (LOGO, TÍTULO, SUBTÍTULO Y MULTIMEDIA)             -->
    <!-- ======================================================================================== -->
    <div wire:key="banner-inst-{{ $activeInstitution?->id ?? 'global' }}-{{ $activeInstitution?->updated_at?->timestamp ?? 0 }}"
         class="relative overflow-hidden rounded-2xl shadow-xl transition-all duration-300 {{ $bannerPaddingClass }} space-y-5"
         style="{{ $inlineBannerCss }}">
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-4">
                    @if($activeInstitution && $activeInstitution->show_logo_in_banner && $activeInstitution->logo_path)
                        <div class="bg-white keep-light p-2 rounded-2xl shadow-lg shrink-0">
                            <img src="{{ $activeInstitution->logo_path }}" alt="Logo {{ $activeInstitution->name }}"
                                class="h-14 sm:h-16 w-auto max-w-[180px] object-contain rounded-xl" decoding="sync">
                        </div>
                    @endif

                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-xs font-bold backdrop-blur-md">
                            @if($activeInstitution)
                                🏫 {{ $activeInstitution->name }} ({{ $activeInstitution->code }})
                            @elseif($user->isSoftwareOwner())
                                👑 Super Administrador
                            @else
                                🎓 Campus Virtual Institucional
                            @endif
                        </span>
                        @if($activeInstitution)
                            @if(filled($activeInstitution->banner_title))
                                <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-4xl" style="color: {{ $textColor }};">
                                    {{ $activeInstitution->banner_title }}
                                </h1>
                            @endif
                        @else
                            <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-4xl" style="color: {{ $textColor }};">
                                ¡Hola de nuevo, {{ $user->name }}!
                            </h1>
                        @endif
                    </div>
                </div>

                @if($activeInstitution)
                    @if(filled($activeInstitution->banner_subtitle))
                        <p class="max-w-3xl text-sm sm:text-base opacity-90 leading-relaxed" style="color: {{ $textColor }};">
                            {{ $activeInstitution->banner_subtitle }}
                        </p>
                    @endif
                @elseif($user->isSoftwareOwner())
                    <p class="max-w-3xl text-sm sm:text-base opacity-90 leading-relaxed" style="color: {{ $textColor }};">
                        Panel central de Super Administrador: controla las instituciones clientes, sus pagos mensuales, vigencias y accesos.
                    </p>
                @else
                    <p class="max-w-3xl text-sm sm:text-base opacity-90 leading-relaxed" style="color: {{ $textColor }};">
                        Bienvenido a tu aula virtual. Aquí tienes acceso directo a las asignaturas y evaluaciones en las que te encuentras matriculado.
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if($user->hasRole(['super_admin', 'admin', 'manager', 'teacher']))
                    <button wire:click="openBrandingModal"
                        class="px-4 py-2.5 bg-white/20 hover:bg-white/30 border border-white/40 font-extrabold rounded-xl text-xs transition flex items-center gap-2 backdrop-blur-sm shadow-sm"
                        style="color: {{ $textColor }};">
                        🎨 Personalizar Área Personal
                    </button>
                @endif

                @if($user->isSoftwareOwner())
                    <a href="{{ route('admin.institutions') }}" wire:navigate
                        class="px-5 py-2.5 bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold rounded-xl shadow-lg text-xs transition">
                        🏢 Gestionar Instituciones & Pagos →
                    </a>
                @endif
            </div>
        </div>

        {{-- MULTIMEDIA INTEGRADA DENTRO DE LA PRIMERA SECCIÓN (IMAGEN, GIF, VIDEO, COLLAGE, CUADRÍCULA O CARRUSEL) --}}
        @if($hasMedia)
            <div class="relative z-10 flex justify-center pt-1">
                @if($bLayout === 'carousel')
                    <div x-data="{
                            activeSlide: 0,
                            totalSlides: {{ count($galleryItems) }},
                            timer: null,
                            init() {
                                if (this.totalSlides > 1) {
                                    this.timer = setInterval(() => {
                                        this.activeSlide = (this.activeSlide + 1) % this.totalSlides;
                                    }, 4500);
                                }
                            },
                            next() { this.activeSlide = (this.activeSlide + 1) % this.totalSlides; },
                            prev() { this.activeSlide = (this.activeSlide - 1 + this.totalSlides) % this.totalSlides; }
                        }"
                        class="relative rounded-2xl overflow-hidden shadow-2xl bg-slate-950/60 backdrop-blur-sm"
                        style="{{ $mediaBoxStyle }} border: 2px solid rgba(255,255,255,0.28);">

                        @foreach($galleryItems as $idx => $item)
                            <div x-show="activeSlide === {{ $idx }}"
                                 x-transition.opacity.duration.500ms
                                 class="relative w-full h-full min-h-0 min-w-0 flex items-center justify-center overflow-hidden">
                                @if(($item['type'] ?? 'image') === 'video')
                                    @php
                                        $vUrl = $item['url'] ?? '';
                                        $isYt = str_contains($vUrl, 'youtube.com') || str_contains($vUrl, 'youtu.be');
                                        $ytEmbed = $vUrl;
                                        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/', $vUrl, $m)) {
                                            $ytEmbed = 'https://www.youtube.com/embed/' . $m[1] . '?autoplay=1&mute=1&loop=1&playlist=' . $m[1] . '&controls=0&disablekb=1&fs=0&modestbranding=1&rel=0';
                                        }
                                    @endphp
                                    @if($isYt)
                                        <iframe src="{{ $ytEmbed }}" class="w-full h-full pointer-events-none select-none" frameborder="0" allow="autoplay; encrypted-media"></iframe>
                                    @else
                                        <video src="{{ $vUrl }}" autoplay muted loop playsinline disablePictureInPicture class="relative z-10 pointer-events-none select-none {{ $mediaFit }}" style="{{ $tightImgStyle }}"></video>
                                    @endif
                                @else
                                    <img src="{{ $item['url'] ?? '' }}" alt="Slide {{ $idx + 1 }}" decoding="sync" class="relative z-10 {{ $mediaFit }}" style="{{ $tightImgStyle }}">
                                @endif
                            </div>
                        @endforeach

                        @if(count($galleryItems) > 1)
                            <button type="button" @click="prev()"
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center font-bold text-lg shadow">
                                ‹
                            </button>
                            <button type="button" @click="next()"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center font-bold text-lg shadow">
                                ›
                            </button>
                            <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-1.5 bg-black/50 px-3 py-1.5 rounded-full">
                                @foreach($galleryItems as $idx => $item)
                                    <button type="button" @click="activeSlide = {{ $idx }}"
                                        class="h-2.5 rounded-full transition-all"
                                        :class="activeSlide === {{ $idx }} ? 'w-6 bg-white' : 'w-2.5 bg-white/50'"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @elseif($bLayout === 'grid')
                    @php
                        $gridCols = count($galleryItems) === 1 ? 'grid-cols-1' : (count($galleryItems) === 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3');
                    @endphp
                    <div class="grid {{ $gridCols }} gap-3 overflow-hidden rounded-2xl p-2 bg-black/25 backdrop-blur-sm"
                         style="{{ $mediaBoxStyle }} border: 2px solid rgba(255,255,255,0.25);">
                        @foreach(array_slice($galleryItems, 0, 6) as $idx => $item)
                            <div class="relative rounded-xl overflow-hidden bg-black/30 w-full h-full min-h-0 min-w-0 flex items-center justify-center shadow">
                                @if(($item['type'] ?? 'image') === 'video')
                                    <video src="{{ $item['url'] ?? '' }}" autoplay muted loop playsinline disablePictureInPicture class="pointer-events-none select-none {{ $mediaFit }}"></video>
                                @else
                                    <img src="{{ $item['url'] ?? '' }}" alt="Grid {{ $idx + 1 }}" decoding="sync" class="{{ $mediaFit }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @elseif($bLayout === 'collage')
                    <div class="grid grid-cols-12 grid-rows-2 gap-3 overflow-hidden rounded-2xl p-2 bg-black/25 backdrop-blur-sm"
                         style="{{ $mediaBoxStyle }} border: 2px solid rgba(255,255,255,0.25);">
                        @php
                            $firstItem = $galleryItems[0] ?? null;
                            $secondItem = $galleryItems[1] ?? $firstItem;
                            $thirdItem = $galleryItems[2] ?? $firstItem;
                        @endphp
                        @if($firstItem)
                            <div class="{{ count($galleryItems) > 1 ? 'col-span-12 sm:col-span-7 row-span-2' : 'col-span-12 row-span-2' }} rounded-xl overflow-hidden bg-black/30 relative shadow min-h-0 min-w-0 flex items-center justify-center">
                                @if(($firstItem['type'] ?? 'image') === 'video')
                                    <video src="{{ $firstItem['url'] ?? '' }}" autoplay muted loop playsinline disablePictureInPicture class="pointer-events-none select-none {{ $mediaFit }}"></video>
                                @else
                                    <img src="{{ $firstItem['url'] ?? '' }}" alt="Collage 1" decoding="sync" class="{{ $mediaFit }}">
                                @endif
                            </div>
                        @endif
                        @if(count($galleryItems) > 1 && $secondItem)
                            <div class="hidden sm:flex sm:col-span-5 row-span-1 rounded-xl overflow-hidden bg-black/30 relative shadow min-h-0 min-w-0 items-center justify-center">
                                @if(($secondItem['type'] ?? 'image') === 'video')
                                    <video src="{{ $secondItem['url'] ?? '' }}" autoplay muted loop playsinline disablePictureInPicture class="pointer-events-none select-none {{ $mediaFit }}"></video>
                                @else
                                    <img src="{{ $secondItem['url'] ?? '' }}" alt="Collage 2" decoding="sync" class="{{ $mediaFit }}">
                                @endif
                            </div>
                        @endif
                        @if(count($galleryItems) > 1 && $thirdItem)
                            <div class="hidden sm:flex sm:col-span-5 row-span-1 rounded-xl overflow-hidden bg-black/30 relative shadow min-h-0 min-w-0 items-center justify-center">
                                @if(($thirdItem['type'] ?? 'image') === 'video')
                                    <video src="{{ $thirdItem['url'] ?? '' }}" autoplay muted loop playsinline disablePictureInPicture class="pointer-events-none select-none {{ $mediaFit }}"></video>
                                @else
                                    <img src="{{ $thirdItem['url'] ?? '' }}" alt="Collage 3" decoding="sync" class="{{ $mediaFit }}">
                                @endif
                                @if(count($galleryItems) > 3)
                                    <div class="absolute inset-0 bg-black/50 flex items-center justify-center text-white font-extrabold text-sm">
                                        +{{ count($galleryItems) - 3 }} más
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @else
                    @php $mainItem = $galleryItems[0]; @endphp
                    <div class="relative rounded-2xl overflow-hidden shadow-2xl bg-black/25 backdrop-blur-sm min-h-0 min-w-0 flex items-center justify-center"
                         style="{{ $mediaBoxStyle }} border: 2px solid rgba(255,255,255,0.28);">
                        @if(($mainItem['type'] ?? 'image') === 'video')
                            @php
                                $vPath = $mainItem['url'] ?? '';
                                $isYoutube = str_contains($vPath, 'youtube.com') || str_contains($vPath, 'youtu.be');
                                $youtubeEmbed = $vPath;
                                if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/', $vPath, $m)) {
                                    $youtubeEmbed = 'https://www.youtube.com/embed/' . $m[1] . '?autoplay=1&mute=1&loop=1&playlist=' . $m[1] . '&controls=0&disablekb=1&fs=0&modestbranding=1&rel=0';
                                }
                            @endphp
                            @if($isYoutube)
                                <iframe src="{{ $youtubeEmbed }}" class="w-full h-full pointer-events-none select-none" frameborder="0"
                                    allow="autoplay; encrypted-media"></iframe>
                            @else
                                <video src="{{ $vPath }}" autoplay muted loop playsinline disablePictureInPicture class="relative z-10 pointer-events-none select-none {{ $mediaFit }}" style="{{ $tightImgStyle }}"></video>
                            @endif
                        @else
                            <img src="{{ $mainItem['url'] ?? '' }}" alt="Banner {{ $activeInstitution?->name }}" decoding="sync" class="relative z-10 {{ $mediaFit }}" style="{{ $tightImgStyle }}">
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <div class="absolute -right-8 -bottom-8 h-48 w-48 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
    </div>

    <!-- Estadísticas Rápidas -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Mis Cursos Matriculados</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-gray-900 dark:text-white">{{ $enrolledTotalCount }}</span>
                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">Activos</span>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Usuario / Perfil</div>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1 text-sm font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                    @if($user->isSoftwareOwner()) Super Administrador
                    @else {{ ucfirst($user->getRoleNames()->first() ?? 'Estudiante') }}
                    @endif
                </span>
                @if($user->username)
                    <span class="text-xs font-mono text-gray-500">@ {{ $user->username }}</span>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total de Actividades en Mis Cursos</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-gray-900 dark:text-white">{{ $totalActivitiesCount }}</span>
                <span class="text-xs text-gray-500">asignadas</span>
            </div>
        </div>
    </div>

    <!-- Sección de Mis Cursos Matriculados -->
    <div>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Mis Asignaturas Matriculadas</h2>
        </div>

        @if($enrolledCourses->count() > 0)
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($enrolledCourses as $course)
                    <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:shadow-lg dark:border-gray-700 dark:bg-gray-800">
                        <div>
                            <a href="{{ route('course.show', $course->id) }}"
                                class="block relative h-40 sm:h-44 w-full overflow-hidden bg-gradient-to-br from-indigo-50 via-slate-50 to-purple-50 dark:from-slate-900 dark:via-indigo-950/70 dark:to-purple-950/50 border-b border-gray-100 dark:border-gray-700/60">
                                @php $cardMedia = $course->resolvedCoverMedia(); @endphp
                                @if($cardMedia)
                                    @if($cardMedia['kind'] === 'image')
                                        <!-- Fondo ambiental difuminado (sin pixelar iconos ni GIFs pequeños) -->
                                        <img src="{{ $cardMedia['src'] }}" alt="" aria-hidden="true"
                                            class="absolute inset-0 h-full w-full object-cover blur-2xl scale-125 opacity-30 pointer-events-none select-none">
                                        <!-- Imagen/GIF nítida y centrada en resolución real -->
                                        <div class="relative z-10 h-full w-full flex items-center justify-center p-4">
                                            <img src="{{ $cardMedia['src'] }}" alt="{{ $course->fullname }}"
                                                class="max-h-full max-w-full w-auto h-auto object-contain rounded-xl drop-shadow-md transition duration-300 group-hover:scale-105"
                                                decoding="sync">
                                        </div>
                                    @elseif($cardMedia['kind'] === 'video')
                                        <video src="{{ $cardMedia['src'] }}" autoplay muted loop playsinline
                                            class="h-full w-full object-cover"></video>
                                    @else
                                        @if(!empty($cardMedia['thumb']))
                                            <img src="{{ $cardMedia['thumb'] }}" alt="{{ $course->fullname }}"
                                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105" decoding="sync">
                                            <span class="absolute bottom-2 right-2 rounded-lg bg-slate-950/75 px-2 py-0.5 text-[10px] font-extrabold text-white">🎬 Video</span>
                                        @else
                                            <div class="h-full w-full bg-gradient-to-br from-slate-800 to-indigo-900 flex flex-col items-center justify-center text-white p-4">
                                                <span class="text-4xl">🎬</span>
                                                <span class="mt-1 text-xs font-bold">{{ $course->shortname }}</span>
                                            </div>
                                        @endif
                                    @endif
                                @else
                                    <div class="h-full w-full bg-gradient-to-br from-indigo-500 via-purple-600 to-indigo-700 flex flex-col items-center justify-center text-white/95 p-4">
                                        <span class="text-4xl font-extrabold tracking-wide drop-shadow">
                                            {{ strtoupper(substr($course->shortname ?: $course->fullname, 0, 2)) }}
                                        </span>
                                        <span class="mt-1 text-xs font-semibold text-white/80 uppercase tracking-wider">
                                            {{ $course->shortname }}
                                        </span>
                                    </div>
                                @endif
                                <div class="absolute z-20 top-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2 pointer-events-none">
                                    <span class="rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-bold text-indigo-800 shadow-sm border border-indigo-100/80 truncate max-w-[70%]">
                                        {{ $course->category->name ?? 'General' }}
                                    </span>
                                    <span class="rounded-full bg-slate-900/75 px-2.5 py-0.5 text-[10px] text-white font-mono font-bold backdrop-blur-sm shrink-0">
                                        {{ $course->shortname }}
                                    </span>
                                </div>
                            </a>

                            <div class="p-5">
                                <h3 class="text-lg font-bold text-gray-900 group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-400">
                                    <a href="{{ route('course.show', $course->id) }}">
                                        {{ $course->fullname }}
                                    </a>
                                </h3>

                                @if($course->summary)
                                    <p class="mt-1.5 line-clamp-2 text-sm text-gray-600 dark:text-gray-300">
                                        {{ $course->summary }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="border-t border-gray-100 bg-gray-50/50 p-4 dark:border-gray-700/60 dark:bg-gray-800/50">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $course->sections->count() }} Temas • {{ $course->sections->flatMap->activities->count() }} Recursos
                                </span>
                                <a href="{{ route('course.show', $course->id) }}" class="inline-flex items-center text-xs font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                                    Entrar al Aula →
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if($enrolledCourses->hasPages())
                <div class="mt-4">
                    {{ $enrolledCourses->links() }}
                </div>
            @endif
        @else
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700 bg-white dark:bg-gray-800">
                <span class="text-3xl">📚</span>
                <p class="mt-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
                    Aún no te encuentras matriculado en ninguna asignatura.
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Comunícate con tu docente o administrador para que te matricule en tus cursos correspondientes.
                </p>
            </div>
        @endif
    </div>

    <!-- Vista General de Cursos (Exclusivo para Administradores / Gestores) -->
    @if($user->hasRole(['super_admin', 'admin', 'manager']) && $allCourses && $allCourses->isNotEmpty())
        <div class="pt-6 border-t border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                    Vista de Administración: Cursos de la Institución
                </h2>
                <a href="{{ route('admin.courses') }}" class="text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                    Ir al Gestor de Cursos →
                </a>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach($allCourses as $c)
                    <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @php $miniMedia = $c->resolvedCoverMedia(); @endphp
                            @if($miniMedia)
                                @if($miniMedia['kind'] === 'image')
                                    <img src="{{ $miniMedia['src'] }}" alt="{{ $c->fullname }}"
                                        class="h-11 w-11 rounded-xl object-cover border border-gray-200 shrink-0" decoding="sync">
                                @elseif(!empty($miniMedia['thumb']))
                                    <img src="{{ $miniMedia['thumb'] }}" alt="{{ $c->fullname }}"
                                        class="h-11 w-11 rounded-xl object-cover border border-gray-200 shrink-0" decoding="sync">
                                @else
                                    <div class="h-11 w-11 rounded-xl bg-indigo-900 text-white font-extrabold flex items-center justify-center text-base shrink-0">
                                        🎬
                                    </div>
                                @endif
                            @else
                                <div class="h-11 w-11 rounded-xl bg-indigo-100 text-indigo-700 font-extrabold flex items-center justify-center text-xs shrink-0">
                                    {{ strtoupper(substr($c->shortname ?: $c->fullname, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h4 class="font-bold text-gray-900 dark:text-white truncate">{{ $c->fullname }}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $c->shortname }} • Categoría: {{ $c->category->name ?? 'General' }}</p>
                            </div>
                        </div>
                        <a href="{{ route('course.show', $c->id) }}" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 shrink-0">
                            Administrar Aula
                        </a>
                    </div>
                @endforeach
            </div>
            @if($allCourses->hasPages())
                <div class="mt-4">
                    {{ $allCourses->links() }}
                </div>
            @endif
        </div>
    @endif

    <!-- ======================================================================================== -->
    <!-- MODAL: PERSONALIZAR BANNER (COLLAGE, CUADRÍCULA, CARRUSEL, TAMAÑO, ESTILO Y COLORES)    -->
    <!-- ======================================================================================== -->
    @if($showBrandingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-3xl w-full overflow-hidden my-8">
                <div class="bg-gradient-to-r from-indigo-900 to-purple-900 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-extrabold">🎨 Personalizar Área Personal y Diseño del Banner</h3>
                        <p class="text-xs text-indigo-200">Configura Logo, Estilo (Collage, Cuadrícula, Carrusel), Tamaño, Colores y Multimedia</p>
                    </div>
                    <button wire:click="$set('showBrandingModal', false)" class="text-indigo-200 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit.prevent="saveBranding" class="p-6 space-y-6 max-h-[82vh] overflow-y-auto">
                    @if($user->isSoftwareOwner() && $allInstitutions->isNotEmpty())
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Seleccionar Institución a Personalizar *</label>
                            <select wire:model.live="brandingInstitutionId" class="w-full rounded-xl border-gray-300 text-sm font-bold">
                                @foreach($allInstitutions as $instOpt)
                                    <option value="{{ $instOpt->id }}">{{ $instOpt->name }} ({{ $instOpt->code }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- 1. Logo de la Institución / Empresa -->
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                                1. Logo de la Empresa / Institución
                            </label>
                            @if($activeInstitution?->logo_path)
                                <button type="button" wire:click="removeLogo" class="text-xs text-red-600 font-bold hover:underline">
                                    🗑️ Quitar logo actual
                                </button>
                            @endif
                        </div>
                        <input type="file" wire:model="logoUpload" accept="image/*"
                            class="block w-full text-xs text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-100 file:text-indigo-800 hover:file:bg-indigo-200">
                        @error('logoUpload') <span class="text-xs text-red-600 block">{{ $message }}</span> @enderror

                        <label class="mt-2 inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" wire:model="showLogoInBanner" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-bold text-gray-700">Mostrar logo de la empresa en el Área Personal / Aula Virtual</span>
                        </label>
                    </div>

                    <!-- 2. Estilo Visual, Colores y Tamaño del Banner -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-4">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                            2. Estilo Visual, Colores y Tamaño del Banner
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Estilo del Banner</label>
                                <select wire:model.live="bannerStyle" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                                    <option value="gradient_custom">🌈 Degradado Bitono Personalizado</option>
                                    <option value="solid_custom">🎨 Color Sólido con Borde Institucional</option>
                                    <option value="glass_modern">✨ Cristal Moderno (Glassmorphism)</option>
                                    <option value="minimal_outline">🏛️ Ejecutivo con Franja Lateral</option>
                                    <option value="dark_executive">🌑 Oscuro Corporativo Premium</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Tamaño / Altura del Banner</label>
                                <select wire:model.live="bannerSize" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                                    <option value="auto">🪄 Automático (Ancho completo sin recorte)</option>
                                    <option value="compact">📏 Compacto (Pequeño - 180px)</option>
                                    <option value="medium">📐 Mediano (Estándar - 260px)</option>
                                    <option value="large">🖼️ Grande (Destacado - 350px)</option>
                                    <option value="xl">🖥️ Panorámico XL (420px)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Ancho Personalizado</label>
                                <input type="text" wire:model="bannerMediaWidth" placeholder="Ej: 100%, 800px, 600px"
                                    class="w-full rounded-xl border-gray-300 text-xs font-mono font-bold">
                                @error('bannerMediaWidth') <span class="text-xs text-red-600 block mt-0.5">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Alto Personalizado</label>
                                <input type="text" wire:model="bannerMediaHeight" placeholder="Ej: auto, 280px, 380px, 450px"
                                    class="w-full rounded-xl border-gray-300 text-xs font-mono font-bold">
                                @error('bannerMediaHeight') <span class="text-xs text-red-600 block mt-0.5">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Ajuste de Imagen</label>
                                <select wire:model="bannerMediaFit" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                                    <option value="contain">✨ Proporción Original (Sin deformar)</option>
                                    <option value="cover">✂️ Llenar Marco (Recorta bordes)</option>
                                    <option value="fill">📐 Ajustar al Ancho y Alto Exacto (Sin recorte ni bordes)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Selectores de Color -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                            <div class="flex items-center gap-2.5 bg-white p-2.5 rounded-xl border border-gray-200">
                                <input type="color" wire:model.live="bannerBgColor" class="h-9 w-12 rounded cursor-pointer border-0 p-0">
                                <div>
                                    <span class="text-[11px] font-bold text-gray-700 block">Color Principal</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ $bannerBgColor }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 bg-white p-2.5 rounded-xl border border-gray-200">
                                <input type="color" wire:model.live="bannerAccentColor" class="h-9 w-12 rounded cursor-pointer border-0 p-0">
                                <div>
                                    <span class="text-[11px] font-bold text-gray-700 block">Color Secundario / Borde</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ $bannerAccentColor }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 bg-white p-2.5 rounded-xl border border-gray-200">
                                <input type="color" wire:model.live="bannerTextColor" class="h-9 w-12 rounded cursor-pointer border-0 p-0">
                                <div>
                                    <span class="text-[11px] font-bold text-gray-700 block">Color del Texto</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ $bannerTextColor }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Paletas Rápidas Predefinidas -->
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="text-[11px] font-bold text-gray-500">Paletas rápidas:</span>
                            <button type="button" wire:click="applyColorPreset('#312e81', '#7c3aed', '#ffffff')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white shadow-sm" style="background: linear-gradient(135deg, #312e81, #7c3aed);">
                                Índigo Real
                            </button>
                            <button type="button" wire:click="applyColorPreset('#064e3b', '#0d9488', '#ffffff')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white shadow-sm" style="background: linear-gradient(135deg, #064e3b, #0d9488);">
                                Esmeralda Campus
                            </button>
                            <button type="button" wire:click="applyColorPreset('#0c4a6e', '#0284c7', '#ffffff')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white shadow-sm" style="background: linear-gradient(135deg, #0c4a6e, #0284c7);">
                                Azul Universidad
                            </button>
                            <button type="button" wire:click="applyColorPreset('#7f1d1d', '#d97706', '#ffffff')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white shadow-sm" style="background: linear-gradient(135deg, #7f1d1d, #d97706);">
                                Vino & Oro
                            </button>
                            <button type="button" wire:click="applyColorPreset('#0f172a', '#334155', '#f8fafc')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white shadow-sm" style="background: linear-gradient(135deg, #0f172a, #334155);">
                                Ejecutivo Oscuro
                            </button>
                        </div>
                    </div>

                    <!-- 3. Textos del Banner (Opcionales) -->
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Título del Banner (Opcional)</label>
                            <input type="text" wire:model="bannerTitle" placeholder="Déjalo vacío si no deseas mostrar título..."
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Mensaje / Subtítulo del Banner (Opcional)</label>
                            <textarea wire:model="bannerSubtitle" rows="2" placeholder="Déjalo vacío si no deseas mostrar mensaje..."
                                class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                        </div>
                    </div>

                    <!-- 4. Disposición Multimedia: Individual, Collage, Cuadrícula o Carrusel -->
                    <div class="p-4 rounded-xl bg-indigo-50/60 border border-indigo-200 space-y-4">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                            3. Disposición del Banner (Individual, Collage, Cuadrícula o Carrusel)
                        </label>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <label class="flex flex-col items-center p-3 rounded-xl border-2 cursor-pointer text-xs font-extrabold transition {{ $bannerLayout === 'single' ? 'border-indigo-600 bg-white text-indigo-900 shadow-sm' : 'border-gray-200 bg-white/60 text-gray-600' }}">
                                <input type="radio" wire:model.live="bannerLayout" value="single" class="sr-only">
                                <span class="text-xl mb-1">🖼️</span>
                                <span>Individual</span>
                            </label>
                            <label class="flex flex-col items-center p-3 rounded-xl border-2 cursor-pointer text-xs font-extrabold transition {{ $bannerLayout === 'collage' ? 'border-indigo-600 bg-white text-indigo-900 shadow-sm' : 'border-gray-200 bg-white/60 text-gray-600' }}">
                                <input type="radio" wire:model.live="bannerLayout" value="collage" class="sr-only">
                                <span class="text-xl mb-1">🧩</span>
                                <span>Estilo Collage</span>
                            </label>
                            <label class="flex flex-col items-center p-3 rounded-xl border-2 cursor-pointer text-xs font-extrabold transition {{ $bannerLayout === 'grid' ? 'border-indigo-600 bg-white text-indigo-900 shadow-sm' : 'border-gray-200 bg-white/60 text-gray-600' }}">
                                <input type="radio" wire:model.live="bannerLayout" value="grid" class="sr-only">
                                <span class="text-xl mb-1">🔲</span>
                                <span>Cuadrícula</span>
                            </label>
                            <label class="flex flex-col items-center p-3 rounded-xl border-2 cursor-pointer text-xs font-extrabold transition {{ $bannerLayout === 'carousel' ? 'border-indigo-600 bg-white text-indigo-900 shadow-sm' : 'border-gray-200 bg-white/60 text-gray-600' }}">
                                <input type="radio" wire:model.live="bannerLayout" value="carousel" class="sr-only">
                                <span class="text-xl mb-1">🎠</span>
                                <span>Carrusel</span>
                            </label>
                        </div>

                        <!-- Tipo de Multimedia -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2">
                            <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border cursor-pointer text-xs font-bold transition {{ $bannerMediaType === 'none' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                <input type="radio" wire:model.live="bannerMediaType" value="none" class="sr-only">
                                <span>🚫 Sin Multimedia</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border cursor-pointer text-xs font-bold transition {{ $bannerMediaType === 'image' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                <input type="radio" wire:model.live="bannerMediaType" value="image" class="sr-only">
                                <span>🖼️ Imágenes</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border cursor-pointer text-xs font-bold transition {{ $bannerMediaType === 'gif' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                <input type="radio" wire:model.live="bannerMediaType" value="gif" class="sr-only">
                                <span>✨ GIFs Animados</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border cursor-pointer text-xs font-bold transition {{ $bannerMediaType === 'video' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                <input type="radio" wire:model.live="bannerMediaType" value="video" class="sr-only">
                                <span>🎬 Videos</span>
                            </label>
                        </div>

                        @if($bannerMediaType !== 'none')
                            <div class="space-y-3 pt-2">
                                <div class="bg-white p-3.5 rounded-xl border border-indigo-100">
                                    <label class="block text-xs font-extrabold text-indigo-900 mb-1">
                                        📁 Subir Una o Varias Imágenes, GIFs o Videos (para Individual, Collage, Cuadrícula o Carrusel)
                                    </label>
                                    <input type="file" wire:model="bannerGalleryUploads" multiple
                                        accept="image/*,video/mp4,video/webm,video/ogg"
                                        class="block w-full text-xs text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                                    <div wire:loading wire:target="bannerGalleryUploads,logoUpload" class="mt-2 text-xs font-bold text-indigo-700">
                                        ⏳ Subiendo archivo... Por favor espera un momento antes de guardar.
                                    </div>
                                    @error('bannerGalleryUploads.*') <span class="text-xs text-red-600 block mt-1">{{ $message }}</span> @enderror
                                    <p class="text-[11px] text-gray-500 mt-1">Se conserva la calidad y animación original de imágenes y GIFs (sin compresión). Puedes seleccionar varios archivos con <code>Ctrl</code>.</p>
                                </div>

                                <!-- Agregar elemento por URL -->
                                <div class="bg-white p-3.5 rounded-xl border border-indigo-100">
                                    <label class="block text-xs font-bold text-gray-700 mb-1">
                                        🔗 O añadir Imagen, GIF o Video de YouTube por Enlace (URL):
                                    </label>
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <select wire:model="newGalleryItemType" class="rounded-xl border-gray-300 text-xs font-bold sm:w-36">
                                            <option value="image">🖼️ Imagen</option>
                                            <option value="gif">✨ GIF</option>
                                            <option value="video">🎬 Video / YouTube</option>
                                        </select>
                                        <input type="text" wire:model="newGalleryItemUrl"
                                            placeholder="https://... (URL de imagen, .gif, .mp4 o YouTube)"
                                            class="flex-1 rounded-xl border-gray-300 text-xs">
                                        <button type="button" wire:click="addGalleryUrlItem"
                                            class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-extrabold shrink-0">
                                            ➕ Añadir al Banner
                                        </button>
                                    </div>
                                </div>

                                <!-- Galería actual cargada en el Banner -->
                                @if(count($bannerItems) > 0)
                                    <div class="bg-white p-3.5 rounded-xl border border-gray-200">
                                        <span class="text-xs font-extrabold text-gray-700 block mb-2">
                                            Elementos actuales en el Banner ({{ count($bannerItems) }}):
                                        </span>
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                            @foreach($bannerItems as $bIdx => $bItem)
                                                <div class="relative rounded-xl overflow-hidden border border-gray-200 bg-gray-100 h-20 group">
                                                    @if(($bItem['type'] ?? 'image') === 'video')
                                                        <div class="w-full h-full flex items-center justify-center bg-slate-900 text-white text-[11px] font-bold p-2 text-center">
                                                            🎬 Video #{{ $bIdx + 1 }}
                                                        </div>
                                                    @else
                                                        <img src="{{ $bItem['url'] ?? '' }}" class="w-full h-full object-cover">
                                                    @endif
                                                    <button type="button" wire:click="removeBannerItem({{ $bIdx }})"
                                                        class="absolute top-1 right-1 bg-red-600 hover:bg-red-700 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold shadow">
                                                        &times;
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t">
                        <button type="button" wire:click="$set('showBrandingModal', false)"
                            class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-xs font-bold">
                            Cancelar
                        </button>
                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveBranding,logoUpload,bannerGalleryUploads,bannerMediaUpload"
                            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-extrabold shadow-md">
                            <span wire:loading.remove wire:target="saveBranding,logoUpload,bannerGalleryUploads,bannerMediaUpload">💾 Guardar Diseño del Banner</span>
                            <span wire:loading wire:target="saveBranding,logoUpload,bannerGalleryUploads,bannerMediaUpload">⏳ Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
