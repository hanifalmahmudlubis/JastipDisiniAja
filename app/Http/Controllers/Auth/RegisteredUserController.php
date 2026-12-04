<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'account_type' => ['nullable', 'in:buyer,seller'],
        ], [
            'phone.regex' => 'Nomor HP harus nomor Indonesia, mis. 081234567890.',
        ]);

        // Hanya field eksplisit — role/status tidak pernah diambil dari request.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        // Akun selalu dibuat sebagai pembeli. Yang ingin berjualan diarahkan ke formulir pengajuan;
        // role penjual baru aktif setelah admin menyetujui (tidak ada jalan pintas).
        if ($request->input('account_type') === 'seller') {
            return redirect()->route('seller.apply')
                ->with('status', 'Akunmu sudah dibuat. Lengkapi pengajuan penjual di bawah — admin akan meninjaunya sebelum tokomu aktif.');
        }

        return redirect(route('dashboard', absolute: false));
    }
}
