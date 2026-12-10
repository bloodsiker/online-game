<div id="character-tutorial-highlight" aria-hidden="true" hidden></div>
<section id="character-tutorial" popover="manual" role="dialog" aria-labelledby="character-tutorial-title"
         data-finish-url="{{ route('game.tutorial.character.finish') }}"
         data-error="{{ __('character_tutorial.error') }}" hidden>
    <h2 id="character-tutorial-title">{{ __('character_tutorial.title') }}</h2>
    <p data-step="menu" hidden>{{ __('character_tutorial.menu') }}</p>
    <p data-step="submenu" hidden>{{ __('character_tutorial.submenu') }}</p>
    <p data-step="allocate" hidden>{{ __('character_tutorial.allocate') }}</p>
    <p data-step="points" hidden>{{ __('character_tutorial.points') }}</p>
    <p data-step="view" hidden>{{ __('character_tutorial.view') }}</p>
    <p data-step="done" hidden>{{ __('character_tutorial.done') }}</p>
    <p data-tutorial-status role="status"></p>
    <div class="character-tutorial__actions">
        <button type="button" data-action="open" hidden>{{ __('character_tutorial.open') }}</button>
        <button type="button" data-action="finish" hidden>{{ __('character_tutorial.finish') }}</button>
        <button type="button" data-action="later">{{ __('character_tutorial.later') }}</button>
        <button type="button" data-action="skip">{{ __('character_tutorial.skip') }}</button>
    </div>
</section>
<button type="button" id="character-tutorial-resume" hidden>{{ __('character_tutorial.resume') }}</button>
