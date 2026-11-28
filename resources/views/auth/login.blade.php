<x-guest-layout :visual="true">
    @php($firstError = array_key_first($errors->getMessages()))

    <header class="auth-heading">
        <h1 id="auth-title">{{ __('messages.auth.login.title') }}</h1>
        <p>{{ __('messages.auth.login.welcome') }}</p>
    </header>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="email" class="form-label">{{ __('messages.auth.email_address') }}</label>
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}"
                   required autocomplete="username" placeholder="email@example.com"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   @if ($firstError === 'email') autofocus @endif>
            @error('email')
                <p class="auth-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <div class="auth-field-heading">
                <label for="password" class="form-label">{{ __('messages.auth.password') }}</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">{{ __('messages.auth.login.forgot_password') }}</a>
                @endif
            </div>
            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                   @if ($firstError === 'password') autofocus @endif>
            @error('password')
                <p class="auth-error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <label class="auth-remember" for="remember_me">
            <input class="form-check-input" type="checkbox" id="remember_me" name="remember">
            {{ __('messages.auth.login.remember_me') }}
        </label>

        <button type="submit" class="auth-submit">{{ __('messages.auth.login.submit_btn') }}</button>
    </form>

    <p class="auth-switch">
        {{ __('messages.auth.login.no_account') }}
        <a href="{{ route('register') }}">{{ __('messages.auth.login.register_now') }}</a>
    </p>
</x-guest-layout>
