{{--
    Phase 01.8.8.5: restyled as a <x-ui.feedback.alert>, same condition and
    same full error list as before — call sites (login/forgot-password/
    reset-password/confirm-password/two-factor-challenge) are unchanged.
--}}
@if ($errors->any())
    <div {{ $attributes }}>
        <x-ui.feedback.alert variant="danger" title="Molimo ispravite sljedeće:">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.feedback.alert>
    </div>
@endif
