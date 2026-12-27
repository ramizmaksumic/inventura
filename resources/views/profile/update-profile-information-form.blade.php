<x-form-section submit="updateProfileInformation">
    <x-slot name="title">
        Lični podaci
    </x-slot>

    <x-slot name="description">
        Ažurirajte ime i email adresu svog naloga.
    </x-slot>

    <x-slot name="form">
        <!-- Profile Photo -->
        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
            <div x-data="{photoName: null, photoPreview: null}">
                <!-- Profile Photo File Input -->
                <input type="file" id="photo" class="hidden"
                            wire:model.live="photo"
                            x-ref="photo"
                            x-on:change="
                                    photoName = $refs.photo.files[0].name;
                                    const reader = new FileReader();
                                    reader.onload = (e) => {
                                        photoPreview = e.target.result;
                                    };
                                    reader.readAsDataURL($refs.photo.files[0]);
                            " />

                <x-label for="photo" value="Fotografija" />

                <!-- Current Profile Photo -->
                <div class="mt-2" x-show="! photoPreview">
                    <img src="{{ $this->user->profile_photo_url }}" alt="{{ $this->user->name }}" class="rounded-full size-20 object-cover">
                </div>

                <!-- New Profile Photo Preview -->
                <div class="mt-2" x-show="photoPreview" style="display: none;">
                    <span class="block rounded-full size-20 bg-cover bg-no-repeat bg-center"
                          x-bind:style="'background-image: url(\'' + photoPreview + '\');'">
                    </span>
                </div>

                <x-secondary-button class="mt-2 me-2" type="button" x-on:click.prevent="$refs.photo.click()">
                    Odaberite novu fotografiju
                </x-secondary-button>

                @if ($this->user->profile_photo_path)
                    <x-secondary-button type="button" class="mt-2" wire:click="deleteProfilePhoto">
                        Ukloni fotografiju
                    </x-secondary-button>
                @endif

                <x-input-error for="photo" class="mt-2" />
            </div>
        @endif

        <!-- Name -->
        <div>
            <x-label for="name" value="Ime" />
            <x-input id="name" type="text" class="mt-1.5" wire:model="state.name" required autocomplete="name" />
            <x-input-error for="name" class="mt-1.5" />
        </div>

        <!-- Email -->
        <div>
            <x-label for="email" value="Email adresa" />
            <x-input id="email" type="email" class="mt-1.5" wire:model="state.email" required autocomplete="username" />
            <x-input-error for="email" class="mt-1.5" />

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) && ! $this->user->hasVerifiedEmail())
                <p class="mt-2 font-ui text-caption text-muted">
                    Vaša email adresa nije potvrđena.

                    <button type="button" class="font-medium text-primary hover:underline" wire:click.prevent="sendEmailVerification">
                        Kliknite ovdje da ponovo pošaljete link za potvrdu.
                    </button>
                </p>

                @if ($this->verificationLinkSent)
                    <p class="mt-2 font-ui text-caption font-medium text-success">
                        Novi link za potvrdu je poslan na vašu email adresu.
                    </p>
                @endif
            @endif
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3" on="saved">
            Sačuvano.
        </x-action-message>

        <x-button wire:loading.attr="disabled" wire:target="photo">
            Sačuvaj
        </x-button>
    </x-slot>
</x-form-section>
