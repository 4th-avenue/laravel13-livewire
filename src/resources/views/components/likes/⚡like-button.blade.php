<?php

use App\Models\Article;
use App\Models\Comment;
use Livewire\Component;

new class extends Component
{
    public string $likeableType;
    public int $likeableId;
    public int $likesCount = 0;
    public bool $liked = false;

    public function mount(string $likeableType, int $likeableId, int $initialLikesCount, bool $initialLiked = false)
    {
        $this->likeableType = $likeableType;
        $this->likeableId = $likeableId;
        $this->likesCount = $initialLikesCount;
        $this->liked = $initialLiked;
    }

    public function toggleLike(bool $liked)
    {
        $userId = auth()->id();

        if (! $userId) {
            return redirect()->route('login');
        }

        $likeModel = $this->getLikeable();

        if ($this->liked) {
            $likeModel->likes()->where('user_id', $userId)->delete();
        } else {
            $likeModel->likes()->firstOrCreate(['user_id' => $userId]);
        }

        $this->liked = $liked;
    }

    protected function getLikeable()
    {
        $modelClass = match ($this->likeableType) {
            'article' => Article::class,
            'comment' => Comment::class,
        };

        return $modelClass::findOrFail($this->likeableId);
    }
};
?>

<script>
    if (!window.__likeFlushListenersBound) {
        window.__likeFlushListenersBound = true;

        const dispatchLikeFlush = (event = null) => {
            const flushEvent = new CustomEvent('like:flush', {
                cancelable: event?.type === 'beforeunload',
            });
            window.dispatchEvent(flushEvent);

            if (event?.type === 'beforeunload' && flushEvent.defaultPrevented) {
                event.preventDefault();
                event.returnValue = '';
            }
        };

        window.addEventListener('beforeunload', dispatchLikeFlush);
        window.addEventListener('pagehide', dispatchLikeFlush);
        document.addEventListener('livewire:navigating', dispatchLikeFlush);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                dispatchLikeFlush();
            }
        });

        document.addEventListener('click', (e) => {
            const a = e.target.closest('a');
            if (a && a.href && a.origin === window.location.origin) {
                dispatchLikeFlush();
            }
        });
    }
</script>

<div wire:ignore x-data="{
    liked: @js($liked),
    likesCount: @js($likesCount),
    originalLiked: @js($liked),
    timer: null,
    clickCount: 0,
    isLocked: false,
    unlockTimer: null,

    flush(e = null) {
        if (this.timer && this.liked !== this.originalLiked && e?.cancelable) {
            e.preventDefault();
        }

        if (this.timer) {
            clearTimeout(this.timer);
            this.timer = null;
        }

        if (this.liked !== this.originalLiked) {
            const nextLiked = this.liked;
            this.originalLiked = nextLiked;
            $wire.toggleLike(nextLiked);
        }
    },

    lockTemporarily: function () {
        this.isLocked = true;
        if (this.unlockTimer) {
            clearTimeout(this.unlockTimer);
        }
        this.unlockTimer = setTimeout(() => {
            this.isLocked = false;
            this.clickCount = 0;
            this.unlockTimer = null;
        }, 30000);
    },

    toggleLike() {
        if (this.isLocked) {
            return;
        }

        this.clickCount++;

        if (this.clickCount >= 7) {
            this.lockTemporarily();
            alert('비정상적인 활동을 감지했습니다. 의미 없는 좋아요의 저장과 취소를 반복할 경우 웹사이트 이용에 불이익을 받을 수 있습니다.');
            return;
        }

        this.liked = !this.liked;
        this.likesCount += this.liked ? 1 : -1;

        if (this.timer) {
            clearTimeout(this.timer);
        }

        this.timer = setTimeout(() => {
            this.flush();
        }, 5000);
    }
}"
@like:flush.window="flush($event)"
class="mt-4 flex justify-end">
    <button
        @click="toggleLike"
        :disabled="isLocked"
        :class="{ 'opacity-50 cursor-not-allowed': isLocked }"
        class="flex items-center space-x-2 text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-700 focus:outline-none hover:bg-gray-100 font-medium rounded-full text-sm px-5 py-2.5"
    >
        <div x-show="liked" x-cloak>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5 text-red-600">
                <path d="m11.645 20.91-.007-.003-.022-.012a15.247 15.247 0 0 1-.383-.218 25.18 25.18 0 0 1-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0 1 12 5.052 5.5 5.5 0 0 1 16.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 0 1-4.244 3.17 15.247 15.247 0 0 1-.383.219l-.022.012-.007.004-.003.001a.752.752 0 0 1-.704 0l-.003-.001Z" />
            </svg>
        </div>
        <div x-show="!liked" x-cloak>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 text-red-600">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
        </div>

        <span x-text="likesCount"></span>
    </button>
</div>