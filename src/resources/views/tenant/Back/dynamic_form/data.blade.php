@php
  // ===== Theme tokens (safe fallbacks) =====
  // Normalize: prefer flattened tokens; fallback to $theme[...]
  $surface = $surface ?? ($theme['surface'] ?? []);
  $neutral = $neutral ?? ($theme['neutral'] ?? []);
  $bg = $bg ?? ($theme['bg'] ?? []);
  $text = $text ?? ($theme['text'] ?? []);
  $ring = $ring ?? ($theme['ring'] ?? []);
  $border = $border ?? ($theme['border'] ?? []);
  $btn = $btn ?? ($theme['btn'] ?? null);
  $btnGhost = $btnGhost ?? ($theme['btnGhost'] ?? null);

  // ===== Theme tokens (safe fallbacks) =====
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $focusBorder500 = $focusBorder500 ?? ($border['500'] ?? 'focus:border-emerald-500');
  $focusRing200 = $focusRing200 ?? ($ring['200'] ?? 'focus:ring-emerald-200');

  $chipBg = $bg['50'] ?? 'bg-emerald-50';
  $chipText = $text['600'] ?? 'text-emerald-600';
  $chipRing = $ring['100'] ?? 'ring-emerald-100';

  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
  $btnGhostUi =
      ($btnGhost ?? 'rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50') . ' px-4 py-2';

  // accent name from chip background
  $accentControl = $accentControl ?? (preg_match('/bg-([a-z]+)-\d+/', $chipBg, $m) ? $m[1] : 'emerald');

  // Always interactive (no disabled)
  $disabled = null;

  /** @var \Illuminate\Support\Collection $fields */
  $fields = $form->fields ?? collect();
  // Base + final name helpers
  $baseName = static function ($f) {
      $key = trim((string) ($f->key ?? ''));
      if ($key !== '') {
          return $key;
      }

      $fromLabel = Str::slug((string) ($f->label ?? ''), '_');
      if ($fromLabel !== '') {
          return $fromLabel;
      }

      return 'field_' . $f->id; // final fallback
  };

  $inputName = static function ($f, $opts = []) use ($baseName) {
      $name = $baseName($f);
      if (!empty($opts['suffix'])) {
          $name .= '_' . $opts['suffix'];
      }
      if (!empty($opts['array'])) {
          $name .= '[]';
      }
      return $name;
  };
  $childrenByParent = $fields->groupBy('parent_field_id');

  $isInputType = static fn($t) => in_array(
      $t,
      ['text', 'textarea', 'number', 'select', 'radio', 'checkbox', 'date', 'email', 'tel', 'url', 'file', 'switch'],
      true,
  );
  $isDecorType = static fn($t) => in_array($t, ['divider', 'note', 'html'], true);

  $widthMap = [
      'full' => 'md:col-span-2',
      '1/2' => 'md:col-span-1',
      '1/3' => 'md:col-span-2 md:max-w-[33%]',
      '2/3' => 'md:col-span-2 md:max-w-[66%]',
      '1/4' => 'md:col-span-1 md:max-w-[25%]',
      '3/4' => 'md:col-span-2 md:max-w-[75%]',
  ];

  // meta helpers
  $m = static function ($item, $key, $default = null) {
      $meta = $item->meta ?? null;
      if (is_array($meta) && array_key_exists($key, $meta)) {
          return $meta[$key];
      }
      if (is_object($meta) && isset($meta->{$key})) {
          return $meta->{$key};
      }
      return $default;
  };
  $m2 = static function ($item, $path, $default = null) {
      $cur = $item->meta ?? null;
      foreach (explode('.', $path) as $p) {
          if (is_array($cur) && array_key_exists($p, $cur)) {
              $cur = $cur[$p];
              continue;
          }
          if (is_object($cur) && isset($cur->{$p})) {
              $cur = $cur->{$p};
              continue;
          }
          return $default;
      }
      return $cur;
  };

  // Normalize options
  $normOpts = static function ($options) {
      $out = [];
      foreach ((array) $options as $i => $opt) {
          if (is_string($opt)) {
              $out[] = ['label' => $opt, 'value' => $opt, 'id' => null];
          } elseif (is_object($opt) || is_array($opt)) {
              $o = (array) $opt;
              $out[] = [
                  'label' => $o['label'] ?? ($o['text'] ?? ($o['name'] ?? (string) ($o['value'] ?? ''))),
                  'value' => $o['value'] ?? ($o['id'] ?? ($o['label'] ?? '')),
                  'id' => $o['id'] ?? null,
              ];
          }
      }
      return $out;
  };

  $renderLeaf = null;
  $renderGroup = null;

  $renderLeaf = function ($f) use (
      $form,
      $disabled,
      $widthMap,
      $isInputType,
      $isDecorType,
      $childrenByParent,
      $m,
      $m2,
      $normOpts,
      $accentControl,
      $focusRing,
      $focusBorder500,
      $focusRing200,
      $btnGhostUi,
      $baseName,
      $inputName,
      $categories,
      $depts,
  ) {
      $id = 'df_' . $form->id . '_' . $f->id;
      $type = $f->type;
      $label = trim((string) ($f->label ?? ''));
      $required = !empty($f->required);

      // options, help, width
      $options = is_array($f->options) ? $f->options : (is_object($f->options) ? (array) $f->options : []);
      $opts = $normOpts($options);
      $help = $f->help ?? $m($f, 'help', '');
      $help = strtolower((string) $help) === 'null' ? '' : $help;
      $widthCls = $widthMap[$f->width ?? 'full'] ?? 'md:col-span-2';
      // 🛑 If no title (label) or NULL -> DO NOT render this input component
      // allow decorative components (divider/note/html) to pass through
      if (($label === '' || $label === 'NULL') && !in_array($type, ['divider', 'note', 'html'], true)) {
          return;
      }

      // decorative blocks
      if ($isDecorType($type)) {
          if ($type === 'divider') {
              echo '<hr class="my-6 border-gray-200">';
          } elseif ($type === 'note') {
              $content = $m($f, 'content', $label);
              echo '<div class="flex rounded-md border border-amber-200 bg-amber-50 p-4">';
              echo ' <svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-info mr-2 mt-0.5 h-5 w-5 shrink-0 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>';
              echo ' <p class="text-sm text-amber-800">' . nl2br(e($content)) . '</p>';
              echo '</div>';
          } elseif ($type === 'html') {
              echo '<div class="prose max-w-none">' . ($m($f, 'content', '') ?? '') . '</div>';
          }
          return;
      }

      if (!$isInputType($type)) {
          return;
      }

      // label wrap
      echo '<div class="' . $widthCls . '" data-field-label="' . e($label) . '">';
      if (strlen((string) $label)) {
          echo '<label class="mb-1 block text-sm font-medium leading-none" for="' . e($id) . '">';
          echo e($label);
          if ($required) {
              echo ' <span class="ml-0.5 text-red-600">*</span>';
          }
          echo '</label>';
      }

      $baseInput =
          'rounded-md border border-input bg-background px-3 py-2 text-sm ' .
          'ring-offset-background placeholder:text-muted-foreground ' .
          $focusRing .
          ' ' .
          $focusBorder500 .
          ' ' .
          $focusRing200;

      switch ($type) {
          case 'textarea':
              $rows = (int) $m($f, 'rows', 5);
              echo '<textarea ' .
                  $disabled .
                  ' id="' .
                  e($id) .
                  '"' .
                  ' name="' .
                  e($inputName($f)) .
                  '"' .
                  ' rows="' .
                  $rows .
                  '"' .
                  ' placeholder="' .
                  e($f->placeholder) .
                  '"' .
                  ' class="' .
                  $baseInput .
                  ' flex min-h-[80px] w-full"></textarea>';
              break;

          case 'select':
              $source = $m($f, 'options_source'); // meta: 'categories' or 'depts'

              if (
                  $source === 'categories' &&
                  isset($categories) &&
                  $categories instanceof \Illuminate\Support\Collection
              ) {
                  $options = $categories
                      ->map(
                          fn($c) => [
                              'label' => $c->category_name,
                              'value' => $c->category_name,
                          ],
                      )
                      ->toArray();
              } elseif ($source === 'depts' && isset($depts) && $depts instanceof \Illuminate\Support\Collection) {
                  $options = $depts
                      ->map(
                          fn($d) => [
                              'label' => $d->dept_name,
                              'value' => $d->dept_name,
                          ],
                      )
                      ->toArray();
              } else {
                  $options = is_array($f->options) ? $f->options : (is_object($f->options) ? (array) $f->options : []);
              }

              $opts = $normOpts($options);

              $placeholder = $m($f, 'placeholder', tenant_trans('data.select_dept'));
              $multiple = (bool) $m($f, 'multiple', false);

              echo '<select id="' .
                  e($id) .
                  '"' .
                  ' name="' .
                  e($inputName($f, ['array' => $multiple])) .
                  '"' .
                  ($multiple ? ' multiple' : '') .
                  ' class="' .
                  $baseInput .
                  ' flex h-10 w-full">';
              if ($placeholder !== '') {
                  echo '<option value="" selected disabled>' . e($placeholder) . '</option>';
              }
              foreach ($opts as $opt) {
                  $val = (string) ($opt['value'] ?? $opt['label']);
                  $lab = (string) ($opt['label'] ?? $opt['value']);
                  echo '<option value="' . e($val) . '">' . e($lab) . '</option>';
              }
              echo '</select>';
              break;

          case 'radio':
              $defVal = $m($f, 'default');
              $fieldName = $inputName($f);
              echo '<div class="mt-1 grid gap-2">';
              foreach ($opts as $i => $opt) {
                  $rid = $opt['id'] ?: $id . '_r' . $i;
                  $checked = isset($defVal) && (string) $defVal === (string) $opt['value'];
                  echo '<label for="' . e($rid) . '" class="flex cursor-pointer items-center gap-2">';
                  echo ' <input type="radio" id="' .
                      e($rid) .
                      '"' .
                      ' name="' .
                      e($fieldName) .
                      '"' .
                      ' value="' .
                      e($opt['value']) .
                      '" ' .
                      ($checked ? 'checked ' : '') .
                      'class="h-4 w-4 border-gray-300 text-' .
                      $accentControl .
                      '-600 focus:ring-' .
                      $accentControl .
                      '-500">';
                  echo ' <span class="text-sm">' . e($opt['label']) . '</span>';
                  echo '</label>';
              }
              echo '</div>';
              break;

          case 'checkbox':
              $arrayName = $inputName($f, ['array' => true]);
              echo '<div class="mt-1 space-y-2">';

              foreach ($opts as $i => $opt) {
                  $cid = $opt['id'] ?: $id . '_c' . $i;
                  $labelTxt = $opt['label'];
                  $valueTxt = $opt['value'];

                  $siblings = $childrenByParent[$f->parent_field_id] ?? collect();
                  $paired = $siblings->first(function ($ff) use ($f, $labelTxt, $valueTxt, $m) {
                      if ($ff->type !== 'number') {
                          return false;
                      }
                      $source = $m($ff, 'source');
                      $pwv = $m($ff, 'pairWithValue');
                      $pwl = $m($ff, 'pairWithLabel');
                      $pws = $m($ff, 'pairWith');
                      return $source === $f->key &&
                          ((isset($pwv) && (string) $pwv === (string) $valueTxt) ||
                              (isset($pwl) && (string) $pwl === (string) $labelTxt) ||
                              (isset($pws) &&
                                  ((string) $pws === (string) $valueTxt || (string) $pws === (string) $labelTxt)));
                  });

                  $unit = $paired ? $m($paired, 'unit') : null;
                  $defVal = $paired ? $m($paired, 'default') : null; // seeder 側で null にしている想定
                  $numId = $paired ? $cid . '_qty' : null;

                  echo '<div class="flex items-center gap-2"><input type="checkbox" id="' .
                      e($cid) .
                      '"' .
                      ' name="' .
                      e($arrayName) .
                      '"' .
                      ' value="' .
                      e($valueTxt) .
                      '"' .
                      ' class="js-paired-checkbox text-' .
                      $accentControl .
                      '-600' .
                      ' focus:ring-' .
                      $accentControl .
                      '-500 h-4 w-4 rounded-sm border-gray-300"';
                  if ($paired && $numId) {
                      echo ' data-qty-target="' . e($numId) . '"';
                  }
                  echo '>';

                  echo ' <label for="' . e($cid) . '" class="flex-1 text-sm">' . e($labelTxt) . '</label>';

                  if ($paired && $numId) {
                      // 数量入力：デフォルト値なし、初期は disabled
                      $qtyName = $inputName($paired, ['suffix' => 'qty']);
                      echo ' <input type="number" id="' .
                          e($numId) .
                          '"' .
                          ' name="' .
                          e($qtyName) .
                          '"' .
                          ' min="1"' .
                          ' disabled' .
                          ' class="js-paired-qty ' .
                          $baseInput .
                          ' h-10 w-20 text-right"' .
                          ' placeholder="' .
                          e(tenant_trans('data.quantity')) .
                          '">';

                      if ($unit) {
                          echo ' <span class="text-muted-foreground text-xs">' . e($unit) . '</span>';
                      }
                  }

                  echo '</div>';
              }

              echo '</div>';
              break;

          case 'number':
              $unit = $m($f, 'unit');
              echo '<div class="mt-1 flex items-center gap-2">';
              echo ' <input id="' .
                  e($id) .
                  '"' .
                  ' name="' .
                  e($inputName($f)) .
                  '"' .
                  ' type="number" min="0" placeholder="' .
                  e($f->placeholder) .
                  '"' .
                  ' class="' .
                  $baseInput .
                  ' h-10 w-28 text-right">';
              if ($unit) {
                  echo ' <span class="text-muted-foreground text-xs">' . e($unit) . '</span>';
              }
              echo '</div>';
              break;

          case 'date':
              echo '<div class="mt-1 flex items-center gap-2">';
              echo ' <svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-calendar text-muted-foreground h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
              echo ' <input id="' .
                  e($id) .
                  '" name="' .
                  e($inputName($f)) .
                  '" type="date" lang="' .
                  e(str_replace('_', '-', app()->getLocale())) .
                  '" class="' .
                  $baseInput .
                  ' flex h-10 w-full">';
              echo '</div>';
              if (strlen((string) $help)) {
                  echo '<p class="text-muted-foreground mt-1 text-xs">' . e($help) . '</p>';
              }
              echo '</div>';
              return;

          case 'file':
              $accept = $m($f, 'accept');
              $multiple = (bool) $m($f, 'multiple', false);
              // IMPORTANT: if multiple → use array-style name to match FormData builder
              $fileName = $inputName($f, ['array' => $multiple]);

              // an ID for the (hidden) input
              $inputId = $id . '_file';

              echo '<div class="mt-1 space-y-3">';

              // --- Dropzone (clickable, drag & drop) ---
              echo ' <div class="js-dropzone flex cursor-pointer flex-col items-center justify-center rounded-md border-2 border-dashed bg-gray-50 p-6 hover:bg-gray-100" data-input="' .
                  e($fileName) .
                  '">';
              echo ' <svg class="mb-2 h-8 w-8" viewBox="0 0 24 24" fill="none" aria-hidden="true">';
              echo ' <path d="M12 16V8m0 0-3 3m3-3 3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>';
              echo ' <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></rect>';
              echo ' </svg>';
              echo ' <p class="mb-1 text-sm text-gray-600">' . e(tenant_trans('data.text_002')) . '</p>';
              echo ' <p class="mb-2 text-xs text-gray-500">' . e(tenant_trans('data.text_003')) . '</p>';
              echo ' <span class="' . $btnGhostUi . '">' . e(tenant_trans('data.text_004')) . '</span>';
              echo ' </div>';

              // --- Actual input (hidden/visually hidden) ---
              echo ' <input id="' .
                  e($inputId) .
                  '" ' .
                  'name="' .
                  e($fileName) .
                  '" ' .
                  'type="file" ' .
                  ($accept ? 'accept="' . e($accept) . '" ' : '') .
                  ($multiple ? 'multiple ' : '') .
                  'class="sr-only">';

              // --- Preview container (JS fills this) ---
              echo ' <div class="js-file-preview" data-input="' . e($fileName) . '">';
              echo ' <p class="text-xs text-gray-500">' . e(tenant_trans('data.text_005')) . '</p>';
              echo ' </div>';

              echo '</div>';
              break;

          case 'switch':
              echo '<label class="mt-1 inline-flex cursor-pointer items-center gap-2">';
              echo ' <input id="' .
                  e($id) .
                  '"' .
                  ' name="' .
                  e($inputName($f)) .
                  '"' .
                  ' type="checkbox" class="peer sr-only">';
              echo ' <span class="peer-checked:bg-' .
                  $accentControl .
                  '-500 h-5 w-10 rounded-full bg-gray-300 transition"></span>';
              echo '</label>';
              break;

          default:
              $htmlType = match ($type) {
                  'email' => 'email',
                  'tel' => 'tel',
                  'url' => 'url',
                  default => 'text',
              };
              echo '<input id="' .
                  e($id) .
                  '"' .
                  ' name="' .
                  e($inputName($f)) .
                  '"' .
                  ' type="' .
                  $htmlType .
                  '"' .
                  ' placeholder="' .
                  e($f->placeholder) .
                  '"' .
                  ' class="' .
                  $baseInput .
                  ' flex h-10 w-full">';
              break;
      }

      if ($type !== 'date' && strlen((string) $help)) {
          echo '<p class="text-muted-foreground mt-1 text-xs">' . e($help) . '</p>';
      }
      echo '</div>';
  };

  $renderGroup = function ($g) use ($childrenByParent, $renderLeaf, $renderGroup, $m2) {
      $legend = $g->label ?? '';
      $cols = max(1, min(4, (int) $m2($g, 'layout.cols', 2)));

      echo '<div class="bg-card text-card-foreground shadow-2xs rounded-lg border" data-v0-t="card">';
      echo ' <div class="flex flex-col space-y-1.5 p-6">';
      if (strlen((string) $legend)) {
          echo ' <h3 class="text-sm font-medium leading-none tracking-tight">' . e($legend) . '</h3>';
      }
      echo ' </div>';
      echo ' <div class="p-6 pt-0">';
      echo ' <div class="md:grid-cols-' . $cols . ' grid grid-cols-1 gap-6">';
      foreach ($childrenByParent[$g->id] ?? collect() as $child) {
          if (in_array($child->type, ['fieldset', 'section'], true)) {
              $renderGroup($child);
          } else {
              $renderLeaf($child);
          }
      }
      echo ' </div>';
      echo ' </div>';
      echo '</div>';
  };
@endphp

<div class="mt-4">
  <div class="bg-card text-card-foreground shadow-2xs rounded-lg border" data-v0-t="card">
    {{-- Header --}}
    <div class="flex flex-col space-y-1.5 p-6">
      <h3 class="text-2xl font-semibold leading-none tracking-tight">{{ $form->name }}</h3>
      @if (!empty($form->description))
        <p class="text-muted-foreground text-sm">{{ $form->description }}</p>
      @endif
    </div>

    {{-- Body --}}
    <div class="space-y-6 p-6 pt-0">
      @php
        $top = $childrenByParent[null] ?? collect();

        $up = $top->filter(fn($f) => ($f->meta['placement'] ?? ($f->meta->placement ?? null)) === 'up');
        $upIds = $up->pluck('id')->all();

        $left = $top->filter(
            fn($g) => in_array($g->type, ['fieldset', 'section'], true) &&
                ($g->meta['placement'] ?? ($g->meta->placement ?? 'left')) === 'left',
        );

        $right = $top->filter(
            fn($g) => in_array($g->type, ['fieldset', 'section'], true) &&
                ($g->meta['placement'] ?? ($g->meta->placement ?? 'left')) === 'right',
        );

        $full = $top->filter(fn($f) => ($f->meta['placement'] ?? ($f->meta->placement ?? null)) === 'full');
        $fullIds = $full->pluck('id')->all();

        $bottom = $top->filter(
            fn($f) => !in_array($f->type, ['fieldset', 'section'], true) &&
                (($f->meta['placement'] ?? ($f->meta->placement ?? null)) === 'bottom' ||
                    in_array($f->key ?? '', ['notes', 'notice'], true) ||
                    in_array($f->label ?? '', ['その他・要望'], true)),
        );

        $bottomIds = $bottom->pluck('id')->all();

        $loose = $top->filter(
            fn($f) => !in_array($f->type, ['fieldset', 'section'], true) &&
                !in_array($f->id, $bottomIds, true) &&
                !in_array($f->id, $upIds, true) &&
                !in_array($f->id, $fullIds, true),
        );
      @endphp

      @if ($up->isNotEmpty())
        <div class="bg-card text-card-foreground shadow-2xs rounded-lg border border-amber-100 p-6">
          <div class="grid grid-cols-1 gap-6">
            @foreach ($up as $f)
              @if (in_array($f->type, ['fieldset', 'section'], true))
                {!! $renderGroup($f) !!}
              @else
                {!! $renderLeaf($f) !!}
              @endif
            @endforeach
          </div>
        </div>
      @endif

      <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="space-y-4">
          @foreach ($left as $g)
            {!! $renderGroup($g) !!}
          @endforeach

          @if ($loose->isNotEmpty())
            <div class="bg-card text-card-foreground shadow-2xs rounded-lg border border-gray-200 p-6">
              <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($loose as $f)
                  {!! $renderLeaf($f) !!}
                @endforeach
              </div>
            </div>
          @endif
        </div>

        <div class="space-y-4">
          @foreach ($right as $g)
            {!! $renderGroup($g) !!}
          @endforeach
        </div>
      </div>

      @if ($full->isNotEmpty())
        <div class="bg-card text-card-foreground shadow-2xs rounded-lg border border-sky-100 p-6">
          <div class="grid grid-cols-1 gap-6">
            @foreach ($full as $f)
              @if (in_array($f->type, ['fieldset', 'section'], true))
                {!! $renderGroup($f) !!}
              @else
                {!! $renderLeaf($f) !!}
              @endif
            @endforeach
          </div>
        </div>
      @endif

      @if ($bottom->isNotEmpty())
        <div class="bg-card text-card-foreground shadow-2xs rounded-lg border border-gray-200 p-6">
          <div class="grid grid-cols-1 gap-6">
            @foreach ($bottom as $f)
              {!! $renderLeaf($f) !!}
            @endforeach
          </div>
        </div>
      @endif

      {{-- Footer buttons --}}
      <div class="flex items-center justify-end gap-2 p-6 pt-0">
        <a class="{{ $btnGhostUi }}" href="{{ url()->previous() }}">{{ tenant_trans('data.cancel') }}</a>

        <button :disabled="isSubmitting"
          class="{{ $btnPrimary }} js-submit-request flex items-center justify-center gap-2" type="submit">
          <!-- Default icon/text -->
          <template x-if="!isSubmitting">
            <svg class="lucide lucide-megaphone h-4 w-4" fill="none" stroke-width="2" stroke="currentColor"
              viewBox="0 0 24 24">
              <path d="m3 11 18-5v12L3 14v-3z" />
              <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />
            </svg>
          </template>

          <template x-if="!isSubmitting">
            <span>{{ tenant_trans('data.text_006') }}</span>
          </template>

          <!-- Spinner -->
          <template x-if="isSubmitting">
            <svg class="h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24"
              xmlns="http://www.w3.org/2000/svg">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
              </circle>
              <path class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" fill="currentColor"></path>
            </svg>
          </template>

          <template x-if="isSubmitting">
            <span>{{ tenant_trans('data.text_007') }}</span>
          </template>
        </button>
      </div>

    </div>
  </div>
</div>
