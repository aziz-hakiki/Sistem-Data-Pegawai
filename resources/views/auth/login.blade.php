@extends('layouts.auth', ['title' => 'Masuk Ke Sistem'])

@section('content')
<div class="w-full max-w-md flex flex-col items-center">
    <!-- Logo PPSDMAP -->
    <div class="mb-6 flex justify-center">
        <img src="{{ asset('images/logo-ppsdmap.png') }}" alt="Logo PPSDMAP" style="height: 150px; width: auto;" class="object-contain drop-shadow-sm transition-transform duration-300 hover:scale-105">
    </div>

    <!-- Login Card -->
    <div class="w-full bg-white rounded-2xl shadow-sm border border-slate-100 p-8 sm:p-10">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Masuk Ke Sistem</h1>
            <p class="text-sm text-slate-500 mt-1.5">Sistem Data Pegawai PPSDMAP</p>
        </div>

        @if(session('error'))
            <div 
                x-data="{ show: true }" 
                x-show="show" 
                x-init="setTimeout(() => show = false, 4000)" 
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 transform translate-y-0"
                x-transition:leave-end="opacity-0 transform -translate-y-2"
                class="mb-5 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center justify-between"
            >
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"/>
                        <line x1="12" y1="8" x2="12" y2="12" stroke-width="2" stroke-linecap="round"/>
                        <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button @click="show = false" type="button" class="text-rose-500 hover:text-rose-700 text-base leading-none cursor-pointer">&times;</button>
            </div>
        @endif

        @if(session('info'))
            <div 
                x-data="{ show: true }" 
                x-show="show" 
                x-init="setTimeout(() => show = false, 4000)" 
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 transform translate-y-0"
                x-transition:leave-end="opacity-0 transform -translate-y-2"
                class="mb-5 p-3 rounded-lg bg-sky-50 border border-sky-200 text-sky-700 text-xs flex items-center justify-between"
            >
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"/>
                        <line x1="12" y1="16" x2="12" y2="12" stroke-width="2" stroke-linecap="round"/>
                        <line x1="12" y1="8" x2="12.01" y2="8" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <span>{{ session('info') }}</span>
                </div>
                <button @click="show = false" type="button" class="text-sky-500 hover:text-sky-700 text-base leading-none cursor-pointer">&times;</button>
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
            @csrf
            
            <!-- Login Field (NIP / Email) -->
            <div>
                <label for="login" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">NIP / Email</label>
                <div class="relative">
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        value="{{ old('login', old('email')) }}"
                        required 
                        autocomplete="username"
                        placeholder="Masukkan NIP atau Email..."
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 text-slate-800 text-sm focus:outline-none focus:border-slate-400 focus:ring-3 focus:ring-slate-100 transition placeholder:text-slate-400"
                    >
                </div>
                @error('login')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('email')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password Field with Toggle -->
            <div x-data="{ show: false }">
                <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Password</label>
                <div class="relative">
                    <input 
                        :type="show ? 'text' : 'password'" 
                        id="password" 
                        name="password" 
                        required 
                        autocomplete="current-password"
                        class="w-full px-3.5 py-2.5 pr-10 rounded-lg border border-slate-200 text-slate-800 text-sm focus:outline-none focus:border-slate-400 focus:ring-3 focus:ring-slate-100 transition placeholder:text-slate-400"
                        placeholder="Masukkan password..."
                    >
                    <button 
                        type="button" 
                        @click="show = !show" 
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none transition p-1"
                        tabindex="-1"
                        aria-label="Toggle password visibility"
                    >
                        <!-- Eye open icon -->
                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <!-- Eye slash icon -->
                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Remember Me -->
            <div class="flex items-center">
                <input 
                    type="checkbox" 
                    id="remember" 
                    name="remember" 
                    class="w-4 h-4 rounded border-slate-300 text-slate-800 focus:ring-slate-500 cursor-pointer"
                >
                <label for="remember" class="ml-2.5 text-sm text-slate-600 cursor-pointer select-none">Remember me</label>
            </div>

            <!-- Submit Button -->
            <button 
                type="submit" 
                class="w-full py-2.5 px-4 bg-[#111c35] hover:bg-[#0c1426] active:bg-[#090f1d] text-white font-medium rounded-lg text-sm shadow-xs transition duration-150 cursor-pointer text-center"
            >
                Log In
            </button>
        </form>
    </div>

    <!-- Footer Copyright -->
    <p class="mt-6 text-xs text-slate-400 text-center">
        &copy; {{ date('Y') }} Pusat Pengembangan SDM Aparatur Perhubungan
    </p>
</div>
@endsection
