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
      <div class="md:grid md:grid-cols-3 gap-8 lg:gap-16" x-data="{
        closeOthers(id) {
            $dispatch('close-others', { id })
        }
      }">
        <div data-reveal-group class="md:col-span-1 flex flex-col gap-4 items-start">
          <x-content.subtitle
            :subtitle="$subtitle"
            :content-items="$content_items"
            :background="$background_color"
          />
          <x-content.title
            :title="$title"
            :heading="$heading"
            class="max-w-xl text-xl xl:text-3xl"
            :background="$background_color"
            :content-items="$content_items"
          />
          <x-content.text
            :content="$content"
            class="xl:max-w-xl lg:prose-lg prose"
            :background="$background_color"
            :content-items="$content_items"
          />
          <div class="flex justify-start">
            <x-content.buttons
              :buttons="$buttons"
              :content-items="$content_items"
            />
          </div>
        </div>
        <div
          data-reveal-group
          @class([
            'md:col-span-2 flex flex-col items-start w-full mt-8 md:mt-0 gap-4',
          ])
        >
          @foreach ($vacancies as $index => $item)
            <div @class([
              'rounded-2xl overflow-clip relative w-full',
              'border border-white/7 bg-white/3' => $background_color === 'bg-dark' || !$background_color,
              'border border-light bg-white' => $background_color === 'bg-light',
              'border border-white bg-light' => $background_color === 'bg-white',
            ])>
              @include('components.question', [
                  'question' => $item['title'],
                  'answer' => $item['content'],
                  'bg' => $background_color ?: 'bg-dark',
                  'index' => $index,
                  'isFirst' => $loop->first,
              ])
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</x-section>
