<x-section
  :id="$id"
  :pt="$pt"
  :pb="$pb"
  background_color="bg-dark"
>
  <div class="container relative z-10">
    <div class="mx-auto max-w-2xl flex flex-col gap-8 md:gap-10">
      {{-- Wizard voortgang --}}
      <ol class="flex items-center w-full max-w-md text-white" aria-label="Voortgang">
        {{-- Stap 1: voltooid --}}
        <li class="flex items-center gap-2 shrink-0">
          <span class="flex items-center justify-center w-7 h-7 rounded-full bg-primary text-dark text-sm font-semibold" aria-hidden="true">✓</span>
          <span class="text-sm md:text-base font-medium">Gegevens</span>
        </li>
        {{-- Verbinding (voltooid) --}}
        <li class="flex-1 h-0.5 mx-3 bg-primary rounded-full" aria-hidden="true"></li>
        {{-- Stap 2: actief --}}
        <li class="flex items-center gap-2 shrink-0" aria-current="step">
          <span class="flex items-center justify-center w-7 h-7 rounded-full border-2 border-primary text-primary text-sm font-semibold" aria-hidden="true">2</span>
          <span class="text-sm md:text-base font-medium">Ketelinfo</span>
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
