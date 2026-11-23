@extends('layouts.app')

@section('title', 'Edit Sales · CatatRezekimu')

@push('styles')
<style>
    .card-form {
        background: white;
        border-radius: 16px;
        padding: 24px;
        max-width: 500px;
        margin: 0 auto;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .btn-primary {
        background: #0b3b2c;
        color: white;
        padding: 10px 20px;
        border-radius: 40px;
        border: none;
        width: 100%;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-primary:hover { background: #082f23; }

    .btn-secondary {
        background: #eef2f6;
        color: #1e293b;
        padding: 10px 20px;
        border-radius: 40px;
        text-decoration: none;
        display: inline-block;
        text-align: center;
        font-weight: 600;
    }
    .btn-secondary:hover { background: #dce1e8; }

input {
    width: 100%;
    padding: 14px 18px;
    font-size: 15px;
    font-weight: 400;
    font-family: 'Inter', sans-serif;
    color: #0f172a;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    outline: none;
    transition: border 0.25s, box-shadow 0.25s, background 0.25s;
}
input:focus {
    border-color: #0b3b2c;
    box-shadow: 0 0 0 4px rgba(11, 59, 44, 0.10);
    background: #ffffff;
}
input::placeholder {
    color: #94a3b8;
    font-weight: 400;
    font-size: 14px;
}

/* Password wrapper + icon mata SVG */
.password-wrapper {
    position: relative;
    display: block;
}
.password-wrapper input {
    padding: 14px 48px 14px 18px;
}
.password-toggle {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    cursor: pointer;
    user-select: none;
    background: none;
    border: none;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s;
}
.password-toggle:hover {
    color: #0b3b2c;
}
.password-toggle svg {
    width: 20px;
    height: 20px;
}
.password-toggle .hidden {
    display: none;
}

    input:focus {
        outline: none;
        border-color: #0b3b2c;
        box-shadow: 0 0 0 3px rgba(11,59,44,0.15);
    }

    label {
        display: block;
        font-weight: 600;
        font-size: 14px;
        color: #1e293b;
        margin-bottom: 4px;
    }

    .error { color: #991b1b; font-size: 13px; margin-top: 4px; }
    .form-group { margin-bottom: 18px; }
    .btn-group { display: flex; gap: 12px; margin-top: 10px; }
    .text-muted { font-size: 12px; color: #94a3b8; margin-top: 4px; }
</style>
@endpush

@section('content')
<div class="min-h-screen bg-gray-100 p-4 flex justify-center items-start">
    <div class="card-form">
        <h1 class="text-2xl font-bold text-[#0b3b2c] mb-4">✏️ Edit Sales</h1>

        @if($errors->any())
            <div class="alert-error">
                <ul style="margin-left: 16px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('sales.update', $sales->id) }}" method="POST" novalidate data-dirty-check onsubmit="if (!validateForm(this)) return false; setLoading(this.querySelector('[type=submit]')); return true;">
            @csrf
            @method('PUT')

            <div class="form-group">
    <label for="name">Nama Sales</label>
    <input type="text" id="name" name="name" value="{{ old('name', $sales->name) }}" 
           data-validate="required|max:100" 
           data-validate-label="Nama Sales"
           required>
            </div>

            <div class="form-group">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email', $sales->email) }}" 
           data-validate="required|email|unique:user,email" 
           data-validate-exclude-id="{{ $sales->id }}"
           data-validate-label="Email"
           required>
            </div>

            <div class="form-group">
    <label for="password">Password</label>
    <div class="password-wrapper">
        <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak diubah">
        <button type="button" class="password-toggle" onclick="togglePassword('password', this)" aria-label="Tampilkan password">
            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="icon-eye-off hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                <path d="M6.61 6.61A13.52 13.52 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                <line x1="2" y1="2" x2="22" y2="22"></line>
            </svg>
        </button>
    </div>
    <p class="text-muted">* Kosongkan jika tidak ingin mengubah password</p>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn-primary" data-loading-text="Menyimpan...">Update</button>
                <a href="{{ route('sales.index') }}" class="btn-secondary" style="flex:1;">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const iconEye = btn.querySelector('.icon-eye');
        const iconEyeOff = btn.querySelector('.icon-eye-off');

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';

        iconEye.classList.toggle('hidden', isPassword);
        iconEyeOff.classList.toggle('hidden', !isPassword);

        btn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
    }
</script>
@endpush