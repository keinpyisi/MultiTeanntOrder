<section>
  <header>
    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
      {{ __('Update Password') }}
    </h2>

    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
      {{ __('Ensure your account is using a long, random password to stay secure.') }}
    </p>
  </header>

  <form action="{{ route('password.update') }}" class="mt-6 space-y-6" method="post">
    @csrf
    @method('put')

    <div>
      <x-input-label :value="__('Current Password')" for="update_password_current_password" />
      <x-text-input autocomplete="current-password" class="mt-1 block w-full" id="update_password_current_password"
        name="current_password" type="password" />
      <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
    </div>

    <div>
      <x-input-label :value="__('New Password')" for="update_password_password" />
      <x-text-input autocomplete="new-password" class="mt-1 block w-full" id="update_password_password" name="password"
        type="password" />
      <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
    </div>

    <div>
      <x-input-label :value="__('Confirm Password')" for="update_password_password_confirmation" />
      <x-text-input autocomplete="new-password" class="mt-1 block w-full" id="update_password_password_confirmation"
        name="password_confirmation" type="password" />
      <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
      <x-primary-button>{{ __('Save') }}</x-primary-button>

      @if (session('status') === 'password-updated')
        <p class="text-sm text-gray-600 dark:text-gray-400" x-data="{ show: true }" x-init="setTimeout(() => show = false, 2000)"
          x-show="show" x-transition>{{ __('Saved.') }}</p>
      @endif
    </div>
  </form>
</section>
