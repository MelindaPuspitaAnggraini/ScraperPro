<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify PIN - Scraper Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at top right, #1e293b, #0f172a);
            height: 100vh;
            width: 100vw;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #f8fafc;
            overflow: hidden;
        }

        .glass {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .input-field {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            text-align: center;
            letter-spacing: 0.5em;
            font-size: 1.25rem;
        }

        .input-field:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.2);
            outline: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #38bdf8 0%, #0ea5e9 100%);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(14, 165, 233, 0.4);
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .blob {
            position: absolute;
            width: 500px;
            height: 500px;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.2) 0%, rgba(139, 92, 246, 0.2) 100%);
            filter: blur(80px);
            border-radius: 50%;
            z-index: -1;
        }
    </style>
</head>

<body>
    <div class="blob animate-float" style="top: -100px; right: -100px;"></div>
    <div class="blob animate-float" style="bottom: -100px; left: -100px; animation-delay: -3s;"></div>

    <div class="glass w-full max-w-[400px] p-8 rounded-3xl relative overflow-hidden">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-bold mb-1 bg-gradient-to-r from-sky-400 to-indigo-400 bg-clip-text text-transparent">
                Verifikasi PIN
            </h1>
            <p class="text-slate-400 text-xs">Masukkan 6 digit PIN untuk melanjutkan</p>
        </div>

        <form method="POST" action="{{ route('pin.verify') }}" class="space-y-5">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5 text-center">Masukkan PIN Anda</label>
                <input type="password" name="pin" required maxlength="6" pattern="\d{6}" autofocus
                    class="input-field w-full px-4 py-3 rounded-xl text-white placeholder-slate-500"
                    placeholder="••••••">
                @error('pin') <p class="text-red-400 text-xs mt-1 text-center">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-white shadow-lg text-sm mt-4">
                Verifikasi & Masuk
            </button>
        </form>
    </div>
</body>

</html>
