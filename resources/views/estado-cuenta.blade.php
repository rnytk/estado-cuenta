<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Estado de cuenta | Créditos</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @php
        $authUser = auth()->user();
        $userPayload = $authUser ? [
            'id' => $authUser->id,
            'name' => $authUser->name,
            'email' => $authUser->email,
            'roles' => $authUser->getRoleNames()->values()->all(),
            'permissions' => $authUser->effectivePermissions(),
        ] : null;
    @endphp
    <main
        id="app"
        data-user="{{ json_encode($userPayload) }}"
    ></main>
</body>
</html>
