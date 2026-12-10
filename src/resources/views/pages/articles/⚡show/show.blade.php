
<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Articles') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-3 lg:px-4">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="border rounded-md p-3">
                        <p>제목: {{$article->title}}</p>
                        <p>작성자: {{$article->user->nickname}}</p>
                        <p>조회수: {{$article->view_count}}</p>
                        <time datetime="{{ $article->created_at->toIso8601String() }}">{{ $article->created_at->locale('ko')->isoFormat('YYYY-MM-DD ddd H:mm') }}</time>
                        <hr class="my-3">
                        <p>{{$article->body}}</p>
                    </div>

                    <livewire:likes.like-button
                        likeable-type="article"
                        likeable-id="{{ $article->id }}"
                        initial-likes-count="{{ $article->likes()->count() }}"
                        :initial-liked="auth()->check() && $article->likes()->where('user_id', auth()->id())->exists()"
                    />

                    @canany(['update', 'delete'], $article)
                    <div class="flex items-center justify-end mt-3 space-x-2">
                        @can('update', $article)
                        <x-primary-button :href="route('articles.edit', $article)" wire:navigate>
                            {{ __('Edit') }}
                        </x-primary-button>
                        @endcan
                        @can('delete', $article)
                        <x-danger-button wire:click="deleteArticle" wire:confirm="정말로 이 글을 삭제하시겠습니까?">
                            {{ __('Delete') }}
                        </x-danger-button>
                        @endcan
                    </div>
                    @endcanany
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mt-8">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <!-- comment form -->
                    <livewire:comments.new :articleId="$article->id" />

                    <!-- comment list -->
                    <livewire:comments.list :articleId="$article->id" />
                </div>
            </div>
        </div>
    </div>
</div>