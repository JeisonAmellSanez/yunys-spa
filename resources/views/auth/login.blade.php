@extends('layouts.app')

@section('title', 'Acceso del equipo')

@section('content')
<section class="section access-section auth-page">
    <div class="access-copy">
        <p class="eyebrow">PORTAL DEL EQUIPO</p>
        <h1>Bienvenida a<br><em>YUNYS SPA.</em></h1>
        <p>Accede a tu agenda y registra las actividades del centro.</p>
    </div>
    <div class="login-card">
        <h2>Iniciar sesión</h2>
        <form method="post" action="{{ route('login.store') }}" class="form-stack">
            @csrf
            <label>Correo electrónico<input name="email" type="email" required autocomplete="username" value="{{ old('email') }}"></label>
            <label>Contraseña<input name="password" type="password" required autocomplete="current-password"></label>
            <button class="button button-primary" type="submit">Ingresar al portal</button>
        </form>
    </div>
</section>
@endsection
