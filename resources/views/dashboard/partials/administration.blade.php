<section id="administracion" class="section admin-section">
    <div class="section-heading"><div><p class="eyebrow">CONTROL DEL CENTRO</p><h2>Administración</h2></div></div>
    <div class="admin-grid">
        <form method="post" action="{{ route('admin.users.store') }}" class="panel-form" data-user-creation-form>
            @csrf
            <h3>Agregar usuario</h3>
            <label>Nombre<input name="name" required maxlength="120" value="{{ old('name') }}"></label>
            <label>Correo<input name="email" type="email" required maxlength="190" value="{{ old('email') }}"></label>
            <label>Tipo de cuenta
                <select name="role" required data-account-role>
                    <option value="worker" @selected(old('role', 'worker') === 'worker')>Trabajador</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrador</option>
                </select>
            </label>
            <div class="specialty-fields" data-worker-fields>
                <label>Área principal
                    <select name="primary_category" required>
                        @foreach($serviceCategories as $category)<option value="{{ $category }}" @selected(old('primary_category') === $category)>{{ $category }}</option>@endforeach
                    </select>
                </label>
                <fieldset class="specialty-options">
                    <legend>También puede atender</legend>
                    @foreach($serviceCategories as $category)
                        <label><input type="checkbox" name="additional_categories[]" value="{{ $category }}" @checked(in_array($category, old('additional_categories', []), true))> {{ $category }}</label>
                    @endforeach
                </fieldset>
            </div>
            <label>Contraseña inicial <small>(mínimo 10 caracteres)</small><input name="password" type="password" minlength="10" required autocomplete="new-password"></label>
            <button class="button button-primary" type="submit">Crear usuario</button>
        </form>

        <form method="post" action="{{ route('admin.services.store') }}" class="panel-form">
            @csrf
            <h3>Agregar servicio</h3>
            <label>Categoría<input name="category" required maxlength="80" value="{{ old('category') }}"></label>
            <label>Nombre del servicio<input name="name" required maxlength="180" value="{{ old('name') }}"></label>
            <label>Precio (COP)<input name="price" type="number" min="0" step="1000" required value="{{ old('price') }}"></label>
            <button class="button button-primary" type="submit">Agregar servicio</button>
        </form>
    </div>

    <div class="admin-lists">
        <div class="table-wrap">
            <div class="table-heading"><h3>Usuarios y áreas de atención</h3></div>
            <table>
                <thead><tr><th>Nombre</th><th>Correo</th><th>Rol / área principal</th><th>Estado</th><th>Áreas</th><th>Acciones</th></tr></thead>
                <tbody>
                @foreach($users as $account)
                    @php
                        $accountCategories = $account->specialties->pluck('category');
                        $accountPrimary = $account->specialties->firstWhere('is_primary', true)?->category;
                    @endphp
                    <tr>
                        <td>{{ $account->name }}</td>
                        <td>{{ $account->email }}</td>
                        <td>{{ $account->isAdmin() ? 'Administrador' : ($accountPrimary ?: 'Sin asignar') }}</td>
                        <td>{{ $account->active ? 'Activo' : 'Inactivo' }}</td>
                        <td>
                            @if(!$account->isAdmin())
                                <details class="inline-edit">
                                    <summary>Configurar</summary>
                                    <form method="post" action="{{ route('admin.users.specialties', $account) }}" class="mini-form">
                                        @csrf @method('PUT')
                                        <label>Área principal
                                            <select name="primary_category" required>
                                                @foreach($serviceCategories as $category)<option value="{{ $category }}" @selected($accountPrimary === $category)>{{ $category }}</option>@endforeach
                                            </select>
                                        </label>
                                        <fieldset class="specialty-options">
                                            <legend>También puede atender</legend>
                                            @foreach($serviceCategories as $category)
                                                @if($accountPrimary !== $category)
                                                    <label><input type="checkbox" name="additional_categories[]" value="{{ $category }}" @checked($accountCategories->contains($category))> {{ $category }}</label>
                                                @endif
                                            @endforeach
                                        </fieldset>
                                        <button class="button button-primary" type="submit">Guardar áreas</button>
                                    </form>
                                </details>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if($account->id !== $user->id)
                                <form method="post" action="{{ route('admin.users.toggle', $account) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-button {{ $account->active ? 'text-danger' : '' }}" type="submit">
                                        {{ $account->active ? 'Desactivar' : 'Reactivar' }}
                                    </button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="table-wrap">
            <div class="table-heading"><h3>Servicios</h3></div>
            <table>
                <thead><tr><th>Servicio</th><th>Precio</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @foreach($services as $service)
                    <tr>
                        <td>{{ $service->category }} · {{ $service->name }}</td>
                        <td>{{ \App\Support\Money::format($service->price) }}</td>
                        <td>{{ $service->active ? 'Activo' : 'Inactivo' }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.services.toggle', $service) }}">
                                @csrf @method('PATCH')
                                <button class="text-button" type="submit">{{ $service->active ? 'Desactivar' : 'Activar' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
