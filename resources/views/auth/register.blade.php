<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account — CashBook One</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-full bg-slate-950 flex flex-col justify-center py-12 sm:px-6 lg:px-8 text-slate-100 selection:bg-sky-500 selection:text-white">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <a href="{{ route('home') }}" class="inline-flex items-center space-x-3 mb-6 group">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-700 flex items-center justify-center shadow-lg shadow-sky-500/20 group-hover:scale-105 transition">
                <span class="text-white font-black text-xl">C1</span>
            </div>
            <div class="flex flex-col text-left">
                <span class="text-2xl font-black text-white tracking-tight">CashBook <span class="text-sky-400">One</span></span>
                <span class="text-[10px] uppercase font-bold tracking-widest text-slate-400">Smart Digital Khata</span>
            </div>
        </a>
        <h2 class="text-xl font-bold text-white">Create Your Digital Khata</h2>
        <p class="mt-1 text-xs text-slate-400">Set up your merchant profile in less than 30 seconds</p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
        <div class="bg-slate-900 border border-slate-800 py-8 px-6 sm:px-10 rounded-2xl shadow-xl">
            <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Owner / Merchant Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                           placeholder="Rajesh Kumar" required autofocus>
                    @error('name')
                    <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                           placeholder="rajesh.store@example.com" required>
                    @error('email')
                    <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Mobile Phone (Optional)</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                           placeholder="+91 98765 43210">
                    @error('phone')
                    <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="business_name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Business / Store Name</label>
                    <input type="text" id="business_name" name="business_name" value="{{ old('business_name') }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                           placeholder="Rajesh General Store" required>
                    @error('business_name')
                    <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Business Category</label>
                    <select id="category" name="category"
                            class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500">
                        <option value="Kirana / Grocery">Kirana / Grocery</option>
                        <option value="Retail Store">Retail Store</option>
                        <option value="Wholesale / Distributor">Wholesale / Distributor</option>
                        <option value="Electronics &amp; Hardware">Electronics &amp; Hardware</option>
                        <option value="Apparel &amp; Garments">Apparel &amp; Garments</option>
                        <option value="Services / Freelancer">Services / Freelancer</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-400 hover:to-blue-500 text-white font-bold text-sm py-2.5 rounded-lg transition shadow-lg shadow-sky-500/25">
                        Create Free Account
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-6 border-t border-slate-800 text-center text-xs text-slate-400">
                Already registered?
                <a href="{{ route('login') }}" class="text-sky-400 hover:text-sky-300 font-semibold ml-1">Sign in here &rarr;</a>
            </div>
        </div>
    </div>
</body>
</html>
