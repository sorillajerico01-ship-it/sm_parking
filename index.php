<?php
declare(strict_types=1);

session_start();

$error = isset($_SESSION['login_error']) ? (string)$_SESSION['login_error'] : '';
unset($_SESSION['login_error']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SM Parking | Login</title>
    <script src="tailwind/tailwindcdn.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        };
    </script>
    </script>
    <meta name="theme-color" content="#2563eb">
</head>
<body class="min-h-screen bg-gradient-to-br from-primary-50 to-white">
    <div class="flex min-h-screen items-center justify-center px-4 sm:px-6 lg:px-8">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-primary-600 shadow-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-8 w-8 text-white">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z" />
                    </svg>
                </div>
                <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">SM Parking</h1>
                <p class="mt-2 text-sm sm:text-base text-gray-600">Sign in to your account</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-red-700">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="rounded-2xl border border-gray-100 bg-white p-6 sm:p-8 shadow-lg ring-1 ring-gray-100">
                <form method="post" action="login.php" class="space-y-5" id="login-form">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                        <div class="mt-1 relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM12 14c-4.418 0-8 2.239-8 5v1h16v-1c0-2.761-3.582-5-8-5z"/></svg>
                            </span>
                            <input id="username" name="username" type="text" autocomplete="username" required
                                   class="block w-full rounded-md border border-gray-300 pl-10 pr-3 py-2 shadow-sm placeholder-gray-400 focus:border-primary-500 focus:ring-primary-500 text-base sm:text-sm"
                                   placeholder="Enter your username">
                        </div>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                        <div class="mt-1 relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c-1.657 0-3 1.343-3 3v3h6v-3c0-1.657-1.343-3-3-3z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 11V8a5 5 0 0 0-10 0v3"/></svg>
                            </span>
                            <input id="password" name="password" type="password" autocomplete="current-password" required
                                   class="block w-full rounded-md border border-gray-300 pl-10 pr-10 py-2 shadow-sm placeholder-gray-400 focus:border-primary-500 focus:ring-primary-500 text-base sm:text-sm"
                                   placeholder="••••••••">
                            <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600" aria-label="Show password">
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="remember" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span class="ml-2 text-sm text-gray-700">Remember me</span>
                        </label>
                        <a href="#" class="text-sm text-primary-600 hover:text-primary-700">Forgot password?</a>
                    </div>
                    <button type="submit" id="submitBtn" class="w-full inline-flex items-center justify-center gap-2 rounded-md bg-primary-600 px-4 py-3 sm:py-2 text-white text-base sm:text-sm hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-70">
                        <svg id="spinner" class="hidden h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>Sign In</span>
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs sm:text-sm text-gray-600">
                © <?php echo date('Y'); ?> SM City General Santos Parking Management System
            </p>
        </div>
    </div>
    <script>
        (function() {
            var passwordInput = document.getElementById('password');
            var toggleBtn = document.getElementById('togglePassword');
            var eyeIcon = document.getElementById('eyeIcon');
            var form = document.getElementById('login-form');
            var submitBtn = document.getElementById('submitBtn');
            var spinner = document.getElementById('spinner');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    var isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                });
            }

            if (form && submitBtn) {
                form.addEventListener('submit', function() {
                    submitBtn.setAttribute('disabled', 'true');
                    if (spinner) spinner.classList.remove('hidden');
                });
            }
        })();
    </script>
</body>
</html>


