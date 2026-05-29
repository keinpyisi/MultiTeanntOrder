{{-- resources/views/tenant/Back/dynamic_form/preview.blade.php --}}
@extends('tenant.Back.layouts.master')

@section('title', $pageTitle ?? $form->name . ' – Preview')

@section('content')
  @php
    // Safe fallbacks if theme vars aren’t present
    $cardBg = $surface['card'] ?? 'bg-white';
    $borderCls = $neutral['border'] ?? 'border-gray-200';
    $textMuted = $neutral['textMuted'] ?? 'text-gray-600';
  @endphp

  {{-- Outer Page Container (centered, not full screen) --}}
  <div class="flex min-h-[calc(100vh-6rem)] justify-center bg-gray-50 px-4 py-10">
    <div class="w-full max-w-5xl space-y-6">

      {{-- Title & Subtitle --}}
      <div>
        <h1 class="text-lg font-semibold text-gray-900">
          {{ $pageTitle ?? tenant_trans('preview.title') }}
        </h1>
        <p class="{{ $textMuted }} text-sm">
          {{ $form->description ?? tenant_trans('preview.default_description') }}
        </p>
      </div>

      {{-- Card --}}
      <div class="{{ $borderCls }} {{ $cardBg }} rounded-lg border border-gray-200 shadow-sm">
        <div class="p-6">
          {{-- If you need to submit from preview, wrap with <form> --}}
          {{-- <form method="POST" action="{{ route('dynamic_form.submit', $form->id) }}"> @csrf --}}
          @include('tenant.Back.dynamic_form.data', [
              'form' => $form,
              'categories' => $categories,
              'depts' => $depts,
              // IMPORTANT: default to interactive; pass true explicitly only when you want read-only
              'readonly' => $readonly ?? false,
          ])
          {{-- </form> --}}
        </div>
      </div>

    </div>
  </div>
@endsection
