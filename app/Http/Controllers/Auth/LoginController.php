<?php

namespace App\Http\Controllers\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');

        $this->middleware('throttle:3,1')->only('login');
    }

    protected function attemptLogin(Request $request)
	{
		$credentials = $this->credentials($request);
		$login = $credentials['login'];

		// Si contiene @ se mantiene el acceso por email. Si no, se usa teléfono.
		if (str_contains($login, '@')) {
			$user = User::where('email', $login)->first();
		} else {
			$phone = preg_replace('/\s+/', '', $login);
			if (! preg_match('/^\d{10}$/', $phone)) {
				return false;
			}

			// Permite teléfonos guardados con espacios, sin alterar ningún dato.
			$user = User::whereRaw("REPLACE(phone, ' ', '') = ?", [$phone])->first();
		}

		// Check if the user exists and the password is correct
		if (!$user || !Hash::check($credentials['password'], $user->password)) {
			return false;
		}

		// Check if the user is active (status == 1)
		if (!$user->status) {
			throw ValidationException::withMessages([
				'login' => ['El acceso de esta cuenta está deshabilitado.'],
			]);
		}

		// Attempt to log in the user
		return $this->guard()->loginUsingId(
			$user->getAuthIdentifier(),
			$request->filled('remember')
		);
		}

	protected function username()
	{
		return 'login';
	}

	protected function credentials(Request $request)
	{
		return [
			'login' => trim((string) $request->input('login')),
			'password' => (string) $request->input('password'),
		];
	}

    public function logout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($response = $this->loggedOut($request)) {
            return $response;
        }

        return $request->wantsJson()
            ? new JsonResponse([], 204)
            : redirect()->route('login');
    }

}
