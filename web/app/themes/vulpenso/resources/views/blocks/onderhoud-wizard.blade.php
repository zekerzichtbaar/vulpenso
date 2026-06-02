<x-section
  :id="$id"
  :pt="$pt"
  :pb="$pb"
  background_color="bg-dark"
>
  <div class="container relative z-10">
    <div class="mx-auto max-w-2xl flex flex-col gap-8 md:gap-10">
      {{-- Wizard voortgang --}}
      <ol class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm md:text-base font-medium text-white" aria-label="Voortgang">
        <li class="flex items-center gap-2 text-primary">
          <span aria-hidden="true">✓</span>
          <span>1. Gegevens</span>
        </li>
        <li aria-hidden="true" class="opacity-40">›</li>
        <li class="flex items-center gap-2" aria-current="step">
          <span class="font-semibold">2. Ketelinfo</span>
        </li>
        <li aria-hidden="true" class="opacity-40">›</li>
        <li class="flex items-center gap-2 opacity-40">
          <span>3. Klaar</span>
        </li>
      </ol>

      {{-- Heading --}}
      <div class="flex flex-col gap-4">
        <x-content.subtitle
          :subtitle="$subtitle"
          :contentItems="$content_items"
          :background="$background_color"
        />
        <x-content.title
          :title="$title"
          :heading="$heading"
          :contentItems="$content_items"
          :background="$background_color"
        />
        <x-content.text
          :content="$content"
          :contentItems="$content_items"
          :background="$background_color"
          class="max-w-full"
        />
      </div>

      {{-- Stap 2 formulier --}}
      @if($gravity_form_id)
        <div class="form-dark border bg-white/3 border-white/7 rounded-xl lg:rounded-3xl p-6 md:p-8 lg:p-10">
          {!! gravity_form($gravity_form_id, false, false, false, null, true, 0, false) !!}
        </div>
      @else
        <p class="text-sm opacity-60">Selecteer een Gravity Form in de blokinstellingen.</p>
      @endif
    </div>
  </div>
</x-section>
