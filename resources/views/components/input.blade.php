@props(['disabled' => false])

{{--
    Phase 01.8.8.5: thin delegate onto <x-ui.forms.input>, see label.blade.php.

    Phase 01.8.8.5 Regression Fix: this used to read
    `<x-ui.forms.input @if($disabled) disabled @endif {{ $attributes }} />`.
    A bare @if/@endif directive sitting inline among a self-closing Blade
    component tag's attributes breaks Blade's ComponentTagCompiler tag
    regex, so <x-ui.forms.input> was silently left uncompiled — it leaked
    into the final HTML as literal, inert text instead of a real <input>
    element (confirmed via Blade::compileString(), see
    docs/phases/PHASE_01_8_8_5_AUTH_PROFILE_REPORT.md "Regression Fix").
    Passing :disabled="$disabled" as a plain dynamic attribute avoids any
    directive inside the tag — Laravel's ComponentAttributeBag already
    omits false/null attributes and renders a true one bare, which is
    exactly the previous @if/@endif's behaviour.
--}}
<x-ui.forms.input :disabled="$disabled" {{ $attributes }} />
