<x-guest-layout>
    <form method="POST" action="{{ route('register') }}"
          x-data="{
              showPassword: false,
              showConfirmation: false,
              password: '',
              confirmation: '',
              get strength() {
                  let score = 0;

                  if (this.password.length >= 8) score += 25;
                  if (/[a-z]/.test(this.password) && /[A-Z]/.test(this.password)) score += 25;
                  if (/[0-9]/.test(this.password)) score += 25;
                  if (/[^A-Za-z0-9]/.test(this.password)) score += 25;

                  return score;
              },
              get strengthLabel() {
                  if (this.password.length === 0) return '';
                  if (this.strength <= 25) return 'Weak';
                  if (this.strength <= 50) return 'Fair';
                  if (this.strength <= 75) return 'Good';

                  return 'Strong';
              },
              get strengthColor() {
                  if (this.strength <= 25) return 'bg-red-500';
                  if (this.strength <= 50) return 'bg-yellow-500';
                  if (this.strength <= 75) return 'bg-blue-500';

                  return 'bg-green-500';
              },
              generatePassword() {
                  const characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*';
                  const values = new Uint32Array(16);
                  crypto.getRandomValues(values);

                  let generated = '';

                  for (let i = 0; i < values.length; i++) {
                      generated += characters[values[i] % characters.length];
                  }

                  this.password = generated;
                  this.confirmation = generated;
                  this.showPassword = true;
              }
          }">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                <button type="button" @click="generatePassword()"
                        class="text-xs font-medium text-indigo-600 hover:text-indigo-900">
                    Generate
                </button>
            </div>

            <div class="relative mt-1">
                <input id="password" name="password" x-model="password"
                       :type="showPassword ? 'text' : 'password'"
                       class="block w-full rounded-md border-gray-300 pr-10"
                       required autocomplete="new-password">

                <button type="button" @click="showPassword = ! showPassword"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-700"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <svg x-show="! showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.62-4.043M6.228 6.228A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243" />
                    </svg>
                </button>
            </div>

            <div class="mt-2">
                <div class="h-1.5 w-full bg-gray-200 rounded-full overflow-hidden">
                    <div class="h-full transition-all duration-300" :class="strengthColor"
                         :style="`width: ${password.length === 0 ? 0 : strength}%`"></div>
                </div>
                <p class="mt-1 text-xs text-gray-500" x-show="password.length > 0">
                    Password strength: <span class="font-medium" x-text="strengthLabel"></span>
                </p>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <div class="relative mt-1">
                <input id="password_confirmation" name="password_confirmation"
                       x-model="confirmation"
                       :type="showConfirmation ? 'text' : 'password'"
                       class="block w-full rounded-md border-gray-300 pr-10"
                       required autocomplete="new-password">

                <button type="button" @click="showConfirmation = ! showConfirmation"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-700"
                        :aria-label="showConfirmation ? 'Hide password' : 'Show password'">
                    <svg x-show="! showConfirmation" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showConfirmation" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.62-4.043M6.228 6.228A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243" />
                    </svg>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
