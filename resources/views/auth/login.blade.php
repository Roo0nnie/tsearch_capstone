@extends('layouts.app')

@section('message')
    @if (session('message'))
        <div class="alert alert-info">
            {{ session('message') }}
        </div>
    @endif
@endsection

@section('nav')
    @include('nav') <!-- Make sure this includes your navigation bar -->
@endsection

@section('content')
    <div id="welcome">
        <div class="login-container d-flex justify-content-center align-items-center">
            <div class="row justify-content-center">
                <div class="welcome-box col-12 col-md-6 mt-3 col-sm-12 mt-5">
                    <div class=" row justify-content-center align-items-center">
                        <div class=" col-12x text-center">

                            <div class="circle mb-4">
                                <img src="{{ asset('assets/img/kaiadmin/ssu_logo.png') }}" class="img-fluid" alt="">
                            </div>
                            <h1>Thesis Management System</h1>
                            <p>Sorsogon State University</p>
                            <div class="button-group mt-3">


                                @foreach (['status' => 'alert-info', 'error' => 'alert-danger'] as $key => $style)
                                    @if (session($key))
                                        <div class="alert {{ $style }}" role="alert">{{ session($key) }}</div>
                                    @endif
                                @endforeach

                                <!-- Login Form -->
                                <form method="POST"
                                    action="{{ isset($userType) ? route('login', ['userType' => $userType]) : route('guest.account.login.submit') }}">
                                    @csrf
                                    <div class="form-floating mb-3">
                                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                                            id="email" name="email" value="{{ old('email') }}" required
                                            autocomplete="email" autofocus placeholder="Email">
                                        <label for="email">{{ __('Email') }}</label>
                                        @error('email')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror

                                        @if (session('secondsRemaining'))
                                            <span id="lockout-message" class="logged_attempts">
                                                Too many login attempts. Please try again in <span
                                                    id="countdown">{{ session('secondsRemaining') }}</span> seconds.
                                            </span>
                                            <script>
                                                var remainingTime = {{ session('secondsRemaining') }};

                                                function startCountdown(timeLeft) {
                                                    var countdownElement = document.getElementById('countdown');
                                                    var interval = setInterval(function() {
                                                        timeLeft--;
                                                        countdownElement.textContent = timeLeft;
                                                        if (timeLeft <= 0) {
                                                            clearInterval(interval);
                                                            document.getElementById('lockout-message').style.color = "green";
                                                            document.getElementById('lockout-message').textContent = 'You can now try logging in again.';
                                                        }
                                                    }, 1000);
                                                }
                                                startCountdown(remainingTime);
                                            </script>
                                        @endif
                                    </div>

                                    <div class="form-floating mb-3">
                                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                                            id="password" placeholder="Password" name="password" required
                                            autocomplete="current-password">
                                        <label for="password">{{ __('Password') }}</label>
                                        @error('password')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>

                                    <div class="form-group">
                                        <button type="submit" class="custom-button">{{ __('Login') }}</button>
                                        @if (Route::has('password.request'))
                                            <a class="btn btn-link text-decoration-none"
                                                href="{{ route('password.request') }}">
                                                {{ __('Forgot Your Password?') }}
                                            </a>
                                        @endif
                                    </div>
                                </form>

                                @unless (isset($userType))
                                    <div class="mt-3">
                                        <a class="btn btn-outline-secondary" href="{{ route('guest.auth.google') }}">
                                            <i class="fa-brands fa-google me-2"></i>Sign in with Google
                                        </a>
                                        <p class="mt-2">No account?
                                            <a href="{{ route('guest.account.register') }}">Create one</a>
                                        </p>
                                    </div>
                                @endunless
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
