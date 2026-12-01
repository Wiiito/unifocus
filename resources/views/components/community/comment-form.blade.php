@props(['action', 'placeholder'])

<form method="POST" action="{{ $action }}" class="flex flex-col gap-2">
    @csrf
    <label for="comment-body" class="sr-only">{{ __('Comentário') }}</label>
    <x-textarea-input id="comment-body" name="body" rows="2" maxlength="2000" required class="block w-full"
        :placeholder="$placeholder">{{ old('body') }}</x-textarea-input>
    <x-input-error :messages="$errors->get('body')" />

    <div class="flex justify-end">
        <x-ui.button type="submit" class="!px-4 !py-1.5">
            <x-ui.icon name="send" size="text-lg" />
            {{ __('Comentar') }}
        </x-ui.button>
    </div>
</form>
