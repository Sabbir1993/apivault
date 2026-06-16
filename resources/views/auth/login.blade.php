<x-guest-layout>
    <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-[#252526] border border-[#333] shadow-xl overflow-hidden sm:rounded-lg" x-data="{ show: false }">
        <div class="flex justify-center items-center gap-3 mb-8">
            <img src="https://sslwireless.com/wp-content/uploads/2024/04/ssl-wireless-logo.png" alt="SSL Wireless" class="h-10">
            <span class="text-2xl font-bold text-white">ApiVault</span>
        </div>
        
        <h2 class="text-xl font-semibold mb-6 text-center text-gray-200">Login</h2>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <input type="hidden" name="source" value="{{ request('source') }}">
            <div class="mb-4">
                <label class="block text-gray-400 text-sm font-bold mb-2" for="email">Email</label>
                <div class="flex">
                    <input class="shadow-sm appearance-none border border-[#444] rounded-l w-full py-2 px-3 bg-[#1e1e1e] text-white leading-tight focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" id="email" type="text" name="email" value="{{ old('email') ? explode('@', old('email'))[0] : '' }}" required autofocus placeholder="user email" autocomplete="username">
                    <span class="inline-flex items-center px-3 rounded-r border border-l-0 border-[#444] bg-[#333] text-gray-400 text-sm">
                        @sslwireless.com
                    </span>
                </div>
            </div>
            <div class="mb-6">
                <label class="block text-gray-400 text-sm font-bold mb-2" for="password">Password</label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" class="shadow-sm appearance-none border border-[#444] rounded w-full py-2 px-3 bg-[#1e1e1e] text-white leading-tight focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 pr-10" id="password" name="password" required autocomplete="current-password">
                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="show = !show">
                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg x-show="show" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="mb-6">
                <label class="flex items-center">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#444] bg-[#1e1e1e] text-indigo-600 focus:ring-indigo-500 focus:ring-offset-0">
                    <span class="ml-2 text-sm text-gray-400">Remember me</span>
                </label>
            </div>
            <div class="flex items-center justify-between">
                <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full transition duration-150" type="submit">
                    Sign In
                </button>
            </div>
            <div class="mt-4 text-center">
                <a class="inline-block align-baseline font-medium text-sm text-indigo-400 hover:text-indigo-300" href="{{ route('register') }}">
                    Don't have an account? Register
                </a>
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
