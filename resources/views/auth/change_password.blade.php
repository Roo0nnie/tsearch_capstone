<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change your password</title>
    @vite('resources/css/app.css')
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <main class="w-full max-w-md bg-white rounded-lg shadow p-6">
        <h1 class="text-xl font-bold mb-2">Change your password</h1>
        <p class="mb-4 text-gray-600">Your password is still your birthday. Choose a new one to continue.</p>

        @foreach ($errors->all() as $error)
            <p class="mb-2 text-red-600">{{ $error }}</p>
        @endforeach

        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            @method('PUT')
            <label class="block mb-1 font-medium" for="password">New password (8 characters or more)</label>
            <input class="w-full border rounded px-3 py-2 mb-4" id="password" name="password" type="password"
                minlength="8" required autocomplete="new-password">
            <label class="block mb-1 font-medium" for="password_confirmation">Repeat new password</label>
            <input class="w-full border rounded px-3 py-2 mb-4" id="password_confirmation" name="password_confirmation"
                type="password" minlength="8" required autocomplete="new-password">
            <button class="w-full bg-blue-700 text-white rounded py-2" type="submit">Save password</button>
        </form>
    </main>
</body>

</html>
