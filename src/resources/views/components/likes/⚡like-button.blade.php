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

    public function toggleLike()
    {
        $userId = auth()->id();

        if (! $userId) {
            return redirect()->route('login');
        }

        $likeModel = $this->getLikeable();

        if ($this->liked) {
            $likeModel->likes()->where('user_id', $userId)->delete();
            $this->likesCount = max(0, $this->likesCount - 1);
            $this->liked = false;
        } else {
            $likeModel->likes()->firstOrCreate(['user_id' => $userId]);
            $this->likesCount++;
            $this->liked = true;
        }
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

<div class="mt-4 flex justify-end">
    <button wire:click="toggleLike" class="flex items-center space-x-2 text-gray-600 bg-white border border-gray-200 focus:outline-none hover:bg-gray-100 font-medium rounded-full text-sm px-5 py-2.5">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 text-red-600">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
        </svg>
        <div>
            {{ $likesCount }}
        </div>
    </button>
</div>