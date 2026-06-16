<x-guest-layout>
    <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-[#252526] border border-[#333] shadow-xl overflow-hidden sm:rounded-lg" 
         x-data="{ 
            newPassword: '', 
            get hasMinLength() { return this.newPassword.length >= 8 },
            get hasUpper() { return /[A-Z]/.test(this.newPassword) },
            get hasLower() { return /[a-z]/.test(this.newPassword) },
            get hasSymbol() { return /[!@#$%^&*(),.?&quot;:{}|<>]/.test(this.newPassword) },
            get hasNoSequence() {
                if (this.newPassword.length < 3) return false;
                const seqs = ['0123456789', '9876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihfedcba'];
                const val = this.newPassword.toLowerCase();
                for (let seq of seqs) {
                    for (let i = 0; i <= seq.length - 3; i++) {
                        if (val.includes(seq.substring(i, i + 3))) return false;
                    }
                }
                return true;
            },
            showCurrent: false, showNew: false,
            suggestedPassword: '',
            showSuggestion: false,
            usedSuggestion: false,
            generateStrongPassword() {
                const lower = 'abcdefghijklmnopqrstuvwxyz';
                const upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                const numbers = '0123456789';
                const symbols = '!@#$%^&*()?{}|<>';
                const all = lower + upper + numbers + symbols;
                
                let password = '';
                password += lower.charAt(Math.floor(Math.random() * lower.length));
                password += upper.charAt(Math.floor(Math.random() * upper.length));
                password += numbers.charAt(Math.floor(Math.random() * numbers.length));
                password += symbols.charAt(Math.floor(Math.random() * symbols.length));
                
                for (let i = 0; i < 12; i++) {
                    password += all.charAt(Math.floor(Math.random() * all.length));
                }
                
                this.suggestedPassword = password.split('').sort(() => 0.5 - Math.random()).join('');
            },
            useStrongPassword() {
                this.newPassword = this.suggestedPassword;
                this.showSuggestion = false;
                this.usedSuggestion = true;
                // Update confirm password field if it exists
                const confirmInput = document.getElementById('password_confirmation');
                if(confirmInput) confirmInput.value = this.suggestedPassword;
            }
         }" x-init="generateStrongPassword()">
        <div class="flex justify-center items-center gap-3 mb-8">
            <img src="https://sslwireless.com/wp-content/uploads/2024/04/ssl-wireless-logo.png" alt="SSL Wireless" class="h-10">
            <span class="text-2xl font-bold text-white">ApiVault</span>
        </div>

        <h2 class="text-xl font-semibold mb-2 text-center text-gray-200">Password Expired</h2>
        <p class="text-sm text-gray-400 text-center mb-6">
            {{ __('Your password has expired or needs to be changed. Please update your password to continue.') }}
        </p>

        <form method="POST" action="{{ route('password.update_expired') }}">
            @csrf

            <!-- Current Password -->
            <div class="mb-4">
                <label class="block text-gray-400 text-sm font-bold mb-2" for="current_password">Current Password</label>
                <div class="relative">
                    <input :type="showCurrent ? 'text' : 'password'" class="shadow-sm appearance-none border border-[#444] rounded w-full py-2 px-3 bg-[#1e1e1e] text-white leading-tight focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 pr-10" id="current_password" name="current_password" required autofocus autocomplete="current-password">
                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="showCurrent = !showCurrent">
                        <svg x-show="!showCurrent" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg x-show="showCurrent" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                @error('current_password')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <!-- New Password -->
            <div class="mb-4">
                <label class="block text-gray-400 text-sm font-bold mb-2" for="password">New Password</label>
                <div class="relative" @click.away="showSuggestion = false">
                    <input x-model="newPassword" :type="showNew ? 'text' : 'password'" 
                           @focus="if(!newPassword && !usedSuggestion) showSuggestion = true"
                           class="shadow-sm appearance-none border border-[#444] rounded w-full py-2 px-3 bg-[#1e1e1e] text-white leading-tight focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 pr-10" id="password" name="password" required autocomplete="new-password">

                    <!-- Strong Password Suggestion Popup -->
                    <div x-show="showSuggestion" 
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="absolute bottom-full left-0 mb-2 w-full bg-[#2d2d2d] border border-[#444] rounded-lg shadow-2xl p-4 z-50 text-sm">
                        
                        <div class="flex items-start gap-3 mb-3">
                            <div class="mt-1 text-blue-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                                    <path fill-rule="evenodd" d="M15.75 1.5a6.75 6.75 0 00-6.651 7.906c.067.39-.032.717-.221.906l-6.5 6.499a3 3 0 00-.878 2.121v2.818c0 .414.336.75.75.75h2.818a3 3 0 002.121-.878l.572-.572a3 3 0 011.578-.853l.04-.008a3 3 0 001.643-.993.75.75 0 00.106-.547l-.5-2.25a.75.75 0 00-.518-.558l-1.44-.36a.75.75 0 01-.58-.696V10.25a.75.75 0 00-.75-.75h-.75a.75.75 0 00-.75.75v1.25H9a.75.75 0 00.75.75h1.25a.75.75 0 00.75-.75V11.25a.75.75 0 00-.75-.75h-.75a.75.75 0 00-.75.75v.07l.215.054a2.25 2.25 0 011.554 1.673l.5 2.25a2.25 2.25 0 01-.318 1.639c-.118.163-.152.342-.126.5.029.17.159.297.33.313l.04.004a4.5 4.5 0 002.367 1.28l.572.571a4.5 4.5 0 003.181 1.318h2.818c1.243 0 2.25-1.007 2.25-2.25v-2.818a4.5 4.5 0 00-1.318-3.182l-5.325-5.325A6.75 6.75 0 0015.75 1.5zM9 13.5v-2.25a2.25 2.25 0 012.25-2.25h2.25a2.25 2.25 0 012.25 2.25v2.25a2.25 2.25 0 01-2.25 2.25h-2.25A2.25 2.25 0 019 13.5z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-200 mb-1">Use a strong password?</h3>
                                <p class="text-gray-400 text-xs mb-3">
                                    The browser can create a strong password for you.
                                </p>
                                <div class="bg-[#1e1e1e] border border-[#444] rounded p-2 mb-3 font-mono text-center text-indigo-400 select-all" x-text="suggestedPassword"></div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="showSuggestion = false" class="px-3 py-1.5 text-xs font-medium text-gray-300 hover:text-white border border-[#444] rounded hover:bg-[#333] transition-colors">
                                Choose my own
                            </button>
                            <button type="button" @click="useStrongPassword()" class="px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded hover:bg-indigo-700 transition-colors shadow-lg shadow-indigo-500/30">
                                Use strong password
                            </button>
                        </div>

                        <!-- Arrow -->
                        <div class="absolute w-3 h-3 bg-[#2d2d2d] border-b border-r border-[#444] transform rotate-45 left-6 -bottom-1.5"></div>
                    </div>
                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="showNew = !showNew">
                        <svg x-show="!showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg x-show="showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror

                <!-- Password Policy Checklist -->
                <div class="mt-3 grid grid-cols-2 gap-2 text-[10px]">
                    <div :class="hasMinLength ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        Min 8 Characters
                    </div>
                    <div :class="hasUpper ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        1 Uppercase
                    </div>
                    <div :class="hasLower ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        1 Lowercase
                    </div>
                    <div :class="hasSymbol ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        1 Special Char
                    </div>
                    <div :class="newPassword.length === 0 ? 'text-gray-500' : (hasNoSequence ? 'text-green-500' : 'text-red-500')" class="flex items-center gap-1 col-span-2">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        No Sequential Chars (e.g. 123, abc)
                    </div>
                </div>
            </div>

            <!-- Confirm Password -->
            <div class="mb-6">
                <label class="block text-gray-400 text-sm font-bold mb-2" for="password_confirmation">Confirm Password</label>
                <div class="relative">
                    <input :type="showNew ? 'text' : 'password'" class="shadow-sm appearance-none border border-[#444] rounded w-full py-2 px-3 bg-[#1e1e1e] text-white leading-tight focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 pr-10" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="showNew = !showNew">
                        <svg x-show="!showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg x-show="showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-end">
                <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full transition duration-150" type="submit">
                    {{ __('Update Password') }}
                </button>
            </div>
        </form>
    </div>

    <script>
        @if(session('status'))
            toastr.success("{{ session('status') }}");
        @endif

        @if($errors->any())
            @foreach($errors->all() as $error)
                toastr.error("{{ $error }}");
            @endforeach
        @endif
    </script>
</x-guest-layout>
