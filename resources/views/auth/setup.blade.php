@extends('layouts.app')

@section('title', 'Crear administrador')

@section('content')
<section class="section access-section auth-page">
    <div class="access-copy">
        <p class="eyebrow">PRIMEROS PASOS</p>
        <h1>Configura<br><em>tu centro.</em></h1>
        <p>Esta opción se deshabilita después de crear la primera cuenta de administración.</p>
    </div>
    <div class="login-card">
        <h2>Crear administrador</h2>
        <form method="post" action="{{ route('setup.store') }}" class="form-stack">
            @csrf
            <label>Nombre<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
            <label>Correo electrónico<input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
            <label>Contraseña <small>(mínimo 10 caracteres)</small><input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
            <label>Confirmar contraseña<input name="password_confirmation" type="password" required minlength="10" autocomplete="new-password"></label>
            <button class="button button-primary" type="submit">Crear cuenta de administrador</button>
        </form>
    </div>
</section>
@endsection
