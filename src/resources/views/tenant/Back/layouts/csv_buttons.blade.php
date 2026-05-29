@php
  $theme = $theme ?? [];
  $isDark = $theme['is_dark'] ?? false;
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $marginTop = $marginTop ?? 'mt-4';
@endphp

<div class="{{ $marginTop }} flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
  <!-- Left actions -->
  <div class="flex items-center gap-2">
    <x-back::button icon="fas fa-file-upload" label="{{ tenant_trans('lang.csv_import') }}"
      on-click="isCsvImportOpen = true" />
    <x-back::button icon="fas fa-file-download" label="{{ tenant_trans('lang.csv_export') }}"
      loadingText="{{ tenant_trans('lang.csv_export_loading') }}" loading="csvExportLoading" on-click="downloadCsv" />
  </div>

  {{-- Keep the upload form nearby; the component handles its own UI --}}
  <x-back::csv-upload-form action="#" />
</div>
