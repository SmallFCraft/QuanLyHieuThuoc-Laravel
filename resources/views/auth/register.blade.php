<x-guest-layout :visual="true">
    @php($firstError = array_key_first($errors->getMessages()))

    <header class="auth-heading">
        <h1 id="auth-title">{{ __('messages.auth.register.title') }}</h1>
        <p>{{ __('messages.auth.register.welcome') }}</p>
    </header>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="auth-field">
            <label for="name" class="form-label">{{ __('messages.auth.register.fullname') }}</label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}"
                   required autocomplete="name" placeholder="Nguyễn Văn A"
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                   @if ($firstError === 'name') autofocus @endif>
            @error('name')
                <p class="auth-error" id="name-error">{{ $message }}</p>
            @enderror
        </div>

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
            <label for="password" class="form-label">{{ __('messages.auth.password') }}</label>
            <input type="password" class="form-control" id="password" name="password" required autocomplete="new-password"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                   @if ($firstError === 'password') autofocus @endif>
            @error('password')
                <p class="auth-error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation" class="form-label">{{ __('messages.auth.confirm_password.title') }}</label>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                   @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
                   @if ($firstError === 'password_confirmation') autofocus @endif>
            @error('password_confirmation')
                <p class="auth-error" id="password-confirmation-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-submit">{{ __('messages.auth.register.submit_btn') }}</button>
    </form>

    <p class="auth-switch">
        {{ __('messages.auth.register.already_have_account') }}
        <a href="{{ route('login') }}">{{ __('messages.auth.register.login_now') }}</a>
    </p>
</x-guest-layout>
