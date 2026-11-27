<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        try {
            if (localStorage.getItem('d-chat-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {
            console.warn('Theme preference could not be loaded:', error);
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        #chat-app { height: 100vh; height: var(--chat-viewport-height, 100dvh); }
        .chat-composer { padding-bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px)); }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        html.dark body { background-color: #111827; color: #f9fafb; }
        html.dark .bg-white { background-color: #1f2937 !important; }
        html.dark .bg-gray-50 { background-color: #111827 !important; }
        html.dark .bg-gray-100 { background-color: #374151 !important; }
        html.dark .bg-gray-200 { background-color: #4b5563 !important; }
        html.dark .bg-blue-50 { background-color: #172554 !important; }
        html.dark .bg-blue-100 { background-color: #1e3a8a !important; }
        html.dark .text-gray-900 { color: #f9fafb !important; }
        html.dark .text-gray-800 { color: #f3f4f6 !important; }
        html.dark .text-gray-700 { color: #e5e7eb !important; }
        html.dark .text-gray-600 { color: #d1d5db !important; }
        html.dark .text-gray-500 { color: #9ca3af !important; }
        html.dark .text-gray-400 { color: #9ca3af !important; }
        html.dark .border-gray-200,
        html.dark .border-gray-300 { border-color: #374151 !important; }
        html.dark [class~="hover:bg-gray-100"]:hover,
        html.dark [class~="hover:bg-gray-200"]:hover { background-color: #374151 !important; }
        html.dark input,
        html.dark textarea { background-color: #111827; border-color: #4b5563; color: #f9fafb; }
        html.dark input::placeholder,
        html.dark textarea::placeholder { color: #9ca3af; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 transition-colors">

    {{ $slot }}

    <script>
        const themeToggle = document.getElementById('theme-toggle');
        const themeMoonIcon = document.getElementById('theme-icon-moon');
        const themeSunIcon = document.getElementById('theme-icon-sun');
        const updateThemeToggle = () => {
            if (!themeToggle || !themeMoonIcon || !themeSunIcon) return;

            const darkMode = document.documentElement.classList.contains('dark');
            themeMoonIcon.classList.toggle('hidden', darkMode);
            themeSunIcon.classList.toggle('hidden', !darkMode);
            themeToggle.setAttribute('aria-label', darkMode ? 'Switch to light mode' : 'Switch to dark mode');
            themeToggle.setAttribute('title', darkMode ? 'Switch to light mode' : 'Switch to dark mode');
        };
        updateThemeToggle();
        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                const darkMode = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('d-chat-theme', darkMode ? 'dark' : 'light');
                } catch (error) {
                    console.warn('Theme preference could not be saved:', error);
                }
                updateThemeToggle();
            });
        }
    </script>
</body>
</html>