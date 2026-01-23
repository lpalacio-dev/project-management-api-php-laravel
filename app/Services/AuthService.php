<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Servicio de Autenticación
 * Equivalente a la lógica de AuthController.cs en .NET
 */
class AuthService
{
    /**
     * Registra un nuevo usuario en el sistema
     * 
     * @param array $data
     * @return array ['user' => User, 'message' => string]
     * @throws \InvalidArgumentException
     */
    public function register(array $data): array
    {
        // Validar si el usuario ya existe
        if (User::where('name', $data['username'])->exists()) {
            throw new \InvalidArgumentException(
                'El nombre de usuario ya está registrado.'
            );
        }

        // Validar si el email ya existe
        if (User::where('email', $data['email'])->exists()) {
            throw new \InvalidArgumentException(
                'El correo electrónico ya está registrado.'
            );
        }

        // Crear usuario
        $user = User::create([
            'name' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'registration_date' => now(),
        ]);

        // Asignar rol "User" por defecto (como en .NET)
        $user->assignRole('User');

        return [
            'user' => $user,
            'message' => 'Usuario registrado exitosamente.',
        ];
    }

    /**
     * Autentica un usuario y genera un token de acceso
     * 
     * @param array $credentials
     * @return array ['user' => User, 'token' => string, 'expiration' => Carbon]
     * @throws ValidationException
     */
    public function login(array $credentials): array
    {
        // Buscar usuario por nombre de usuario
        $user = User::where('name', $credentials['username'])->first();

        // Validar credenciales
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => ['Nombre de usuario o contraseña incorrectos.'],
            ]);
        }

        // Obtener roles del usuario
        $roles = $user->getRoleNames();

        // Generar token (equivalente a tu JWT en .NET)
        // El nombre 'auth-token' es el ability del token
        $token = $user->createToken('auth-token', ['*'])->plainTextToken;

        // Calcular expiración (3 horas como en .NET)
        $expiration = now()->addHours(3);

        return [
            'user' => $user,
            'roles' => $roles,
            'token' => $token,
            'expiration' => $expiration,
            'message' => 'Login exitoso.',
        ];
    }

    /**
     * Cierra la sesión del usuario actual
     * Revoca el token actual
     * 
     * @param User $user
     * @return void
     */
    public function logout(User $user): void
    {
        // Revocar el token actual
        $user->currentAccessToken()->delete();
    }

    /**
     * Revoca todos los tokens del usuario
     * Útil para "cerrar sesión en todos los dispositivos"
     * 
     * @param User $user
     * @return void
     */
    public function logoutAll(User $user): void
    {
        // Revocar todos los tokens del usuario
        $user->tokens()->delete();
    }

    /**
     * Refresca el token del usuario
     * Revoca el token actual y crea uno nuevo
     * 
     * @param User $user
     * @return array ['token' => string, 'expiration' => Carbon]
     */
    public function refreshToken(User $user): array
    {
        // Revocar token actual
        $user->currentAccessToken()->delete();

        // Crear nuevo token
        $token = $user->createToken('auth-token', ['*'])->plainTextToken;
        $expiration = now()->addHours(3);

        return [
            'token' => $token,
            'expiration' => $expiration,
        ];
    }

    /**
     * Verifica si un token es válido
     * 
     * @param User $user
     * @return bool
     */
    public function isTokenValid(User $user): bool
    {
        $token = $user->currentAccessToken();

        if (!$token) {
            return false;
        }

        // Verificar si el token ha expirado (si tienes expiración configurada)
        // Sanctum no expira tokens por defecto, pero puedes implementarlo
        return true;
    }

    /**
     * Obtiene información del usuario autenticado
     * 
     * @param User $user
     * @return array
     */
    public function me(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->name,
            'email' => $user->email,
            'registration_date' => $user->registration_date,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ];
    }

    /**
     * Verifica las credenciales sin crear sesión
     * Útil para re-autenticación antes de acciones sensibles
     * 
     * @param User $user
     * @param string $password
     * @return bool
     */
    public function verifyPassword(User $user, string $password): bool
    {
        return Hash::check($password, $user->password);
    }
}