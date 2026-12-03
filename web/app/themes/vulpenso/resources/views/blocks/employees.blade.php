<x-section
  :id="$id"
  :pt="$pt"
  :pb="$pb"
  background_color="bg-dark"
>
  <div @class([
    $background_color => $background_color && $background_color !== 'bg-dark',
    'py-12 md:py-16 lg:py-20 xl:py-24 relative overflow-clip lg:mx-4 rounded-xl md:rounded-3xl' => $background_color !== 'bg-dark',
  ])> 
    <div class="container">
      {{-- Header --}}
      @if(($title && $content_items && in_array('title', $content_items)) || ($subtitle && $content_items && in_array('subtitle', $content_items)))
        <div class="flex flex-col gap-2 mb-8 md:mb-12" data-reveal-group>
          <x-content.subtitle
            :subtitle="$subtitle"
            :background="$background_color"
            :contentItems="$content_items"
          />
          <x-content.title
            :title="$title"
            :heading="$heading"
            split="false"
            :background="$background_color"
            :contentItems="$content_items"
          />
        </div>
      @endif

      {{-- Employees Grid --}}
      @if ($employees && count($employees) > 0)
        <div
          data-momentum-hover-init
          class="flex flex-wrap justify-start gap-8"
        >
          @foreach ($employees as $index => $employee)
            <div class="w-full sm:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.333rem)] relative">
              {{-- Employee Card --}}
              <div
                data-momentum-hover-element
                @if(!empty($employee['description']))
                  data-employee-modal-target="{{ $employee['id'] }}"
                  role="button"
                  tabindex="0"
                  aria-haspopup="dialog"
                  aria-label="Meer over {{ $employee['name'] }}"
                @endif
                @class([
                  'w-full relative',
                  'cursor-pointer' => !empty($employee['description']),
                ])
              >
                <div
                  data-momentum-hover-target
                  @class([
                    'employee-card group relative w-full rounded-3xl overflow-hidden',
                    'text-white' => $background_color === 'bg-dark',
                    'text-dark' => $background_color !== 'bg-dark',
                  ])
                >
                  {{-- Aspect ratio placeholder --}}
                  <div class="pt-[100%] md:pt-[150%]"></div>

                  {{-- Image (scale on hover — transitie op de wrapper, niet op de lazy-loaded img) --}}
                  @if($employee['thumbnail'])
                    <div class="absolute inset-0 overflow-hidden">
                      <div class="w-full h-full transition-transform duration-500 ease-out group-hover:scale-105">
                        {!! wp_get_attachment_image($employee['thumbnail'], 'large', false, [
                          'class'   => 'w-full h-full object-cover',
                          'loading' => 'lazy',
                        ]) !!}
                      </div>
                    </div>
                  @endif

                  {{-- Content overlay --}}
                  <div class="absolute inset-0 flex items-end justify-between gap-4 p-6 md:p-8 bg-gradient-to-t from-black/60 via-transparent to-transparent">
                    <div>
                      <h3 class="text-xl md:text-2xl font-medium leading-none text-white">
                        {{ $employee['name'] }}
                      </h3>
                      @if($employee['function'])
                        <p class="text-white/70 text-base mt-2">
                          {{ $employee['function'] }}
                        </p>
                      @endif
                    </div>
                    @if(!empty($employee['description']))
                      <x-arrow-button type="solid" class="shrink-0" aria-hidden="true" />
                    @endif
                  </div>
                </div>
              </div>

              {{-- Duurzaam Badge - show on 3rd card (index 2) --}}
              @if($index === 2)
                <div data-momentum-hover-element class="hidden md:block absolute z-10 size-24 lg:size-32 top-0 rotate-10 right-0 translate-x-1/2 -translate-y-1/2">
                  <div data-momentum-hover-target class="w-full h-full">
                    <img
                      src="{{ get_theme_file_uri('resources/images/duurzaam.svg') }}"
                      alt="Duurzaam ondernemen"
                      class="w-full h-auto rounded-full"
                    >
                  </div>
                </div>
              @endif
            </div>
          @endforeach
        </div>
      @else
        <p @class([
          'text-white/50' => $background_color === 'bg-dark',
          'text-dark/50' => $background_color !== 'bg-dark',
        ])>
          Nog geen medewerkers toegevoegd.
        </p>
      @endif
    </div>

    {{-- Employee Modals --}}
    @php
      $modalEmployees = collect($employees ?? [])->filter(fn ($e) => !empty($e['description']));
    @endphp
    @if($modalEmployees->isNotEmpty())
      <div
        data-employee-modal-group
        data-employee-modal-group-status="not-active"
        class="employees-modal fixed inset-0 z-[100] flex items-center justify-center p-4 md:p-6"
        role="dialog"
        aria-modal="true"
      >
        {{-- Overlay --}}
        <div data-employee-modal-close class="absolute inset-0 bg-black/60 cursor-pointer"></div>

        {{-- Stack: alle kaarten overlappen in dezelfde grid-cel zodat er soepel tussen kan worden getransitioned --}}
        <div class="employees-modal__stack relative w-full max-w-2xl max-h-full">
        @foreach ($modalEmployees as $employee)
          <div
            data-employee-modal="{{ $employee['id'] }}"
            data-employee-modal-status="not-active"
            class="employees-modal__card relative flex flex-col w-full max-h-[calc(100dvh-2rem)] md:max-h-[calc(100dvh-3rem)] overflow-hidden rounded-3xl bg-dark text-white"
          >
            {{-- Close button --}}
            <button
              type="button"
              data-employee-modal-close
              aria-label="Sluiten"
              class="absolute top-4 right-4 z-10 flex items-center justify-center cursor-pointer"
            >
              <div class="group size-9 bg-dark hover:bg-dark/80 text-primary rounded-lg grid place-items-center transition-colors duration-300">
                <svg class="stroke-current size-3.5 transition-transform duration-300 ease-in-out rotate-45 group-hover:-rotate-45" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M7 1V13M13 7H1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
              </div>
            </button>

            <div data-lenis-prevent class="min-h-0 overflow-y-auto overscroll-contain">
              {{-- Image --}}
              @if($employee['thumbnail'])
                <div class="relative pt-[62%] md:pt-[52%]">
                  {!! wp_get_attachment_image($employee['thumbnail'], 'large', false, [
                    'class'   => 'absolute inset-0 w-full h-full object-cover',
                    'loading' => 'lazy',
                  ]) !!}
                  <div class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-dark to-transparent"></div>
                </div>
              @endif

              {{-- Content --}}
              <div class="relative -mt-16 px-6 pt-6 pb-10 md:px-12 md:pt-8 md:pb-12 lg:px-16">
                <h2 class="text-3xl md:text-4xl font-medium leading-tight">
                  {{ $employee['name'] }}
                </h2>
                @if($employee['function'])
                  <p class="text-white/70 text-base md:text-lg mt-1">
                    {{ $employee['function'] }}
                  </p>
                @endif
                <div class="prose prose-invert max-w-none mt-6 prose-headings:text-white prose-headings:font-medium prose-strong:text-white prose-a:text-primary">
                  {!! $employee['description'] !!}
                </div>
              </div>
            </div>
          </div>
        @endforeach
        </div>
      </div>
    @endif
  </div>
</x-section>
