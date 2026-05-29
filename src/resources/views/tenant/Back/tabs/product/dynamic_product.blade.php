@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $inputBg = $isDark ? "bg-{$hue}-950/40" : 'bg-white';
@endphp
<td
  :class="[
      col._alignRight ? 'text-right' : 'text-left',
      product?.rejected === true ? '{{ $isDark ? 'bg-gray-800' : 'bg-gray-300' }}' : '',
  ]"
  :style="colWidths[i] ? `width:${colWidths[i]}px` : ''" class="{{ $subtleText }} whitespace-nowrap px-6 py-3">

  <!-- image -->
  <template x-if="col.type === 'image'">
    <div>
      <template x-if="getCell(col, product)">
        <img :src="imageUrl(getCell(col, product).path ?? getCell(col, product), getCell(col, product).dt)"
          alt="thumbnail"
          class="{{ $panelBorder }} h-24 w-24 min-w-[6rem] rounded-sm border border-gray-200 bg-white object-contain p-0.5" />
      </template>
      <template x-if="!getCell(col, product)">
        <span x-text="col.empty ?? 'なし'"></span>
      </template>
    </div>
  </template>

  <!-- image-list -->
  <template x-if="col.type === 'image-list'">
    <div class="flex flex-wrap items-center gap-2">
      <template :key="ii" x-for="(img, ii) in getCell(col, product)">
        <img
          :src="typeof img === 'object'
              ?
              imageUrl(img.path, img.dt) :
              imageUrl(img, null)"
          class="{{ $panelBorder }} h-24 w-24 min-w-[6rem] rounded-sm border border-gray-200 bg-white object-contain p-0.5" />
      </template>
      <template x-if="!(getCell(col, product) || []).length">
        <span x-text="col.empty ?? 'なし'"></span>
      </template>
    </div>
  </template>

  <!-- image-at -->
  <template x-if="col.type === 'image-at'">
    <div>
      <template x-if="getCell(col, product)">
        <img
          :src="(() => {
              const cell = getCell(col, product);
              const item = Array.isArray(cell) ? cell[col.index ?? 0] : cell;
              return typeof item === 'object' ?
                  imageUrl(item.path, item.dt) :
                  imageUrl(item, null);
          })()"
          class="{{ $panelBorder }} h-32 w-32 min-w-[6rem] rounded-sm border border-gray-200 bg-white object-contain p-0.5" />
      </template>
      <template x-if="!getCell(col, product)">
        <span x-text="col.empty ?? 'なし'"></span>
      </template>
    </div>
  </template>

  <!-- image-latest -->
  <template x-if="col.type === 'image-latest'">
    <div>
      <template x-if="getCell(col, product)">
        <img
          :src="(() => {
              const cell = getCell(col, product);
              const item = Array.isArray(cell) ? cell.at(-1) : cell;
              return typeof item === 'object' ?
                  imageUrl(item.path, item.dt) :
                  imageUrl(item, null);
          })()"
          class="{{ $panelBorder }} h-32 w-32 min-w-[6rem] rounded-sm border border-gray-200 bg-white object-contain p-0.5" />
      </template>
      <template x-if="!getCell(col, product)">
        <span x-text="col.empty ?? 'なし'"></span>
      </template>
    </div>
  </template>

  <!-- list -->
  <template x-if="col.type === 'list'">
    <div class="space-y-2">
      <template :key="'grp-' + gi"
        x-for="(grp, gi) in chunk(
 Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : []),
 Number(col.split_list_into || 0)
 )">

        <div>
          <!-- Optional group header -->
          <template x-if="Number(col.split_list_into || 0) > 0 && col.split_header_fmt">
            <div class="{{ $mutedText }} mb-1 text-xs"
              x-text="col.split_header_fmt
 .replace('{label}', col.label || '')
 .replace('{n}', (gi + 1))">
            </div>
          </template>

          <ul class="space-y-1 pl-5">
            <template :key="'row-' + gi + '-' + i" x-for="(item, i) in grp">
              <li class="relative pl-4 text-sm leading-snug">
                <!-- colored bullets -->
                <span :class="i % 3 === 0 ? 'bg-sky-500' : (i % 3 === 1 ? 'bg-emerald-500' : 'bg-amber-500')"
                  class="absolute left-0 top-1.5 block h-2 w-2 rounded-full">
                </span>
                <span x-text="$store.global.get_table(item, col.textKey || 'name') ?? (col.empty ?? '未設定')">
                </span>
              </li>
            </template>
          </ul>
        </div>
      </template>
    </div>
  </template>
  <!-- list-currency -->
  <template x-if="col.type === 'list-currency'">
    <div class="space-y-2">
      <template :key="'grp-' + gi"
        x-for="(grp, gi) in chunk(
 Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : []),
 Number(col.split_list_into || 0)
 )">

        <div>
          <!-- Optional group header -->
          <template x-if="Number(col.split_list_into || 0) > 0 && col.split_header_fmt">
            <div class="{{ $mutedText }} mb-1 text-xs"
              x-text="col.split_header_fmt
 .replace('{label}', col.label || '')
 .replace('{n}', (gi + 1))">
            </div>
          </template>

          <ul class="space-y-1 pl-5">
            <template :key="'row-' + gi + '-' + i" x-for="(item, i) in grp">
              <li class="relative pl-4 text-sm leading-snug">
                <span :class="i % 3 === 0 ? 'bg-sky-500' : (i % 3 === 1 ? 'bg-emerald-500' : 'bg-amber-500')"
                  class="absolute left-0 top-1.5 block h-2 w-2 rounded-full">
                </span>
                <span class="inline-block w-full text-right tabular-nums"
                  x-text="fmtCurrency($store.global.get_table(item, col.textKey || 'price'))">
                </span>
              </li>
            </template>
          </ul>
        </div>
      </template>

      <template
        x-if="!(Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : [])).length">
        <span x-text="col.empty ?? '-'"></span>
      </template>
    </div>
  </template>

  <!-- badge -->
  <template x-if="col.type === 'badge'">
    <div>
      <template :key="i"
        x-for="(item, i) in (Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : []))">
        <span :class="typeof col.classFunction === 'function' ? col.classFunction(item) : ''"
          class="mr-1 inline-block rounded-full px-2 py-1 text-xs" x-text="item">
        </span>
      </template>
      <template
        x-if="!(Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : [])).length">
        <span x-text="col.empty ?? '-'"></span>
      </template>
    </div>
  </template>

  <!-- latest -->
  <template x-if="col.type === 'latest'">
    <div>
      <template x-if="(Array.isArray(getCell(col, product)) ? getCell(col, product) : []).length">
        <span
          x-text="$store.global.get_table(
 (Array.isArray(getCell(col, product)) ? getCell(col, product) : []).at(-1),
 col.textKey || '-'
 ) ?? (col.empty ?? '-')">
        </span>
      </template>
      <template x-if="!(Array.isArray(getCell(col, product)) ? getCell(col, product) : []).length">
        <span x-text="col.empty ?? '-'"></span>
      </template>
    </div>
  </template>

  <!-- list-multi -->
  <template x-if="col.type === 'list-multi'">
    <div>
      <template x-if="(Array.isArray(getCell(col, product)) ? getCell(col, product) : []).length">
        <ul class="space-y-1 pl-5">
          <template :key="rIdx"
            x-for="(row, rIdx) in (Array.isArray(getCell(col, product)) ? getCell(col, product) : [])">
            <li class="relative pl-4 text-sm leading-snug">
              <span :class="rIdx % 3 === 0 ? 'bg-sky-500' : (rIdx % 3 === 1 ? 'bg-emerald-500' : 'bg-amber-500')"
                class="absolute left-0 top-1.5 block h-2 w-2 rounded-full">
              </span>
              <template :key="rIdx + '-' + i" x-for="(key, i) in (col.textKeys || [])">
                <span class="block" x-text="$store.global.get_table(row, key)"></span>
              </template>
            </li>
          </template>
        </ul>
      </template>
      <template x-if="!(Array.isArray(getCell(col, product)) ? getCell(col, product) : []).length">
        <span x-text="col.empty ?? '-'"></span>
      </template>
    </div>
  </template>

  <!-- count -->
  <template x-if="col.type === 'count'">
    <span
      x-text="Array.isArray(getCell(col, product)) && getCell(col, product).length ? getCell(col, product).length : (col.empty ?? '-')">
    </span>
  </template>

  <!-- list-filtered -->
  <template x-if="col.type === 'list-filtered'">
    <div>
      <template x-if="(Array.isArray(getCell(col, product)) ? getCell(col, product) : []).length">
        <ul class="space-y-1 pl-5">
          <template :key="i"
            x-for="(item, i) in (() => {
 const list = Array.isArray(getCell(col, product)) ? getCell(col, product) : [];
 if (col.filter === 'supplier') {
 return list.filter(u => u?.supplier_supplier_id !== null);
 } else if (col.filter === 'normal') {
 return list.filter(u => u?.supplier_supplier_id === null);
 }
 return list;
 })()">
            <li class="relative space-y-0.5 pl-4 text-sm leading-snug">
              <span :class="i % 3 === 0 ? 'bg-sky-500' : (i % 3 === 1 ? 'bg-emerald-500' : 'bg-amber-500')"
                class="absolute left-0 top-1.5 block h-2 w-2 rounded-full">
              </span>

              <!-- Approved / Rejected (normal) -->
              <template x-if="col.filter === 'normal' && (item?.status_status_id === col.approvedStatusId)">
                <span
                  class="{{ $isDark ? 'bg-emerald-900/40 text-emerald-400 ring-emerald-800/60' : 'bg-emerald-50 text-emerald-700 ring-emerald-100' }} rounded-md px-2 py-0.5 text-xs font-medium ring-1"
                  x-text="$store.global.get_table(item, 'status.status')"></span>
              </template>
              <template x-if="col.filter === 'normal' && (item?.status_status_id === col.rejectedStatusId)">
                <span
                  class="{{ $isDark ? 'bg-rose-900/40 text-rose-400 ring-rose-800/60' : 'bg-rose-50 text-rose-700 ring-rose-100' }} rounded-md px-2 py-0.5 text-xs font-medium ring-1"
                  x-text="$store.global.get_table(item, 'status.status')"></span>
              </template>

              <!-- Approved / Rejected (supplier) -->
              <template x-if="col.filter === 'supplier' && (item?.status_status_id === col.SupplierapprovedStatusId)">
                <span
                  class="{{ $isDark ? 'bg-emerald-900/40 text-emerald-400 ring-emerald-800/60' : 'bg-emerald-50 text-emerald-700 ring-emerald-100' }} rounded-md px-2 py-0.5 text-xs font-medium ring-1"
                  x-text="$store.global.get_table(item, 'status.status')"></span>
              </template>
              <template x-if="col.filter === 'supplier' && (item?.status_status_id === col.SupplierrejectedStatusId)">
                <span
                  class="{{ $isDark ? 'bg-rose-900/40 text-rose-400 ring-rose-800/60' : 'bg-rose-50 text-rose-700 ring-rose-100' }} rounded-md px-2 py-0.5 text-xs font-medium ring-1"
                  x-text="$store.global.get_table(item, 'status.status')"></span>
              </template>

              <!-- Current user -->
              <template x-if="item?.user_id === col.currentUserId">
                <span
                  class="{{ $isDark ? 'bg-indigo-900/40 text-indigo-400 ring-indigo-800/60' : 'bg-indigo-50 text-indigo-700 ring-indigo-100' }} rounded-md px-2 py-0.5 text-xs font-medium ring-1">{{ tenant_trans('dynamic_product.text_001') }}</span>
              </template>

              <!-- Extra info when decided -->
              <template
                x-if="[col.approvedStatusId, col.rejectedStatusId, col.SupplierrejectedStatusId, col.SupplierapprovedStatusId].includes(item?.status_status_id)">
                <div>
                  <div x-text="$store.global.get_table(item, 'user.login_id')"></div>
                  <div x-text="new Date($store.global.get_table(item, 'updated_at')).toLocaleString('ja-JP')">
                  </div>
                </div>
              </template>
            </li>
          </template>
        </ul>
      </template>
      <template x-if="!(Array.isArray(getCell(col, product)) ? getCell(col, product) : []).length">
        <span x-text="col.empty ?? '-'"></span>
      </template>
    </div>
  </template>
  <!-- list-day -->
  <template x-if="col.type === 'list-day'">
    <div class="space-y-2">
      <template :key="'grp-' + gi"
        x-for="(grp, gi) in chunk(
 Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : []),
 Number(col.split_list_into || 0)
 )">

        <div>
          <!-- Optional group header -->
          <template x-if="Number(col.split_list_into || 0) > 0 && col.split_header_fmt">
            <div class="{{ $mutedText }} mb-1 text-xs"
              x-text="col.split_header_fmt
 .replace('{label}', col.label || '')
 .replace('{n}', (gi + 1))">
            </div>
          </template>

          <ul class="space-y-1 pl-5">
            <template :key="'row-' + gi + '-' + i" x-for="(item, i) in grp">
              <li class="relative pl-4 text-sm leading-snug">
                <span :class="i % 3 === 0 ? 'bg-sky-500' : (i % 3 === 1 ? 'bg-emerald-500' : 'bg-amber-500')"
                  class="absolute left-0 top-1.5 block h-2 w-2 rounded-full">
                </span>
                <span class="inline-block w-full text-right tabular-nums"
                  x-text="(() => {
 const v = $store.global.get_table(item, col.textKey || 'max_day');
 const n = Number(v);
 return Number.isFinite(n) ? (Math.max(1, Math.floor(n)) + '日') : (col.empty ?? '-');
 })()">
                </span>
              </li>
            </template>
          </ul>
        </div>
      </template>

      <template
        x-if="!(Array.isArray(getCell(col, product)) ? getCell(col, product) : (getCell(col, product) ? [getCell(col, product)] : [])).length">
        <span x-text="col.empty ?? '-'"></span>
      </template>
    </div>
  </template>

  <!-- bool -->
  <template x-if="col.type === 'bool'">
    <span x-text="fmtBool($store.global.get_table(product, col.field))"></span>
  </template>

  <!-- date -->
  <template x-if="col.type === 'date'">
    <span x-text="fmtDate($store.global.get_table(product, col.field))"></span>
  </template>

  <!-- datetime -->
  <template x-if="col.type === 'datetime'">
    <span x-text="fmtDateTime($store.global.get_table(product, col.field))"></span>
  </template>

  <!-- currency -->
  <template x-if="col.type === 'currency'">
    <span class="inline-block w-full text-right tabular-nums"
      x-text="fmtCurrency($store.global.get_table(product, col.field))"></span>
  </template>
  <!-- latest-by -->
  <template x-if="col.type === 'latest-by'">
    <span
      x-text="(() => {
 const v = getCell(col, product); // list.js returns the display value already
 return v ? fmtDateTime(v) : (col.empty ?? '-');
 })()"></span>
  </template>

  <!-- json -->
  <template x-if="col.type === 'json'">
    <span
      x-text="(() => {
 const v = getCell(col, product);
 return v ? JSON.stringify(v) : (col.empty ?? '-');
 })()"></span>
  </template>

  <!-- 確定納期 -->
  <template x-if="col._kind === 'confirmed_delivery'">
    <span :class="(getCell(col, product) ? '{{ $headingText }}' : 'text-orange-600 font-medium')"
      x-text="getCell(col, product) || '未確定'"></span>
  </template>

  <!-- 発注ステータス（サプライヤー側） -->
  <template x-if="col._kind === 'supplier_status'">
    <span x-text="getCell(col, product) || availableStatuses[supplierItems[rIdx]?.supplier_status_id] || '-'"></span>
  </template>

  <!-- 商品ステータス（商品側） -->
  <template x-if="col._kind === 'product_status'">
    @if (has_any_permission([\App\Enums\Permission::FORCE_STATUS_CHANGE]))
      <template x-if="Object.keys(availableProductStatuses || {}).length">
        <select @change="$nextTick(() => forceProductStatusChange(rIdx))"
          class="{{ $panelBorder }} {{ $inputBg }} {{ $headingText }} w-full rounded-md border border-gray-200 px-2 py-1 text-sm focus:border-emerald-500 focus:ring-emerald-200"
          x-model.number="supplierItems[rIdx].product_status_id">
          <option :selected="supplierItems[rIdx]?.product_status_id == null" value="">
            {{ tenant_trans('lang.none_selected') ?? '未選択' }}
          </option>
          <template :key="id" x-for="[id, name] of Object.entries(availableProductStatuses)">
            <option :selected="Number(id) === Number(supplierItems[rIdx]?.product_status_id)" :value="Number(id)"
              x-text="name"></option>
          </template>
        </select>
      </template>
      <template x-if="!Object.keys(availableProductStatuses || {}).length">
        <span x-text="getCell(col, product) || '-'"></span>
      </template>
    @else
      <span
        x-text="getCell(col, product) || availableProductStatuses[supplierItems[rIdx]?.product_status_id] || '-'"></span>
    @endif
  </template>

  <!-- default text -->
  <template
    x-if="['image','image-list','image-at','image-latest','list','badge','latest','list-multi','count','list-filtered','bool','date','datetime','currency','latest-by','json'].indexOf(col.type) === -1
 && col._kind !== 'confirmed_delivery'
 && col._kind !== 'supplier_status'
 && col._kind !== 'product_status'">
    <span x-text="getCell(col, product)"></span>
  </template>

</td>
