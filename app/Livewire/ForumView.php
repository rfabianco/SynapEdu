<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Locked;
use App\Models\Forum;
use App\Models\ForumDiscussion;
use App\Models\ForumPost;
use App\Models\ActivityCompletion;
use App\Support\HtmlMediaOptimizer;
use Illuminate\Support\Facades\Auth;

class ForumView extends Component
{
    public Forum $forum;

    #[Locked]
    public bool $canManage = false;

    #[Locked]
    public ?int $selectedDiscussionId = null;

    // Nuevo tema de debate
    public bool $showNewTopicForm = false;
    public string $topicSubject = '';
    public string $topicMessage = '';

    // Respuesta a un tema
    public string $replyMessage = '';

    // Edición de descripción / tema principal del foro por docente
    public bool $isEditingForum = false;
    public string $editForumTitle = '';
    public string $editForumDescription = '';
    public string $editForumType = 'general';

    public function mount($forumId)
    {
        $this->forum = Forum::with(['course', 'activity.section'])
            ->findOrFail($forumId);

        $user = Auth::user();
        $this->canManage = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
        $course = $this->forum->course ?? $this->forum->activity?->section?->course;

        if (!$user->isSoftwareOwner() && $course && $course->institution_id !== $user->institution_id) {
            session()->flash('error', '⚠️ Acceso restringido: Este foro pertenece a otra institución.');
            return $this->redirectRoute('dashboard');
        }

        if (!$this->canManage) {
            $isEnrolled = $course && $course->is_published && $course->enrollments()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();

            if (!$isEnrolled) {
                session()->flash('error', '⚠️ Acceso restringido: No estás matriculado en este curso.');
                return $this->redirectRoute('dashboard');
            }
        }

        $this->editForumTitle = $this->forum->activity?->title ?? $this->forum->name;
        $this->editForumDescription = $this->forum->activity?->description ?? $this->forum->description ?? '';
        $this->editForumType = $this->forum->type ?: 'general';
    }

    public function toggleEditForum()
    {
        if (!$this->canManage) {
            abort(403);
        }
        $this->isEditingForum = !$this->isEditingForum;
    }

    public function saveForumDetails()
    {
        if (!$this->canManage) {
            abort(403);
        }
        $this->validate([
            'editForumTitle' => 'required|string|min:3|max:255',
            'editForumType'  => 'required|in:general,news,q_and_a',
        ]);

        $cleanDesc = HtmlMediaOptimizer::clean(
            $this->editForumDescription,
            $this->forum->course?->institution_id
        );

        $this->forum->update([
            'name'        => trim($this->editForumTitle),
            'description' => $cleanDesc,
            'type'        => $this->editForumType,
        ]);

        if ($this->forum->activity) {
            $this->forum->activity->update([
                'title'       => trim($this->editForumTitle),
                'description' => $cleanDesc,
            ]);
        }

        $this->forum->refresh();
        $this->isEditingForum = false;
        session()->flash('status', '✅ Datos y consigna del foro actualizados.');
    }

    public function createDiscussion()
    {
        $this->validate([
            'topicSubject' => 'required|string|min:3|max:255',
            'topicMessage' => 'required|string|min:3',
        ]);

        $user = Auth::user();
        $course = $this->forum->course;

        $discussion = ForumDiscussion::create([
            'forum_id'  => $this->forum->id,
            'user_id'   => $user->id,
            'name'      => trim($this->topicSubject),
            'is_pinned' => false,
            'is_locked' => false,
        ]);

        ForumPost::create([
            'discussion_id' => $discussion->id,
            'user_id'       => $user->id,
            'subject'       => trim($this->topicSubject),
            'message'       => HtmlMediaOptimizer::clean($this->topicMessage, $course?->institution_id),
        ]);

        $this->markForumCompleted($user->id);

        $this->reset(['topicSubject', 'topicMessage', 'showNewTopicForm']);
        $this->selectedDiscussionId = $discussion->id;
        session()->flash('status', '✅ Tema de debate publicado en el foro.');
    }

    public function selectDiscussion(?int $discussionId)
    {
        $this->selectedDiscussionId = $discussionId;
        $this->replyMessage = '';
    }

    public function postReply()
    {
        if (!$this->selectedDiscussionId) {
            return;
        }

        $discussion = ForumDiscussion::where('forum_id', $this->forum->id)->findOrFail($this->selectedDiscussionId);
        if ($discussion->is_locked && !$this->canManage) {
            session()->flash('error', '🔒 Este tema de debate está cerrado.');
            return;
        }

        $this->validate([
            'replyMessage' => 'required|string|min:2',
        ]);

        $user = Auth::user();
        ForumPost::create([
            'discussion_id' => $discussion->id,
            'user_id'       => $user->id,
            'subject'       => 'Re: ' . $discussion->name,
            'message'       => HtmlMediaOptimizer::clean($this->replyMessage, $this->forum->course?->institution_id),
        ]);

        $discussion->touch();
        $this->markForumCompleted($user->id);

        $this->replyMessage = '';
        session()->flash('status', '💬 Respuesta publicada.');
    }

    public function togglePin(int $discussionId)
    {
        if (!$this->canManage) {
            abort(403);
        }
        $discussion = ForumDiscussion::where('forum_id', $this->forum->id)->findOrFail($discussionId);
        $discussion->update(['is_pinned' => !$discussion->is_pinned]);
    }

    public function toggleLock(int $discussionId)
    {
        if (!$this->canManage) {
            abort(403);
        }
        $discussion = ForumDiscussion::where('forum_id', $this->forum->id)->findOrFail($discussionId);
        $discussion->update(['is_locked' => !$discussion->is_locked]);
    }

    public function deleteDiscussion(int $discussionId)
    {
        $discussion = ForumDiscussion::where('forum_id', $this->forum->id)->findOrFail($discussionId);
        if (!$this->canManage && $discussion->user_id !== Auth::id()) {
            abort(403);
        }
        $discussion->delete();
        if ($this->selectedDiscussionId === $discussionId) {
            $this->selectedDiscussionId = null;
        }
        session()->flash('status', '🗑️ Tema eliminado.');
    }

    protected function markForumCompleted(int $userId): void
    {
        if ($this->forum->activity) {
            ActivityCompletion::updateOrCreate(
                [
                    'course_activity_id' => $this->forum->activity->id,
                    'user_id'            => $userId,
                ],
                [
                    'is_completed' => true,
                    'completed_at' => now(),
                ]
            );
        }
    }

    public function render()
    {
        $discussions = ForumDiscussion::with(['author', 'posts.author'])
            ->where('forum_id', $this->forum->id)
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->get();

        $activeDiscussion = $this->selectedDiscussionId
            ? $discussions->firstWhere('id', $this->selectedDiscussionId)
            : null;

        return view('livewire.forum-view', [
            'course'           => $this->forum->course ?? $this->forum->activity?->section?->course,
            'activity'         => $this->forum->activity,
            'discussions'      => $discussions,
            'activeDiscussion' => $activeDiscussion,
        ]);
    }
}
